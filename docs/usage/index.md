# Usage

Edits the fields of a page in a dialog, like Kirby's dialog for new pages. It suits a related record, such as the author of a book: change a value, save and go on where you were.

The plugin only provides the dialog. Fields, buttons and other plugins decide when to open it. [Kirby Open Option](https://github.com/grommasdietz/kirby-option-open), which Composer installs with it, adds the `open: dialog` option to lists, pickers, buttons and the tags in tables.

---

## Drawer or dialog

| Way                                                   | Opens in                                                            | Shows                                                 |
| ----------------------------------------------------- | ------------------------------------------------------------------- | ----------------------------------------------------- |
| Down the tree, from a list to a page and its subpages | [Drawer](https://github.com/grommasdietz/kirby-model-drawer#readme) | The whole page with its tabs                          |
| Across to a related page                              | Dialog                                                              | The fields of the page, without its own related pages |

Related pages link to each other in both directions, so drawers would pile up without end. The dialog has no further links, so there is only one at a time.

---

## Opening the dialog

The dialog has the path of the page view with `/edit` at the end. Open it wherever Kirby accepts a dialog, such as the `dialog` option of a button:

```yaml
buttons:
  author:
    type: buttons
    buttons:
      - text: "{{ page.author.toPage.title }}"
        icon: users
        dialog: "pages/{{ page.author.toPage.panel.id }}/edit"
```

The same works in Panel code:

```js
this.$panel.dialog.open("pages/authors+ada/edit");
```

The button “Open” in the dialog leads to the page view. The listener `expand` can open the page elsewhere, such as in a drawer:

```js
this.$panel.dialog.open("pages/authors+ada/edit", {
  on: {
    expand: () => {
      this.$panel.dialog.close();
      this.$panel.drawer.open("pages/authors+ada");
    }
  }
});
```

Hide the button with the `expand` query parameter:

```js
this.$panel.dialog.open("pages/authors+ada/edit", {
  query: { expand: false }
});
```

---

## Behavior

### Buttons in the header

A field that the page shows as a button in its header is a button in the header of the dialog as well, such as the field `phase` of [kirby-field-state](https://github.com/grommasdietz/kirby-field-state#readme) with this blueprint:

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

Another plugin can add its field type with `PageCreateDialogController::$fieldTypes`, as [kirby-field-state](https://github.com/grommasdietz/kirby-field-state#readme) does. It then works in both dialogs. `PageEditDialogController::$buttonTypes` does the same for the component of a button in the header.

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

## Limitations

> [!IMPORTANT]
> The plugin extends the internal Panel component `k-form-dialog`. Test it again after every Kirby update.

- Files, users and the site have no dialog yet
- A condition on a field outside the dialog counts as it was when the dialog opened

---

Next: Read the [architecture](./architecture.md)
