# KUKU AI — Standalone Chatbot Module

Self-contained floating AI assistant for both the **Public Website** and the **Admin ERP Panel**. Works live against MySQL out-of-the-box with **no external API key required**.

## Folder Structure

```text
kuku_ai/
├── api.php      # Backend JSON endpoint (POST { mode: 'public' | 'admin', message })
├── widget.css   # Floating button & chat panel styles (Light + Dark mode)
├── widget.js    # Reusable chat widget UI (safe textContent rendering)
└── README.md    # This guide
```

## Modes

- **`public`** (`website.php`): Read-only salon concierge answering questions on services & prices, packages, branch hours, booking online, support tickets, feedback, and login portals. Never exposes internal ERP metrics or customer PII.
- **`admin`** (`admin/_footer.php`): Requires login (`requireLogin()`), respects role & outlet scoping, and answers live questions on revenue, bookings, staff attendance, face enrollment, low stock alerts, support tickets, feedback ratings, birthdays/anniversaries, and admin shortcuts.

## How to Mount on Any Page

```html
<link rel="stylesheet" href="/saloon/kuku_ai/widget.css">
<script>
  window.KUKU_AI_CONFIG = { mode: 'public', apiBase: '/saloon/', brand: 'KUKU Saloon' };
</script>
<script src="/saloon/kuku_ai/widget.js"></script>
```
