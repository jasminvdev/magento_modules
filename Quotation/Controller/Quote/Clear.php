<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Quote\Api\CartRepositoryInterface;

class Clear extends Action implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly CartRepositoryInterface $cartRepository
    ) {
        parent::__construct($context);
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
            return $resultRedirect;
        }

        if (!empty($quote->getData('proposal_checkout_token'))) {
            $this->messageManager->addErrorMessage(__('Quotation checkout is locked. You cannot clear items.'));
            return $resultRedirect;
        }

        try {
            foreach ($quote->getAllItems() as $item) {
                $quote->removeItem((int)$item->getId());
            }

            $quote->setItemsCount(0);
            $quote->setItemsQty(0);
            $quote->setTotalsCollectedFlag(false);
            $quote->setTriggerRecollect(1);
            $quote->collectTotals();
            $this->cartRepository->save($quote);

            $this->messageManager->addSuccessMessage(__('Quotation has been cleared.'));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Unable to clear quotation right now.'));
        }

        return $resultRedirect;
    }
}

