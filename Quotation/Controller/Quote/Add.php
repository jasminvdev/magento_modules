<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Quote;

use Invigorate\Quotation\Helper\Config as QuotationConfig;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\DataObject;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote\QuantityCollector;
use Psr\Log\LoggerInterface;
use Invigorate\Quotation\Model\QuotationQuoteProvider;

class Add extends Action implements HttpPostActionInterface
{
    private FormKeyValidator $formKeyValidator;
    private ProductRepositoryInterface $productRepository;
    private QuotationQuoteProvider $quotationQuoteProvider;
    private CartRepositoryInterface $cartRepository;
    private QuantityCollector $quantityCollector;
    private QuotationConfig $quotationConfig;
    private CustomerSession $customerSession;
    private LoggerInterface $logger;

    public function __construct(
        Context $context,
        FormKeyValidator $formKeyValidator,
        ProductRepositoryInterface $productRepository,
        QuotationQuoteProvider $quotationQuoteProvider,
        CartRepositoryInterface $cartRepository,
        QuantityCollector $quantityCollector,
        QuotationConfig $quotationConfig,
        CustomerSession $customerSession,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->formKeyValidator = $formKeyValidator;
        $this->productRepository = $productRepository;
        $this->quotationQuoteProvider = $quotationQuoteProvider;
        $this->cartRepository = $cartRepository;
        $this->quantityCollector = $quantityCollector;
        $this->quotationConfig = $quotationConfig;
        $this->customerSession = $customerSession;
        $this->logger = $logger;
    }

    public function execute()
    {
        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $resultRedirect->setRefererOrBaseUrl();

        if (!$this->formKeyValidator->validate($this->getRequest())) {
            return $resultRedirect;
        }

        if (!$this->quotationConfig->isEnabled()) {
            $this->messageManager->addErrorMessage(__('Quotation is currently disabled.'));
            return $resultRedirect;
        }
        if (!$this->quotationConfig->isGuestAllowed() && !$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('Please sign in to add products to quotation.'));
            return $resultRedirect;
        }
        if (!$this->quotationConfig->isAddToQuoteAvailableForCurrentCustomer()) {
            $this->messageManager->addErrorMessage(__('Quotation is not available for your customer group.'));
            return $resultRedirect;
        }

        $productId = (int)$this->getRequest()->getParam('product');
        if (!$productId) {
            return $resultRedirect;
        }

        try {
            $product = $this->productRepository->getById($productId);

            $quote = $this->quotationQuoteProvider->getOrCreate();
            $quote->setIsQuotation(1);

            $requestParams = $this->getRequest()->getParams();
            unset($requestParams['form_key'], $requestParams['uenc']);
            $requestParams['qty'] = $requestParams['qty'] ?? 1;

            $addRequest = new DataObject($requestParams);
            $result = $quote->addProduct($product, $addRequest);
            if (is_string($result)) {
                throw new LocalizedException(__($result));
            }

            // Force qty/totals recalculation so items_count/items_qty/subtotal are persisted correctly.
            $quote->setTotalsCollectedFlag(false);
            $quote->setTriggerRecollect(1);
            $this->quantityCollector->collectItemsQtys($quote);
            $quote->collectTotals();
            $this->cartRepository->save($quote);
            $this->quotationQuoteProvider->setCurrentQuoteId((int)$quote->getId());

            $this->messageManager->addSuccessMessage(__('Item added to quotation.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->error(
                'Quotation add failed',
                ['exception' => $e]
            );
            $this->messageManager->addErrorMessage(
                __('We can\'t add this item to quotation right now.')
            );
        }

        return $resultRedirect;
    }
}

