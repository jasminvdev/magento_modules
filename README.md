## Magento Custom Modules

This directory contains custom Magento 2 modules used in this project. Each module is placed in its own folder under `globleModules`.

- **Base**
  - **Path**: `Base/`
  - **Description**: Base adminhtml customizations (DI config, menu, system configuration, admin layout, CSS, and images). Likely used as a shared core/customization layer.

- **ChildProductSearchable**
  - **Path**: `ChildProductSearchable/`
  - **Description**: Adds and maintains a “simple SKUs” or similar attribute on products via cron and observers, making child products searchable or easier to manage.

- **DropdownOnListing**
  - **Path**: `DropdownOnListing/`
  - **Description**: Frontend/configurable-product customizations (JS mixins, templates, and admin config) to render dropdowns or enhanced selectors on product listings.

- **HyvaCustomerPopup**
  - **Path**: `HyvaCustomerPopup/`
  - **Description**: Adds customer login / registration popups for Hyvä-based frontend, including system configuration, routes, helpers, plugins, and popup templates.

- **ProductDisableToRedirect**
  - **Path**: `ProductDisableToRedirect/`
  - **Description**: Observes product-related events and redirects (e.g., from disabled or non-visible products) to search or another safe page.

- **TestSuccessPage**
  - **Path**: `TestSuccessPage/`
  - **Description**: Simple test module providing a frontend route and controller to verify custom success or test pages.

### Enabling Modules

To ensure these modules are recognized by Magento 2, each should also be registered in `app/code` or via composer and have a valid `registration.php` and `etc/module.xml` (already present in this directory).

After placing or symlinking them into your Magento instance, run:

```bash
php bin/magento setup:upgrade
php bin/magento cache:flush
```


