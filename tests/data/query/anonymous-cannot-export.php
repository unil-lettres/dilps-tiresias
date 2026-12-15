<?php

declare(strict_types=1);

return [
    [
        'query' => 'mutation CreateExport($zip: CreateExportInput!) {
            createExport(input: $zip) {
                status
            }
        }',
        'variables' => [
            'zip' => [
                'format' => Application\Enum\ExportFormat::Zip,
                'cards' => [6005],
                'site' => Application\Enum\Site::Dilps,
            ],
        ],
    ],
    [
        'errors' => [
            [
                'message' => "Vous n'avez pas le droit de créer un export. Vous n'êtes pas connecté·e, votre session a peut-être expiré.",
                'extensions' => [
                    'showSnack' => true,
                ],
                'locations' => [
                    [
                        'line' => 2,
                        'column' => 13,
                    ],
                ],
                'path' => [
                    'createExport',
                ],
            ],
        ],
    ],
];
