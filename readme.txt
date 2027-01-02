=== Cinza Grid ===
Contributors: razorfrog
Tags: grid, post grid, display post, metafizzy, isotope
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 2.4.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight grid of your posts, pages or custom post types, with sorting and filter buttons, built with Isotope.

== Description ==
Cinza Grid shows your posts, pages or any custom post type as a responsive grid. You write the HTML for one grid item, Cinza Grid repeats it for every post, and <a href="https://isotope.metafizzy.co/" target="_blank">Isotope</a> by Metafizzy lays the items out. You can add buttons that sort the grid or filter it by a category, tag or custom field, without reloading the page.

It's small on purpose: one script, no page builder, and no styling you have to fight. The grid looks like whatever HTML and CSS you give it.

See it working on the <a href="https://razorfrog.com/cinza-grid/" target="_blank">plugin demo</a>.

= Features =

* Grids of posts, pages or any public custom post type
* Pick the posts by taxonomy terms, and order them by date, title, menu order, a custom field or at random
* Up to five breakpoints, each with its own number of columns, spacing and minimum item height
* Two layouts: rows (FitRows) or Masonry
* Load more: show the first items with a Load more button, or load more as the visitor scrolls (infinite scroll)
* Sort buttons that reorder the grid by any text in the items
* Filter buttons by custom field or taxonomy, with several filter groups combined
* Optional filter links that open the grid already filtered, like `example.com/work/#filter=.blue`
* Item templates with tags for the title, link, featured image, date, excerpt, content, terms, custom fields and shortcodes
* Works with ACF and other custom field plugins: `%meta('field_name')%` reads any post meta

= Settings, one by one =

Each grid is its own post under **Cinza Grid** in the admin menu. The edit screen has four parts.

**Source: which posts the grid shows**

* **Post Type**: posts, pages or any public custom post type.
* **Number of items**: how many posts to show. `-1` shows all of them.
* **Order by**: date, ID, menu order (the Order box on pages), last modified, title, random, or a custom field. For a custom field, pick Meta Field (text) for words or Meta Field (number) for prices, years and other numbers, and type the field's name in the box next to it. With (text), `10` comes before `9`; with (number), `9` comes first.
* **Order**: ASC is oldest first, A to Z, or lowest first. DESC is the reverse, so pick DESC for newest posts first (new grids start on ASC).
* **Taxonomy** and **Taxonomy terms**: to show only some posts, enter the taxonomy's name (`category`, `post_tag`, or a custom one like `project_type`) and the term slugs, separated by commas (`news, events`). Posts in any of those terms are shown. Leave both empty to show every post.

**Layout: how the grid looks at each screen width**

* **Layout mode**: FitRows puts items in rows, so each row starts level. Use it for cards that are about the same height. Masonry stacks items into columns with no gaps, like a Pinterest board. Use it when items have different heights, such as photos in their own proportions.
* **Full width**: makes the grid as wide as the browser window, even inside a narrower page column.
* **Load more**: how many items to show at first, such as `12`. A Load more button under the grid shows the rest. `0` shows every item. All items are still on the page, hidden until loaded, so sorting and filtering cover every item and search engines see them all. Choosing a filter starts again from the first items.
* **Items per load**: how many items each load adds. `0` adds the same number as Load more.
* **Button text**: the Load more button's label. Empty means "Load more".
* **Infinite scroll**: loads more items on their own as the visitor scrolls near the end of the grid. The button stays, for keyboard and screen reader users.
* **Breakpoints**: five rows of settings, each starting at a minimum screen width. Breakpoint 1 always starts at 1px (phones). Each later breakpoint applies from its width up, so the widths must go up from row to row. The defaults are 1, 2, 3, 4 and 5 columns at 1, 500, 700, 900 and 1200px.
* **Number of columns**: how many items fit side by side at that width.
* **Items min-height**: the minimum height of each item in pixels, so short items line up with tall ones. `0` turns it off.
* **Items spacing**: the gap between items in pixels.

**Sorting: buttons that reorder the grid**

One line per button, in the format `class / Button label`. Each button sorts the items by the text inside the element with that CSS class in your template. A "Default" button that puts the grid back in its first order is added automatically. To change its label, add a line `default / Your label`.

Example: if your template has `<span class="item-title">%title%</span>` and `<span class="item-year">%meta('year')%</span>`, these lines add "Name" and "Year" buttons:

    default / Newest
    item-title / Name
    item-year / Year

Numbers, such as prices, years or counts, sort as numbers, so `9` comes before `10`. Currency signs, thousands commas and `%` are ignored. Text sorts A to Z, ignoring capitals. When a column mixes them, numbers come first, then text, then items where it's blank.

**Filters: buttons that show only some items**

One line per group of buttons, in the format `tag / "All" button label / button, button, button`. The tag is `%meta('field_name')%` for a custom field or `%tax('taxonomy_name')%` for a taxonomy.

    %tax('category')% / All news / Events, Press, Awards
    %meta('color')% / All colors / Blue, Red, Yellow

Each button shows the items whose term or field value matches its label. A term matches by its name or its slug. Capitals, spaces and punctuation don't matter, so a "Real Estate" button matches the term "Real Estate", the slug `real-estate` or the field value "real estate", and a "Sci-Fi & Fantasy" button matches the term "Sci-Fi & Fantasy". Custom fields that hold a list, like an ACF checkbox field, match any of their values.

With more than one line, the groups combine: "Events" and "Blue" together show only blue events.

* **Filter links**: when ticked, the page address holds the filter. Clicking a filter button updates it (`#filter=.events`), so visitors can copy or bookmark the filtered view, and links with `#filter=` open the grid already filtered. When it's off, the address is left alone and ignored.
* **Limit items on filter**: the most items to show while a filter is on, such as `6` to show only the first six matches, in the current sort order. `-1` shows all of them.

**Skin: the template for one grid item**

The HTML for one item, repeated for every post. It can use HTML, shortcodes and these tags:

* `%title%`: the post title
* `%url%`: the post's address
* `%slug%`: the post's slug, handy as a CSS class
* `%img%`: the featured image at full size
* `%img('size')%`: the featured image at a size like `thumbnail`, `medium`, `medium_large` or `large`
* `%imgurl%` and `%imgurl('size')%`: the featured image's address, for `src` or a CSS background
* `%content%`: the post content (shortcodes in it are not run)
* `%excerpt%`: the excerpt
* `%date%` and `%date('l F j, Y')%`: the publish date, in the default or a <a href="https://wordpress.org/documentation/article/customize-date-and-time-format/" target="_blank">PHP date format</a>
* `%tax('taxonomy_name')%`: the post's terms, separated by spaces
* `%taxsep('taxonomy_name')%`: the terms separated by commas
* `%taxurl('taxonomy_name')%`: the terms as links, separated by commas
* `%meta('field_name')%`: a custom field's value. A field that holds a list shows its values separated by commas. Hidden fields (names that start with `_`) work only in grids made and last saved by an Editor or Administrator.
* `%[shortcode]%`: a shortcode's output. The post's ID is added as `id`, so `%[my_shortcode size="small"]%` runs `[my_shortcode size="small" id="123"]`.

A simple card with a linked image, title, date and excerpt:

    <a href="%url%">%img('medium_large')%</a>
    <h3><a href="%url%">%title%</a></h3>
    <p class="item-date">%date%</p>
    <p>%excerpt%</p>

A team grid with ACF fields:

    <img src="%imgurl('medium')%" alt="%title%" loading="lazy">
    <h3>%title%</h3>
    <p class="item-role">%meta('job_title')%</p>
    <p class="item-team">%taxsep('department')%</p>

= Styling with CSS =

Each grid is a `div` with the ID `cinza-grid-123` (the grid's ID) and the class `cinza-grid`. Each item is a `div` with the class `cinza-grid-item`, plus `cinza-grid-` and the post's ID. Out of the box, items have a light gray background and 20px of padding. To remove them:

    .cinza-grid-item {
        background: none;
        padding: 0;
    }

Sort and filter buttons are `button` elements with the class `button`, inside a `div` with the class `cinza-grid-button-group`. The selected button also has the class `is-checked`:

    .cinza-grid-button-group .button {
        background: #fff;
        border: 1px solid #333;
        color: #333;
    }
    .cinza-grid-button-group .button.is-checked {
        background: #333;
        color: #fff;
    }

The Load more button is a `button` with the classes `button cinza-grid-load-more-button`, inside a `div` with the class `cinza-grid-load-more` and the ID `cinza-grid-123-more`:

    .cinza-grid-load-more .button {
        padding: 12px 32px;
    }

Add your CSS in Appearance > Customize > Additional CSS, or in your theme.

== Installation ==

1. Install Cinza Grid from Plugins > Add New, or upload the plugin folder to `/wp-content/plugins/`, and activate it.
2. Go to **Cinza Grid > Add New** and give the grid a name (only you see it).
3. Under **Source**, pick the post type and how many posts to show.
4. Under **Skin**, enter the template for one item. Start with the simple card example in the Description, then change it.
5. Publish the grid. A draft grid doesn't show on the site.
6. Copy the shortcode from the **Shortcode** box, like `[cinzagrid id="123"]`, and paste it into any page, post or widget. In the block editor, use a Shortcode block.
7. View the page and adjust the columns and spacing under **Layout** until it looks right.

== Frequently Asked Questions ==

= The shortcode shows "ERROR: This Cinza Grid is not published yet." =

Publish the grid. Grids saved as drafts don't show on the site.

= My grid is empty =

Check the Source settings. If Taxonomy and Taxonomy terms are filled in, they need the taxonomy's name and the terms' slugs, not their display names: `category` and `press-releases`, not "Categories" and "Press Releases". You can see slugs under Posts > Categories (or the matching screen for your post type). Also check that the posts are published.

= Items overlap or sit on top of each other =

Isotope measures the items when the page loads. Images without a width and height can change size after that. Use `%img('size')%`, which adds the image's width and height, or set a height on images in your CSS. If a lazy-loading or optimization plugin delays images, exclude the grid's images from it.

= A filter button shows no items =

The button's label has to match the term's name or slug, or the field value, apart from capitals, spaces and punctuation. Check for a typo or an extra word. To see what a post matches, inspect a grid item in your browser: it has a `cgf-` class for each value, like `cgf-real-estate`.

= Can the grid load more posts as the visitor scrolls? =

Yes. Set **Load more** to the number of items to show at first, and turn on **Infinite scroll**. The grid then shows those items with a Load more button under it, and adds more as the visitor scrolls near the end. Every post is already on the page, hidden until it's shown, so sorting and filtering still work across all of them. For a grid of hundreds of posts with large images, set **Number of items** to keep the page light.

= Can I link to a filtered grid? =

Yes. Turn on Filter links, then add `#filter=.` followed by the button's label in lowercase, with dashes for spaces: `example.com/news/#filter=.events`. Add more with dots, one per filter group: `#filter=.events.blue`. To also scroll to a part of the page, end with `.scrollto-` and the element's ID: `#filter=.events.scrollto-news`.

= Can I show a custom field from ACF? =

Yes. Use `%meta('field_name')%` with the field's name (not its label). It prints the value as stored, so it works best with text, number and select fields. For images, links or other complex fields, write a small shortcode that prints what you need and use it as `%[your_shortcode]%`, which receives the post's ID as `id`.

= Can I use a different template on phones? =

There is one template per grid, but you can hide or show parts of it with CSS media queries. The number of columns, spacing and item height change per breakpoint under Layout.

= Can I put more than one grid on a page? =

Yes. Each grid has its own ID, settings, buttons and CSS.

= Where can I learn more about the layout options? =

Cinza Grid uses <a href="https://isotope.metafizzy.co/" target="_blank">Isotope</a> for the layout, sorting and filtering. Its documentation explains how FitRows and Masonry place items. You don't need it to use the plugin: every Cinza Grid setting is explained in the Description.

= I need help =

Ask in the <a href="https://wordpress.org/support/plugin/cinza-grid/" target="_blank">support forum</a>. Include the grid's settings, your template, and a link to the page if you can.

== Screenshots ==
1. Global grid options
2. Grid skin settings

== Changelog ==

Newest first. Dates are YYYY-MM-DD.

= 2.4.3 (2027-01-02) =
Fixed
* The plugin's own icon shows in the admin menu again on WordPress 7.2.
* The plugin's admin styles no longer change other plugins' icons and Shortcode columns.

= 2.4.2 (2027-01-02) =
Fixed
* Two groups of filter buttons with the same "All" label no longer overwrite each other.
* Filter buttons in Japanese, Russian and other alphabets work.
* With Filter links on, the browser's Back button undoes a filter, and links copied from a grid with several groups open with the right filter.
* When the same grid is on a page twice, each one's buttons work.
* Sort buttons handle columns that mix numbers, text and blanks: numbers first, then text, then blanks.
* Order by ID orders by ID. It used to order by date.
* %meta()% shows a list field's values separated by commas instead of the word "Array", and a field that holds an object no longer stops the page.
* %tax()%, %taxsep()% and %taxurl()% print nothing for a post without terms, instead of "Invalid taxonomy."
* Backslashes in the template, like the ones in %date('j \d\e F')%, are kept when you save.
* A grid in a popup or tab is laid out when it opens, and removing it no longer causes script errors.
* The Load more button goes away once Limit items on filter is reached, and the keyboard focus stays put if the visitor has moved on.
* Lazy loading no longer changes an image tag written inside another tag's attribute.
* A breakpoint set to 0 columns shows one column.
* Filter links jump instead of scrolling for visitors who ask their device for less motion.
Improved
* Grids with featured images need far fewer database queries.

= 2.4.1 (2027-01-02) =
Security
* Hidden custom fields (names that start with _) stay blank in grids made or last saved by an Author or Contributor, in templates, filters and sorting by a field. Grids made and last saved by Editors and Administrators still show them. Developers can change this with the new cgrid_allow_hidden_fields filter.
* A grid shows only posts, pages and public custom post types, the ones in the Post Type menu. Developers can add others with the new cgrid_post_types filter.
* Only published grids are shown. Pending, private and scheduled grids used to be visible to visitors.
* A grid placed inside its own items no longer loads itself without end.
* Values are escaped more strictly inside script and style tags, style and srcdoc attributes, and backtick strings in onclick. Images in data: links work only on image tags.

= 2.4.0 (2026-12-24) =
Improved
* The page no longer jumps while a grid loads. The items sit in rows right away, instead of in one long column until the script has run.
* The selected filter button has readable text on themes that do not style buttons.
* Photos with a width and height load only when they come near the window, after the first two rows. %img% adds both; photos added with %imgurl% load as before unless you add them. The new cgrid_eager_items filter changes how many items load their photos right away.
* Sort and filter buttons tell screen readers which one is on, and each set of buttons has a name.
* For visitors whose system is set to reduce motion, items change place at once instead of sliding.

Fixed
* On themes that don't use border-box sizing, items were 40px too wide: they stuck out of the page on phones, and fewer fit in a row than the columns setting asks for.

= 2.3.2 (2026-12-23) =
Security
* Template tag values are now escaped for the place they are used in (text, an attribute, a link or an onclick), and a value is never searched for more tags or shortcodes.
* %content% is left empty for a password protected post until the visitor has entered its password.

Changed
* A link built from a custom field with an unusual scheme (anything WordPress does not allow, such as javascript:) becomes #.
* A shortcode typed into a post title or custom field is shown as text instead of being run.

= 2.3.1 (2026-12-21) =
Fixed
* Grids stopped working on block themes (like Twenty Twenty-Five) in 2.2.0 and 2.3.0: items stacked one per row, and filters, sorting and Load more did nothing. The theme reformatted the script the plugin printed with each grid, which broke it. The grid code now loads from the plugin's own JavaScript file instead.
* A grid added to the page after it loads (by AJAX or in a popup) can be started with window.cinzaGridInit().

= 2.3.0 (2026-12-18) =
Added
* Load more: show only the first items of a grid, with a Load more button for the rest. Set how many to show at first, how many each click adds, and the button text.
* Infinite scroll: an option to load more items as the visitor scrolls to the end of the grid.
* After a click on Load more, keyboard focus moves to the first new item, and screen readers hear how many items are showing.

Changed
* Limit items on filter now follows the current sort order, and the grid no longer jumps while it animates.

= 2.2.0 (2026-12-18) =
Added
* Full documentation on the plugin page: every setting explained, template examples, CSS examples and a FAQ.
* Short help under each setting on the grid edit screen.
* `%slug%` is now listed among the template tags (it already worked).
* A "Cinza Grid guide" button in the Documentation box, next to the Isotope docs link.
* Meta Field (number) in Order by, to order posts by a number field such as a price or year.

Changed
* Tested with WordPress 7.2.
* Sort buttons sort numbers as numbers (9 before 10, prices and years in order) and text A to Z ignoring capitals.
* Filter buttons match a term by its name or its slug, and ignore capitals, spaces and punctuation, so labels like "Sci-Fi & Fantasy" and values that start with a digit, like years, work. Items get a `cgf-` class for each filter value; the old classes are still added, so existing CSS keeps working.
* Custom fields that hold a list (like ACF checkboxes) can be filtered by any of their values.
* The Query string option is now called Filter links, and it now controls both halves: updating the address on click and opening `#filter=` links. Links to a grid with the option off no longer filter it.
* Filter buttons no longer have an `id` attribute (it was repeated on pages with more than one grid).

Fixed
* Sort buttons did nothing on most page loads. When the page finished loading before the grid was set up (usual on a fast or cached page), the grid was created without its sort settings.
* Filtering on a custom field that holds a list, like an ACF checkbox field, caused a fatal error on PHP 8.
* Several setting labels on the edit screen pointed to the wrong field, so clicking them (or using a screen reader) went to "Order".

= 2.1.0 (2026-11-18) =
Added
* A Razorfrog box on the edit screen with links to get help and leave a review, and a list of our other free plugins. It replaces the Developers box.

= 2.0.2 (2026-11-14) =
Fixed
* The grid layout script no longer relies on jQuery Migrate (`jQuery(window).load` was removed in jQuery 3), so grids lay out correctly on sites that don't load it.
* The plugin's own stylesheets and scripts are now versioned with the plugin, so changes aren't served stale from caches after an update.

= 2.0.1 (2026-11-09) =
Fixed
* Saving a grid no longer breaks its item template. Since 1.2.2 the template was filtered on save, which turned quotes inside HTML attributes into `&apos;` (so `src="%imgurl('medium_large')%"` stopped working) and removed attributes like `decoding="async"`.
* Templates that were already saved with encoded quotes work again without being re-saved, for every meta tag that takes an argument and for PHP shortcodes.

Changed
* The template now follows the same rule as post and page content. Users who can post unfiltered HTML (administrators and editors) save it exactly as typed. Other users (authors and contributors) still get it filtered like their posts, now keeping the `decoding`, `loading`, `fetchpriority`, `srcset` and `sizes` image attributes.

= 2.0.0 (2026-10-30) =
Razorfrog is now the developer of Cinza Grid. Settings, layout and filtering work as before.

Changed
* The plugin author and links now point to Razorfrog (razorfrog.com).
* The plugin demo is now at razorfrog.com/cinza-grid.

Removed
* The Cinza button in the editor's Developers box.

= 1.3.0 (2026-10-30) =
Security release. Grid settings, layout and filtering work as before.

Changed
* Tested with WordPress 7.1.

Security
* Filter links in the page address (`#filter=`) now only accept filter class names.

= 1.2.5 (2026-07-02) =
Changed
* Encoded apostrophes are easier to read in the editor's skin field.
* Tested with WordPress 7.0.

Fixed
* Skin meta tags now work when apostrophes are encoded inside HTML attributes.

= 1.2.4 (2025-12-09) =
Changed
* Tested with WordPress 6.9.

Security
* Security fixes.

= 1.2.3 (2025-11-17) =
Changed
* Pages are now included in the Post Type list, and post types starting with `wpb_` are left out.

= 1.2.2 (2025-10-20) =
Security
* Fixed a stored cross-site scripting (XSS) issue by sanitizing and escaping output.

= 1.2.1 (2024-10-22) =
Changed
* Updated the sorting functions.
* Tested with WordPress 6.6.2.

= 1.2.0 (2024-05-22) =
Added
* `%[shortcode]%` skin meta tag.

Changed
* Optimized all skin meta tag functions.

= 1.1.9 (2024-04-08) =
Added
* Setting to limit the number of items shown when a filter is active.

Changed
* Tested with WordPress 6.5.

= 1.1.8 (2024-02-14) =
Changed
* Grids no longer have their own single page on the front end.
* Tested with WordPress 6.4.3.

= 1.1.7 (2023-12-21) =
Added
* Random order in the Order by setting.

Changed
* Tested with WordPress 6.4.2.

= 1.1.6 (2023-08-24) =
Changed
* Re-uploaded the plugin files to WordPress.org.

= 1.1.5 (2023-08-23) =
Added
* `%excerpt%` skin meta tag.

Changed
* Updated how the skin field is sanitized.

= 1.1.4 (2023-08-01) =
Fixed
* Filters now work with buttons that contain slashes.

= 1.1.3 (2023-06-28) =
Fixed
* Filters now work over multiple lines.

= 1.1.2 (2023-06-16) =
Changed
* Minor interface improvements.

= 1.1.1 (2023-05-03) =
Added
* `%img('size')%` and `%imgurl('size')%` skin meta tags.

Changed
* Checkboxes in the editor are now toggles.
* Updated the editor style, with accessibility improvements.
* Tested with WordPress 6.2.

Fixed
* Front-end style for mobile and one-column layouts.
* The front-end script now triggers Isotope correctly.

= 1.1.0 (2023-01-27) =
Changed
* Updated the website and demo links.
* Tested with WordPress 6.1.1.

= 1.0.9 (2022-12-11) =
Added
* Layout modes: fitRows and masonry.

Changed
* Grids no longer have single pages.
* The editor works better on smaller screens.

Fixed
* The "All" filter button placeholder.
* Filter buttons now accept the & character.

= 1.0.8 (2022-11-07) =
Changed
* Tested with WordPress 6.1.

= 1.0.7 (2022-10-20) =
Added
* Query string support for filters: one or more filters, scrolling to a section, and updating the page address as filters are clicked.
* Developers box in the editor.

Changed
* Updated the editor style.
* Updated the plugin's WordPress.org images.

Fixed
* PHP 8.0 compatibility fixes.

= 1.0.6 (2022-09-15) =
Added
* Full width setting.
* Filtering from the page address.
* `%slug%` skin meta tag.
* With Rank Math, grids are set to noindex, nofollow.
* New breakpoint styles.

Changed
* The Rank Math filters only run when Rank Math is active.
* Improved meta field validation.
* Improved the `%content%` skin meta tag.

= 1.0.5 (2022-07-20) =
Added
* Skin meta tag for the post content.

Changed
* Transitions take 0.4 seconds.

Fixed
* Style fixes.

= 1.0.4 (2022-07-15) =
Fixed
* Dynamic front-end style.
* JavaScript console errors.
* Filter tags on grid items.
* Filters by meta field and taxonomy.

Removed
* A duplicated Metafizzy script.
* Skin debug text for queries.

= 1.0.3 (2022-07-14) =
Added
* Query settings: number of items, order by meta field, taxonomy and taxonomy terms.

= 1.0.2 (2022-07-14) =
Added
* Validation for filters and sorting.

Fixed
* Breakpoints.

= 1.0.1 (2022-07-13) =
Added
* Settings for breakpoints, columns, minimum height and spacing.

Changed
* Updated the editor and front-end style.

Fixed
* The CSS class of single grid items.
* The skin meta tag function.

= 1.0.0 (2022-06-29) =
First stable release.

Added
* Works with any post type and order.
* Skin with meta tags for post details: title, URL, featured image (image or URL), date (any format), taxonomy (plain text, with links and/or separators) and any meta field.
* Sort buttons that sort by the content of an element in the skin, chosen by its CSS class.
* Filter buttons that filter by the content of an element in the skin.

= 0.0.6 (2022-06-01) =
Changed
* Tested with WordPress 6.0.

= 0.0.5 (2022-05-25) =
Fixed
* Custom post type and shortcode fixes.

= 0.0.4 (2022-05-25) =
Changed
* Interface improvements.

= 0.0.3 (2022-05-18) =
Added
* Skin meta tags for custom fields and taxonomy.

= 0.0.2 (2022-05-17) =
Added
* Skin meta tags for title, URL and date (default and custom format).

= 0.0.1 (2022-05-13) =
First beta release.

== Upgrade Notice ==

= 2.4.2 =
Fixes filter buttons, filter links, sorting and template tags. If a grid is set to order by ID, its order will change: it used to order by date.

= 2.4.1 =
Security release. Please update. If a grid is pending, private or scheduled, publish it so visitors can see it. Hidden custom fields (names that start with _) now need a grid made and saved by an Editor or Administrator.

= 2.4.0 =
Grids no longer make the page jump while loading, photos further down load later, and filter buttons tell screen readers which one is on.

= 2.3.2 =
Security release. Template tag values are escaped for where they are used, and password protected posts no longer show their content in a grid. Please update.

= 2.3.1 =
Fixes grids on block themes, where 2.2.0 and 2.3.0 showed one item per row and filters, sorting and Load more did nothing.

= 2.3.0 =
Adds Load more and infinite scroll. Grids look the same until you set Load more.

= 2.2.0 =
Full documentation, number-aware sorting and more reliable filter buttons. If you link to filtered grids (#filter=), turn on Filter links in those grids.

= 2.0.1 =
Fixes grid templates breaking when a grid is saved (images showing the placeholder instead of the photo).

= 2.0.0 =
Razorfrog is now the developer of Cinza Grid. No changes to settings or behavior.
