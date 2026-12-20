<?php

namespace GrommasDietz\ModelDialog;

use Kirby\Cms\Language;
use Kirby\Cms\Page;
use Kirby\Exception\AbilityException;
use Kirby\Exception\FormValidationException;
use Kirby\Exception\PermissionException;
use Kirby\Form\Field;
use Kirby\Form\Field\ValueField;
use Kirby\Form\Fields;
use Kirby\Form\Form;
use Kirby\Panel\Controller\Dialog\PageCreateDialogController;
use Kirby\Panel\Controller\Dialog\PageDialogController;
use Kirby\Panel\Controller\View\PageViewController;
use Kirby\Panel\Ui\Button\ViewButtons;
use Kirby\Panel\Ui\Dialog;
use Kirby\Panel\Ui\Dialog\FormDialog;
use Kirby\Toolkit\Str;

/**
 * Edits the fields of a page in a dialog
 *
 * The dialog shows the fields of the page that Kirby also allows in its
 * create dialog, with the values of the page view, so with unsaved
 * changes. Like all dialogs of Kirby, it saves at once. It only saves
 * its own fields, all other unsaved changes of the page stay as they are.
 */
final class PageEditDialogController extends PageDialogController
{
    /**
     * Components of view buttons that work in the header of the dialog,
     * next to its title. Like `PageCreateDialogController::$fieldTypes`,
     * plugins can add the ones of their fields, see `buttons()`.
     *
     * @var list<string>
     */
    public static array $buttonTypes = [];

    /**
     * Values of the page view, so with unsaved changes
     *
     * @var array<string, mixed>
     */
    private array $values;

    private PageViewController $view;

    public function __construct(Page $page)
    {
        parent::__construct($page);

        $this->view = new PageViewController($page);

        // also fills the fields, which conditions depend on
        $this->values = $this->view->versions()['changes'];
    }

    /**
     * Types of the fields in the dialog. Pickers and other fields with
     * dialogs of their own are left out: the Panel only keeps the last
     * dialog, so the field would be gone when the choice comes back.
     *
     * @return list<string>
     */
    public static function types(): array
    {
        return [...PageCreateDialogController::$fieldTypes, 'headline', 'textarea'];
    }

    public function load(): Dialog
    {
        $buttons = $this->buttons();
        $fields  = $this->fields(array_keys($buttons));
        $reason  = $this->reason();
        $props   = $this->props($fields, $reason !== null);

        // nothing to save, such as in a language without translatable fields
        $isFixed = array_filter(
            $props,
            static fn (array $field, string $name): bool =>
                $fields->get($name)?->hasValue() === true && ($field['disabled'] ?? false) !== true,
            ARRAY_FILTER_USE_BOTH
        ) === [];

        return new FormDialog(
            component: 'k-page-edit-dialog',
            buttons: array_values($buttons),
            cancelButton: $isFixed === true ? $this->i18n('close') : null,
            expand: Str::toType($this->request->get('expand', true), 'bool'),
            fields: $props,
            link: $this->page->panel()->url(true),
            size: 'large',
            submitButton: $isFixed === true ? false : $this->i18n('save'),
            text: $reason,
            title: $this->view->title(),
            value: array_intersect_key($this->values, $props),
        );
    }

    public function submit(): array
    {
        if (($reason = $this->reason()) !== null) {
            throw new PermissionException(message: $reason);
        }

        $language = Language::ensure('current');
        $fields   = $this->fields(array_keys($this->buttons()))->filter(
            static fn (Field $field): bool => $field->isSubmittable($language)
        );
        $names    = array_flip($fields->keys());
        $input    = array_intersect_key(
            array_change_key_case($this->request->body()->data(), CASE_LOWER),
            $names
        );

        // validated with all fields of the page for their conditions
        $errors = array_intersect_key(
            Form::for($this->page, $language)->submit($input)->errors(),
            $names
        );

        if ($errors !== []) {
            // the Panel only shows the message, not the details
            throw new FormValidationException(
                message: implode(' ', array_map(
                    static fn (array $error): string => $error['label'] . ': ' . implode(' ', $error['message']),
                    $errors
                )),
                details: $errors
            );
        }

        // translated first, as Kirby can lose the language of the Panel in an update
        $message = $this->i18n('saved');
        $before  = $this->page->version('latest')->read($language) ?? [];
        $page    = $this->page->update($input);

        $this->syncChanges($page, $before, array_keys($input), $language);

        // the event names the page, like a drawer. Without a reload,
        // the view keeps its own changes and open drawers.
        return [
            'event'   => 'model.update',
            'message' => $message,
            'path'    => $page->panel()->url(true),
            'reload'  => false,
        ];
    }

    /**
     * Fields that the page shows as a button in its header, such as a
     * state, with their rendered buttons. They save on their own, as they
     * do there. All other buttons of the page are left out: they lead away
     * or open dialogs, which would take the place of this one.
     *
     * @return array<string, array<string, mixed>>
     */
    private function buttons(): array
    {
        // loaded first, as fields can register their buttons
        $fields  = $this->view->fields();
        $view    = $this->view->buttons();
        $buttons = [];

        foreach ($view->buttons ?: [] as $key => $value) {
            // `- state` or `state: true`
            $name = is_string($key) === true ? $key : $value;

            if (is_string($name) === false || $fields->get($name) === null) {
                continue;
            }

            $button = (new ViewButtons([$key => $value], $view->view, $view->model, $view->data))->render()[0] ?? null;

            if (in_array($button['component'] ?? null, self::$buttonTypes, true) === true) {
                $buttons[strtolower($name)] = $button;
            }
        }

        return $buttons;
    }

    /**
     * Fields of the page that the dialog can show. Conditions on fields
     * outside the dialog are met or not while it is open.
     *
     * @param list<string> $buttons Names of the fields in the header
     */
    private function fields(array $buttons): Fields
    {
        $fields = $this->view->fields();
        $types  = self::types();
        $shown  = $fields->filter(
            static fn (Field $field): bool =>
                in_array($field->type(), $types, true) === true &&
                in_array(strtolower($field->name()), $buttons, true) === false
        );

        // a field that is left out can be the condition of another one
        do {
            $count = $shown->count();
            $shown = $shown->filter(static function (Field $field) use ($fields, $shown): bool {
                foreach ($field->when() ?? [] as $name => $value) {
                    $other = $fields->get($name);

                    if (
                        $shown->get($name) === null &&
                        ($other instanceof ValueField ? $other->toFormValue() : '') !== $value
                    ) {
                        return false;
                    }
                }

                return true;
            });
        } while ($shown->count() < $count);

        /** @var Fields */
        return $shown;
    }

    /**
     * Props of the fields for the Panel
     *
     * @return array<string, array<string, mixed>>
     */
    private function props(Fields $fields, bool $disabled): array
    {
        $props = $fields->toProps();

        foreach ($props as $name => $field) {
            // the dialog has no state for a read-only form
            if ($disabled === true) {
                $props[$name]['disabled'] = true;
            }

            // the others are met, see `fields()`
            if (($field['when'] ?? null) !== null) {
                $props[$name]['when'] = array_filter(
                    $field['when'],
                    static fn (string $other): bool => $fields->get($other) !== null,
                    ARRAY_FILTER_USE_KEY
                );
            }

            // the toolbar opens dialogs of its own
            if ($field['type'] === 'textarea') {
                $props[$name]['buttons'] = false;
                $props[$name]['uploads'] = false;
            }
        }

        return $props;
    }

    /**
     * Why the page cannot be changed at the moment
     */
    private function reason(): string|null
    {
        try {
            $this->page->guards()->ensureAvailable('update');
        } catch (AbilityException | PermissionException $exception) {
            return $exception->getMessage();
        }

        return $this->page->lock()->isLocked() === true ? (string)$this->i18n('form.locked') : null;
    }

    /**
     * Brings the saved values into the unsaved changes of the page, which
     * would otherwise undo them later. Besides the fields of the dialog,
     * these are the ones that nobody has changed, such as a title that the
     * page derives from its fields. Without a difference left, the unsaved
     * changes are removed, as Kirby does.
     *
     * @param array<string, string|null> $before
     * @param list<string> $names
     */
    private function syncChanges(Page $page, array $before, array $names, Language $language): void
    {
        $changes = $page->version('changes');
        $unsaved = $changes->exists($language) === true ? $changes->read($language) : null;

        if ($unsaved === null) {
            return;
        }

        $latest = $page->version('latest')->read($language) ?? [];

        $changes->update(
            array_filter(
                $latest,
                static fn (string $name): bool =>
                    in_array($name, $names, true) === true ||
                    ($unsaved[$name] ?? null) === ($before[$name] ?? null),
                ARRAY_FILTER_USE_KEY
            ),
            $language
        );

        if ($changes->isIdentical('latest', $language) === true) {
            $changes->delete($language);
        }
    }
}
