<?php
declare(strict_types=1);

namespace InvigorateSystems\DropdownOnListing\Rewrite\Listing;

use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Helper\Product as CatalogProduct;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\ConfigurableProduct\Helper\Data;
use Magento\ConfigurableProduct\Model\ConfigurableAttributeData;
use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\ArrayUtils;
use Magento\Swatches\Helper\Data as SwatchData;
use Magento\Swatches\Helper\Media;
use Magento\Swatches\Model\SwatchAttributesProvider;
use InvigorateSystems\DropdownOnListing\Helper\Data as ModuleHelper;

class Configurable extends \Magento\Swatches\Block\Product\Renderer\Listing\Configurable
{

    /**
     * @var \Magento\ConfigurableProduct\Helper\Data
     */
    protected $configurableProductHelper;

    /**
     * @var \InvigorateSystems\DropdownOnListing\Helper\Data
     */
    protected $moduleHelper;

    /**
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     * @param Context $context
     * @param ArrayUtils $arrayUtils
     * @param EncoderInterface $jsonEncoder
     * @param Data $configurableProductHelper
     * @param CatalogProduct $catalogProduct
     * @param CurrentCustomer $currentCustomer
     * @param PriceCurrencyInterface $priceCurrency
     * @param ConfigurableAttributeData $configurableAttributeData
     * @param SwatchData $swatchHelper
     * @param Media $swatchMediaHelper
     * @param ModuleHelper $moduleHelper
     * @param array $data
     * @param SwatchAttributesProvider|null $swatchAttributesProvider
     * @param \Magento\Framework\Locale\Format|null $localeFormat
     * @param \Magento\ConfigurableProduct\Model\Product\Type\Configurable\Variations\Prices|null $variationPrices
     * @param Resolver $layerResolver
     */

    public function __construct(
        Context $context,
        ArrayUtils $arrayUtils,
        EncoderInterface $jsonEncoder,
        Data $configurableProductHelper,
        CatalogProduct $catalogProduct,
        CurrentCustomer $currentCustomer,
        PriceCurrencyInterface $priceCurrency,
        ConfigurableAttributeData $configurableAttributeData,
        SwatchData $swatchHelper,
        Media $swatchMediaHelper,
        ModuleHelper $moduleHelper,
        array $data = [],
        ?SwatchAttributesProvider $swatchAttributesProvider = null,
        ?\Magento\Framework\Locale\Format $localeFormat = null,
        ?\Magento\ConfigurableProduct\Model\Product\Type\Configurable\Variations\Prices $variationPrices = null,
        ?Resolver $layerResolver = null
    ) {
        $this->configurableProductHelper = $configurableProductHelper;
        $this->moduleHelper = $moduleHelper;
        parent::__construct(
            $context,
            $arrayUtils,
            $jsonEncoder,
            $configurableProductHelper,
            $catalogProduct,
            $currentCustomer,
            $priceCurrency,
            $configurableAttributeData,
            $swatchHelper,
            $swatchMediaHelper,
            $data,
            $swatchAttributesProvider,
            $localeFormat,
            $variationPrices,
            $layerResolver
        );
    }

    /**
     * @inheritdoc
     */
    protected function getRendererTemplate()
    {
        if (!$this->moduleHelper->isEnabled() || $this->isProductHasSwatchAttribute()) {
            return $this->_template;
        }
        return "InvigorateSystems_DropdownOnListing::renderer.phtml";
    }

    /**
     * @inheritdoc
     */
    protected function getTemplateHtml()
    {
        return $this->fetchView($this->getTemplateFile());
    }

    /**
     * Render block hook
     *
     * Produce and return block's html output
     *
     * @return string
     * @since 100.1.5
     */
    protected function _toHtml()
    {
        if (!$this->moduleHelper->isEnabled()) {
            return $this->isProductHasSwatchAttribute() ? parent::_toHtml() : '';
        }

        if ($this->isProductHasSwatchAttribute()) {
            return parent::_toHtml();
        }

        return $this->getTemplateHtml();
    }

    /**
     * @inheritdoc
     */
    public function isPreselectOnPdpEnabled()
    {
        return $this->moduleHelper->isPreselectOnPdpEnabled() ?? 0;
    }

    /**
     * @inheritdoc
     */
    public function getAllowProducts()
    {
        $product =  $this->getProduct();
        if (!$this->hasAllowProducts()) {
            $products = [];
            $allProducts = $product->getTypeInstance()->getUsedProducts($product, null);
            foreach ($allProducts as $child) {
                if ((int)$child->getStatus() === \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED) {
                    $products[] = $child;
                }
            }
            $this->setAllowProducts($products);
        }
        return $this->getData('allow_products');
    }
    
    /**
     * @inheritdoc
     */
    protected function getOptionImages()
    {
        $product =  $this->getProduct();
        $images = [];
        foreach ($this->getAllowProducts() as $child) {
            $productImages = $this->configurableProductHelper->getGalleryImages($child) ?: [];
            foreach ($productImages as $image) {
                $images[$child->getId()][] = [
                    'thumb' => $image->getData('small_image_url'),
                    'img' => $image->getData('medium_image_url'),
                    'full' => $image->getData('large_image_url'),
                    'caption' => $image->getLabel(),
                    'position' => $image->getPosition(),
                    'isMain' => $image->getFile() == $child->getImage(),
                    'type' => $image->getMediaType() ? str_replace('external-', '', $image->getMediaType()) : '',
                    'videoUrl' => $image->getVideoUrl(),
                ];
            }
        }
        return $images;
    }
}
