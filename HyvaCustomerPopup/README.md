# Hyvä Customer Popup Module

A Magento 2 module that provides elegant popup-based customer login and registration functionality for Hyvä themes. This module enhances the user experience by allowing customers to sign in or create accounts without leaving the current page.

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [Technical Details](#technical-details)
- [Troubleshooting](#troubleshooting)
- [Support](#support)

## Features

### Customer Login Popup
- **AJAX-based authentication**: Sign in without page reload
- **Modal interface**: Clean, modern popup design using Hyvä's modal system
- **Form validation**: Integrated with Hyvä's form validation system
- **Error handling**: User-friendly error messages
- **Session management**: Proper session handling and redirects

### Customer Registration Popup
- **Complete registration form**: All standard Magento customer fields
- **Dynamic field display**: Respects admin configuration for optional fields
- **Address fields**: Optional address collection during registration
- **Password strength meter**: Visual password strength indicator
- **Form validation**: Real-time validation with helpful error messages
- **AJAX submission**: Seamless account creation without page reload
- **Email confirmation**: Supports Magento's email confirmation flow

### Additional Features
- **Enable/Disable toggle**: Easy on/off switch via admin configuration
- **Hyvä theme integration**: Fully integrated with Hyvä's components and styling
- **Responsive design**: Works perfectly on all device sizes
- **Accessibility**: ARIA labels and keyboard navigation support
- **CSRF protection**: Secure form submissions with CSRF token validation

## Requirements

- **Magento 2.4.x** or higher
- **Hyvä Themes** (any version compatible with Magento 2.4.x)
- **PHP 7.4** or higher (as per Magento requirements)

## Installation

### Step 1: Install the Module

Copy the module files to your Magento installation:

```bash
# The module should be located at:
app/code/InvigorateSystems/HyvaCustomerPopup/
```

### Step 2: Enable the Module

Run the following Magento CLI commands:

```bash
# Enable the module
bin/magento module:enable InvigorateSystems_HyvaCustomerPopup

# Run setup upgrade
bin/magento setup:upgrade

# Compile DI (if in production mode)
bin/magento setup:di:compile

# Deploy static content (if in production mode)
bin/magento setup:static-content:deploy -f

# Clear cache
bin/magento cache:flush
```

### Step 3: Configure the Module

1. Log in to your Magento Admin Panel
2. Navigate to **Stores** → **Configuration**
3. Go to **Invigorate Systems** → **Hyvä Customer Popup**
4. Set **Enable Customer Popup** to "Yes"
5. Click **Save Config**

### Step 4: Verify Installation

1. Visit your storefront
2. Look for the "Sign In" and "Create Account" links in the header
3. Click either link to verify the popup appears

## Configuration

### Admin Configuration Path

**Stores** → **Configuration** → **Invigorate Systems** → **Hyvä Customer Popup**

### Configuration Options

| Field | Description | Default |
|-------|-------------|---------|
| **Enable Customer Popup** | Enable/disable the popup functionality | Yes |

### Store View Scope

The module supports configuration at:
- **Default Config** (all stores)
- **Website** level
- **Store View** level

This allows you to enable/disable the popup for specific stores or websites.

## Usage

### For Store Owners

Once enabled, the module automatically:
1. Replaces the default "Sign In" and "Create Account" links with popup triggers
2. Displays login/registration forms in modal popups
3. Handles all form submissions via AJAX
4. Manages redirects after successful login/registration

### For Customers

#### Signing In
1. Click the "Sign In" link in the header
2. A popup modal will appear
3. Enter your email and password
4. Click "Sign In"
5. You'll be logged in and redirected (if applicable)

#### Creating an Account
1. Click the "Create Account" link in the header
2. A popup modal will appear with the registration form
3. Fill in all required fields
4. Optional fields appear based on your store's configuration
5. Click "Create an Account"
6. You'll be registered and logged in (or receive email confirmation if required)

### Customization

#### Styling
The module uses Hyvä's Tailwind CSS classes and can be customized by:
- Overriding templates in your theme
- Adding custom CSS in your theme's stylesheet
- Modifying Tailwind classes in the templates

#### Template Overrides
To customize the popup templates, create the following structure in your theme:

```
app/design/frontend/[Vendor]/[Theme]/InvigorateSystems_HyvaCustomerPopup/
├── templates/
│   ├── popup/
│   │   ├── popup-sign-in.phtml
│   │   └── popup-register.phtml
│   └── header/
│       └── link/
│           ├── popup-sign-in.phtml
│           └── popup-register.phtml
```

## Technical Details

### Module Structure

```
InvigorateSystems/HyvaCustomerPopup/
├── Controller/
│   └── Ajax/
│       └── Register.php          # AJAX registration controller
├── Helper/
│   └── Data.php                   # Helper for configuration checks
├── Plugin/
│   └── View/
│       └── Layout/
│           └── Plugin.php         # Layout plugin for conditional rendering
├── etc/
│   ├── acl.xml                    # Admin ACL configuration
│   ├── config.xml                 # Default configuration
│   ├── module.xml                 # Module declaration
│   ├── adminhtml/
│   │   └── system.xml             # Admin configuration
│   └── frontend/
│       ├── di.xml                 # Dependency injection config
│       └── routes.xml             # Frontend routes
└── view/
    └── frontend/
        ├── layout/
        │   ├── default.xml        # Layout updates
        │   └── checkout_index_index.xml
        └── templates/
            ├── popup/
            │   ├── popup-sign-in.phtml
            │   └── popup-register.phtml
            └── header/
                └── link/
                    ├── popup-sign-in.phtml
                    └── popup-register.phtml
```

### Key Components

#### Controllers
- **Register.php**: Handles AJAX registration requests
  - Implements `CsrfAwareActionInterface` for CSRF protection
  - Uses `CustomerExtractor` for data extraction
  - Returns JSON responses for all scenarios

#### Frontend
- **Alpine.js**: Used for interactive UI components
- **Hyvä Modal System**: Leverages Hyvä's built-in modal functionality
- **Form Validation**: Integrated with Hyvä's form validation system

#### Security
- **CSRF Protection**: All forms include CSRF tokens
- **Form Key Validation**: Server-side form key validation
- **AJAX Request Validation**: Proper AJAX request detection

### Routes

| Route | Controller | Action | Purpose |
|-------|------------|--------|---------|
| `invicustomer/ajax/register` | Ajax\Register | execute | Handle registration |

### Dependencies

The module depends on:
- `Magento_Customer`
- `Magento_Customer` (for customer session and account management)
- `Hyva_Theme` (for modal and UI components)

### Events

The module dispatches standard Magento events:
- `customer_register_success`: Dispatched after successful registration

## Troubleshooting

### Popup Not Appearing

**Issue**: Clicking "Sign In" or "Create Account" doesn't show the popup.

**Solutions**:
1. Verify the module is enabled:
   ```bash
   bin/magento module:status InvigorateSystems_HyvaCustomerPopup
   ```
2. Check configuration is enabled in admin
3. Clear cache: `bin/magento cache:flush`
4. Check browser console for JavaScript errors
5. Verify Hyvä theme is properly installed

### Registration Returns 302 Redirect

**Issue**: Registration form submission redirects instead of showing success message.

**Solutions**:
1. Clear cache: `bin/magento cache:flush`
2. Verify the module's `di.xml` includes the "register" action in allowed actions
3. Check Magento logs: `var/log/system.log` and `var/log/exception.log`
4. Verify AJAX headers are being sent (`X-Requested-With: XMLHttpRequest`)

### Form Validation Not Working

**Issue**: Form validation errors don't appear or work incorrectly.

**Solutions**:
1. Verify Hyvä's form validation JavaScript is loaded
2. Check browser console for JavaScript errors
3. Clear browser cache
4. Verify `hyva.formValidation` is available in browser console

### Fields Not Showing in Registration

**Issue**: Optional fields (company, telephone, address) don't appear in registration popup.

**Solutions**:
1. Check Magento admin configuration:
   - **Stores** → **Configuration** → **Customers** → **Customer Configuration**
   - Verify "Show Company", "Show Telephone", etc. are enabled
2. Clear cache: `bin/magento cache:flush`
3. Verify the module is using the correct customer form configuration

### JSON Parse Errors

**Issue**: Console shows "JSON.parse: unexpected character" errors.

**Solutions**:
1. Check Magento logs for server-side errors
2. Verify the controller is returning proper JSON
3. Check network tab in browser to see actual response
4. Ensure no PHP errors are being output before JSON response

## Support

### Log Files

If you encounter issues, check these log files:
- `var/log/system.log` - General system logs
- `var/log/exception.log` - Exception logs
- Browser console - JavaScript errors
- Network tab - HTTP request/response details

### Debug Mode

Enable Magento developer mode for detailed error messages:
```bash
bin/magento deploy:mode:set developer
```

### Common Commands

```bash
# Clear cache
bin/magento cache:flush

# Recompile DI
bin/magento setup:di:compile

# Deploy static content
bin/magento setup:static-content:deploy -f

# Check module status
bin/magento module:status InvigorateSystems_HyvaCustomerPopup
```

## Version History

### Version 1.0.0
- Initial release
- Customer login popup
- Customer registration popup
- Enable/disable configuration
- Full Hyvä theme integration
- AJAX form submissions
- Form validation
- Address fields support

## License

This module is proprietary software. All rights reserved.

## Credits

Developed by Invigorate Systems for Hyvä Themes compatibility.

---

**Note**: This module is designed specifically for Hyvä themes. It may not work correctly with other Magento themes.

