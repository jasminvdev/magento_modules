<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Block\Adminhtml\Quote;

use Magento\Backend\Block\Template;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;
use Magento\Catalog\Helper\Product\Configuration as ProductConfigurationHelper;
use Magento\Quote\Model\Quote as QuoteModel;

class Edit extends Template
{
    protected $_template = 'Invigorate_Quotation::quote/edit.phtml';

    private ?QuoteModel $quote = null;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        private readonly PriceHelper $priceHelper,
        private readonly ProductConfigurationHelper $productConfigurationHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function setQuote(QuoteModel $quote): self
    {
        $this->quote = $quote;
        return $this;
    }

    public function getQuote(): ?QuoteModel
    {
        return $this->quote;
    }

    public function getQuoteItemsQty(): float
    {
        return $this->quote ? (float)$this->quote->getItemsQty() : 0.0;
    }

    public function getQuoteSubtotal(): float
    {
        return $this->quote ? (float)$this->quote->getSubtotal() : 0.0;
    }

    public function getQuoteGrandTotal(): float
    {
        return $this->quote ? (float)$this->quote->getGrandTotal() : 0.0;
    }

    public function getCreatedAt(): string
    {
        return $this->quote ? (string)($this->quote->getCreatedAt() ?? '') : '';
    }

    public function getUpdatedAt(): string
    {
        return $this->quote ? (string)($this->quote->getUpdatedAt() ?? '') : '';
    }

    public function getStatusLabel(): string
    {
        $status = $this->quote ? (int)$this->quote->getData('is_submited') : 0;
        return $status === 2 ? (string)__('Proposal Sent') : (string)__('Submitted');
    }

    public function getItems()
    {
        return $this->quote ? $this->quote->getAllVisibleItems() : [];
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
}

