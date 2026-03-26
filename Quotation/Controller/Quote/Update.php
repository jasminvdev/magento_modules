<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Invigorate\Quotation\Helper\Config as QuotationConfig;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote\QuantityCollector;
use Magento\Quote\Model\Quote\Item\Updater as QuoteItemUpdater;

class Update extends Action implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly QuantityCollector $quantityCollector,
        private readonly QuotationConfig $quotationConfig,
        private readonly QuoteItemUpdater $quoteItemUpdater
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
            $this->messageManager->addErrorMessage(__('Quotation checkout is locked. You cannot update items.'));
            return $resultRedirect;
        }

        try {
            $removeItemId = (int)$this->getRequest()->getParam('remove_item_id');
            if ($removeItemId) {
                $quote->removeItem($removeItemId);
            }

            $qtyData = (array)$this->getRequest()->getParam('qty', []);
            $priceData = (array)$this->getRequest()->getParam('price', []);

            foreach ($quote->getAllVisibleItems() as $item) {
                $itemId = (int)$item->getId();
                
                if (!array_key_exists($itemId, $qtyData)) {
                    continue;
                }

                $qty = (float)$qtyData[$itemId];
                if ($qty <= 0) {
                    $quote->removeItem($itemId);
                    continue;
                }

                $info = ['qty' => $qty];

                if (
                    $this->quotationConfig->canChangePrice()
                    && array_key_exists($itemId, $priceData)
                    && $priceData[$itemId] !== ''
                ) {
                    $newPrice = (float)$priceData[$itemId];
                    $maxProductPrice = (float)$item->getProduct()->getFinalPrice();
                    if ($maxProductPrice <= 0) {
                        $maxProductPrice = (float)$item->getPrice();
                    }
                    $maxProductPrice = max(1.0, $maxProductPrice);

                    if ($newPrice < 1 || $newPrice > $maxProductPrice) {
                        throw new LocalizedException(
                            __(
                                'Price for "%1" must be between %2 and %3.',
                                (string)$item->getName(),
                                1,
                                $maxProductPrice
                            )
                        );
                    }

                    $info['custom_price'] = $newPrice;
                }

                // Let Magento apply custom price via its standard quote item updater.
                $this->quoteItemUpdater->update($item, $info);
            }

            $quote->setTotalsCollectedFlag(false);
            $quote->setTriggerRecollect(1);
            $this->quantityCollector->collectItemsQtys($quote);
            $quote->collectTotals();
            
            $this->cartRepository->save($quote);
            if ($removeItemId) {
                $this->messageManager->addSuccessMessage(__('Item removed from quotation.'));
            } else {
                $this->messageManager->addSuccessMessage(__('Quotation updated successfully.'));
            }
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Unable to update quotation right now.'));
        }

        return $resultRedirect;
    }
}

