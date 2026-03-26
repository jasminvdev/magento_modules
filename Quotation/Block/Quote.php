<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Block;

use Magento\Catalog\Block\Product\ImageBuilder;
use Magento\Catalog\Helper\Product\Configuration as ProductConfigurationHelper;
use Magento\Framework\View\Element\Template;
use Magento\Quote\Model\Quote as QuoteModel;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;
use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Invigorate\Quotation\Helper\Config as QuotationConfig;

class Quote extends Template
{
    private QuotationQuoteProvider $quotationQuoteProvider;
    private PriceHelper $priceHelper;
    private ImageBuilder $imageBuilder;
    private ProductConfigurationHelper $productConfigurationHelper;
    private QuotationConfig $quotationConfig;

    public function __construct(
        Template\Context $context,
        QuotationQuoteProvider $quotationQuoteProvider,
        PriceHelper $priceHelper,
        ImageBuilder $imageBuilder,
        ProductConfigurationHelper $productConfigurationHelper,
        QuotationConfig $quotationConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->quotationQuoteProvider = $quotationQuoteProvider;
        $this->priceHelper = $priceHelper;
        $this->imageBuilder = $imageBuilder;
        $this->productConfigurationHelper = $productConfigurationHelper;
        $this->quotationConfig = $quotationConfig;
    }

    public function getQuote(): ?QuoteModel
    {
        return $this->quotationQuoteProvider->getExisting();
    }

    public function getItems()
    {
        $quote = $this->getQuote();
        return $quote ? $quote->getAllVisibleItems() : [];
    }

    public function getSubtotal(): float
    {
        $quote = $this->getQuote();
        return $quote ? (float)$quote->getSubtotal() : 0.0;
    }

    public function getProductThumbnailHtml($product): string
    {
        return $this->imageBuilder
            ->setProduct($product)
            ->setImageId('product_page_image_small')
            ->create()
            ->toHtml();
    }

    public function formatPrice(float $amount): string
    {
        return $this->priceHelper->currency($amount, true, false);
    }

    public function getItemOptions($item): array
    {
        return $this->productConfigurationHelper->getOptions($item);
    }

    public function getFormattedOptionValue(array $option): string
    {
        $formatted = $this->productConfigurationHelper->getFormattedOptionValue($option);
        return (string)($formatted['full_view'] ?? $formatted['value'] ?? '');
    }

    public function canChangePrice(): bool
    {
        return $this->quotationConfig->canChangePrice();
    }

    public function isProposalCheckout(): bool
    {
        $quote = $this->getQuote();
        return $quote ? !empty($quote->getData('proposal_checkout_token')) : false;
    }
}

