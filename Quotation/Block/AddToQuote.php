<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Block;

use Invigorate\Quotation\Helper\Config as QuotationConfig;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\View\Element\Template;

class AddToQuote extends Template
{
    public function __construct(
        Template\Context $context,
        private readonly QuotationConfig $quotationConfig,
        private readonly CustomerSession $customerSession,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function canShowButton(): bool
    {
        if (!$this->quotationConfig->isEnabled()) {
            return false;
        }
        if (!$this->quotationConfig->isGuestAllowed() && !$this->customerSession->isLoggedIn()) {
            return false;
        }
        return $this->quotationConfig->isAddToQuoteAvailableForCurrentCustomer();
    }

    public function getButtonLabel(): string
    {
        return $this->quotationConfig->getButtonLabel();
    }
}

