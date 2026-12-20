# Kirby Model Dialog

Edit the fields of a page in a dialog in the [Kirby CMS](https://getkirby.com) Panel, like Kirby's dialog for new pages. Editors change a value of a related page, save and go on where they were.

## Requirements

- Kirby 6.0.1 or later in the Kirby 6 series
- PHP 8.3+

## Installation

```bash
composer require grommasdietz/kirby-model-dialog
```

> [!TIP]
> For a manual install, download the **Source code (zip)** archive of a GitHub release and copy it to `site/plugins/kirby-model-dialog`.

## Quickstart

The dialog has the path of the page view with `/edit` at the end. Open it wherever Kirby accepts a dialog, such as in Panel code:

```js
this.$panel.dialog.open("pages/notes+idea/edit");
```

The plugin only provides the dialog. [Kirby Blueprint Open](https://github.com/grommasdietz/kirby-blueprint-open) adds `open: dialog` to the lists, pickers and buttons of blueprints.

### Documentation

- [Usage](docs/usage/index.md): Drawer or dialog, opening the dialog and its behavior
- [Architecture](docs/usage/architecture.md): How the plugin builds on Kirby

All guides, including [contributions](docs/contributions/index.md) and [maintenance](docs/maintenance/index.md), are listed in the [documentation](docs/index.md).

---

## Project information

- [Changelog](CHANGELOG.md)
- [Security policy and reporting](SECURITY.md)
- [Contributing](CONTRIBUTING.md)

---

## License

[MIT](LICENSE.md) © 2026 Grommas Dietz
