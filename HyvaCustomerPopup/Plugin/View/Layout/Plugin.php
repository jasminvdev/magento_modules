<?php
declare(strict_types=1);

namespace InvigorateSystems\HyvaCustomerPopup\Plugin\View\Layout;

use InvigorateSystems\HyvaCustomerPopup\Helper\Data;
use Magento\Framework\View\LayoutInterface;

/**
 * Plugin to conditionally apply popup templates based on configuration
 */
class Plugin
{
    /**
     * @var Data
     */
    private $helper;

    /**
     * @param Data $helper
     */
    public function __construct(Data $helper)
    {
        $this->helper = $helper;
    }

    /**
     * Conditionally apply popup templates after layout is generated
     *
     * @param LayoutInterface $subject
     * @param callable $proceed
     * @return void
     */
    public function aroundGenerateElements(
        LayoutInterface $subject,
        callable $proceed
    ): void {
        $proceed(); 
        if (!$this->helper->isEnabled()) {
            if ($login = $subject->getBlock('customer.header.sign.in.link')) {
                $login->setData('popup_enabled', $this->helper->isEnabled());
            }

            if ($register = $subject->getBlock('customer.header.register.link')) {
                $register->setData('popup_enabled', $this->helper->isEnabled());
            }
            $subject->unsetElement('invi.customer.login.popup');
            $subject->unsetElement('invi.customer.register.popup');
            return;
        }
    }
}


