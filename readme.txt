=== Bloom Desktop Announcement Bar ===
Contributors: bloomdesktop
Tags: announcement bar, notification bar, sticky banner, top bar, countdown
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a fully customizable announcement bar or sticky banner anywhere on your site: buttons, icons, countdown, scheduling and more. All free.

== Description ==

Bloom Desktop Announcement Bar shows a message across your site: a sale, free shipping, an event, opening hours, a service notice. Write it once, choose where and when it shows, and publish. Every feature is included: there is no paid version.

**Features:**

* As many banners as you like, each with its own text, design, pages and schedule
* Text with bold, italics and links, plus up to two buttons (filled, outline or text link)
* An icon (twelve included) or your own image or logo before the text
* A countdown to any date, which can hide the banner when it reaches zero
* Four positions: top of the page, top and always visible while scrolling, floating at the bottom of the screen, or inside an element of your theme
* Full-width bar or floating card, with or without a shadow
* Show on every page, the homepage only, selected pages, posts, products or any other content, all but some, or only where you add it with a block or shortcode; skip blog posts or addresses you list, with * as a wildcard
* Nothing shows by surprise: you choose where each banner goes before publishing it, and a summary next to the Publish button says in words where, to whom and when the banner shows
* For everyone, only visitors, or only logged-in users; on phones, computers or both
* Start and end dates, in your site's time zone
* A close button, remembered for as many days as you choose, without cookies
* Six styles (Solid, Soft, Light, Dark, Gradient, Warm), your own colors, three text sizes and heights, alignment, content width and corner radius
* Slide or fade in, turned off for visitors who ask for less motion
* Live preview of every change, on a computer or a phone
* A contrast check warns when the colors are hard to read, and fixes them in one click
* One look for new banners, set once in the settings, and a switch that turns off every banner placed automatically
* Duplicate banners
* Works with page caching: closed banners, end dates and countdowns are handled in the browser
* No jQuery and no third-party libraries on your site

**Accessible by design:**

* Each banner is a named page region, so screen reader users can find it or skip it
* The close button is a real button, reachable with the keyboard, with a visible focus ring; Escape closes the banner too, and the focus then moves to the page content
* Links are underlined, so they stand out without relying on color
* Buttons and the close button are at least 44 px tall on phones
* Screen readers hear the end date of a countdown, not a number changing every second
* Links that open a new tab say so to screen readers

== Installation ==

1. In WordPress, go to **Plugins → Add New Plugin**, search for "Bloom Desktop Announcement Bar" and click **Install Now**. Or upload the `bloom-desktop-announcement-bar` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** screen.
3. Look for **Banners**, with a megaphone icon, in the WordPress admin menu. Everything the plugin does is there: **All Banners**, **Add New Banner** and **Settings**.
4. Go to **Banners → Add New Banner**, write your message, choose where and when it shows in the **Where and when** box, and publish it.
5. To place a banner inside a page instead, add the **Bloom Desktop Banner** block, or paste its shortcode.

== Frequently Asked Questions ==

= Where do I find the plugin after activating it? =

In the WordPress admin menu, under **Banners**, with a megaphone icon. It holds your banners, **Add New Banner** and **Settings**. In the block editor, the block is called **Bloom Desktop Banner**.

= Can I use this with any WordPress theme? =

Yes. The plugin is theme-independent and uses its own styles prefixed with `bloom-desktop-banner`. Top banners are placed right after the opening of the page with `wp_body_open`; for the few themes without it, the plugin moves them to the top of the page.

= Does it work with page builders? =

Yes. In the "Where and when" box, choose "Only where I add it" and paste its shortcode, such as `[bloom_desktop_banner id="123"]`, in Elementor, Divi, WPBakery, or any other page builder. Each banner shows its shortcode on its edit screen and in the banner list.

= Can I show a banner only on some posts or products? =

Yes. Choose "Only some pages" and select single pages, posts, products or entries of any other public content type, or a whole type at once, such as every post.

= Can I show more than one banner? =

Yes, as many as you like. Banners that share a position are stacked, newest first. The same banner never shows twice by accident: on a page where you add it with a block or shortcode, it shows there instead of at its own position.

= My theme has a fixed header that covers the banner. =

Choose "Top of the page" so the banner scrolls away above the header, or raise an "always visible" banner above the header with a line of CSS; see **Banners → Settings → Guide**.

= Does the close button use cookies? =

No. The browser remembers a closed banner in its local storage, only on the visitor's device, for the number of days you choose. Editing the banner shows it again to everyone.

= Can I change the colors? =

Yes. Each banner has a style and its own colors in its Design box, with a live preview. **Banners → Settings → Layout & Styles** sets the look new banners start with. For more control, every color is a CSS variable; see **Banners → Settings → Guide**.

= What happens to my banners if I delete the plugin? =

Nothing, unless you enable **Delete all banners and settings when the plugin is deleted** in the settings. Deactivating the plugin never deletes data.

== Screenshots ==

1. A banner at the top of a site, with a button and a countdown.
2. The banner editor, with its live preview.
3. Where, to whom and when a banner is shown.
4. Design: styles, colors and the contrast check.
5. Layout & Styles: the look of new banners.
6. The Bloom Desktop Banner block in the block editor.

== Changelog ==

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial release.
