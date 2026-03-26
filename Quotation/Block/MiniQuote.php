<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Block;

use Invigorate\Quotation\Helper\Config as QuotationConfig;
use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Magento\Framework\View\Element\Template;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;
use Magento\Customer\Model\Session as CustomerSession;

class MiniQuote extends Template
{
    public function __construct(
        Template\Context $context,
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly QuotationConfig $quotationConfig,
        private readonly PriceHelper $priceHelper,
        private readonly CustomerSession $customerSession,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isEnabled(): bool
    {
        // Keep HTML cache-friendly: don't depend on customer session/group here.
        if (!$this->quotationConfig->isEnabled() || !$this->quotationConfig->isMiniquoteEnabled()) {
            return false;
        }

        return true;
    }

    /**
     * Quote items count (sum of qty) so we don't depend on stale items_count/items_qty columns.
     */
    public function getItemsCount(): float|int
    {
        $quote = $this->quotationQuoteProvider->getExisting();
        if (!$quote) {
            return 0;
        }

        $count = 0;
        foreach ($quote->getAllVisibleItems() as $item) {
            $count += (float)$item->getQty();
        }

        return $count;
    }

    public function getSubtotalFormatted(): string
    {
        $quote = $this->quotationQuoteProvider->getExisting();
        if (!$quote) {
            return $this->priceHelper->currency(0.0, true, false);
        }

        return $this->priceHelper->currency((float)$quote->getSubtotal(), true, false);
    }

    public function getQuotationUrl(): string
    {
        return $this->getUrl('quotation/quote/index');
    }

    /**
     * Get up to N items for mini dropdown.
     */
    public function getItems(int $limit = 3): array
    {
        $quote = $this->quotationQuoteProvider->getExisting();
        if (!$quote) {
            return [];
        }

        return array_slice($quote->getAllVisibleItems(), 0, $limit);
    }
}

