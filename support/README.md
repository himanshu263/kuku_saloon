# Portable Support Ticket Portal (`support/`)

A clean, standalone customer support portal you can drop into **any PHP software project**.

## Files
- `config.php` — Auto-detects `../config/database.php` when inside KUKU Saloon ERP; otherwise uses `$SUPPORT_BRAND` and `$SUPPORT_API_BASE`.
- `index.php` — Redirects to `ticket.php`.
- `ticket.php` — Customer ticket submission form (mobile lookup, priority picker, invoice/booking link support).
- `ticket_view.php` — Customer ticket status tracker & reply thread (XSS-safe).

## How to Reuse in Another Project
1. Copy the entire `support/` folder into your other project.
2. Open `support/config.php` and set:
   ```php
   $SUPPORT_BRAND    = 'Your App Name';
   $SUPPORT_API_BASE = 'https://your-central-support-domain/api/tickets/';
   ```
3. Point customers to `https://your-other-app/support/`.
