<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Adminhtml\Quote;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote\Item\Updater as QuoteItemUpdater;
use Invigorate\Quotation\Model\Email\QuotationProposalEmail;

class Save extends Action
{
    public const ADMIN_RESOURCE = 'Invigorate_Quotation::quote_manage';

    public function __construct(
        Context $context,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly QuoteItemUpdater $quoteItemUpdater,
        private readonly QuotationProposalEmail $quotationProposalEmail
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();

        $quoteId = (int)$this->getRequest()->getParam('quote_id');
        if ($quoteId <= 0) {
            return $resultRedirect->setPath('adminhtml/dashboard/index');
        }

        try {
            $quote = $this->cartRepository->get($quoteId);
            if ((int)$quote->getData('is_quotation') !== 1) {
                throw new LocalizedException(__('Invalid quotation.'));
            }

            // Update quotation-level fields (email/expiry/status)
            $customerEmail = (string)$this->getRequest()->getParam('customer_email', '');
            $quotationExpire = (string)$this->getRequest()->getParam('quotation_expire', '');
            $prevStatus = (int)$quote->getData('is_submited');
            $desiredStatus = (int)$this->getRequest()->getParam('is_submited', $prevStatus);

            // Enforce status rules:
            // - Once rejected (-1), it stays rejected.
            // - Once proposal sent (2), it can't go back to "Submitted" (1).
            if ($prevStatus === -1) {
                $status = -1;
            } elseif ($prevStatus === 2 && $desiredStatus === 1) {
                $status = 2;
            } else {
                $status = $desiredStatus;
            }

            $proposalToken = (string)($quote->getData('proposal_link_token') ?? '');
            $proposalEmailSent = (int)($quote->getData('proposal_email_sent') ?? 0);
            $rejectionEmailSent = (int)($quote->getData('rejection_email_sent') ?? 0);

            if ($customerEmail !== '') {
                $quote->setCustomerEmail(trim($customerEmail));
            }

            // expiry date handling
            if ($status === 2) {
                if ($quotationExpire === '') {
                    // Auto-set default expiration when proposal is sent
                    $expire = new \DateTimeImmutable('now');
                    $expire = $expire->modify('+7 days');
                    $quote->setData('quotation_expire', $expire->format('Y-m-d H:i:s'));
                } else {
                    try {
                        $expire = new \DateTimeImmutable($quotationExpire);
                        $quote->setData('quotation_expire', $expire->format('Y-m-d H:i:s'));
                    } catch (\Throwable $e) {
                        // keep existing value if parsing fails
                    }
                }
            } else {
                // For status 1, allow manual date if provided
                if ($quotationExpire !== '') {
                    try {
                        $expire = new \DateTimeImmutable($quotationExpire);
                        $quote->setData('quotation_expire', $expire->format('Y-m-d H:i:s'));
                    } catch (\Throwable $e) {
                        // ignore parsing errors
                    }
                }
            }

            $quote->setData('is_submited', $status);

            // Send proposal sent email (once) when admin moves status to 2.
            if ($status === 2 && $proposalEmailSent !== 1) {
            // if ($status === 2) {
                if ($proposalToken === '') {
                    $proposalToken = bin2hex(random_bytes(16));
                }

                // Force storefront URL (not admin URL) for customer email.
                // cm($quote->getStore());
                $store = $quote->getStore();

                $proposalLinkUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_WEB)
                    . 'quotation/quote/proposal?token=' . $proposalToken;
                // $proposalLinkUrl = $quote->getStore()->getUrl(
                //     'quotation/quote/proposal',
                //     ['_query' => ['token' => $proposalToken], '_nosid' => true]
                // );
                // pr($proposalLinkUrl);

                $quote->setData('proposal_link_token', $proposalToken);
                $quote->setData('proposal_link_used', 0);

                try {
                    $this->quotationProposalEmail->sendProposalSentEmail($quote, $proposalLinkUrl);
                    $quote->setData('proposal_email_sent', 1);
                } catch (\Throwable $e) {
                    $this->messageManager->addErrorMessage(
                        __('Proposal email could not be sent: %1', $e->getMessage())
                    );
                }
            }

            // Send rejection email (once) when admin moves status to -1 and disable the proposal link.
            if ($status === -1 && $rejectionEmailSent !== 1) {
                $quote->setData('proposal_link_used', 1);
                try {
                    $this->quotationProposalEmail->sendRejectedEmail($quote);
                    $quote->setData('rejection_email_sent', 1);
                } catch (\Throwable $e) {
                    $this->messageManager->addErrorMessage(
                        __('Rejection email could not be sent: %1', $e->getMessage())
                    );
                }
            }

            if ($status !== 2) {
                // When status is "Proposal Sent" (2), prices must be locked.
                $prices = (array)$this->getRequest()->getParam('prices', []);

                foreach ($quote->getAllVisibleItems() as $item) {
                    $itemId = (int)$item->getId();
                    if (!array_key_exists($itemId, $prices)) {
                        continue;
                    }

                    $newPrice = (float)$prices[$itemId];
                    if ($newPrice <= 0) {
                        continue;
                    }

                    // Use Magento updater to persist custom_price correctly.
                    $this->quoteItemUpdater->update($item, [
                        'qty' => (float)$item->getQty() > 0 ? (float)$item->getQty() : 1,
                        'custom_price' => $newPrice,
                    ]);
                }
                $this->messageManager->addSuccessMessage(__('Quotation prices saved.'));
            } else {
                $this->messageManager->addNoticeMessage(
                    __('Quotation is Proposal Sent. Item prices are locked and cannot be changed.')
                );
            }

            $quote->setTotalsCollectedFlag(false);
            $quote->setTriggerRecollect(1);
            $quote->collectTotals();
            $this->cartRepository->save($quote);
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('Quotation not found.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Unable to save quotation.'));
        }

        return $resultRedirect->setPath('invigoratequotation/quote/edit', ['quote_id' => $quoteId]);
    }
}

