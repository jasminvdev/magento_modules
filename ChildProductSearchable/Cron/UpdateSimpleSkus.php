<?php
declare(strict_types=1);

namespace InvigorateSystems\ChildProductSearchable\Cron;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable as ConfigurableType;
use Magento\Framework\App\ResourceConnection;
use Psr\Log\LoggerInterface;

class UpdateSimpleSkus
{
    protected $productCollectionFactory;
    protected $configurableType;
    protected $productRepository;
    protected $logger;
    protected $resource;

    public function __construct(
        ProductCollectionFactory $productCollectionFactory,
        ConfigurableType $configurableType,
        ProductRepositoryInterface $productRepository,
        LoggerInterface $logger,
        ResourceConnection $resource
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->configurableType = $configurableType;
        $this->productRepository = $productRepository;
        $this->logger = $logger;
        $this->resource = $resource;
    }

    public function execute()
    {
        try {
            $this->logger->info('[UpdateSimpleSkus] Start time: ' . date('Y-m-d H:i:s'));

            $connection = $this->resource->getConnection();
            $entityTable = $connection->getTableName('catalog_product_entity');
            $linkTable = $connection->getTableName('catalog_product_relation');
            $urlKeyTable = $connection->getTableName('url_rewrite');

            $collection = $this->productCollectionFactory->create()
                ->addAttributeToSelect(['type_id', 'sku', 'status', 'visibility'])
                ->addAttributeToFilter('type_id', ['in' => [
                    \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE,
                    \Magento\Bundle\Model\Product\Type::TYPE_CODE,
                    \Magento\GroupedProduct\Model\Product\Type\Grouped::TYPE_CODE
                ]])
                ->addAttributeToFilter('status', 1)
                ->addAttributeToFilter('visibility', ['in' => [3, 4]]);

            foreach ($collection as $product) {
                $childSkus = [];

                try {
                    // Add parent SKU and generate fragments
                    $parentSku = $product->getSku();
                    $childSkus[] = $parentSku;
                    for ($i = 3; $i <= strlen($parentSku); $i++) {
                        $fragment = substr($parentSku, 0, $i);
                        if (!in_array($fragment, $childSkus)) {
                            $childSkus[] = $fragment;
                        }
                    }

                    switch ($product->getTypeId()) {
                        case \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE:
                            $childIds = $connection->fetchCol(
                                $connection->select()
                                    ->from($linkTable, ['child_id'])
                                    ->where('parent_id = ?', $product->getId())
                            );
                            if (!empty($childIds[0])) {
                                $childSkuList = $connection->fetchCol(
                                    $connection->select()
                                        ->from($entityTable, ['sku'])
                                        ->where('entity_id IN (?)', $childIds)
                                );
                                foreach ($childSkuList as $sku) {
                                    $childSkus[] = $sku;
                                    for ($i = 3; $i <= strlen($sku); $i++) {
                                        $fragment = substr($sku, 0, $i);
                                        if (!in_array($fragment, $childSkus)) {
                                            $childSkus[] = $fragment;
                                        }
                                    }
                                }
                            }
                            break;

                        case \Magento\Bundle\Model\Product\Type::TYPE_CODE:
                            $options = $product->getTypeInstance()->getOptionsCollection($product);
                            $selections = $product->getTypeInstance()->getSelectionsCollection(
                                $options->getAllIds(),
                                $product
                            );
                            foreach ($selections as $child) {
                                $sku = $child->getSku();
                                $childSkus[] = $sku;
                                for ($i = 3; $i <= strlen($sku); $i++) {
                                    $fragment = substr($sku, 0, $i);
                                    if (!in_array($fragment, $childSkus)) {
                                        $childSkus[] = $fragment;
                                    }
                                }
                            }
                            break;

                        case \Magento\GroupedProduct\Model\Product\Type\Grouped::TYPE_CODE:
                            $associatedProducts = $product->getTypeInstance()->getAssociatedProducts($product);
                            foreach ($associatedProducts as $child) {
                                $sku = $child->getSku();
                                $childSkus[] = $sku;
                                for ($i = 3; $i <= strlen($sku); $i++) {
                                    $fragment = substr($sku, 0, $i);
                                    if (!in_array($fragment, $childSkus)) {
                                        $childSkus[] = $fragment;
                                    }
                                }
                            }
                            break;

                        default:
                            continue 2;
                    }

                    if (!empty($childSkus)) {
                        $parent = $this->productRepository->getById($product->getEntityId(), false, 0);
                        $fragmentsString = implode(' ', $childSkus);
                        $parent->setCustomAttribute('simple_skus', $fragmentsString);
                        $product->setData('simple_skus', $fragmentsString);
                        $product->setSimpleSkus($fragmentsString);

                        $origKey = $parent->getUrlKey();
                        $exists = (bool) $connection->fetchOne(
                            $connection->select()
                                ->from($urlKeyTable, new \Zend_Db_Expr('1'))
                                ->where('request_path IN (?)', [$origKey . '.html', $origKey])
                                ->where('entity_id <> ?', $parent->getId())
                                ->where('store_id = ?', $product->getStoreId())
                                ->limit(1)
                        );
                        if ($exists) {
                            $parent->setUrlKey($origKey . '-1');
                        }

                        $this->productRepository->save($parent);
                    }

                } catch (\Exception $e) {
                    $this->logger->error('[UpdateSimpleSkus for '.$product->getEntityId().'] Error: ' . $e->getMessage());
                    continue;
                }
            }

            $this->logger->info('[UpdateSimpleSkus] All products updated successfully.');
            $this->logger->info('[UpdateSimpleSkus] End time: '. date('Y-m-d H:i:s'));

        } catch (\Exception $e) {
            $this->logger->error('[UpdateSimpleSkus] Error: ' . $e->getMessage());
        }
    }
}
