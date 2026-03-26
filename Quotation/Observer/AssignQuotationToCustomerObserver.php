<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Observer;

use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory as QuoteCollectionFactory;
use Psr\Log\LoggerInterface;

class AssignQuotationToCustomerObserver implements ObserverInterface
{
    public function __construct(
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly QuoteCollectionFactory $quoteCollectionFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(Observer $observer): void
    {
        try {
            $customer = $observer->getEvent()->getCustomer();
            if (!$customer || !$customer->getId()) {
                return;
            }

            $guestQuotation = $this->quotationQuoteProvider->getExisting();
            if (!$guestQuotation || (int)$guestQuotation->getData('is_quotation') !== 1) {
                return;
            }

            $customerId = (int)$customer->getId();
            $customerData = $this->customerRepository->getById($customerId);

            $targetQuote = $this->quoteCollectionFactory->create()
                ->addFieldToFilter('is_active', 1)
                ->addFieldToFilter('is_quotation', 1)
                ->addFieldToFilter('is_submited', 0)
                ->addFieldToFilter('customer_id', $customerId)
                ->setOrder('updated_at', 'DESC')
                ->getFirstItem();

            if ($targetQuote && $targetQuote->getId() && (int)$targetQuote->getId() !== (int)$guestQuotation->getId()) {
                $targetQuote->merge($guestQuotation);
                $targetQuote->assignCustomer($customerData);
                $targetQuote->setCustomerIsGuest(false);
                $targetQuote->setTotalsCollectedFlag(false);
                $targetQuote->collectTotals();
                $this->cartRepository->save($targetQuote);

                $guestQuotation->setIsActive(false);
                $this->cartRepository->save($guestQuotation);

                $this->quotationQuoteProvider->setCurrentQuoteId((int)$targetQuote->getId());
                return;
            }

            $guestQuotation->assignCustomer($customerData);
            $guestQuotation->setCustomerIsGuest(false);
            $guestQuotation->setTotalsCollectedFlag(false);
            $guestQuotation->collectTotals();
            $this->cartRepository->save($guestQuotation);
            $this->quotationQuoteProvider->setCurrentQuoteId((int)$guestQuotation->getId());
        } catch (\Throwable $e) {
            $this->logger->error('Unable to assign quotation quote on customer login.', ['exception' => $e]);
        }
    }
}

