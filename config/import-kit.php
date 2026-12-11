<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | Validated rows are written to a temporary payload file before the
    | import is queued. The file is deleted once the job completes.
    |
    */
    'disk' => env('IMPORT_KIT_DISK', 'local'),
    'payload_path' => 'import-kit/payloads',

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    */
    'queue' => env('IMPORT_KIT_QUEUE', 'default'),
    'batch_size' => 100,

    /*
    |--------------------------------------------------------------------------
    | Preview
    |--------------------------------------------------------------------------
    */
    'preview_limit' => 10,

    /*
    |--------------------------------------------------------------------------
    | Processing
    |--------------------------------------------------------------------------
    */
    'use_transactions' => true,

    /*
    |--------------------------------------------------------------------------
    | CSV parsing
    |--------------------------------------------------------------------------
    */
    'csv' => [
        'delimiters' => [',', ';', '|', "\t"],
        'sample_bytes' => 4096,
    ],

    /*
    |--------------------------------------------------------------------------
    | Spreadsheet parsing
    |--------------------------------------------------------------------------
    |
    | XLSX/XLS support requires phpoffice/phpspreadsheet. It is intentionally
    | optional so projects that only import CSV keep their dependency tree
    | small.
    |
    */
    'spreadsheet' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Error report
    |--------------------------------------------------------------------------
    */
    'error_report' => [
        'headers' => ['Row Number', 'Error Message', 'Raw Data'],
    ],
];
