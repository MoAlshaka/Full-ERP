<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'categories' => ['name', 'description'],
            'brands' => ['name'],
            'warehouses' => ['name', 'location'],
            'products' => ['name', 'description'],
        ];

        foreach ($tables as $table => $columns) {
            if (!Schema::hasTable($table)) continue;
            
            $records = DB::table($table)->get();
            foreach ($records as $record) {
                $update = [];
                foreach ($columns as $column) {
                    if (!property_exists($record, $column) || is_null($record->$column)) {
                        continue;
                    }
                    
                    $value = $record->$column;
                    
                    // Check if already JSON
                    json_decode($value);
                    if (json_last_error() === JSON_ERROR_NONE && is_array(json_decode($value, true))) {
                        continue;
                    }
                    
                    $update[$column] = json_encode([
                        'en' => $value, 
                        'ar' => $value
                    ], JSON_UNESCAPED_UNICODE);
                }
                
                if (!empty($update)) {
                    DB::table($table)->where('id', $record->id)->update($update);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('translatable_json', function (Blueprint $table) {
            //
        });
    }
};
