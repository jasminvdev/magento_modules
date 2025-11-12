<?php
namespace InvigorateSystems\Base\Plugin;

use Magento\Backend\Block\Menu as BackendMenu;
use Magento\Backend\Model\Menu;

class BackendBlockMenuPlugin
{
    public function aroundGetMenuModel(BackendMenu $subject, \Closure $proceed)
    {
        /** @var Menu $menuModel */
        $menuModel = $proceed();
        $menuArray = $menuModel->toArray();
        foreach ($menuArray as $key => $value) {
            if (
                strpos($value['module'], 'InvigorateSystems') !== false &&
                (empty($value['sub_menu']) || !is_array($value['sub_menu']))
            ) {
                $menuModel->remove($value['id']);
            }
        }
        return $menuModel;
    }
}
