<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Model;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory as QuoteCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

class QuotationQuoteProvider
{
    private const SESSION_KEY = 'quotation_quote_id';

    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly QuoteFactory $quoteFactory,
        private readonly QuoteCollectionFactory $quoteCollectionFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly CustomerRepositoryInterface $customerRepository
    ) {
    }

    public function setCurrentQuoteId(int $quoteId): void
    {
        $this->checkoutSession->setData(self::SESSION_KEY, $quoteId);
    }

    public function getExisting(): ?Quote
    {
        $quoteId = (int)$this->checkoutSession->getData(self::SESSION_KEY);
        $customerId = (int)$this->checkoutSession->getCustomerId();

        // 1) Try session-stored quotation quote id
        if ($quoteId) {
            try {
                $quote = $this->cartRepository->get($quoteId);
                $isQuotation = (int)$quote->getData('is_quotation') === 1;
                $isActive = (int)$quote->getIsActive() === 1;
                $belongsToCurrentCustomer = !$customerId || (int)$quote->getCustomerId() === $customerId;
                $notSubmitted = ((int)$quote->getData('is_submited')) === 0;

                if ($isQuotation && $isActive && $belongsToCurrentCustomer && $notSubmitted) {
                    return $quote;
                }

                // Clear stale or invalid session linkage.
                $this->checkoutSession->unsData(self::SESSION_KEY);
            } catch (NoSuchEntityException $e) {
                $this->checkoutSession->unsData(self::SESSION_KEY);
            }
        }

        // 2) Logged-in fallback: restore latest active quotation for current customer.
        // For guest we skip DB fallback to avoid any chance of cross-session quote pickup.
        if ($customerId) {
            $quote = $this->quoteCollectionFactory->create()
                ->addFieldToFilter('customer_id', $customerId)
                ->addFieldToFilter('is_active', 1)
                ->addFieldToFilter('is_quotation', 1)
                ->addFieldToFilter('is_submited', 0)
                ->setOrder('updated_at', 'DESC')
                ->getFirstItem();

            if ($quote && $quote->getId()) {
                $this->setCurrentQuoteId((int)$quote->getId());
                return $quote;
            }
        }

        return null;
    }

    public function getOrCreate(): Quote
    {
        $quote = $this->getExisting();
        if ($quote) {
            return $quote;
        }

        $quote = $this->quoteFactory->create();
        $quote->setStoreId((int)$this->storeManager->getStore()->getId());
        $quote->setData('is_quotation', 1);
        $quote->setData('is_submited', 0);
        $quote->setIsActive(true);

        $customerId = (int)$this->checkoutSession->getCustomerId();
        if ($customerId) {
            $customer = $this->customerRepository->getById($customerId);
            $quote->assignCustomer($customer);
        } else {
            $quote->setCustomerIsGuest(true);
            $quote->setCustomerGroupId(\Magento\Customer\Api\Data\GroupInterface::NOT_LOGGED_IN_ID);
        }

        $this->cartRepository->save($quote);
        $this->setCurrentQuoteId((int)$quote->getId());

        return $quote;
    }
}

