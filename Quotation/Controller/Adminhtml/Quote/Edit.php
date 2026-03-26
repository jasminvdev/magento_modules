<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Adminhtml\Quote;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Invigorate\Quotation\Block\Adminhtml\Quote\Edit as EditBlock;

class Edit extends Action
{
    public const ADMIN_RESOURCE = 'Invigorate_Quotation::quote_manage';

    public function __construct(
        Context $context,
        private readonly CartRepositoryInterface $cartRepository
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $quoteId = (int)$this->getRequest()->getParam('quote_id');
        if ($quoteId <= 0) {
            return $this->resultRedirectFactory->create()
                ->setPath('adminhtml/dashboard/index');
        }

        try {
            $quote = $this->cartRepository->get($quoteId);
            // Ensure subtotal/grand total are up-to-date before rendering.
            $quote->setTotalsCollectedFlag(false);
            $quote->collectTotals();
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('Quotation not found.'));
            return $this->resultRedirectFactory->create()->setPath('adminhtml/dashboard/index');
        }

        if ((int)$quote->getData('is_quotation') !== 1) {
            $this->messageManager->addErrorMessage(__('Invalid quotation.'));
            return $this->resultRedirectFactory->create()->setPath('adminhtml/dashboard/index');
        }

        $this->_view->loadLayout();

        $block = $this->_view->getLayout()->createBlock(EditBlock::class);
        $block->setQuote($quote);
        $this->_addContent($block);

        $this->_view->getPage()->getConfig()->getTitle()->prepend(__('Quotation #%1', $quoteId));
        // Important: do not return the result of renderLayout() here.
        // Magento's admin controllers typically render and return nothing (so the framework
        // returns the final ResponseInterface). Returning the View object can break plugins
        // that expect ResponseInterface.
        $this->_view->renderLayout();
    }
}

