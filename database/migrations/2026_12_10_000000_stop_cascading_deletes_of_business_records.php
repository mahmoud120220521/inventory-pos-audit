<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * table => column => [referenced table, new ON DELETE action, previous action]
     */
    private const KEYS = [
        'users' => [
            'created_by' => ['users', 'set null', 'cascade'],
            'updated_by' => ['users', 'set null', 'cascade'],
        ],
        'categories' => [
            'parent_id' => ['categories', 'restrict', 'cascade'],
            'created_by' => ['users', 'restrict', 'cascade'],
            'updated_by' => ['users', 'set null', 'cascade'],
        ],
        'products' => [
            'category_id' => ['categories', 'restrict', 'cascade'],
            'created_by' => ['users', 'restrict', 'cascade'],
            'updated_by' => ['users', 'set null', 'cascade'],
        ],
        'suppliers' => [
            'created_by' => ['users', 'restrict', 'cascade'],
            'updated_by' => ['users', 'set null', 'cascade'],
        ],
        'customers' => [
            'created_by' => ['users', 'restrict', 'cascade'],
            'updated_by' => ['users', 'set null', 'cascade'],
        ],
        'purchases' => [
            'supplier_id' => ['suppliers', 'restrict', 'cascade'],
            'created_by' => ['users', 'restrict', 'cascade'],
            'updated_by' => ['users', 'set null', 'cascade'],
        ],
        'orders' => [
            'customer_id' => ['customers', 'restrict', 'cascade'],
            'created_by' => ['users', 'restrict', 'cascade'],
        ],
        'expenses' => [
            'created_by' => ['users', 'restrict', 'cascade'],
            'updated_by' => ['users', 'set null', 'cascade'],
        ],
        'order_details' => ['product_id' => ['products', 'restrict', 'cascade']],
        'purchase_details' => ['product_id' => ['products', 'restrict', 'cascade']],
        'returns' => ['product_id' => ['products', 'restrict', 'cascade']],
    ];

    public function up(): void
    {
        $this->apply(1);
    }

    public function down(): void
    {
        $this->apply(2);
    }

    private function apply(int $action): void
    {
        foreach (self::KEYS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $action): void {
                foreach ($columns as $column => $definition) {
                    $blueprint->dropForeign([$column]);
                    $blueprint->foreign($column)
                        ->references('id')
                        ->on($definition[0])
                        ->cascadeOnUpdate()
                        ->onDelete($definition[$action]);
                }
            });
        }
    }
};
