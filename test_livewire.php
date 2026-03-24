<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

try {
    $file = UploadedFile::fake()->create('test.pdf', 100);
    $component = Livewire::test(\App\Livewire\RefundEstimateForm::class);
    $component->set('primaryDocument', $file);
    echo "SUCCESS\n";
} catch (\Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
} catch (\Error $e) {
    echo "ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}
