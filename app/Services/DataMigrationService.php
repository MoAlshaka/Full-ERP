<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DataMigrationService
{
    protected ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Export all products for the current tenant as a CSV file with BOM.
     */
    public function exportProducts()
    {
        $products = Product::with(['category', 'brand', 'unit'])->get();

        $headers = [
            'Name (AR)', 'Name (EN)', 'SKU', 'Barcode', 'Category', 
            'Brand', 'Unit', 'Cost Price', 'Selling Price', 
            'Wholesale Price', 'Reorder Level', 'Description (AR)', 
            'Description (EN)', 'Status'
        ];

        $callback = function() use ($products, $headers) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 BOM for Arabic support in Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            fputcsv($file, $headers);

            foreach ($products as $product) {
                fputcsv($file, [
                    $product->getTranslation('name', 'ar'),
                    $product->getTranslation('name', 'en'),
                    $product->sku,
                    $product->barcode,
                    $product->category ? $product->category->getTranslation('name', app()->getLocale()) : '',
                    $product->brand ? $product->brand->getTranslation('name', app()->getLocale()) : '',
                    $product->unit ? $product->unit->getTranslation('name', app()->getLocale()) : '',
                    $product->cost_price,
                    $product->selling_price,
                    $product->wholesale_price,
                    $product->reorder_level,
                    $product->getTranslation('description', 'ar'),
                    $product->getTranslation('description', 'en'),
                    $product->status ? '1' : '0'
                ]);
            }

            fclose($file);
        };

        return $callback;
    }

    /**
     * Import products from CSV file.
     */
    public function importProducts($file)
    {
        $handle = fopen($file->getRealPath(), 'r');
        
        // Remove BOM if present
        $bom = fread($handle, 3);
        if ($bom !== chr(0xEF).chr(0xBB).chr(0xBF)) {
            rewind($handle);
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            throw new \Exception(___('Invalid or empty CSV file.'));
        }

        // Normalize header mapping
        $headerMap = $this->mapProductHeaders($headers);

        $successCount = 0;
        $failedCount = 0;
        $errors = [];
        $rowCount = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;
                
                // Skip empty rows
                if (count(array_filter($row)) == 0) {
                    continue;
                }

                // Pad row if columns don't match
                if (count($row) < count($headers)) {
                    $row = array_pad($row, count($headers), '');
                }

                $data = [];
                foreach ($headerMap as $key => $index) {
                    $data[$key] = isset($row[$index]) ? trim($row[$index]) : '';
                }

                // Basic validation
                if (empty($data['name_ar']) || empty($data['name_en'])) {
                    $failedCount++;
                    $errors[] = ___('Row') . " $rowCount: " . ___('Product name (AR and EN) is required.');
                    continue;
                }

                // Lookups & Auto creation
                $categoryId = $this->findOrCreateCategory($data['category'] ?? '');
                $brandId = $this->findOrCreateBrand($data['brand'] ?? '');
                $unitId = $this->findOrCreateUnit($data['unit'] ?? '');

                // Sku check / uniqueness
                $sku = $data['sku'];
                if (!empty($sku)) {
                    $skuExists = Product::where('sku', $sku)->exists();
                    if ($skuExists) {
                        $sku = $this->productService->generateSku();
                    }
                }

                try {
                    $this->productService->createProduct([
                        'name' => [
                            'ar' => $data['name_ar'],
                            'en' => $data['name_en']
                        ],
                        'sku' => $sku,
                        'barcode' => $data['barcode'] ?? null,
                        'category_id' => $categoryId,
                        'brand_id' => $brandId,
                        'unit_id' => $unitId,
                        'cost_price' => floatval($data['cost_price'] ?? 0),
                        'selling_price' => floatval($data['selling_price'] ?? 0),
                        'wholesale_price' => floatval($data['wholesale_price'] ?? 0),
                        'reorder_level' => floatval($data['reorder_level'] ?? 0),
                        'description' => [
                            'ar' => $data['description_ar'] ?? '',
                            'en' => $data['description_en'] ?? ''
                        ],
                        'status' => $data['status'] !== '0'
                    ]);
                    $successCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    $errors[] = ___('Row') . " $rowCount: " . $e->getMessage();
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            throw $e;
        }

        fclose($handle);

        return [
            'success' => $successCount,
            'failed' => $failedCount,
            'errors' => $errors
        ];
    }

    /**
     * Export all customers for the current tenant as a CSV file.
     */
    public function exportCustomers()
    {
        $customers = Customer::all();

        $headers = [
            'Name', 'Phone', 'Email', 'Address', 'Tax Number', 'Opening Balance', 'Status'
        ];

        $callback = function() use ($customers, $headers) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 BOM
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            fputcsv($file, $headers);

            foreach ($customers as $customer) {
                fputcsv($file, [
                    $customer->name,
                    $customer->phone,
                    $customer->email,
                    $customer->address,
                    $customer->tax_number,
                    $customer->opening_balance,
                    $customer->status ? '1' : '0'
                ]);
            }

            fclose($file);
        };

        return $callback;
    }

    /**
     * Import customers from CSV.
     */
    public function importCustomers($file)
    {
        $handle = fopen($file->getRealPath(), 'r');
        
        // Remove BOM if present
        $bom = fread($handle, 3);
        if ($bom !== chr(0xEF).chr(0xBB).chr(0xBF)) {
            rewind($handle);
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            throw new \Exception(___('Invalid or empty CSV file.'));
        }

        $headerMap = $this->mapCustomerHeaders($headers);

        $successCount = 0;
        $failedCount = 0;
        $errors = [];
        $rowCount = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;

                if (count(array_filter($row)) == 0) {
                    continue;
                }

                if (count($row) < count($headers)) {
                    $row = array_pad($row, count($headers), '');
                }

                $data = [];
                foreach ($headerMap as $key => $index) {
                    $data[$key] = isset($row[$index]) ? trim($row[$index]) : '';
                }

                if (empty($data['name'])) {
                    $failedCount++;
                    $errors[] = ___('Row') . " $rowCount: " . ___('Customer name is required.');
                    continue;
                }

                try {
                    $openingBalance = floatval($data['opening_balance'] ?? 0);
                    Customer::create([
                        'name' => $data['name'],
                        'phone' => $data['phone'] ?? null,
                        'email' => $data['email'] ?? null,
                        'address' => $data['address'] ?? null,
                        'tax_number' => $data['tax_number'] ?? null,
                        'opening_balance' => $openingBalance,
                        'current_balance' => $openingBalance,
                        'status' => $data['status'] !== '0'
                    ]);
                    $successCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    $errors[] = ___('Row') . " $rowCount: " . $e->getMessage();
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            throw $e;
        }

        fclose($handle);

        return [
            'success' => $successCount,
            'failed' => $failedCount,
            'errors' => $errors
        ];
    }

    /**
     * Generate template CSV stream for Products.
     */
    public function getProductTemplate()
    {
        $headers = [
            'Name (AR)', 'Name (EN)', 'SKU', 'Barcode', 'Category', 
            'Brand', 'Unit', 'Cost Price', 'Selling Price', 
            'Wholesale Price', 'Reorder Level', 'Description (AR)', 
            'Description (EN)', 'Status'
        ];

        $exampleRow = [
            'زيت عباد الشمس 1 لتر', 'Sunflower Oil 1L', 'PRD-00001', '6221234567890', 'المواد الغذائية',
            'عافية', 'علبة', '45.50', '55.00', '50.00', '10', 'زيت نباتي طبيعي للطبخ', 
            'Natural vegetable cooking oil', '1'
        ];

        $callback = function() use ($headers, $exampleRow) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, $headers);
            fputcsv($file, $exampleRow);
            fclose($file);
        };

        return $callback;
    }

    /**
     * Generate template CSV stream for Customers.
     */
    public function getCustomerTemplate()
    {
        $headers = [
            'Name', 'Phone', 'Email', 'Address', 'Tax Number', 'Opening Balance', 'Status'
        ];

        $exampleRow = [
            'شركة الأمل للتجارة', '01012345678', 'info@alamal.com', 'القاهرة، مصر', '123-456-789', '1500.00', '1'
        ];

        $callback = function() use ($headers, $exampleRow) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, $headers);
            fputcsv($file, $exampleRow);
            fclose($file);
        };

        return $callback;
    }

    // Helper functions

    private function mapProductHeaders($headers)
    {
        $map = [];
        $englishFields = [
            'name_ar' => ['name (ar)', 'الاسم (عربي)', 'الاسم عربي', 'name_ar'],
            'name_en' => ['name (en)', 'الاسم (انجليزي)', 'الاسم انجليزي', 'name_en', 'name'],
            'sku' => ['sku', 'رمز المنتج', 'كود المنتج'],
            'barcode' => ['barcode', 'الباركود', 'الرمز الباركويدي'],
            'category' => ['category', 'القسم', 'التصنيف', 'الفئة'],
            'brand' => ['brand', 'البراند', 'العلامة التجارية', 'الماركة'],
            'unit' => ['unit', 'الوحدة', 'وحدة القياس'],
            'cost_price' => ['cost price', 'سعر التكلفة', 'التكلفة', 'cost_price'],
            'selling_price' => ['selling price', 'سعر البيع', 'سعر التجزئة', 'selling_price'],
            'wholesale_price' => ['wholesale price', 'سعر الجملة', 'الجملة', 'wholesale_price'],
            'reorder_level' => ['reorder level', 'حد إعادة الطلب', 'reorder_level'],
            'description_ar' => ['description (ar)', 'الوصف (عربي)', 'الوصف عربي', 'description_ar'],
            'description_en' => ['description (en)', 'الوصف (انجليزي)', 'الوصف انجليزي', 'description_en'],
            'status' => ['status', 'الحالة', 'نشط']
        ];

        foreach ($headers as $index => $header) {
            $cleanHeader = trim(strtolower($header));
            foreach ($englishFields as $field => $matches) {
                if (in_array($cleanHeader, $matches)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        // Fallbacks if header wasn't mapped by string match
        $defaultOrder = ['name_ar', 'name_en', 'sku', 'barcode', 'category', 'brand', 'unit', 'cost_price', 'selling_price', 'wholesale_price', 'reorder_level', 'description_ar', 'description_en', 'status'];
        foreach ($defaultOrder as $idx => $field) {
            if (!isset($map[$field]) && isset($headers[$idx])) {
                $map[$field] = $idx;
            }
        }

        return $map;
    }

    private function mapCustomerHeaders($headers)
    {
        $map = [];
        $englishFields = [
            'name' => ['name', 'الاسم', 'اسم العميل', 'الاسم الكامل'],
            'phone' => ['phone', 'الهاتف', 'رقم الهاتف', 'التليفون'],
            'email' => ['email', 'البريد الالكتروني', 'البريد', 'الايميل'],
            'address' => ['address', 'العنوان', 'الموقع'],
            'tax_number' => ['tax number', 'الرقم الضريبي', 'tax_number'],
            'opening_balance' => ['opening balance', 'الرصيد الافتتاحي', 'opening_balance'],
            'status' => ['status', 'الحالة', 'نشط']
        ];

        foreach ($headers as $index => $header) {
            $cleanHeader = trim(strtolower($header));
            foreach ($englishFields as $field => $matches) {
                if (in_array($cleanHeader, $matches)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        $defaultOrder = ['name', 'phone', 'email', 'address', 'tax_number', 'opening_balance', 'status'];
        foreach ($defaultOrder as $idx => $field) {
            if (!isset($map[$field]) && isset($headers[$idx])) {
                $map[$field] = $idx;
            }
        }

        return $map;
    }

    private function findOrCreateCategory($name)
    {
        if (empty($name)) return null;

        $category = Category::where(function ($q) use ($name) {
            $q->where('name->ar', $name)
                ->orWhere('name->en', $name);
        })->first();

        if (!$category) {
            $category = Category::create([
                'name' => ['ar' => $name, 'en' => $name],
                'status' => true
            ]);
        }

        return $category->id;
    }

    private function findOrCreateBrand($name)
    {
        if (empty($name)) return null;

        $brand = Brand::where(function ($q) use ($name) {
            $q->where('name->ar', $name)
                ->orWhere('name->en', $name);
        })->first();

        if (!$brand) {
            $brand = Brand::create([
                'name' => ['ar' => $name, 'en' => $name],
                'status' => true
            ]);
        }

        return $brand->id;
    }

    private function findOrCreateUnit($name)
    {
        if (empty($name)) return null;

        $unit = Unit::where(function ($q) use ($name) {
            $q->where('name->ar', $name)
                ->orWhere('name->en', $name);
        })->first();

        if (!$unit) {
            $unit = Unit::create([
                'name' => ['ar' => $name, 'en' => $name],
                'status' => true
            ]);
        }

        return $unit->id;
    }
}
