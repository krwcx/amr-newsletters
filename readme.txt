=== Amr - Newsletters ===
Contributors: amr3li
Tags: newsletter, subscribers, email, double opt-in
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A minimal newsletters plugin with a subscribe shortcode, double opt-in confirmation and a subscriber manager.

== Description ==

Features:

* Adds an `[amr_newsletters]` shortcode that renders an email capture form.
* Double opt-in: after submitting, the visitor receives a confirmation email and is only
  added to the subscriber list after clicking the link.
* Confirmed subscribers are stored in `wp-content/uploads/amr-newsletters/subscribers.csv`.
  Unconfirmed (pending) signups are held in the `amr_newsletters_pending` option and never
  written to the CSV.
* Newsletter > Subscribers admin screen to view, add, edit and delete subscribers.
* Newsletter > Settings screen to edit the sender, confirmation email and messages.
* CSV export of the subscriber list (admin only).
* Unsubscribe link included in the confirmation email.
* AJAX submission with a non-JS fallback.

== Shortcode ==

`[amr_newsletters]`

Optional attributes:

* `title` - Heading shown above the form.
* `placeholder` - Email field placeholder.
* `button` - Button label.
* `name="1"` - Also show an optional name field.

== Installation ==

1. Upload the `amr-newsletters` folder to `/wp-content/plugins/`.
2. Activate the plugin through the *Plugins* screen in WordPress.
3. Add the `[amr_newsletters]` shortcode to a page or post.
4. Configure senders and messages under **Newsletters > Settings**.

== Frequently Asked Questions ==

= Where are subscribers stored? =

In `wp-content/uploads/amr-newsletters/subscribers.csv` (confirmed subscribers only). The
folder also ships an `.htaccess` deny for Apache, and the `nourpotion.com` nginx server block
contains `location ^~ /wp-content/uploads/amr-newsletters/ { deny all; }` so the file is not
publicly readable. The admin CSV export works regardless.

= How does confirmation work? =

Submitting the form stores the signup as a *pending* entry in the `amr_newsletters_pending`
option (never in the CSV) together with a random token, and sends a confirmation email with a
link (`admin-post.php?action=amr_newsletters_confirm&token=...`). Clicking it appends the
subscriber to `subscribers.csv` as confirmed and removes the pending entry. The same token
works for the unsubscribe link (which removes the subscriber).

= Can I import subscribers manually? =

Yes - use **Newsletters > Subscribers > Add new**. Manually added subscribers are stored as
confirmed (the CSV only ever holds confirmed subscribers).

== Changelog ==

= 0.1.0 =
* Initial release.
