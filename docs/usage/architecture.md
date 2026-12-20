# Architecture

- `PageEditDialogController` extends Kirby's `PageDialogController` and reads the fields and values from the controller of the page view
- After saving, the event `model.update` names the page with its `path`, as a save in a drawer does. Lists, pickers and tags load again, and the view does not, as this would close the drawers
- `k-page-edit-dialog` extends `k-form-dialog` with the title, the buttons and the button “Open”. It provides itself as `modelDialog`, so that a button knows where it is. When one sends `model.update`, the dialog loads its fields again and keeps what was typed

---

Next: Continue with [Contributions](../contributions/index.md)
