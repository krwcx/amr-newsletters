# Amr – Newsletters

A minimal newsletters plugin: collect email addresses with **double opt-in** and manage
subscribers from the admin.

- **Plugin slug:** `amr-newsletters`
- **Text domain:** `amr-newsletters`
- **Version:** 0.1.0
- **License:** GPL v2 or later

## Features

- `[amr_newsletters]` shortcode that renders an email capture form (AJAX submit with a
  non-JS fallback).
- **Double opt-in**: after submitting, the visitor receives a confirmation email and is
  only added to the list after clicking the link.
- Confirmed subscribers are stored in
  `wp-content/uploads/amr-newsletters/subscribers.csv`; pending signups are kept in the
  `amr_newsletters_pending` option and never written to the CSV.
- **Newsletter → Subscribers** admin screen to view, add, edit and delete subscribers.
- **Newsletter → Settings** screen to edit the sender, confirmation email and messages.
- CSV export of the subscriber list (admin only).
- Unsubscribe link included in the confirmation email.

## Shortcode

```
[amr_newsletters]
```

Optional attributes:

- `title` — heading shown above the form
- `placeholder` — email field placeholder
- `button` — button label
- `name="1"` — also show an optional name field

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer

## Installation

1. Copy the `amr-newsletters` folder into `wp-content/plugins/`.
2. Activate **Amr - Newsletters** from the WordPress **Plugins** screen.
3. Add the `[amr_newsletters]` shortcode to a page or post.
4. Configure senders and messages under **Newsletters → Settings**.

> Confirmed subscribers are stored in a CSV under `wp-content/uploads/`. Restrict public
> access to that folder (the bundled `.htaccess` denies Apache; add an equivalent nginx
> rule if you run nginx).

## License

GNU General Public License v2 or later.
