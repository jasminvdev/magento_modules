<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Plugin;

use Invigorate\Quotation\Helper\Config as QuotationConfig;
use Magento\Quote\Model\Quote\Address;
use Magento\SalesRule\Model\ResourceModel\Rule\CollectionFactory;
use Magento\SalesRule\Model\Validator;

class SkipDiscountsPlugin
{
    public function __construct(
        private readonly CollectionFactory $ruleCollectionFactory,
        private readonly QuotationConfig $quotationConfig
    ) {
    }

    /**
     * Skip sales rules for quotation quotes.
     *
     * @param Validator $subject
     * @param callable $proceed
     * @param Address|null $address
     * @return mixed
     */
    public function aroundGetRules(Validator $subject, callable $proceed, ?Address $address = null)
    {
        if (
            $address
            && $address->getQuote()
            && (int)$address->getQuote()->getData('is_quotation') === 1
        ) {
            return $this->ruleCollectionFactory->create()->addFieldToFilter('rule_id', ['null' => true]);
        }

        return $proceed($address);
    }
}

