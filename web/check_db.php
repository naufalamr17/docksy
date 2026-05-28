<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$results = DB::select("
    SELECT column_name, udt_name, character_maximum_length, numeric_precision, numeric_scale
    FROM information_schema.columns
    WHERE table_name = 'document_chunks' AND column_name = 'embedding'
");

print_r($results);

// Also check the vector dimension specifically if possible
try {
    $dim = DB::select("SELECT atttypmod FROM pg_attribute WHERE attrelid = 'document_chunks'::regclass AND attname = 'embedding'");
    print_r($dim);
} catch (\Exception $e) {
    echo "Error checking dimension: " . $e->getMessage() . "\n";
}
