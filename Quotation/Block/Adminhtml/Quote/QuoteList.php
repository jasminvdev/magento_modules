<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Block\Adminhtml\Quote;

use Magento\Backend\Block\Template;

class QuoteList extends Template
{
    protected $_template = 'Invigorate_Quotation::quote/list.phtml';

    /**
     * @var \Magento\Framework\Data\Collection\AbstractDb|null
     */
    private $quotes;

    public function setQuotes($quotes): self
    {
        $this->quotes = $quotes;
        return $this;
    }

    public function getQuotes()
    {
        return $this->quotes;
    }
}

