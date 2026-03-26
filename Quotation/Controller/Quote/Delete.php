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
use Magento\Quote\Model\Quote\QuantityCollector;

class Delete extends Action implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly QuantityCollector $quantityCollector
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
            $this->messageManager->addErrorMessage(__('Quotation checkout is locked. You cannot remove items.'));
            return $resultRedirect;
        }

        try {
            $itemId = (int)$this->getRequest()->getParam('item_id');
            if ($itemId) {
                $quote->removeItem($itemId);
                $quote->setTotalsCollectedFlag(false);
                $quote->setTriggerRecollect(1);
                $this->quantityCollector->collectItemsQtys($quote);
                $quote->collectTotals();
                $this->cartRepository->save($quote);
                $this->messageManager->addSuccessMessage(__('Item removed from quotation.'));
            }
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Unable to remove item from quotation right now.'));
        }

        return $resultRedirect;
    }
}

