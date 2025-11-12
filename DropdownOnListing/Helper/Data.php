<?php
namespace InvigorateSystems\DropdownOnListing\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;

class Data extends AbstractHelper
{
    public const XML_PATH_ENABLE = 'dropdownoptiononlisting/general/enable';
    public const XML_PATH_PRESELECT_ON_PDP = 'dropdownoptiononlisting/general/preselectonproductdetailspage';

    /**
     * Check if dropdown on listing is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled($storeId = null)
    {
        return (int)$this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Check if preselect on product detail page is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isPreselectOnPdpEnabled($storeId = null)
    {
        return (int)$this->scopeConfig->isSetFlag(
            self::XML_PATH_PRESELECT_ON_PDP,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
