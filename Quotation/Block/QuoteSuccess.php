<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Block;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\View\Element\Template;

class QuoteSuccess extends Template
{
    public function __construct(
        Context $context,
        private readonly UrlInterface $urlBuilder,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getContinueUrl(): string
    {
        // Similar to Magento's success page: let the customer go back to shopping.
        return $this->urlBuilder->getUrl('');
    }
}

