=== Rental For WooCommerce ===
Contributors: Dominic
Tags: woocommerce, rental, booking, schedule, events
Requires at least: 5.8
Tested up to: 6.4
Stable tag: 3.3
Requires PHP: 7.4
License: GPLv2 or later

A lightweight solution to turn standard WooCommerce products into bookable rental items with date logic, fees, and conflict prevention.

== Description ==

This is the initial release of Rental For WooCommerce. I built this because most rental plugins are bloated and try to do too much. This plugin keeps it simple: it adds a checkbox to your existing product data tab. If checked, the product transforms from a "buyable" item to a "rentable" item.

It handles the math that WooCommerce usually struggles with—specifically inclusive day counting (e.g., Jan 1st to Jan 3rd is 3 days, not 2) and one-time fees (security deposits) that shouldn't be multiplied by quantity.

It also includes a safety layer that checks existing orders to prevent double-booking the same item for overlapping dates.

== Features ==

* **Simple Activation:** Adds an "Is this a Rental Product?" checkbox to the General product tab.
* **Smart Pricing:** Calculates price based on: (Daily Rate * Days) + Fees.
* **Fee Logic:** Supports Security Fees and Delivery Fees. These are applied once per line item (not multiplied by quantity).
* **Availability Checker:** Prevents users from booking dates that overlap with existing confirmed orders.
* **Inclusive Dating:** Calculates rental duration correctly (Start Date to End Date count as full days).
* **UI Updates:** Automatically styles the product page (Flexbox layout) and renames "Add to Cart" to "Rent Now".
* **Theme Compatibility:** specific CSS fixes for Astra (hides default shipping text), but works with most standard themes.

== Installation ==

1.  Download the plugin zip file.
2.  Go to your WordPress Admin > Plugins > Add New.
3.  Click "Upload Plugin" and select the zip file.
4.  Activate "Rental For WooCommerce".
5.  Make sure WooCommerce is installed and active.

== How to Use ==

1.  Go to **Products** and edit an existing product (or create a new one).
2.  In the **Product Data** box (General tab), look for the checkbox **"Is this a Rental Product?"**.
3.  Check it. Two new fields will appear:
    * **Security Fee:** A flat fee added to the order (e.g., for damages).
    * **Delivery Fee:** A flat fee added only if the user selects "Delivery" on the front end.
4.  Set your **Regular Price**. This will act as your **Daily Rate**.
5.  Save the product.

On the front end, customers will now see Start/End date pickers and a pickup/delivery toggle instead of the standard cart options.

== Frequently Asked Questions ==

= Does this create a new Product Type? =
No. It uses the standard "Simple Product" type but modifies the behavior via metadata. This ensures compatibility with other inventory management tools.

= How does the availability check work? =
When a user clicks "Rent Now", the system queries the database for all 'Processing' or 'Completed' orders for that specific item. If the requested dates overlap with any existing booking, the cart action is blocked.

== Changelog ==

= 3.3 =
* Initial release.
* Added dynamic JS pricing calculator.
* Implemented fee distribution logic (Fees / Qty).
* Added CSS layout fixes for Astra theme.