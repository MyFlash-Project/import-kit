<?php

declare(strict_types=1);

return [
    'required' => ':attribute wajib diisi.',
    'regex' => 'Format :attribute tidak valid.',
    'numeric_range' => ':attribute harus di antara :min dan :max.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'in_list' => ':attribute harus salah satu dari: :values.',
    'unique_in_file' => ':attribute duplikat di dalam file (pertama muncul di baris :row).',
    'unique_in_database' => ':attribute sudah ada.',
    'max_length' => ':attribute tidak boleh lebih dari :max karakter.',
    'min_length' => ':attribute minimal :min karakter.',
    'column_mismatch' => 'Baris :row memiliki :actual kolom, seharusnya :expected.',
    'missing_columns' => 'Kolom wajib tidak ditemukan: :columns.',
    'duplicate_columns' => 'Kolom duplikat: :columns.',
    'unsupported_file_type' => 'Tipe file tidak didukung: :extension.',
    'missing_spreadsheet_dependency' => 'Dukungan spreadsheet tidak tersedia karena phpoffice/phpspreadsheet belum terpasang. Jalankan: composer install.',
    'empty_file' => 'File yang diunggah kosong atau tidak memiliki baris header.',
    'no_valid_rows' => 'File tidak memiliki baris yang valid.',
    'invalid_file' => 'File yang diunggah tidak valid.',
    'batch_not_found' => 'Batch import :id tidak ditemukan.',
    'payload_not_found' => 'Payload import :path tidak ditemukan.',
    'definition_invalid' => ':class harus mengimplementasikan :contract.',
];
