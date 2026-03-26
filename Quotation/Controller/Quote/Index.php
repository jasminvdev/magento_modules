<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use Invigorate\Quotation\Helper\Config as QuotationConfig;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Model\Session as CustomerSession;

class Index extends Action
{
    private PageFactory $pageFactory;

    public function __construct(
        Context $context,
        PageFactory $pageFactory,
        private readonly QuotationConfig $quotationConfig,
        private readonly CustomerSession $customerSession
    ) {
        parent::__construct($context);
        $this->pageFactory = $pageFactory;
    }

    public function execute()
    {
        if (!$this->quotationConfig->isEnabled()) {
            $this->messageManager->addErrorMessage(__('Quotation is currently disabled.'));
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        }

        if (!$this->quotationConfig->isGuestAllowed() && !$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('Please sign in to view quotation.'));
            return $this->resultRedirectFactory->create()->setPath('customer/account/login');
        }

        if (!$this->quotationConfig->isAddToQuoteAvailableForCurrentCustomer()) {
            $this->messageManager->addErrorMessage(__('Quotation is not available for your customer group.'));
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        }

        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->set(__('My Quotation'));

        return $page;
    }
}

