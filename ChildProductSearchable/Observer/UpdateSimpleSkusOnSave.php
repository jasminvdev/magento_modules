<?php
declare(strict_types=1);

namespace InvigorateSystems\ChildProductSearchable\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable as ConfigurableType;
use Magento\Bundle\Model\Product\Type as BundleType;

class UpdateSimpleSkusOnSave implements ObserverInterface
{
    protected $configurableType;
    protected $productRepository;
    protected $productCollectionFactory;

    public function __construct(
        ConfigurableType $configurableType,
        ProductRepositoryInterface $productRepository,
        ProductCollectionFactory $productCollectionFactory
    ) {
        $this->configurableType = $configurableType;
        $this->productRepository = $productRepository;
        $this->productCollectionFactory = $productCollectionFactory;
    }

    public function execute(Observer $observer)
    {
        $product = $observer->getProduct();
        $childSkus = [];

        // Add the main product SKU as well
        $mainSku = $product->getSku();
        $childSkus[] = $mainSku;

        // Generate fragments for the main SKU
        $skuLength = strlen($mainSku);
        for ($i = 3; $i <= $skuLength; $i++) {
            $fragment = substr($mainSku, 0, $i);
            if (!in_array($fragment, $childSkus)) {
                $childSkus[] = $fragment;
            }
        }

        switch ($product->getTypeId()) {
            case \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE:

                $childIds = $this->configurableType->getChildrenIds($product->getId());
                if (!empty($childIds[0])) {
                    $childCollection = $this->productCollectionFactory->create()
                        ->addFieldToFilter('entity_id', ['in' => $childIds[0]])
                        ->addAttributeToSelect('sku');
                    foreach ($childCollection as $child) {
                        $sku = $child->getSku();
                        $childSkus[] = $sku;

                        // Generate fragments for each child SKU
                        for ($i = 3; $i <= strlen($sku); $i++) {
                            $fragment = substr($sku, 0, $i);
                            if (!in_array($fragment, $childSkus)) {
                                $childSkus[] = $fragment;
                            }
                        }
                    }
                }
                break;

            case BundleType::TYPE_CODE:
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
                return; // Only handle configurable, bundle, grouped
        }

        if (!empty($childSkus)) {
            // Store space-separated for Elasticsearch tokenization
            $product->setData('simple_skus', implode(' ', $childSkus));
            $product->setSimpleSkus(implode(' ', $childSkus));
        }
    }
}
