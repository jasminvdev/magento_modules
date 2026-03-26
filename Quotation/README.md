# Invigorate Quotation Module

`Invigorate_Quotation` adds a full quotation lifecycle on top of Magento quote data, including frontend quotation submission, admin review/price updates, proposal email links, controlled checkout handoff, and expiry/rejection handling.

## Features

- Frontend quotation page with:
  - editable item prices/qty (based on config and status),
  - update and clear actions,
  - submit quotation action,
  - one-time success page after submission.
- Guest and customer submission support:
  - guests must provide email,
  - logged-in customers use account/quote email automatically.
- Admin panel integration:
  - `Sales > Quotation` menu,
  - submitted quotations listing grid,
  - quote edit page with Magento-like summary/totals layout.
- Admin quotation status lifecycle:
  - `0`: not submitted,
  - `1`: submitted,
  - `2`: proposal sent,
  - `-1`: rejected.
- Proposal email workflow:
  - send proposal email with secure link when status changes to `2`,
  - send rejection email when status changes to `-1`.
- Proposal checkout flow:
  - proposal link validates token + status + expiry,
  - cloned checkout quote is created (original quote stays intact),
  - standard Magento checkout is used,
  - link consumption is controlled via flags.
- Security/ownership:
  - if proposal belongs to a registered customer, proposal link requires same customer login.
- Expiry automation:
  - cron auto-rejects expired proposals.

## Important Module Rules

- Quotation remains independent from cart-specific layout/classes.
- Do not use cart page handles/templates/classes inside quotation pages.
- Keep all quotation flow under `Invigorate_Quotation` routes/templates/styles.

## Module Location

`app/code/Invigorate/Quotation`

## Installation / Enablement

From Magento root:

```bash
php bin/magento module:enable Invigorate_Quotation
php bin/magento setup:upgrade
php bin/magento cache:clean
```

For production mode:

```bash
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
```

## Database Changes

The module adds quotation-related columns to `quote` via schema patches:

- `quotation_expire` (datetime)
- `is_submited` (smallint)
- `proposal_link_token` (text)
- `proposal_link_used` (smallint)
- `proposal_email_sent` (smallint)
- `rejection_email_sent` (smallint)
- `proposal_checkout_token` (text)
- `in_active_by_quote` (int, nullable)

## Frontend Flow

1. Customer adds items to quotation.
2. On quotation page:
   - customer can update qty/price (if allowed),
   - guest enters email,
   - customer submits quotation.
3. On submit:
   - quote is marked submitted (`is_submited = 1`),
   - one-time success token is stored in session,
   - user is redirected to quotation success page.
4. Success page is one-time (reload/direct revisit is blocked without valid token/session data).

## Admin Flow

1. Admin opens `Sales > Quotation > Submitted Quotes`.
2. Admin edits quote details:
   - expiration date,
   - submission status,
   - item prices (except when locked).
3. Business rules:
   - when status is `2` (proposal sent), price editing is locked in UI and backend.
   - status transitions are constrained (rejected state handling, proposal flow consistency).
4. Email triggers:
   - status `2`: proposal email (with frontend proposal link),
   - status `-1`: rejection email.

## Proposal Link Checkout Flow

When user clicks proposal link:

- token/status/expiry are validated,
- ownership check applies for registered-customer quotes,
- a new checkout quote is cloned from proposal quote,
- cloned quote is pushed to checkout session,
- user completes standard checkout.

This preserves original quotation context and avoids modifying submitted proposal data during checkout.

## Cron

- Cron job: proposal expiry processor
- Purpose: automatically set expired `proposal sent` quotations to rejected (`-1`)
- Defined in module `etc/crontab.xml`.

## Email Templates

- Proposal sent template: `view/frontend/email/quotation_proposal_sent.html`
- Rejected template: `view/frontend/email/quotation_rejected.html`
- Registered in: `etc/email_templates.xml`

## Key Routes

- Frontend:
  - `quotation/quote/index`
  - `quotation/quote/update`
  - `quotation/quote/submit`
  - `quotation/quote/success`
  - `quotation/quote/proposal`
- Admin:
  - `invigoratequotation/quote/index`
  - `invigoratequotation/quote/edit`
  - `invigoratequotation/quote/save`

## Styling Notes

- Frontend styles live in:
  - `view/frontend/web/css/quotation.css`
  - `view/frontend/web/css/miniquote.css`
- Admin styles live in:
  - `view/adminhtml/web/css/quotation-admin.css`

Avoid inline styles when possible and prefer module CSS classes.

## Troubleshooting

- If email changes do not reflect:
  - `php bin/magento cache:clean`
- If proposal links behave unexpectedly:
  - verify `is_submited`, `quotation_expire`, `proposal_link_used`, and token fields on the related quote.
- If admin grid/edit UI changes do not appear:
  - clean cache and redeploy static content (in production mode).

## Versioning / Maintenance

- Keep schema patches idempotent (column existence checks).
- Keep quotation logic separate from default cart behaviors/layout.
- Add tests for any new status transitions or token/checkout behaviors.
