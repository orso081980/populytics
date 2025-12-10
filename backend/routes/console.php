<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


/**
 * Export specified database tables to JSON files in storage/app/exports
 * Usage: php artisan export:json            # exports default tables
 *        php artisan export:json users,products # export specific comma-separated tables
 */
Artisan::command('export:json {tables?}', function ($tables = null) {
    $default = ['users', 'products', 'orders', 'order_items','personal_access_tokens', 'password_reset_tokens'];
    $tablesToExport = $tables ? array_map('trim', explode(',', $tables)) : $default;

    $exportDir = storage_path('app/exports');
    if (! File::isDirectory($exportDir)) {
        File::makeDirectory($exportDir, 0755, true);
    }

    foreach ($tablesToExport as $table) {
        try {
            $rows = DB::table($table)->get()->map(function ($row) {
                // convert stdClass to array for clean JSON
                return (array) $row;
            })->toArray();

            $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $file = $exportDir . DIRECTORY_SEPARATOR . $table . '.json';
            File::put($file, $json);
            $this->info("Exported {$table} → {$file}");
        } catch (\Exception $e) {
            $this->error("Failed to export {$table}: " . $e->getMessage());
        }
    }

    $this->info('Export completed.');
})->describe('Export database tables to JSON files');
