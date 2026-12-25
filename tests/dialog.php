<?php

use GrommasDietz\ModelDialog\PageEditDialogController;
use Kirby\Cms\App;
use Kirby\Exception\FormValidationException;
use Kirby\Exception\PermissionException;
use Kirby\Filesystem\Dir;

// Runs the dialog with the plugins it is installed with for development, as the Panel would
require dirname(__DIR__) . '/vendor/autoload.php';
$plugins = require __DIR__ . '/Support/plugins.php';
$root = sys_get_temp_dir() . '/model-dialog-' . bin2hex(random_bytes(6));

$check = static function (bool $condition, string $message): void {
    if ($condition === false) {
        throw new RuntimeException($message);
    }
};

$fails = static function (Closure $action, string $class, string $message): Throwable {
    try {
        $action();
    } catch (Throwable $exception) {
        if ($exception instanceof $class) {
            return $exception;
        }

        throw new RuntimeException($message . ' (' . $exception::class . ': ' . $exception->getMessage() . ')', previous: $exception);
    }

    throw new RuntimeException($message);
};

$text = ['type' => 'text', 'translate' => false];

// a fresh app for each request
$boot = static function (array $body = [], string $user = 'admin', string $language = 'en') use ($plugins, $root, $text): App {
    $app = new App([
        'roots'      => ['index' => $root, 'plugins' => $plugins, 'runtime' => $root . '/runtime'],
        'languages'  => [['code' => 'en', 'name' => 'English', 'default' => true], ['code' => 'de', 'name' => 'Deutsch']],
        'options'    => ['languages' => true],
        'blueprints' => [
            'pages/entry' => ['title' => 'Entry', 'fields' => [
                'kind'     => ['type' => 'select', 'options' => ['a', 'b'], 'translate' => false],
                'heading'  => ['type' => 'headline'],
                'street'   => [...$text, 'required' => true, 'width' => '1/2'],
                'phone'    => $text,
                'extra'    => [...$text, 'required' => true, 'when' => ['kind' => 'b']],
                'note'     => ['type' => 'textarea'],
                'related'  => ['type' => 'pagepicker', 'translate' => false],
                'rows'     => ['type' => 'structure', 'fields' => ['name' => ['type' => 'text']]],
                'secret'   => ['type' => 'hidden'],
                // conditions on fields that are not part of the dialog
                'met'      => [...$text, 'when' => ['secret' => 'x', 'kind' => 'a']],
                'unmet'    => [...$text, 'when' => ['secret' => 'y']],
                // left out itself, so its value decides and not its absence
                'nested'   => [...$text, 'when' => ['unmet' => 'z']],
            ]],
            'pages/task' => ['title' => 'Task', 'buttons' => ['preview', 'status', 'state', 'status-note', 'other' => ['text' => 'Other', 'link' => '/']], 'fields' => [
                'street' => $text,
                'status' => $text,
                'state'  => ['type' => 'state', 'open' => 'dialog', 'silent' => true, 'required' => true, 'translate' => false, 'options' => [
                    ['value' => 'open', 'text' => 'Open'], ['value' => 'done', 'text' => 'Done'],
                ]],
                'reason' => [...$text, 'required' => true, 'when' => ['state' => 'done']],
            ]],
            'pages/closed' => ['title' => 'Closed', 'options' => ['update' => false], 'fields' => ['street' => $text]],
        ],
        'request' => ['method' => 'POST', 'body' => $body],
        'roles'   => [['name' => 'admin']],
        'users'   => [
            ['id' => 'admin', 'email' => 'admin@example.test', 'role' => 'admin'],
            ['id' => 'other', 'email' => 'other@example.test', 'role' => 'admin'],
        ],
    ]);
    $app->setCurrentLanguage($language);
    $app->impersonate($user);
    $app->trigger('panel.route:before', ['route' => null, 'path' => '', 'method' => 'GET']);

    return $app;
};

// the dialog, found by the path that the Panel opens
$dialog = static function (App $app, string $id = 'one'): PageEditDialogController {
    $route = $app->panel()->areas()->get('site')->dialogs()['model-dialog.page'];

    return $route['action']::factory($id);
};

$load = static function (App $app, string $id = 'one') use ($dialog): array {
    $props = $dialog($app, $id)->load()->props();

    return [...$props, 'value' => (array)$props['value']];
};

$save = static fn (array $values, string $user = 'admin', string $language = 'en'): array => $dialog($boot($values, $user, $language))->submit();

$content = static fn (string $version = 'latest', string $language = 'en'): array|null => $boot()->page('one')->version($version)->read($language);

$change = static function (array $values, string $user = 'admin') use ($boot): void {
    $page = $boot(user: $user)->page('one');
    $page->version('changes')->save([...$page->version('latest')->read('en') ?? [], ...$values], 'en');
};

try {
    $app = $boot();
    $app->impersonate('kirby');

    foreach (['one' => 'entry', 'closed' => 'closed', 'task' => 'task'] as $slug => $template) {
        $app->site()->createChild(['slug' => $slug, 'template' => $template, 'content' => [
            'title' => ucfirst($slug), 'kind' => 'a', 'street' => 'Main Street', 'phone' => '1', 'secret' => 'x', 'state' => 'open',
        ]])->changeStatus('listed');
    }

    // fields
    $props = $load($boot());
    $check(array_keys($props['fields']) === ['kind', 'heading', 'street', 'phone', 'extra', 'note', 'met'], 'The dialog must only show fields that work in a dialog');
    $check($props['title'] === 'One' && $props['link'] === '/pages/one', 'The dialog must name the page and link to it');
    $check($props['fields']['street']['width'] === '1/2', 'The fields must keep their width');
    $check($props['fields']['extra']['when'] === ['kind' => 'b'], 'Conditions on fields of the dialog must stay');
    $check($props['fields']['met']['when'] === ['kind' => 'a'], 'Conditions on other fields must be resolved');
    $check($props['fields']['note']['buttons'] === false, 'A textarea must have no toolbar, as it opens dialogs');
    $check($props['value']['street'] === 'Main Street' && isset($props['value']['secret']) === false, 'The dialog must only get the values of its fields');
    $check($props['submitButton'] === 'Save' && $props['text'] === null, 'An editable page must have a button to save');

    // saving
    $response = $save(['street' => 'Side Street', 'secret' => 'changed', 'title' => 'Changed']);
    $check($content()['street'] === 'Side Street' && $content()['phone'] === '1', 'The dialog must save its fields at once');
    $check($content()['secret'] === 'x' && $content()['title'] === 'One', 'The dialog must not save any other field');
    $check($content('changes') === null, 'Saving must leave no unsaved changes');
    $check($response['event'] === 'model.update' && $response['path'] === '/pages/one' && $response['reload'] === false, 'The response must name the page without loading the view again');

    $save(['met' => 'Met', 'unmet' => 'Unmet']);
    $check($content()['met'] === 'Met' && ($content()['unmet'] ?? '') === '', 'Only fields with a met condition must be saved');

    $error = $fails(static fn () => $save(['street' => '']), FormValidationException::class, 'An empty required field must be rejected');
    $check(array_keys($error->getDetails()) === ['street'] && str_starts_with($error->getMessage(), 'Street: ') === true, 'The error must name the field');
    $error = $fails(static fn () => $save(['kind' => 'b']), FormValidationException::class, 'A field that becomes required must be checked');
    $check(array_keys($error->getDetails()) === ['extra'], 'The error must name the field with the condition');
    $check($content()['street'] === 'Side Street' && $content()['kind'] === 'a', 'An invalid dialog must not save anything');

    // unsaved changes
    $change(['street' => 'Typed Street', 'secret' => 'typed']);
    $check($load($boot())['value']['street'] === 'Typed Street', 'The dialog must show unsaved changes of its fields');
    $save(['street' => 'Typed Street', 'phone' => '2']);
    $check($content()['street'] === 'Typed Street' && $content()['phone'] === '2' && $content()['secret'] === 'x', 'Only the fields of the dialog must be saved');
    $check($content('changes')['secret'] === 'typed' && $content('changes')['phone'] === '2', 'All other unsaved changes must stay and take the saved values');

    $boot()->page('one')->version('changes')->publish('en');
    $check($content()['phone'] === '2' && $content()['secret'] === 'typed', 'Saving the unsaved changes later must not undo the dialog');
    $boot()->page('one')->update(['secret' => 'x']);

    $change(['street' => 'Another Street']);
    $save(['street' => 'Another Street']);
    $check($content('changes') === null, 'Unsaved changes without a difference left must disappear');

    // pages that cannot be changed
    $change(['phone' => '3'], 'other');
    $props = $load($boot());
    $check($props['submitButton'] === false && $props['cancelButton'] === 'Close' && is_string($props['text']), 'A page that somebody else edits must be read-only and say why');
    $check(array_unique(array_column($props['fields'], 'disabled')) === [true], 'All fields of a read-only dialog must be disabled');
    $fails(static fn () => $save(['phone' => '4']), PermissionException::class, 'A page that somebody else edits must not be saved');
    $check($load($boot(user: 'other'))['submitButton'] === 'Save', 'The editor of the changes must still be able to save');
    $boot(user: 'other')->page('one')->version('changes')->delete('en');

    $props = $load($boot(), 'closed');
    $check($props['submitButton'] === false && $props['fields']['street']['disabled'] === true, 'A page without the permission must be read-only');
    $fails(static fn () => $dialog($boot(['street' => 'x']), 'closed')->submit(), PermissionException::class, 'A page without the permission must not be saved');

    // the button to the whole page
    $check($load($boot())['expand'] === true && $load($boot(['expand' => 'false']))['expand'] === false, 'The query must be able to hide the button to the page');

    // fields that the page shows as buttons
    $check($load($boot())['buttons'] === [], 'A page without such buttons must have none in the dialog');
    $props = $load($boot(), 'task');
    $check(array_column($props['buttons'], 'component') === ['k-state-field-button'], 'The header must only have the buttons of fields that work there');
    $check($props['buttons'][0]['props']['endpoint'] === '/pages/task/fields/state' && $props['buttons'][0]['props']['silent'] === true, 'The button must save through its field');
    $check(array_keys($props['fields']) === ['street', 'status'] && isset($props['value']['state']) === false, 'A field in the header must not be in the form as well');

    $dialog($boot(['street' => 'New Street', 'state' => 'done']), 'task')->submit();
    $task = $boot()->page('task');
    $check($task->street()->value() === 'New Street' && $task->state()->value() === 'open', 'The form must not save a field in the header');
    $task->update(['state' => 'done']);
    $check(array_keys($load($boot(), 'task')['fields']) === ['street', 'status', 'reason'], 'A condition on a field in the header must follow its saved value');
    $fails(static fn () => $dialog($boot(['reason' => '']), 'task')->submit(), FormValidationException::class, 'A field with such a condition must be checked');

    // languages
    $props = $load($boot(language: 'de'));
    $check($props['fields']['street']['disabled'] === true && $props['submitButton'] !== false, 'Other languages must only open the translatable fields');
    $save(['street' => 'Seitenweg', 'note' => 'Hallo'], language: 'de');
    $check($content(language: 'de')['note'] === 'Hallo' && $content()['street'] === 'Another Street' && ($content(language: 'de')['street'] ?? null) !== 'Seitenweg', 'Other languages must only save the translatable fields');
} finally {
    Dir::remove($root);
}

echo "Model dialog: fields, conditions, buttons, saving, unsaved changes, locks, permissions and languages passed.\n";
