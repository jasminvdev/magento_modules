<?php

declare(strict_types=1);

namespace Invigorate\Quotation\CustomerData;

use Invigorate\Quotation\Helper\Config as QuotationConfig;
use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;

class Quotation implements SectionSourceInterface
{
    public function __construct(
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly QuotationConfig $quotationConfig,
        private readonly PriceHelper $priceHelper
    ) {
    }

    public function getSectionData(): array
    {
        if (!$this->quotationConfig->isEnabled() || !$this->quotationConfig->isMiniquoteEnabled()) {
            return [
                'summary_count' => 0,
                'subtotal' => '',
                'items' => [],
            ];
        }

        // If guest is not allowed or customer group is not eligible, return empty section.
        if (!$this->quotationConfig->isGuestAllowed() && !$this->quotationConfig->isAddToQuoteAvailableForCurrentCustomer()) {
            return [
                'summary_count' => 0,
                'subtotal' => '',
                'items' => [],
            ];
        }

        if (!$this->quotationConfig->isAddToQuoteAvailableForCurrentCustomer()) {
            return [
                'summary_count' => 0,
                'subtotal' => '',
                'items' => [],
            ];
        }

        $quote = $this->quotationQuoteProvider->getExisting();
        if (!$quote) {
            return [
                'summary_count' => 0,
                'subtotal' => '',
                'items' => [],
            ];
        }

        $items = [];
        $allVisibleItems = $quote->getAllVisibleItems();

        // Match Magento quote counter logic used in quotation page (`$quote->getItemsQty()`).
        // This keeps qty for configurables/bundles consistent with quote totals.
        $summaryCount = (float)$quote->getItemsQty();

        // Dropdown shows only first N items.
        foreach (array_slice($allVisibleItems, 0, 3) as $item) {
            $product = $item->getProduct();

            $items[] = [
                'product_name' => (string)$product->getName(),
                'product_url' => (string)$product->getProductUrl(),
                'qty' => (float)$item->getQty(),
            ];
        }

        $subtotalAmount = (float)$quote->getSubtotal();

        return [
            'summary_count' => $summaryCount,
            'subtotal' => $this->priceHelper->currency($subtotalAmount, true, false),
            'items' => $items,
        ];
    }
}

