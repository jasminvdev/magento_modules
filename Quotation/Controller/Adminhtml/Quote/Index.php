<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Controller\Adminhtml\Quote;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;

class Index extends Action
{
    public const ADMIN_RESOURCE = 'Invigorate_Quotation::quote_manage';

    public function __construct(Context $context)
    {
        parent::__construct($context);
    }

    public function execute()
    {
        $this->_view->loadLayout();
        $this->_view->getPage()->getConfig()->getTitle()->prepend(__('Submitted Quotations'));
        $this->_view->renderLayout();
    }
}

