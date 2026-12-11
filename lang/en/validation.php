<?php

declare(strict_types=1);

return [
    'required' => ':attribute is required.',
    'regex' => ':attribute format is invalid.',
    'numeric_range' => ':attribute must be between :min and :max.',
    'date' => ':attribute must be a valid date.',
    'in_list' => ':attribute must be one of: :values.',
    'unique_in_file' => ':attribute is duplicated in the file (first seen on row :row).',
    'unique_in_database' => ':attribute already exists.',
    'max_length' => ':attribute may not be longer than :max characters.',
    'min_length' => ':attribute must be at least :min characters.',
    'column_mismatch' => 'Row :row has :actual columns, expected :expected.',
    'missing_columns' => 'Missing required column(s): :columns.',
    'duplicate_columns' => 'Duplicate column(s): :columns.',
    'unsupported_file_type' => 'Unsupported file type: :extension.',
    'missing_spreadsheet_dependency' => 'Spreadsheet support is unavailable because phpoffice/phpspreadsheet is not installed. Run: composer install.',
    'empty_file' => 'The uploaded file is empty or has no header row.',
    'no_valid_rows' => 'The file does not contain any valid rows.',
    'invalid_file' => 'The uploaded file is invalid.',
    'batch_not_found' => 'Import batch :id was not found.',
    'payload_not_found' => 'Import payload :path was not found.',
    'definition_invalid' => ':class must implement :contract.',
];
