<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Framework\Session\SessionManagerInterface;

class Submit extends \Magento\Framework\App\Action\Action implements HttpPostActionInterface
{
    private readonly FormKeyValidator $formKeyValidator;

    public function __construct(
        Context $context,
        FormKeyValidator $formKeyValidator,
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly SessionManagerInterface $successSession
    ) {
        parent::__construct($context);
        $this->formKeyValidator = $formKeyValidator;
    }

    public function execute()
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $resultRedirect->setPath('quotation/quote/index');

        if (!$this->formKeyValidator->validate($this->getRequest())) {
            return $resultRedirect;
        }

        $quote = $this->quotationQuoteProvider->getExisting();
        if (!$quote) {
            $this->messageManager->addErrorMessage(__('No quotation found to submit.'));
            return $resultRedirect;
        }

        // Ensure quote is quotation (safety).
        if ((int)$quote->getData('is_quotation') !== 1) {
            $this->messageManager->addErrorMessage(__('Invalid quotation.'));
            return $resultRedirect;
        }

        $quoteId = (int)$quote->getId();
        if ($quoteId <= 0) {
            $this->messageManager->addErrorMessage(__('Invalid quotation id.'));
            return $resultRedirect;
        }

        if (!empty($quote->getData('proposal_checkout_token'))) {
            $this->messageManager->addErrorMessage(__('This quotation was provided via a proposal link. Please use the checkout button.'));
            return $resultRedirect->setPath('quotation/quote/index');
        }

        // Logged-in customers use quote customer email; guests must provide it in form.
        $isLoggedInCustomer = (int)$quote->getCustomerId() > 0;
        $email = $isLoggedInCustomer
            ? trim((string)$quote->getCustomerEmail())
            : trim((string)$this->getRequest()->getParam('customer_email', ''));

        if ($email === '') {
            $this->messageManager->addErrorMessage(__('Customer email is required.'));
            return $resultRedirect->setPath('quotation/quote/index');
        }

        if (strpos($email, '@') === false) {
            $this->messageManager->addErrorMessage(__('Please enter a valid customer email address.'));
            return $resultRedirect->setPath('quotation/quote/index');
        }

        $quote->setCustomerEmail($email);
        $quote->setData('is_submited', 1);

        $this->cartRepository->save($quote);

        // One-time redirect to success page (like Magento checkout success pages).
        $token = bin2hex(random_bytes(16));
        $this->successSession->setInvigorateQuotationSuccessToken($token);
        $this->successSession->setInvigorateQuotationSuccessQuoteId($quoteId);
        $this->successSession->setInvigorateQuotationSuccessCustomerEmail($email);

        return $resultRedirect->setPath('quotation/quote/success', ['token' => $token]);
    }
}

