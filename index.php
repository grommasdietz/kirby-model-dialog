<?php

use GrommasDietz\ModelDialog\PageEditDialogController;
use Kirby\Cms\App;

// Composer installations and the development playground already autoload the plugin and
// its dependencies. Only a manual installation loads the plugin's own vendor folder, so the development
// packages of a checkout never replace the site's.
if (!class_exists(\GrommasDietz\ModelDialog\PageEditDialogController::class)) {
    $autoload = __DIR__ . '/vendor/autoload.php';

    if (is_file($autoload)) {
        require_once $autoload;
    } else {
        spl_autoload_register(static function (string $class): void {
            $prefix = 'GrommasDietz\\ModelDialog\\';

            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = __DIR__ . '/lib/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}

App::plugin(
    name: 'grommasdietz/model-dialog',
    extends: [
        'areas' => [
            'site' => fn (): array => [
                'dialogs' => [
                    'model-dialog.page' => [
                        'pattern' => 'pages/(:any)/edit',
                        'action'  => PageEditDialogController::class,
                    ],
                ],
            ],
        ],
    ]
);
