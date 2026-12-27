=== Coupons by User Role for WooCommerce: Role Based Discounts & Coupon Restrictions ===
Contributors: wpcodefactory, anbinder, karzin, omardabbas
Tags: woocommerce coupons, user role, role based discount, wholesale discount, coupon restrictions
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.1.1
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Give each user role its own discount from the same WooCommerce coupon code, and choose which roles can use it.

== Description ==

**Coupons by User Role for WooCommerce** lets one coupon code give 20% to wholesale customers, 10% to regular customers and nothing to guests. You set it in the coupon itself, next to the normal coupon amount.

### One code, a different amount for each role ###

* Set an amount for every role, also for guests and for roles added by other plugins.
* Works for percentage, fixed cart and fixed product coupons.
* Customers with two roles get the highest of their amounts, or the amount of their first role. You choose.
* Orders you create or edit in the admin use the role of the order's customer, not yours.

### Choose who can use a coupon ###

* **Only these roles**: everybody else is refused.
* **Not these roles**: these customers are refused, with exceptions for customers who also have another role.
* Show your own message when a coupon is refused, for the whole shop or for one coupon.
* Hide the coupon box completely for roles that already have their own prices.
* Refuse every coupon for a role with one setting.

### See and test your rules ###

* One screen shows what every role gets from every coupon.
* **Test**: pick a coupon and a role or customer to see the amount, or the reason and the message when it is refused.

### Describe the offer, get a coupon ###

Write "20% for wholesale, 10% for everyone else, not for guests, until Friday" and AI fills in a draft coupon. You check it and publish it. AI is optional and uses WPFactory AI credits.

### Pro version ###

[Coupons by User Role for WooCommerce Pro](https://wpfactory.com/item/coupon-by-user-role-for-woocommerce/) adds:

* **Automatic discounts** by role or customer, without a code, by category, product, minimum spend and dates.
* **Coupons that apply by themselves** for the roles you choose.
* **Limits for each role**: minimum spend, uses per customer, first day and last day.
* **Named customers**: allow or refuse single customers, with their own amount.
* **Report**: orders, discount and sales for each coupon and role.
* **Copy, export and import** role rules between coupons and shops.

### External services ###

This plugin can connect to **WPFactory AI** (https://wpfactory.com), a service run by WPFactory, to turn a description of an offer into a draft coupon. Nothing is sent until a site administrator connects the site on WPFactory > AI Credits and somebody clicks "Create draft coupon".

* It sends your description, the store name, language and currency, today's date, the names of your user roles, and the names of up to 100 product categories.
* No customer or order data is sent.

WPFactory AI terms: https://wpfactory.com/terms-and-conditions/ and privacy policy: https://wpfactory.com/privacy-policy/

### More ###

* Works with the classic and the block cart and checkout.
* Works with the High-Performance Order Storage (HPOS) of WooCommerce.
* [Visit plugin site](https://wpfactory.com/item/coupon-by-user-role-for-woocommerce/).

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Open a coupon in Marketing > Coupons. Set the amounts in the General tab and the roles in the Usage restriction tab.
3. Rules for the whole shop, the overview and the test are at WPFactory > Coupons by User Role.

== Frequently Asked Questions ==

= Do I need a separate coupon for each role? =

No. One code can give every role its own amount. A role you leave empty gets the normal coupon amount.

= Can I make a coupon for logged-in customers only? =

Yes. Choose "Guest (not logged in)" under "Not these roles" in the coupon's Usage restriction tab.

= Does it work with roles from other plugins? =

Yes. Every role on your site is in the lists, for example roles made by a wholesale or membership plugin.

= What happens when a customer has two roles? =

You choose in Settings: the highest amount, or the amount of the first role of the account.

= Can the message show the coupon code and the discount? =

Yes. Use %coupon_code% and %discount% in the message.

= I updated from version 2. Did my rules change? =

No. Your coupons, amounts and rules are kept. The settings are now at WPFactory > Coupons by User Role, and the old link opens the new screen.

== Screenshots ==

1. What every role gets from every coupon, and "Describe the offer".
2. An amount for each role in the coupon.
3. Only these roles, not these roles, and the message.
4. Test a coupon as any role or customer.
5. Store rules for every coupon.

== Changelog ==

= 3.1.1 - 28/12/2026 =
* Fix - "Not these roles" in a coupon now always counts. Before, an exception in the store rules could cancel it, so some customers who could use such a coupon are now refused.
* Fix - Pro: A coupon that applies by itself comes back after an "Individual use only" coupon is removed.
* Fix - Pro: CSV import names a line with a date, minimum spend or number of uses it cannot read. Before, it removed the limit without a word.
* Fix - Pro: The report no longer counts on-hold orders.
* Fix - Pro: "Only coupons with role rules" also finds coupons that only have limits, named customers or "Applies by itself for".

= 3.1.0 - 26/12/2026 =
* Improved - The plugin screens have a simpler design that matches WordPress. Settings, coupons and rules stay the same.
* Improved - The tabs stay easy to reach on phones, and the credits, documentation and support links are in the header.
* Improved - Right-to-left languages: switches and borders are on the correct side.
* Fix - Pro: Pressing Enter in an automatic discount saves it instead of asking to delete it.

= 3.0.0 - 23/12/2026 =
* New - One screen at WPFactory > Coupons by User Role that shows what every role gets from every coupon. The old settings link opens it.
* New - Test: pick a coupon and a role or customer to see the amount, or why it is refused.
* New - "Only these roles" in each coupon, next to "Not these roles".
* New - Own refusal message for each coupon, and %discount% in messages (for example 10% or $5).
* New - Role rules column in the coupon list.
* New - Describe an offer in your own words and AI fills in a draft coupon (WPFactory AI credits).
* New - Pro: Automatic discounts by role or customer, without a code, by category, product, minimum spend and dates.
* New - Pro: Coupons that apply by themselves for the roles you choose.
* New - Pro: Minimum spend, uses per customer, first day and last day for each role.
* New - Pro: Allow or refuse named customers, with their own amount.
* New - Pro: Report by coupon and role; copy, export and import role rules.
* Improved - Role amounts and role rules are in the General and Usage restriction tabs of the coupon.
* Improved - Customers with two roles can get the highest of their amounts.
* Fix - Orders edited or recalculated by staff keep the discount of the customer's role.
* Fix - Shop managers see every role, and saving a coupon no longer deletes amounts of roles they could not see.
* Fix - Amounts with a decimal comma work, and wrong amounts no longer raise the total or stop the cart.
* Fix - A coupon added before login is removed when the customer's role has no coupons.
* Fix - "Apply coupon" on orders no longer disappears when coupons are hidden for the admin's role.
* Dev - WPFactory AI - Library v1.8.0 added.
* Dev - Requires WordPress 6.0.
* Tested up to: 7.2.

= 2.3.2 - 23/11/2026 =
* WC tested up to: 11.3.

= 2.3.1 - 28/10/2026 =
* Dev - The free plugin version can now handle all user roles (including custom).
* Requires at least: 4.6.

= 2.3.0 - 19/10/2026 =
* Dev - Code refactoring.
* Dev - Coding standards improved.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.4).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.7).
* Dev - WPFactory Key Manager - Library updated (to v1.1.1).
* WC tested up to: 11.2.
* Tested up to: 7.1.
* Requires at least: 4.5.
* Requires PHP: 7.4.

= 2.2.2 - 24/05/2026 =
* WC tested up to: 10.7.
* Tested up to: 7.0.

= 2.2.1 - 03/09/2025 =
* WC tested up to: 10.1.

= 2.2.0 - 25/06/2025 =
* Fix - Translation loading fixed.
* Dev - Security - Output escaped.
* Dev - Security - Input sanitized.
* Dev - Security - Nonces added.
* Dev - Plugin settings moved to the "WPFactory" menu.
* Dev - WPFactory "Recommendations" added.
* Dev - WPFactory "Key Manager" added.
* Dev - Code refactoring.
* Dev - Coding standards improved.
* WC tested up to: 9.9.
* Tested up to: 6.8.

= 2.1.1 - 30/07/2024 =
* WC tested up to: 9.1.
* Tested up to: 6.6.

= 2.1.0 - 14/11/2023 =
* Dev - "High-Performance Order Storage (HPOS)" compatibility.
* Dev - Code refactoring.
* WC tested up to: 8.2.
* Tested up to: 6.4.

= 2.0.4 - 24/09/2023 =
* WC tested up to: 8.1.
* Tested up to: 6.3.
* Plugin icon, banner updated.

= 2.0.3 - 18/06/2023 =
* WC tested up to: 7.8.
* Tested up to: 6.2.

= 2.0.2 - 14/11/2022 =
* WC tested up to: 7.1.
* Tested up to: 6.1.
* Readme.txt updated.
* Deploy script added.

= 2.0.1 - 13/04/2022 =
* Tested up to: 5.9.
* WC tested up to: 6.4.

= 2.0.0 - 25/08/2021 =
* Dev - "Amounts" section added.
* Dev - Per coupon settings redesigned. Now all options are in "Coupon data" tabs (instead of in meta boxes).
* Dev - General settings section renamed to "Availability". Settings descriptions updated.
* Dev - Code refactoring.
* WC tested up to: 5.6.

= 1.4.0 - 24/07/2021 =
* Dev - "Exceptions" options added (to "All Coupons: Disable", "All Coupons: Invalidate" and "Per coupon").
* Dev - Admin settings - "Select all" and "Deselect all" buttons added.
* Dev - Plugin is initialized on `plugins_loaded` action now.
* Dev - Code refactoring.
* WC tested up to: 5.5.
* Tested up to: 5.8.

= 1.3.0 - 25/02/2021 =
* Dev - Free plugin version released.
* Dev - Message - Placeholders added: `%coupon_code%`, `%coupon_amount%`.
* Dev - Meta Boxes - All input is sanitized now before saving.
* Dev - Localisation - `load_plugin_textdomain()` function moved to the `init` action.
* Dev - Admin settings descriptions updated.
* Dev - Code refactoring.
* WC tested up to: 5.0.
* Tested up to: 5.6.

= 1.2.0 - 26/07/2019 =
* Dev - Code refactoring.
* Dev - Admin settings descriptions updated.
* WC tested up to: 4.0.
* Tested up to: 5.3.

= 1.1.0 - 26/07/2019 =
* Dev - Now checking all user's roles (instead of only first role).
* Dev - Shortcodes are now processed in "Message"; language shortcode `[alg_wc_cbur_translate]` added (for WPML/Polylang).
* Dev - Code refactoring.
* WC tested up to: 3.6.
* Tested up to: 5.2.

= 1.0.0 - 11/06/2018 =
* Initial Release.

== Upgrade Notice ==

= 3.1.1 =
A coupon's own "Not these roles" now always counts, also for customers with an exception in the store rules.

= 3.1.0 =
Simpler design for the plugin screens. Your coupons, rules and settings stay the same.

= 3.0.0 =
New overview and test screen, "Only these roles", and correct discounts on orders edited by staff. Your coupons and rules are kept.
