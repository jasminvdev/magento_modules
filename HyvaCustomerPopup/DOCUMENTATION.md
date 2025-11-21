# Hyvä Customer Popup - Technical Documentation

This document provides detailed technical information for developers working with or extending the Hyvä Customer Popup module.

## Table of Contents

- [Architecture](#architecture)
- [Code Structure](#code-structure)
- [API Reference](#api-reference)
- [Extension Points](#extension-points)
- [Customization Guide](#customization-guide)
- [Development Guide](#development-guide)

## Architecture

### Overview

The module follows Magento 2's standard architecture patterns:
- **MVC Pattern**: Controllers handle requests, Views render templates
- **Dependency Injection**: All dependencies injected via constructor
- **Plugin System**: Uses plugins for layout manipulation
- **Event System**: Dispatches standard Magento events

### Request Flow

#### Login Flow
1. User clicks "Sign In" link
2. JavaScript dispatches `hyva-modal-show` event
3. Modal opens with login form
4. User submits form via AJAX
5. Request goes to default Magento login controller
6. Response handled in JavaScript
7. Success: Redirect or reload page
8. Error: Display error message

#### Registration Flow
1. User clicks "Create Account" link
2. JavaScript dispatches `hyva-modal-show` event
3. Modal opens with registration form
4. User fills form (with real-time validation)
5. Form submitted via AJAX to `invicustomer/ajax/register`
6. `Register` controller processes request
7. Customer account created via `AccountManagementInterface`
8. Response returned as JSON
9. Success: Show success message, redirect after delay
10. Error: Display error message

## Code Structure

### Controllers

#### `Controller/Ajax/Register.php`

**Purpose**: Handles AJAX registration requests

**Key Methods**:
- `execute()`: Main entry point for registration
- `extractAddress()`: Extracts address data from request
- `resolveRedirectUrl()`: Determines redirect URL after registration
- `errorResponse()`: Creates standardized error response

**Interfaces Implemented**:
- `HttpPostActionInterface`: Only accepts POST requests
- `CsrfAwareActionInterface`: Bypasses CSRF for AJAX (with validation)

**Dependencies**:
- `AccountManagementInterface`: Creates customer accounts
- `CustomerExtractor`: Extracts customer data from request
- `Session`: Manages customer session
- `JsonFactory`: Creates JSON responses

### Helpers

#### `Helper/Data.php`

**Purpose**: Provides configuration helper methods

**Methods**:
- `isEnabled(?int $storeId = null): bool`: Checks if module is enabled

### Plugins

#### `Plugin/View/Layout/Plugin.php`

**Purpose**: Conditionally applies popup templates based on configuration

**Method**:
- `aroundGenerateElements()`: Removes popup blocks if module is disabled

### Templates

#### Login Templates

**`templates/header/link/popup-sign-in.phtml`**
- Header link that triggers login modal
- Dispatches `hyva-modal-show` event

**`templates/popup/popup-sign-in.phtml`**
- Login form modal content
- Uses default Magento login controller
- Handles AJAX submission and responses

#### Registration Templates

**`templates/header/link/popup-register.phtml`**
- Header link that triggers registration modal
- Dispatches `hyva-modal-show` event

**`templates/popup/popup-register.phtml`**
- Registration form modal content
- Dynamic field rendering based on admin config
- Address fields support
- Form validation integration
- AJAX submission to custom controller

## API Reference

### Helper Methods

#### `InvigorateSystems\HyvaCustomerPopup\Helper\Data`

```php
/**
 * Check if customer popup is enabled
 *
 * @param int|null $storeId Store ID (null for current store)
 * @return bool
 */
public function isEnabled(?int $storeId = null): bool
```

**Usage**:
```php
$helper = $this->helper(\InvigorateSystems\HyvaCustomerPopup\Helper\Data::class);
if ($helper->isEnabled()) {
    // Module is enabled
}
```

### Controller Methods

#### `Controller/Ajax/Register::execute()`

**Returns**: `\Magento\Framework\Controller\Result\Json`

**Response Format**:
```json
{
    "success": true|false,
    "message": "Response message",
    "redirectUrl": "Optional redirect URL"
}
```

**Error Response**:
```json
{
    "success": false,
    "message": "Error message"
}
```

## Extension Points

### Events

#### `customer_register_success`

Dispatched after successful customer registration.

**Event Data**:
- `account_controller`: The controller instance
- `customer`: `\Magento\Customer\Api\Data\CustomerInterface`

**Observer Example**:
```xml
<!-- etc/events.xml -->
<event name="customer_register_success">
    <observer name="custom_registration_handler" instance="Vendor\Module\Observer\RegistrationHandler"/>
</event>
```

```php
// Observer/RegistrationHandler.php
public function execute(\Magento\Framework\Event\Observer $observer)
{
    $customer = $observer->getData('customer');
    // Your custom logic
}
```

### Plugins

#### Plugin on `LayoutInterface::generateElements()`

You can create plugins to modify layout behavior:

```php
// Plugin/View/Layout/CustomPlugin.php
public function aroundGenerateElements(
    \Magento\Framework\View\LayoutInterface $subject,
    callable $proceed
) {
    $result = $proceed();
    // Your custom logic
    return $result;
}
```

### Preferences

You can override the `Register` controller:

```xml
<!-- etc/di.xml -->
<preference for="InvigorateSystems\HyvaCustomerPopup\Controller\Ajax\Register"
            type="Vendor\Module\Controller\Ajax\Register"/>
```

## Customization Guide

### Overriding Templates

#### Method 1: Theme Override

Create in your theme:
```
app/design/frontend/[Vendor]/[Theme]/InvigorateSystems_HyvaCustomerPopup/
templates/popup/popup-register.phtml
```

#### Method 2: Layout XML Override

```xml
<!-- layout/default.xml -->
<referenceBlock name="invi.customer.register.popup">
    <action method="setTemplate">
        <argument name="template" xsi:type="string">Vendor_Module::custom-register.phtml</argument>
    </action>
</referenceBlock>
```

### Adding Custom Fields

#### Step 1: Add Field to Template

Edit `popup-register.phtml` and add your field:

```html
<div class="field custom-field">
    <label for="custom_field" class="label">
        <span>Custom Field</span>
    </label>
    <div class="control">
        <input type="text" 
               name="custom_field" 
               id="custom_field"
               class="form-input">
    </div>
</div>
```

#### Step 2: Handle in Controller

The `CustomerExtractor` will automatically extract the field if it's a valid customer attribute. For custom fields, you may need to:

1. Create a customer attribute
2. Or handle manually in controller:

```php
// In Register.php execute() method
$customField = $this->getRequest()->getParam('custom_field');
// Process custom field
```

### Styling Customization

#### CSS Override

Add to your theme's CSS:

```css
/* Customize modal */
.hyva-modal [x-ref="invi-register-popup"] {
    /* Your styles */
}

/* Customize form fields */
#popup-accountcreate .field {
    /* Your styles */
}
```

#### Tailwind Classes

Modify Tailwind classes directly in templates:

```html
<div class="custom-class bg-blue-500 text-white">
    <!-- Content -->
</div>
```

### JavaScript Customization

#### Extending Alpine.js Data

The registration form uses Alpine.js. You can extend the data object:

```javascript
// In your custom JavaScript file
document.addEventListener('alpine:init', () => {
    Alpine.data('customRegisterForm', (registerUrl, element) => {
        const baseData = initPopupRegisterForm(registerUrl);
        
        return {
            ...baseData,
            customMethod() {
                // Your custom logic
            }
        };
    });
});
```

## Development Guide

### Setting Up Development Environment

1. **Enable Developer Mode**:
   ```bash
   bin/magento deploy:mode:set developer
   ```

2. **Disable Cache** (optional):
   ```bash
   bin/magento cache:disable
   ```

3. **Enable Error Display**:
   Edit `pub/index.php`:
   ```php
   error_reporting(E_ALL);
   ini_set('display_errors', 1);
   ```

### Testing

#### Manual Testing Checklist

**Login Popup**:
- [ ] Popup opens when clicking "Sign In"
- [ ] Form validation works
- [ ] Successful login redirects correctly
- [ ] Error messages display properly
- [ ] Close button works

**Registration Popup**:
- [ ] Popup opens when clicking "Create Account"
- [ ] All required fields are present
- [ ] Optional fields appear based on admin config
- [ ] Password strength meter works
- [ ] Form validation works
- [ ] Successful registration shows success message
- [ ] Email confirmation flow works (if enabled)
- [ ] Address fields appear if enabled
- [ ] Region/country selection works

#### Automated Testing

Create unit tests:

```php
// Test/Unit/Controller/Ajax/RegisterTest.php
namespace InvigorateSystems\HyvaCustomerPopup\Test\Unit\Controller\Ajax;

use PHPUnit\Framework\TestCase;
use InvigorateSystems\HyvaCustomerPopup\Controller\Ajax\Register;

class RegisterTest extends TestCase
{
    // Test methods
}
```

### Debugging

#### Enable Logging

The controller includes logging. Check logs:

```bash
tail -f var/log/system.log
tail -f var/log/exception.log
```

#### Debug JavaScript

Add console logs:

```javascript
console.log('Debug info:', data);
```

#### Network Debugging

Use browser DevTools:
1. Open Network tab
2. Filter by XHR
3. Check request/response details
4. Verify headers and payload

### Code Standards

The module follows:
- **PSR-12** coding standards
- **Magento 2** coding standards
- **PHPDoc** comments for all methods
- **Type declarations** for all parameters and return types

### Version Control

#### Git Workflow

```bash
# Create feature branch
git checkout -b feature/custom-feature

# Make changes
# ...

# Commit
git commit -m "Add custom feature"

# Push
git push origin feature/custom-feature
```

## Security Considerations

### CSRF Protection

- All forms include CSRF tokens
- Controller implements `CsrfAwareActionInterface`
- Form key validation on server side

### Input Validation

- All inputs validated via Magento's validation system
- Customer data extracted via `CustomerExtractor`
- Address data validated via form factory

### XSS Prevention

- All output escaped via `$escaper`
- JavaScript values escaped via `escapeJs()`
- HTML attributes escaped via `escapeHtmlAttr()`

## Performance Considerations

### Caching

- Module respects Magento cache
- Layout XML cached
- Configuration cached
- Clear cache after changes

### JavaScript

- Alpine.js loaded asynchronously
- Modal JavaScript loaded on demand
- Form validation loaded once

### AJAX Requests

- Lightweight JSON responses
- No unnecessary data transfer
- Proper error handling prevents retries

## Migration Guide

### Upgrading

1. Backup current installation
2. Replace module files
3. Run setup upgrade:
   ```bash
   bin/magento setup:upgrade
   ```
4. Clear cache:
   ```bash
   bin/magento cache:flush
   ```

### Data Migration

No database changes required. Module uses standard Magento customer tables.

## FAQ

**Q: Can I use this with non-Hyvä themes?**  
A: No, this module is specifically designed for Hyvä themes and uses Hyvä-specific components.

**Q: Can I customize the popup design?**  
A: Yes, you can override templates and add custom CSS.

**Q: Does it work with third-party customer attributes?**  
A: Yes, if the attributes are configured in Magento admin, they will appear in the form.

**Q: Can I add custom validation rules?**  
A: Yes, you can extend the form validation JavaScript or add server-side validation in the controller.

**Q: Is it compatible with two-factor authentication?**  
A: The module uses standard Magento authentication flow, so it should work with 2FA if properly configured.

---

For additional support or questions, please refer to the main README.md file.

