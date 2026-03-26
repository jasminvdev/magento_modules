<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Helper;

use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_ENABLED = 'invigorate_quotation/general/enabled';
    public const XML_PATH_BUTTON_LABEL = 'invigorate_quotation/general/button_label';
    public const XML_PATH_MINIQUOTE_ENABLED = 'invigorate_quotation/general/miniquote_enabled';
    public const XML_PATH_ALLOW_GUEST = 'invigorate_quotation/general/allow_guest';
    public const XML_PATH_ALLOW_PRICE_CHANGE = 'invigorate_quotation/general/allow_price_change';
    public const XML_PATH_PRODUCT_APPLY_MODE = 'invigorate_quotation/general/product_apply_mode';
    public const XML_PATH_CUSTOMER_GROUPS = 'invigorate_quotation/general/customer_groups';

    public const PRODUCT_APPLY_MODE_ALL = 'all_products';
    public const PRODUCT_APPLY_MODE_NONE = 'no_products';
    public const PRODUCT_APPLY_MODE_CUSTOMER_GROUP = 'customer_group';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly CustomerSession $customerSession
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE);
    }

    public function getButtonLabel(): string
    {
        $label = (string)$this->scopeConfig->getValue(self::XML_PATH_BUTTON_LABEL, ScopeInterface::SCOPE_STORE);
        return $label !== '' ? $label : 'Add to Quote';
    }

    public function isMiniquoteEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_MINIQUOTE_ENABLED, ScopeInterface::SCOPE_STORE);
    }

    public function isGuestAllowed(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ALLOW_GUEST, ScopeInterface::SCOPE_STORE);
    }

    public function canChangePrice(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ALLOW_PRICE_CHANGE, ScopeInterface::SCOPE_STORE);
    }

    public function getProductApplyMode(): string
    {
        $mode = (string)$this->scopeConfig->getValue(self::XML_PATH_PRODUCT_APPLY_MODE, ScopeInterface::SCOPE_STORE);
        return $mode !== '' ? $mode : self::PRODUCT_APPLY_MODE_ALL;
    }

    public function getAllowedCustomerGroupIds(): array
    {
        $value = (string)$this->scopeConfig->getValue(self::XML_PATH_CUSTOMER_GROUPS, ScopeInterface::SCOPE_STORE);
        if ($value === '') {
            return [];
        }
        return array_map('intval', array_filter(explode(',', $value), 'strlen'));
    }

    public function isAddToQuoteAvailableForCurrentCustomer(): bool
    {
        $mode = $this->getProductApplyMode();
        if ($mode === self::PRODUCT_APPLY_MODE_NONE) {
            return false;
        }
        if ($mode === self::PRODUCT_APPLY_MODE_ALL) {
            return true;
        }

        $groupId = $this->customerSession->isLoggedIn()
            ? (int)$this->customerSession->getCustomerGroupId()
            : GroupInterface::NOT_LOGGED_IN_ID;

        return in_array($groupId, $this->getAllowedCustomerGroupIds(), true);
    }
}

