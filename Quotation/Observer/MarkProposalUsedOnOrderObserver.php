<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Observer;

use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory as QuoteCollectionFactory;
use Magento\Quote\Model\Quote;

class MarkProposalUsedOnOrderObserver implements ObserverInterface
{
    public function __construct(
        private readonly QuoteCollectionFactory $quoteCollectionFactory,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly CheckoutSession $checkoutSession
    ) {
    }

    public function execute(Observer $observer): void
    {
        /** @var Quote|null $checkoutQuote */
        $checkoutOrder = $observer->getEvent()->getOrder();
        $checkoutQuoteId = $checkoutOrder->getQuoteId();
        if(!$checkoutQuoteId){
            return;
        }
        $checkoutQuote = $this->quoteCollectionFactory->create()
                ->addFieldToFilter('entity_id', $checkoutQuoteId)
                ->setPageSize(1)
                ->getFirstItem();
        if (!$checkoutQuote || !(int)$checkoutQuote->getId()) {
            return;
        }

        $previousQuoteId = (int)($checkoutQuote->getData('in_active_by_quote') ?? 0);

        if(!empty($checkoutQuote->getData('proposal_checkout_token'))){
            $proposalQuote = $this->quoteCollectionFactory->create()
                ->addFieldToFilter('proposal_link_token', $checkoutQuote->getData('proposal_checkout_token'))
                ->addFieldToFilter('is_quotation', 1)
                ->setPageSize(1)
                ->getFirstItem();

            $proposalQuote->setData('proposal_link_used', 1);
            $proposalQuote->setData('is_ordered', $checkoutOrder->getId());
            $this->cartRepository->save($proposalQuote);
        }
        
        if ($previousQuoteId) {
            $proposalQuote = $this->quoteCollectionFactory->create()
                ->addFieldToFilter('entity_id', $previousQuoteId)
                ->getFirstItem();
            $this->checkoutSession->replaceQuote($proposalQuote);
        }
    }
}

