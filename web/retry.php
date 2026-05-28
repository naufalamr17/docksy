<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$docs = App\Models\Document::where('status', 'failed')->get();
$gateway = app(App\Services\AIGatewayService::class);

foreach ($docs as $doc) {
    echo "Retrying " . $doc->id . "\n";
    $gateway->ingestDocument($doc);
}
