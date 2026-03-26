<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Invigorate\Quotation\Helper\Config as QuotationConfig;

class ProductApplyMode implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => QuotationConfig::PRODUCT_APPLY_MODE_ALL, 'label' => __('Yes (All Products)')],
            ['value' => QuotationConfig::PRODUCT_APPLY_MODE_NONE, 'label' => __('No')],
            ['value' => QuotationConfig::PRODUCT_APPLY_MODE_CUSTOMER_GROUP, 'label' => __('Customer Group')],
        ];
    }
}

