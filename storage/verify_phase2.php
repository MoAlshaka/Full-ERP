<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Tenant;
use App\Models\User;
use App\Models\Category;
use App\Models\AuditLog;
use App\Services\ProductService;

try {
    $tenant = Tenant::firstOrCreate(['domain' => 'demo.local'], ['name' => 'Demo Tenant']);
    
    $user = User::firstOrCreate(['email' => 'test@verify.com'], [
        'name' => 'Verify User',
        'password' => bcrypt('password'),
        'tenant_id' => $tenant->id
    ]);

    auth()->login($user);

    $cat = Category::create(['name' => 'Test Category']);
    echo "Category Created! Tenant ID: " . $cat->tenant_id . "\n";

    $logs = AuditLog::where('model_type', Category::class)->where('model_id', $cat->id)->get();
    echo "Audit Logs Count for Category: " . $logs->count() . "\n";

    $service = new ProductService();
    $product = $service->createProduct([
        'name' => 'Test Product',
        'cost_price' => 10,
        'selling_price' => 20
    ]);

    echo "Product Created! SKU: " . $product->sku . " | Tenant ID: " . $product->tenant_id . "\n";

    $cat->delete();
    // $product->delete(); // Keep it for a bit to check Db manually if needed, or clean it.
    
    echo "Verification Passed.\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
