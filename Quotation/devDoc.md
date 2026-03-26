# Invigorate_Quotation Developer Documentation

This document explains architecture, lifecycle flows, and implementation details for developers extending or maintaining the module.

## 1) High-Level Architecture

The module extends Magento quote behavior with quotation-specific flags and workflows:

- Data is stored on `quote` (no custom quote table).
- Frontend quotation UI is isolated under quotation routes/templates.
- Admin management uses custom controllers + UI component listing + custom edit template.
- Proposal links use tokenized validation and controlled checkout quote cloning.
- Notifications are transactional emails through Magento `TransportBuilder`.

## 2) Core Domain Fields on `quote`

- `is_quotation`: identifies quotation quotes.
- `is_submited`: quotation state machine:
  - `0` = not submitted
  - `1` = submitted
  - `2` = proposal sent
  - `-1` = rejected
- `quotation_expire`: proposal expiry datetime.
- `proposal_link_token`: token in proposal URL.
- `proposal_link_used`: consumption flag.
- `proposal_email_sent`: proposal email sent flag.
- `rejection_email_sent`: rejection email sent flag.
- `proposal_checkout_token`: identifies checkout quote created from proposal token.
- `in_active_by_quote`: relation/helper field used in quote restoration/mapping flow.

## 3) Request Flows

### 3.1 Frontend submit flow

- Template: `view/frontend/templates/quotation.phtml`
- Controller: `Controller/Quote/Submit.php`

Flow:
1. Validate form key and quote context.
2. Determine customer email:
   - logged-in: use quote/customer session email,
   - guest: require posted `customer_email`.
3. Set `is_submited = 1`.
4. Save quote.
5. Generate one-time success token and redirect to `quotation/quote/success`.

### 3.2 One-time success page flow

- Controller: `Controller/Quote/Success.php`
- Block: `Block/QuoteSuccess.php`
- Layout: `view/frontend/layout/quotation_quote_success.xml`
- Template: `view/frontend/templates/quote/success.phtml`

Token/session data is consumed once and then cleared to mimic Magento success-page behavior.

### 3.3 Admin review and send proposal flow

- Listing:
  - Controller: `Controller/Adminhtml/Quote/Index.php`
  - UI component: `view/adminhtml/ui_component/invigoratequotation_quote_listing.xml`
  - Data provider: `Ui/Component/SubmittedQuote/DataProvider.php`
- Edit/Save:
  - Controller: `Controller/Adminhtml/Quote/Edit.php`
  - Controller: `Controller/Adminhtml/Quote/Save.php`
  - Template: `view/adminhtml/templates/quote/edit.phtml`

`Save.php` handles:
- status transition rules,
- proposal token generation,
- proposal/rejection email sending,
- price update locking when status is `2`.

### 3.4 Proposal link checkout flow

- Controller: `Controller/Quote/Proposal.php`

Flow:
1. Validate token and resolve proposal quote.
2. Validate ownership:
   - if proposal quote has customer id, same customer must be logged in.
3. Validate status, used-flag, and expiry.
4. Clone items into a new standard checkout quote (`is_quotation = 0`).
5. Apply custom prices/qty from proposal quote.
6. Mark proposal link consumed.
7. Replace checkout session quote and redirect to `/checkout`.

### 3.5 Order completion observer flow

- Observer: `Observer/MarkProposalUsedOnOrderObserver.php`

Triggered on successful quote submit event, used to finalize proposal mapping logic and restore intended quote context.

### 3.6 Expiry automation flow

- Cron: `Cron/ProposalExpiry.php`
- Config: `etc/crontab.xml`

Finds expired proposal-sent quotations and marks them rejected.

## 4) Email Layer

- Service: `Model/Email/QuotationProposalEmail.php`
- Templates:
  - `view/frontend/email/quotation_proposal_sent.html`
  - `view/frontend/email/quotation_rejected.html`
- Registration: `etc/email_templates.xml`

Use valid Magento email header syntax:
- `<!--@subject ... @-->`
- `<!--@vars { ... } @-->`

## 5) Frontend Validation Strategy

### Price validation

- UI validation in `quotation.phtml`:
  - number input with `min/max`,
  - JS submit-time validation against max product price.
- Backend validation in `Controller/Quote/Update.php`:
  - enforces `1 <= custom_price <= maxProductPrice`.

Both are required; JS alone is not trusted.

## 6) UI/Styling Structure

- Frontend:
  - `view/frontend/web/css/quotation.css`
  - `view/frontend/web/css/miniquote.css`
- Admin:
  - `view/adminhtml/web/css/quotation-admin.css`

Avoid inline styles in templates; prefer class-based styles in module CSS files.

## 7) ACL, Menu, Routes

- ACL: `etc/acl.xml`
- Admin menu: `etc/adminhtml/menu.xml`
- Admin routes: `etc/adminhtml/routes.xml`
- Frontend routes: `etc/frontend/routes.xml`

## 8) Extension Points / Recommended Changes

If extending behavior, prefer these points:

- Add additional status rules in `Controller/Adminhtml/Quote/Save.php`.
- Extend proposal authorization in `Controller/Quote/Proposal.php`.
- Add custom email variables via `QuotationProposalEmail`.
- Add new grid columns through UI component XML + data provider.

## 9) Constraints and Guardrails

The module intentionally avoids coupling to cart page rendering rules:

- no checkout cart layout handles in quotation pages,
- no cart-specific CSS classes in quotation templates,
- quotation logic should not break normal cart flow/session behavior.

Maintain this separation for all future features.

## 10) Testing Checklist

For each release, verify:

1. Guest quotation submit with email.
2. Logged-in quotation submit without email field.
3. Admin edit, status update, and locked pricing at status `2`.
4. Proposal email sends with valid link.
5. Proposal link:
   - blocked for wrong/not-logged-in customer (registered quote),
   - accessible for valid customer,
   - expiry enforced.
6. Checkout from proposal preserves intended original quote behavior.
7. Expiry cron updates stale proposals.
8. Rejection email sends once.

## 11) Known Cleanup Opportunities

- Remove/retire obsolete endpoints if no longer used (for example, legacy acceptance route if superseded by proposal flow).
- Add automated integration tests for proposal token and checkout clone workflows.
- Consider moving inline script blocks from templates to RequireJS modules for cleaner frontend architecture.
