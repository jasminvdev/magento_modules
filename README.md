## Magento Custom Modules

This directory contains custom Magento 2 modules.

### Module List

| Folder | Magento Module Name |
|---|---|
| `Base/` | `InvigorateSystems_Base` |
| `ChildProductSearchable/` | `InvigorateSystems_ChildProductSearchable` |
| `DropdownOnListing/` | `InvigorateSystems_DropdownOnListing` |
| `HelloGraphQl/` | `Invigorate_HelloGraphQl` |
| `HyvaCustomerPopup/` | `InvigorateSystems_HyvaCustomerPopup` |
| `ProductDisableToRedirect/` | `InvigorateSystems_ProductDisableToRedirect` |
| `Quotation/` | `Invigorate_Quotation` |
| `RabbitTest/` | `InvigorateSystems_RabbitTest` |
| `TestSuccessPage/` | `InvigorateSystems_TestSuccessPage` |

### Module README Links

- [`Base/README.md`](Base/README.md)
- [`ChildProductSearchable/README.md`](ChildProductSearchable/README.md)
- [`DropdownOnListing/README.md`](DropdownOnListing/README.md)
- [`HelloGraphQl/README.md`](HelloGraphQl/README.md)
- [`HyvaCustomerPopup/README.md`](HyvaCustomerPopup/README.md)
- [`ProductDisableToRedirect/README.md`](ProductDisableToRedirect/README.md)
- [`Quotation/README.md`](Quotation/README.md)
- [`RabbitTest/README.md`](RabbitTest/README.md)
- [`TestSuccessPage/README.md`](TestSuccessPage/README.md)

### Module Details

- `InvigorateSystems_Base` (`Base/`)
  - Base admin configuration module with admin menu/system config, backend menu plugin, and admin UI styling/assets.

- `InvigorateSystems_ChildProductSearchable` (`ChildProductSearchable/`)
  - Maintains child/simple SKU searchability data using setup patch, product-save observer, and scheduled cron updates.

- `InvigorateSystems_DropdownOnListing` (`DropdownOnListing/`)
  - Customizes configurable product option rendering on listing pages using frontend templates, JS mixins, and configurable-product rewrites/plugins.

- `Invigorate_HelloGraphQl` (`HelloGraphQl/`)
  - Example GraphQL module with `schema.graphqls` and a resolver (`HelloWorld`) for custom GraphQL output/testing.

- `InvigorateSystems_HyvaCustomerPopup` (`HyvaCustomerPopup/`)
  - Adds Hyva-compatible customer sign-in/register popup flows with frontend routes, layout plugins, templates, and admin config options.

- `InvigorateSystems_ProductDisableToRedirect` (`ProductDisableToRedirect/`)
  - Uses event observers to redirect users when products are disabled/unavailable, improving storefront navigation behavior.

- `Invigorate_Quotation` (`Quotation/`)
  - Full quotation workflow module: add/update quote actions, proposal submission/acceptance, admin quote management UI, email templates, cron expiry handling, and quote-related setup patches.

- `InvigorateSystems_RabbitTest` (`RabbitTest/`)
  - RabbitMQ integration test module with queue topology/publisher/consumer configs, queue processing models, and frontend test controller endpoint.

- `InvigorateSystems_TestSuccessPage` (`TestSuccessPage/`)
  - Lightweight test module exposing a frontend route/controller for success-page or custom route testing.

### Notes

- Each module contains `registration.php` and `etc/module.xml`.
- Module names are taken from each `etc/module.xml`.

### Enable / Upgrade

After placing or linking these modules into your Magento instance, run:

```bash
php bin/magento setup:upgrade
php bin/magento cache:flush
```


