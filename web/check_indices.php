<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$indices = DB::select("
    SELECT
        ix.relname as index_name,
        a.attname as column_name,
        t.typname as type_name,
        am.amname as index_type
    FROM
        pg_class t,
        pg_class ix,
        pg_index i,
        pg_attribute a,
        pg_am am
    WHERE
        t.oid = i.indrelid
        AND ix.oid = i.indexrelid
        AND a.attrelid = t.oid
        AND a.attnum = ANY(i.indkey)
        AND t.relkind = 'r'
        AND t.relname = 'document_chunks'
        AND ix.relam = am.oid
");

print_r($indices);

// Check index definition specifically
$idx_defs = DB::select("SELECT indexname, indexdef FROM pg_indexes WHERE tablename = 'document_chunks'");
print_r($idx_defs);
