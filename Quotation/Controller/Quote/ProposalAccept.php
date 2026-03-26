<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use DateTimeImmutable;
use Invigorate\Quotation\Model\QuotationQuoteProvider;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory as QuoteCollectionFactory;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Session\SessionManagerInterface;

class ProposalAccept extends \Magento\Framework\App\Action\Action implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly QuotationQuoteProvider $quotationQuoteProvider,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly QuoteCollectionFactory $quoteCollectionFactory,
        private readonly SessionManagerInterface $successSession
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        $quote = $this->quotationQuoteProvider->getExisting();
        if (!$quote) {
            $this->messageManager->addErrorMessage(__('No active quotation found.'));
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        $proposalToken = (string)($quote->getData('proposal_checkout_token') ?? '');
        if ($proposalToken === '') {
            $this->messageManager->addErrorMessage(__('Invalid quotation checkout.'));
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
        }

        /** @var Quote|null $proposalQuote */
        $proposalQuote = $this->quoteCollectionFactory->create()
            ->addFieldToFilter('proposal_link_token', $proposalToken)
            ->addFieldToFilter('is_quotation', 1)
            ->setPageSize(1)
            ->getFirstItem();

        if (!$proposalQuote || !(int)$proposalQuote->getId()) {
            $this->messageManager->addErrorMessage(__('Quotation proposal not found.'));
            return $this->resultRedirectFactory->create()->setPath('quotation/quote/index');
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

        // Mark original proposal link as used (so it cannot be reused).
        $proposalQuote->setData('proposal_link_used', 1);
        $this->cartRepository->save($proposalQuote);

        // Mark this cloned checkout quote as submitted so it disappears from frontend.
        $quote->setData('is_submited', 1);
        $quote->setData('proposal_checkout_token', null);
        $this->cartRepository->save($quote);

        // One-time redirect success page.
        $token = bin2hex(random_bytes(16));
        $this->successSession->setInvigorateQuotationSuccessToken($token);
        $this->successSession->setInvigorateQuotationSuccessQuoteId((int)$quote->getId());
        $this->successSession->setInvigorateQuotationSuccessCustomerEmail((string)$quote->getCustomerEmail());

        $this->messageManager->addSuccessMessage(__('Quotation accepted successfully.'));

        return $this->resultRedirectFactory->create()->setPath(
            'quotation/quote/success',
            ['token' => $token]
        );
    }
}

