<?php

use GrommasDietz\ModelDialog\PageEditDialogController;
use Kirby\Cms\App;

load([
    'GrommasDietz\\ModelDialog\\PageEditDialogController' => 'src/PageEditDialogController.php',
], __DIR__);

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
