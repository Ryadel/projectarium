# Projectarium

Portfolio data for WordPress themes: your own products and the work you do for clients, with the fields, taxonomies
and REST API a theme needs to present them. The plugin stores the data; the theme decides how it looks.

- Projects with types, technologies and clients; fields in the block editor, in the classic editor (Classic Editor
  plugin) and in the REST API.
- Fully customizable: block bindings for every field, a Query Loop of projects, blocks and patterns for site owners;
  templates a theme can override; a PHP API for themes that print everything themselves. See
  [docs/customization.md](docs/customization.md).
- Related projects by relevance (client, sector, types, technologies weighted by rarity, platforms), after the ones
  chosen in the editor.
- Logo walls: the logos of clients, products and solutions, sized to look alike, in a grid or scrolling, with a
  "Copy HTML" for other sites (Logo Wall block, `[projectarium_logo_wall]`, `projectarium_logo_wall()`).
- A portfolio index page with readable filters.
- Polylang: translatable projects and terms, language-independent fields kept in sync.
- In-place migration from Jetpack Portfolio (same IDs and URLs), with a dry run and a way back.

See [readme.txt](readme.txt) for the details and the FAQ.

## Requirements

WordPress 6.8 or later, PHP 7.4 or later.

## License

[GPLv2 or later](license.txt).

Projectarium is developed by [Ryadel](https://www.ryadel.com/).
