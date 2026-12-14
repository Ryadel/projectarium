=== Projectarium ===
Contributors: neilgaiman
Tags: portfolio, projects, case studies, products, jetpack
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Portfolio data for your theme: your own products and the work you do for clients, with fields, taxonomies, REST API and a Jetpack migration.

== Description ==

Projectarium stores your portfolio and leaves the presentation to your theme. It handles two kinds of projects: **products** you make and maintain, and **custom solutions** you built for a client.

**Projects**

* A Projects content type with types, technologies and clients.
* Fields for what a portfolio page usually shows: label, lead, platforms, version and release date, license, languages, website and repository, trial version, link buttons in the order you choose (download, store pages, documentation…), an optional "Fork me on GitHub" ribbon, related projects and articles. Solutions also have the client, what was done, and a quote.
* Clients with logo, website, sector and description, reused across solutions. They have no public pages.
* A logo for each project, besides its images.
* Status (active or legacy), featured projects and manual order.
* Related projects picked by relevance: same client or sector, project types, technologies (the rare ones count more), platforms. The ones you choose come first.
* Every field is available in the block editor, in the classic editor (Classic Editor plugin) and in the REST API.

**Fully customizable**

Projectarium never decides how your portfolio looks. Pick the way that suits you, or mix them:

* **Blocks, no code.** Build project pages and lists with any block. Paragraphs, headings, buttons and images can show a project field (block bindings), and you can edit simple fields right in the block. The **Projects (Query Loop)** block filters by kind, status and featured projects. **Project Links** and **Project List** show the link buttons and list fields. Three patterns get you started.
* **Templates.** The HTML of the details box and of the blocks comes from small templates. Copy one to a `projectarium` folder in your theme and change it. The settings page tells you when a copy is older than the plugin's.
* **PHP API.** A theme declares `add_theme_support( 'projectarium' )` and reads ready-made data, such as `projectarium_get_projects()` and `projectarium_get_project()`. The plugin then prints nothing on the front end.

**Logo walls**

The **Logo Wall** block shows the logos of your clients, products and solutions, for example on the home page: in a grid with as many logos per row as you want, or in rows that scroll by themselves. Wide and square logos are sized to look alike (same area), and empty margins inside the images are cut. Colours: original, grey with colour on hover, or one colour for dark and light backgrounds. A client or project appears by itself as soon as it has a logo; switch off **Show in logo walls** to keep one out. **Copy HTML** gives static HTML for another site or a newsletter. Also as the `[projectarium_logo_wall]` shortcode and the `projectarium_logo_wall()` function.

Without any of these, each project page shows a details box after its content, and the **Projects** and **Project Details** blocks are ready to use, with minimal CSS.

**Portfolio index**

Pick a page as the portfolio index. The archive of the content type redirects to it, and its filters (products or solutions, type) use readable query parameters.

**Multilingual with Polylang**

Projects, types, technologies and clients are translatable. Fields that do not depend on the language, such as the version or the repository, stay in sync across translations. A project is listed only in the languages it is written in.

**Migration from Jetpack Portfolio**

Move your Jetpack portfolio projects to Projectarium in place: same IDs, same URLs, same translations, with their types, tags, menus and Yoast SEO data. Try it first with a dry run; you can go back at any time.

== Installation ==

1. Install and activate Projectarium.
2. Go to **Projectarium > Settings** to choose the portfolio index page and the URL bases.
3. If you used Jetpack Portfolio, run the migration from the same page or with WP-CLI.

== Frequently Asked Questions ==

= Does it work with my theme? =

Yes. Without theme support, each project page shows a details box after the content, and you can use the Projects block on any page. Themes that support Projectarium present the data in their own way.

= How do I change the HTML of the details box or of the blocks? =

Copy the template from the plugin's `templates` folder to a `projectarium` folder in your theme (for example `my-theme/projectarium/details.php`) and edit it. Each template documents what it receives. The guide is in [docs/customization.md](https://github.com/Ryadel/projectarium/blob/main/docs/customization.md).

= Can I lay out the projects with my own blocks? =

Yes. Insert **Projects (Query Loop)** and put any block inside it, or start from the **Portfolio** patterns. Bind a paragraph, heading, button or image to a project field from **Attributes** in the block settings. When a project page already shows project data with blocks, the automatic details box is left out.

= How does a theme support Projectarium? =

It declares `add_theme_support( 'projectarium' )` and reads the projects with the functions in `includes/functions.php`, for example:

`projectarium_get_projects( array( 'kind' => 'product', 'featured' => true ) );`

Each project comes back as an array with every field, already normalized and in the current language.

= How do I migrate from Jetpack Portfolio? =

Back up your site first. Then use **Projectarium > Settings > Migration from Jetpack**, or WP-CLI:

`wp projectarium migrate-jetpack --dry-run`
`wp projectarium migrate-jetpack --disable-jetpack-portfolio`

Projects keep their IDs and URLs. `--solutions=<slugs>` marks some projects as custom solutions, `--meta-map=_subtitle:lead` copies an existing field into a Projectarium one, and `--revert` goes back to Jetpack.

= How are the related projects chosen? =

The ones you pick in the editor come first, in your order. The remaining places go to the other projects of the same kind that have most in common with it: the same client or client sector, project types, technologies (a technology used by few projects counts more than one used by all) and platforms. A project with nothing in common is never shown, so the list can be shorter, or empty. Products keep the order of earlier versions: same type first, then the other open source products. Themes can change the weights with the `projectarium_related_weights` filter, and show only the chosen projects with `projectarium_related_fill`.

= How are the logos of a logo wall sized? =

Each logo gets the area of a square as high as the chosen height: a wide logo is lower and longer, a square one fills the height, a tall one keeps the height. With **Normalization** at 0 all logos have the same height instead. The empty margins of PNG, JPEG, GIF and WebP images (transparent, or of the colour of the corners) are measured once and cut; SVG logos are sized from their `viewBox`. For the logos uploaded before, `wp projectarium logo-wall --measure` measures them all at once. A project without a logo is left out, or shown with its main image (**Project without a logo**). The one-colour modes work best with logos on a transparent background.

= What happens to a project that is not translated? =

With Polylang, it is shown only in its own language, like any other translated content. A theme can show it in the other languages too with the `projectarium_language_fallback` filter.

= What happens to my data if I delete the plugin? =

By default, projects, terms and fields stay in the database: they are your content. Only the settings of the plugin are deleted. To remove everything, turn on **Delete every project, project type, technology and client when the plugin is deleted** in **Projectarium > Settings** before deleting it.

== Screenshots ==

1. The Projects list, with kind, featured, status and year columns, and a filter by kind.
2. The project fields in the block editor: the Projectarium sidebar.
3. Projectarium > Settings: index page, URL bases and the migration from Jetpack.
4. The details box on a project page, with a theme that does not support Projectarium.
5. The Projects block on the portfolio index page, with the same theme.

== Changelog ==

= 1.4.0 =
* New Logo Wall block, `[projectarium_logo_wall]` shortcode and `projectarium_logo_wall()` function: the logos of the clients, products and solutions (all, by project type or technology, or chosen by hand), in a grid (2 to 12 per row, wrapping on narrow screens) or in 1 to 3 rows that scroll (speed, direction, pause under the mouse; still with reduced motion). Logos sized by area (normalization from same height to same area), empty margins cut, colour modes, names, links to the project page or the client website. The template `logo-wall` can be overridden; `projectarium_get_logo_wall()` returns the data only.
* Copy HTML: in the block settings, the static HTML of the wall with inline styles and full addresses, for other sites and newsletters.
* New Logo field for projects, and Show in logo walls (on by default) for projects and clients: off keeps a confidential project or client out of every wall. Both in the block editor, the classic editor and the REST API (`logo`, `logo_wall` in the normalized project, `logo_wall` in the clients).
* WP-CLI: `wp projectarium logo-wall` lists the logos of a wall with their size; `--measure` measures the margins of every logo again.
* Related projects by relevance. When a project has no related projects chosen in the editor, or fewer than the theme shows, the other projects of the same kind and language are ranked by what they have in common: the same client (weight 6), the same client sector (3, ignoring case and accents), each project type (4), each technology (2, times its rarity: a technology used by every project counts about a third of one used only by these two), each platform (1, ignoring case and accents). Projects with nothing in common are left out: a list can now be shorter than before, or empty, instead of showing unrelated projects. On equal relevance: active projects first, then the newest release, then the latest published.
* The related projects chosen in the editor come first and in their order, as before, but no longer leave the other places empty: the most relevant projects fill them. The `projectarium_related_fill` filter (return false) shows only the chosen ones.
* Products keep the related projects of 1.3: active products sharing a type, then, for an open source product, the other open source ones.
* New filter `projectarium_related_weights`: the weights per kind (`client`, `sector`, `type`, `type_any`, `technology`, `platform`, `open_source`, `legacy`), for example to suggest legacy projects or to rank products by technology too. `projectarium_get_related()` and the `projectarium_related` filter do not change; a related project chosen with `update_post_meta()` is seen at once, in the same request.

= 1.3.1 =
* Link buttons conversion: every write is read back. A project is changed only once the record of the conversion holds its lists, and marked as converted only once its new list is written. A project that could not be written stays to do: the command reports it, and the conversion runs again by itself ten minutes later. A conversion cut short also resumes on a later request.
* Only projects already in the new form are left out of a conversion: the ones created with 1.3 or later (also after a revert) and the ones whose list of link buttons was changed. Saving a project without touching its list no longer marks it as converted.
* `wp projectarium migrate-link-buttons --revert` puts back only the lists that are still as the conversion wrote them, comparing the lists themselves (after a 1.3.0 conversion, the list written is worked out again from the list before and the old buttons): a list changed after it stays as it is. A list that could not be put back keeps its project marked and in the record, so the revert can be run again; a list emptied on purpose after the conversion is not taken for one already put back.
* One conversion or revert at a time, the automatic one and `wp projectarium migrate-link-buttons` alike: while another one runs, the command changes nothing and says so. Each project is written in one database transaction that first checks the turn: a run that stays still for more than ten minutes can lose its turn, and then writes nothing more; a run stopped halfway through a project leaves that project as it was. A project whose write lost the database connection (WordPress reconnects, but the write is gone) is written again, up to three times; then it is reported as not done, and stays to do or in the record of the revert.
* Once a revert has started, even one cut short, the conversion no longer runs by itself: only `wp projectarium migrate-link-buttons` converts again. An automatic run that was waiting while a revert finished changes nothing.
* Project Links blocks made before 1.3 (the 1.2 "Project page" pattern has two: buttons in the heading, official links among the details) no longer show the same buttons twice: the first one shows the link buttons, the other one the trial version only, or nothing.

= 1.3.0 =
* Link buttons: the main button, the second button and the official links are now one list of buttons, as many as you need, in the order you choose (move up, move down). The first one is the main button. Each has a label, an address, an optional type and "Open in a new tab".
* The projects made before are converted by themselves after the update: their buttons first, then their official links (in a new tab when they lead to another site). A project with official links and no buttons of its own gets the buttons a theme usually showed before them (source code, website), so its page does not change. `wp projectarium migrate-link-buttons` shows what changes (`--dry-run`) and can put the lists back (`--revert`).
* "Fork me on GitHub" ribbon: a project with a repository on github.com can show the classic ribbon in the top right corner of its page. Themes with portfolio support print it with `projectarium_github_ribbon()`; it has its own template.
* Project Links block: shows all buttons, the link buttons only or the trial version only. Blocks saved with the old choices keep working. The project facts pattern no longer repeats the buttons of the project header.
* For themes: the normalized project has `buttons` and `github_ribbon`; `cta` now holds every link button and `links` is empty.
* Block editor: the project fields have a sidebar of their own, Projectarium (its icon in the toolbar, also in the Options menu), with one collapsible section per group; the document settings keep a short summary (kind, status, link buttons) with a button that opens it. Link buttons are compact cards with their number, text and address, opened with a click, and icons to move or remove them; the image treatment options are on two columns; the date fields explain the accepted forms only when a date is not valid.
* Tested up to WordPress 7.2.

= 1.2.0 =
* Classic editor support: with the Classic Editor plugin, the project fields are in meta boxes with the same groups and controls as the block editor panels, saved with the same checks. Only the fields changed in the form are saved, so a value saved meanwhile in another tab is kept. Addresses already saved as relative links (/guide/) no longer block the form. The block editor keeps its panels and does not show the boxes twice.
* Easier to find in the admin: the menu is called Projectarium and has its logo; the project list, the classic editor, the types, technologies, clients and settings have a header with the version and links to the settings and the guide; the boxes and panels of the editors start with "Projectarium ·".
* The project fields no longer show up as raw keys in the Custom Fields box.
* "Card link" is now "Card destination", with a clearer help: empty, the cards open the project page; filled in, they lead to that address.
* Editor groups renamed: Card, Project details, Links and buttons.
* Italian translation: "card" instead of "scheda" for the project cards, and "Attività svolte" for what was done for a client.

= 1.1.0 =
* Fully customizable: the HTML of the details box and of the blocks comes from templates a theme can override, with a version check in the settings.
* Block bindings: paragraphs, headings, buttons and images can show any project field, and edit the simple ones.
* New blocks: Project Links (buttons and official links) and Project List (platforms, technologies, types, clients, what was done).
* Projects (Query Loop): a Query Loop of projects with kind, status and featured filters.
* Patterns: a grid of projects, a project header and project facts.
* The automatic details box is left out when the project page already shows project data with blocks.

= 1.0.1 =
* Jetpack migration: the record of what changed is saved before each change, so an interrupted migration can always be reverted completely. The revert reports success only when everything is back.

= 1.0.0 =
* First release: projects with types, technologies and clients, fields in the editor and REST API, PHP API for themes, blocks for other themes, index page, Polylang support, migration from Jetpack Portfolio.
