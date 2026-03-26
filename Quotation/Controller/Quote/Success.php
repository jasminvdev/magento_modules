<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Session\SessionManagerInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

class Success extends \Magento\Framework\App\Action\Action implements HttpGetActionInterface
{
    public function __construct(
        Context $context,
        private readonly SessionManagerInterface $successSession,
        private readonly PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Page|Redirect
    {
        /** @var string $token */
        $token = (string)$this->getRequest()->getParam('token', '');
        $sessionToken = (string)$this->successSession->getInvigorateQuotationSuccessToken();

        if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        $quoteId = (int)$this->successSession->getInvigorateQuotationSuccessQuoteId();
        $customerEmail = (string)$this->successSession->getInvigorateQuotationSuccessCustomerEmail();

        // Make page accessible only once.
        $this->successSession->unsInvigorateQuotationSuccessToken();
        $this->successSession->unsInvigorateQuotationSuccessQuoteId();
        $this->successSession->unsInvigorateQuotationSuccessCustomerEmail();

        $page = $this->resultPageFactory->create();
        $page->getConfig()->getTitle()->set(__('Quotation Submitted'));

        $block = $page->getLayout()->getBlock('quotation.success');
        if ($block) {
            $block->setData('quote_id', $quoteId);
            $block->setData('customer_email', $customerEmail);
        }

        return $page;
    }
}

