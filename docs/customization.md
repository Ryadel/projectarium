# Customizing Projectarium

Projectarium stores the portfolio; how it looks is up to you. There are three ways to change it, from no code to full
control, and they can be mixed.

| Way | For | What you change |
|---|---|---|
| [Blocks](#blocks) | site owners | project pages and lists, built in the editor with any block |
| [Templates](#templates) | theme developers | the HTML of the details box and of the plugin blocks |
| [PHP API](#php-api) | theme developers | everything: the theme reads the data and prints its own HTML |

## Blocks

### Block bindings

Paragraphs, headings, buttons and images can take their value from a project field. In the editor, select the block,
open **Attributes** in the block settings and choose a **Project field**. On a project page the value is the project's;
inside a Query Loop of projects, each item shows its own.

The fields are `text` (card text), `lead`, `tag` (label), `kind`, `status`, `type`, `technologies`, `platforms`, `year`,
`first_release`, `version`, `version_date`, `version_url`, `usage`, `license`, `languages`, `url` (project link),
`website_url`, `repository_url`, `client`, `client_url`, `client_sector`, `cta_label`, `cta_url` (first link button),
`cta2_label`, `cta2_url` (second link button), `trial_label`, `trial_url`, `quote_text`, `quote_author`, `quote_role`, `image_wide_id`, `image_wide_url` and
`image_wide_alt`. Values are in the language of the project.

Simple text fields (lead, card text, label, version, license, URLs…) can be edited right in the block while you edit
the project. In a Query Loop they are read-only, as with the fields of WordPress.

In code, a bound paragraph looks like this:

```html
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"projectarium/field","args":{"key":"lead"}}}}} -->
<p></p>
<!-- /wp:paragraph -->
```

### Projects (Query Loop)

**Projects (Query Loop)** in the inserter is a Query Loop already set to projects. Lay out each item with any block
(featured image, title, bound paragraphs, Project Links…). The block settings add three filters: kind (products or
custom solutions), status (active or past) and featured projects only. They also work in the editor preview.

### Project Links and Project List

Some fields are lists, so they do not fit a single paragraph or button:

- **Project Links**: the link buttons of a project, in their order, then its trial version, with the classes of the
  Buttons block, so they look like the theme's buttons: the first is filled, the others are outlined. Show all, the
  link buttons only or the trial version only.
- **Project List**: platforms, technologies, project types, clients or what was done, as a list or on one line.

Both use the project of the page or of the Query Loop item, or a project you choose. They print nothing when the
field is empty. Technologies, types and clients are taxonomies, so the standard **Terms** block works too.

### Logo Wall

The logos of the clients and of the projects, for a home page or a landing page. A client or project is shown when
it has a logo (clients: **Logo** in Projects > Clients; projects: **Logo** in the Card panel) and **Show in logo
walls** is on (the default). Options:

- **Logos**: clients, custom solutions, products (any mix); a project type, a technology, the status; or only the
  clients and projects you choose. Order: newest first (a client by its newest solution), name, the Order attribute,
  random, or as chosen. A project without a logo is left out, or shown with its main image.
- **Layout**: a grid with 2 to 12 logos per row (narrow screens wrap), or 1 to 3 rows scrolling to the left, to the
  right or in turn, with a speed in pixels per second and a pause under the mouse. With reduced motion (system
  setting) the rows stand still.
- **Size**: the height of a square logo and the normalization: 0 gives every logo the same height, 50 the same area
  (default), so a wide logo is lower and longer. Empty margins in the images are cut.
- **Colour**: original, grey with colour on hover, one dark colour, one light colour (the last two for logos on a
  transparent background).
- Names under the logos, links (project page, client website), a title.

**Copy HTML** (block settings) puts on the clipboard the static HTML of the wall: a table with inline styles and full
image addresses, for another site or a newsletter. It does not scroll, and the grey logos stay grey.

The same wall in PHP, or as a shortcode in the classic editor and in widgets:

```php
echo projectarium_logo_wall( array( 'source' => 'clients', 'mode' => 'scroll', 'height' => 40, 'color' => 'grey' ) );
```

```
[projectarium_logo_wall source="clients,solutions" columns="5" height="56" color="grey"]
```

The arguments are documented in `includes/functions.php`. `projectarium_get_logo_wall( $args )` returns the logos
with their normalized size, for a theme that prints its own HTML, and the `projectarium_logo_wall_entries` filter
changes the list. The style (handle `projectarium-logo-wall`) is loaded also with theme support, since the wall is
placed on purpose; a theme with its own styles can dequeue it. WP-CLI: `wp projectarium logo-wall` lists the logos and
their size; `wp projectarium logo-wall --measure` measures again the margins of every logo.

### Patterns

The **Portfolio** category of the pattern inserter has a grid of projects, a project header (label, title, lead,
buttons) and project facts (version, license, platforms, technologies). They are a starting point: change,
move or remove any block.

### The details box

Themes without portfolio support show a details box after the content of each project. It is left out when the
project content or the block template already shows project data with blocks (a Projectarium block or a bound
block). The `projectarium_details_box` filter decides in the other cases:

```php
add_filter( 'projectarium_details_box', '__return_false' );
```

### The "Fork me on GitHub" ribbon

A project whose repository is on github.com can show the classic ribbon: turn on **Show the "Fork me on GitHub"
ribbon** in the Links and buttons group. Themes without portfolio support get it at the top of the page, in the top
right corner (filter `projectarium_github_ribbon` to leave it out). Themes with portfolio support print it where they
want with `projectarium_github_ribbon()`, and style the class `github-fork-img`, the one of the classic ribbon
snippets.

## Templates

The details box and the plugin blocks print their HTML through small templates in the plugin's `templates/` folder:

| Template | Prints |
|---|---|
| `details.php` | the details box (Project Details block and the box after the content) |
| `projects.php` | the list of the Projects block |
| `card.php` | one project in that list |
| `links.php` | the Project Links block |
| `list.php` | the Project List block |
| `github-ribbon.php` | the "Fork me on GitHub" ribbon of a project |
| `logo-wall.php` | the Logo Wall block, shortcode and function |

To change one, copy it to a `projectarium` folder in your theme (child theme first, then parent theme) and edit the
copy:

```
wp-content/themes/my-theme/projectarium/details.php
```

Each template receives `$args`, described in its header: the normalized project (`$args['item']`, the same array as
`projectarium_get_project()`) and what that template needs (rows, links, values, options). Escape what you print, as
the plugin's templates do. Inside a template, `projectarium_get_template( $name, $args )` returns the HTML of another
one, for example a card.

Each template has a `Version:` header. **Projectarium > Settings** lists the copies in the active theme and flags those
older than the plugin's, so you know when to compare them.

Two filters work without copying files:

```php
// Use another file.
add_filter( 'projectarium_template', function ( $path, $name, $args ) {
	return $path;
}, 10, 3 );

// Change the final HTML.
add_filter( 'projectarium_template_html', function ( $html, $name, $args ) {
	return $html;
}, 10, 3 );
```

The rows of the details box can also be changed with `projectarium_detail_rows`.

## PHP API

A theme that presents the portfolio itself declares it:

```php
add_theme_support( 'projectarium' );
```

The plugin then prints nothing on the front end (no details box, no stylesheet), apart from the blocks placed on
purpose. The theme reads ready-made data, already normalized and in the current language, and prints its own HTML:

```php
foreach ( projectarium_get_projects( array( 'kind' => 'product', 'featured' => true ) ) as $project ) {
	printf( '<h3><a href="%s">%s</a></h3>', esc_url( $project['url'] ), esc_html( $project['title'] ) );
}
```

Other functions: `projectarium_get_project()`, `projectarium_get_related()`, `projectarium_get_types()`,
`projectarium_get_clients()`, `projectarium_index_url()`, `projectarium_is_index()`, `projectarium_query_vars()`,
`projectarium_current_filter()`, `projectarium_logo_wall()`, `projectarium_get_logo_wall()`. Their documentation is in `includes/functions.php`. Strings are not escaped: escape
them for their context.

A normalized project can be changed for every consumer with the `projectarium_item` filter.

### Related projects

`projectarium_get_related( $post, $number )` returns the projects chosen in the editor, in their order, then the other
projects of the same kind and language by relevance, up to `$number`. Projects with nothing in common are left out, so
the list can be shorter than `$number`, or empty: plan the space for that (for example, show an invitation instead).

The relevance adds up, per candidate:

| Key           | Counts                                                              | Solutions | Products |
|---------------|---------------------------------------------------------------------|-----------|----------|
| `client`      | each client in common                                               | 6         | 0        |
| `sector`      | the clients share a sector (same text, any case and accents)        | 3         | 0        |
| `type`        | each project type in common                                         | 4         | 0        |
| `type_any`    | at least one project type in common (once)                          | 0         | 2        |
| `technology`  | each technology in common, times its rarity (1 down to about 0.3)   | 2         | 0        |
| `platform`    | each platform in common (same text, any case and accents)           | 1         | 0        |
| `open_source` | both open source, only when nothing else is in common               | 0         | 1        |
| `legacy`      | multiplies the score of a legacy project (0 = never suggested)      | 1         | 0        |

On equal relevance: active projects first, then the newest release, then the latest published (the manual
order does not count). The product weights give the related products of the earlier versions (same type first, then
the other open source products, active only).

```php
// Solutions: technologies count as much as the project types.
add_filter( 'projectarium_related_weights', function ( $weights, $kind ) {
	if ( 'solution' === $kind ) {
		$weights['technology'] = 4;
	}
	return $weights;
}, 10, 2 );

// Only the related projects chosen in the editor, when there are any.
add_filter( 'projectarium_related_fill', '__return_false' );
```

The final list can still be changed with the `projectarium_related` filter.
