# Kirby Model Dialog

Edits the fields of a page in a dialog, like Kirby's dialog for new pages. It suits a related record, such as the client of a project: change a value, save and go on where you were.

The plugin only provides the dialog. Fields, buttons and other plugins decide when to open it. In this project, [kirby-open](https://github.com/grommasdietz/kirby-open#readme) adds the `open: dialog` option to lists, pickers, buttons and the tags in tables.

## Requirements

- Kirby 6.0.1 or later, below 7. Checked against Kirby 6.0.2
- PHP 8.3 or later

## Installation

The repository is private for now. Add it to the `composer.json` of the site and require the plugin:

```bash
composer config repositories.kirby-model-dialog vcs https://github.com/grommasdietz/kirby-model-dialog
composer require grommasdietz/kirby-model-dialog:dev-main
```

Composer suggests these plugins, which work together with this one:

- [kirby-open](https://github.com/grommasdietz/kirby-open#readme): Adds `open: dialog` to lists, pickers, buttons and tags in tables

---

## Drawer or dialog

| Way                                                   | Opens in                                                            | Shows                                                 |
| ----------------------------------------------------- | ------------------------------------------------------------------- | ----------------------------------------------------- |
| Down the tree, from a list to a page and its subpages | [Drawer](https://github.com/grommasdietz/kirby-model-drawer#readme) | The whole page with its tabs                          |
| Across to a related page                              | Dialog                                                              | The fields of the page, without its own related pages |

Related pages link to each other in both directions, so drawers would pile up without end. The dialog has no further links, so there is only one at a time.

---

## Usage

The dialog has the path of the page view with `/edit` at the end. Open it wherever Kirby accepts a dialog, such as the `dialog` option of a button:

```yaml
buttons:
  client:
    type: buttons
    buttons:
      - text: "{{ page.client.toPage.title }}"
        icon: users
        dialog: "pages/{{ page.client.toPage.panel.id }}/edit"
```

The same works in Panel code:

```js
this.$panel.dialog.open("pages/office+clients+acme/edit");
```

The button “Open” in the dialog leads to the page view. The listener `expand` can open the page elsewhere, such as in a drawer:

```js
this.$panel.dialog.open("pages/office+clients+acme/edit", {
  on: {
    expand: () => {
      this.$panel.dialog.close();
      this.$panel.drawer.open("pages/office+clients+acme");
    }
  }
});
```

Hide the button with the `expand` query parameter:

```js
this.$panel.dialog.open("pages/office+clients+acme/edit", {
  query: { expand: false }
});
```

---

## Behavior

### Buttons in the header

A field that the page shows as a button in its header is a button in the header of the dialog as well, such as the field `phase` of [kirby-state-field](https://github.com/grommasdietz/kirby-state-field#readme) with this blueprint:

```yaml
buttons:
  - status
  - phase
```

- The button saves at once, as in the view and the drawer. “Cancel” does not undo it
- What was typed in the dialog stays, also if the new value shows other fields
- All other buttons of the page are left out, such as `status`, `preview` or `settings`. They lead away or open a dialog, which would take the place of this one

### Fields

The dialog shows all fields of the page that Kirby allows in its dialog for new pages, and `headline` and `textarea`. They keep their order, width and conditions, but no tabs.

Pickers, structures, layouts, blocks and other fields that open dialogs or drawers are left out. The Panel only keeps the last dialog, so the form would be gone when the choice comes back. A `textarea` has no toolbar for the same reason.

Another plugin can add its field type with `PageCreateDialogController::$fieldTypes`, as [kirby-state-field](https://github.com/grommasdietz/kirby-state-field#readme) does. It then works in both dialogs. `PageEditDialogController::$buttonTypes` does the same for the component of a button in the header.

### Saving

- The dialog saves at once, like all dialogs of Kirby. The drawer or view behind it keeps its own unsaved changes
- It shows the unsaved changes of its fields and saves them as well
- It only saves its own fields. Unsaved changes in other fields of the page stay unsaved
- An invalid value keeps the dialog open and the message names the field
- “Open” takes what was typed along as unsaved changes of the page
- Escape and “Cancel” close the dialog without saving

### Read-only

Without the permission to update the page, or while another user edits it, the fields are read-only and the dialog says why. “Open” still leads to the page.

---

## How it works

- `PageEditDialogController` extends Kirby's `PageDialogController` and reads the fields and values from the controller of the page view
- After saving, the event `model.update` names the page with its `path`, as a save in a drawer does. Lists, pickers and tags load again, and the view does not, as this would close the drawers
- `k-page-edit-dialog` extends `k-form-dialog` with the title, the buttons and the button “Open”. It provides itself as `modelDialog`, so that a button knows where it is. When one sends `model.update`, the dialog loads its fields again and keeps what was typed

---

## Tests

`composer test:checks` runs [tests/dialog.php](tests/dialog.php), which is part of `composer verify`. It creates a temporary site and checks the fields, conditions, buttons, saving, unsaved changes, locks, permissions and languages.

---

## Limitations

> [!IMPORTANT]
> The plugin extends the internal Panel component `k-form-dialog`. Test it again after every Kirby update.

- Files, users and the site have no dialog yet
- A condition on a field outside the dialog counts as it was when the dialog opened

## License

[GD Commercial Plugin License](LICENSE.md) © 2026 Grommas Dietz
