<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Model\Email;

use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface as InlineTranslation;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Quote\Model\Quote as QuoteModel;

class QuotationProposalEmail
{
    private const TEMPLATE_PROPOSAL_SENT = 'invigoratequotation_proposal_sent_template';
    private const TEMPLATE_REJECTED = 'invigoratequotation_rejected_template';

    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly InlineTranslation $inlineTranslation,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function sendProposalSentEmail(QuoteModel $quote, string $proposalLinkUrl): void
    {
        $recipientEmail = (string)$quote->getCustomerEmail();
        if ($recipientEmail === '') {
            throw new LocalizedException(__('Quotation customer email is empty.'));
        }

        $storeId = (int)$quote->getStoreId();
        if ($storeId <= 0) {
            $storeId = (int)$this->storeManager->getStore()->getId();
        }

        $this->inlineTranslation->suspend();
        try {
            $fromEmail = (string)$this->scopeConfig->getValue(
                'trans_email/ident_sales/email',
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
            $fromName = (string)$this->scopeConfig->getValue(
                'trans_email/ident_sales/name',
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
            $this->transportBuilder
                ->setTemplateIdentifier(self::TEMPLATE_PROPOSAL_SENT)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'quote_id' => (int)$quote->getId(),
                    'customer_email' => $recipientEmail,
                    'proposal_link' => $proposalLinkUrl,
                    'quotation_expire' => (string)($quote->getData('quotation_expire') ?? ''),
                ])
                ->setFrom(['email' => $fromEmail, 'name' => $fromName])
                ->addTo($recipientEmail)
                ->getTransport()
                ->sendMessage();
        } finally {
            $this->inlineTranslation->resume();
        }
    }

    public function sendRejectedEmail(QuoteModel $quote): void
    {
        $recipientEmail = (string)$quote->getCustomerEmail();
        if ($recipientEmail === '') {
            throw new LocalizedException(__('Quotation customer email is empty.'));
        }

        $storeId = (int)$quote->getStoreId();
        if ($storeId <= 0) {
            $storeId = (int)$this->storeManager->getStore()->getId();
        }

        $this->inlineTranslation->suspend();
        try {
            $fromEmail = (string)$this->scopeConfig->getValue(
                'trans_email/ident_sales/email',
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
            $fromName = (string)$this->scopeConfig->getValue(
                'trans_email/ident_sales/name',
                ScopeInterface::SCOPE_STORE,
                $storeId
            );

            $this->transportBuilder
                ->setTemplateIdentifier(self::TEMPLATE_REJECTED)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'quote_id' => (int)$quote->getId(),
                    'customer_email' => $recipientEmail,
                ])
                ->setFrom(['email' => $fromEmail, 'name' => $fromName])
                ->addTo($recipientEmail)
                ->getTransport()
                ->sendMessage();
        } finally {
            $this->inlineTranslation->resume();
        }
    }
}

