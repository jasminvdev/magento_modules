<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Cron;

use DateTimeImmutable;
use Invigorate\Quotation\Model\Email\QuotationProposalEmail;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory as QuoteCollectionFactory;

class ProposalExpiry
{
    public function __construct(
        private readonly QuoteCollectionFactory $quoteCollectionFactory,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly QuotationProposalEmail $quotationProposalEmail
    ) {
    }

    public function execute(): void
    {
        $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

        $collection = $this->quoteCollectionFactory->create()
            ->addFieldToFilter('is_quotation', 1)
            ->addFieldToFilter('is_submited', 2)
            ->addFieldToFilter('proposal_link_used', 0)
            ->addFieldToFilter('quotation_expire', ['lteq' => $now]);

        foreach ($collection->getItems() as $quote) {
            $quote->setData('is_submited', -1);
            $quote->setData('proposal_link_used', 1);

            $rejectionEmailSent = (int)($quote->getData('rejection_email_sent') ?? 0);
            if ($rejectionEmailSent !== 1) {
                try {
                    $this->quotationProposalEmail->sendRejectedEmail($quote);
                    $quote->setData('rejection_email_sent', 1);
                } catch (\Throwable $e) {
                    // Avoid breaking cron if email fails; it can be retried later if flag is still 0.
                }
            }

            $this->cartRepository->save($quote);
        }
    }
}

