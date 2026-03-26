<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use DateTimeImmutable;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Quote\Model\Quote\Item\Updater as QuoteItemUpdater;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory as QuoteCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

class Proposal extends \Magento\Framework\App\Action\Action implements HttpGetActionInterface
{
    public function __construct(
        Context $context,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly QuoteFactory $quoteFactory,
        private readonly QuoteItemUpdater $quoteItemUpdater,
        private readonly QuoteCollectionFactory $quoteCollectionFactory,
        private readonly CheckoutSession $checkoutSession, // normal checkout session quote
        private readonly CustomerSession $customerSession,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $token = (string)$this->getRequest()->getParam('token', '');
        if ($token === '') {
            $this->messageManager->addErrorMessage(__('Invalid quotation proposal link.'));
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        // Keep currently active checkout quote id so we can restore it after order success.
        $currentQuoteId = (int)$this->checkoutSession->getQuoteId();

        /** @var Quote|null $proposalQuote */
        $proposalQuote = $this->quoteCollectionFactory->create()
            ->addFieldToFilter('proposal_link_token', $token)
            ->addFieldToFilter('is_quotation', 1)
            ->setPageSize(1)
            ->getFirstItem();

        if (!$proposalQuote || !(int)$proposalQuote->getId()) {
            $this->messageManager->addErrorMessage(__('Quotation proposal link not found.'));
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        // If quotation belongs to a registered customer, require same customer login.
        $proposalCustomerId = (int)$proposalQuote->getCustomerId();
        $currentCustomerId = (int)$this->customerSession->getCustomerId();
        if ($proposalCustomerId > 0 && $proposalCustomerId !== $currentCustomerId) {
            $this->messageManager->addErrorMessage(
                __('Please sign in with the same customer account that submitted this quotation.')
            );
            return $this->resultRedirectFactory->create()->setPath('customer/account/login');
        }

        $proposalStatus = (int)$proposalQuote->getData('is_submited');
        $proposalUsed = (int)($proposalQuote->getData('proposal_link_used') ?? 0);
        $expireRaw = (string)($proposalQuote->getData('quotation_expire') ?? '');

        if ($proposalStatus !== 2 || $proposalUsed === 1 || $expireRaw === '') {
            $this->messageManager->addErrorMessage(__('Quotation proposal link is expired.'));
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        try {
            $expire = new DateTimeImmutable($expireRaw);
            $now = new DateTimeImmutable('now');
            if ($expire < $now) {
                $this->messageManager->addErrorMessage(__('Quotation proposal link has expired.'));
                return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
            }
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Quotation proposal link is invalid.'));
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        // Create a new checkout quote clone (no merge with existing quote).
        $newQuote = $this->quoteFactory->create();
        $newQuote->setStoreId((int)$this->storeManager->getStore()->getId());
        // Keep this as a normal checkout quote, separate from quotation list flow.
        $newQuote->setData('is_quotation', 0);
        $newQuote->setData('is_submited', 0);
        $newQuote->setIsActive(true);

        $newQuote->setData('proposal_checkout_token', $token);
        $newQuote->setData('in_active_by_quote', $currentQuoteId > 0 ? $currentQuoteId : null);
        $newQuote->setCustomerEmail((string)$proposalQuote->getCustomerEmail());

        $customerId = (int)$this->customerSession->getCustomerId();
        if ($customerId) {
            $customer = $this->customerRepository->getById($customerId);
            $newQuote->assignCustomer($customer);
        } else {
            $newQuote->setCustomerIsGuest(true);
            $newQuote->setCustomerGroupId(\Magento\Customer\Api\Data\GroupInterface::NOT_LOGGED_IN_ID);
        }

        $this->cartRepository->save($newQuote);

        foreach ($proposalQuote->getAllVisibleItems() as $proposalItem) {
            $beforeIds = [];
            foreach ($newQuote->getAllVisibleItems() as $existingItem) {
                $beforeIds[(int)$existingItem->getId()] = true;
            }

            $product = $proposalItem->getProduct();
            $buyRequest = $proposalItem->getBuyRequest();
            $buyRequest->setQty((float)$proposalItem->getQty());

            $result = $newQuote->addProduct($product, $buyRequest);
            if (is_string($result)) {
                throw new LocalizedException(__($result));
            }

            $addedItem = null;
            foreach ($newQuote->getAllVisibleItems() as $newItem) {
                $newId = (int)$newItem->getId();
                if ($newId > 0 && !isset($beforeIds[$newId])) {
                    $addedItem = $newItem;
                    break;
                }
            }

            if ($addedItem) {
                $this->quoteItemUpdater->update($addedItem, [
                    'qty' => max(1, (float)$proposalItem->getQty()),
                    'custom_price' => (float)$proposalItem->getPrice(),
                ]);
            }
        }

        $newQuote->setTotalsCollectedFlag(false);
        $newQuote->setTriggerRecollect(1);
        $newQuote->collectTotals();
        $this->cartRepository->save($newQuote);

        // Mark token quote as used immediately and map it to the newly created checkout quote.
        $proposalQuote->setData('proposal_link_used', 1);
        // $proposalQuote->setData('in_active_by_quote', (int)$newQuote->getId());
        $this->cartRepository->save($proposalQuote);

        // Follow standard Magento checkout flow from this cloned quote.
        $this->checkoutSession->replaceQuote($newQuote);
        $this->checkoutSession->setCartWasUpdated(true);

        return $this->resultRedirectFactory->create()->setPath('checkout');
    }
}

