<?php
declare(strict_types=1);

namespace InvigorateSystems\HyvaCustomerPopup\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;

/**
 * Helper class for Hyvä Customer Popup module
 */
class Data extends AbstractHelper
{
    private const XML_PATH_ENABLED = 'hyva_customer_popup/general/enabled';

    /**
     * Check if customer popup is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}


