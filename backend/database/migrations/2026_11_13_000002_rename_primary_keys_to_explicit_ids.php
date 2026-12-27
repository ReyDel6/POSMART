<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. categories: id -> category_id
        if (Schema::hasColumn('categories', 'id') && !Schema::hasColumn('categories', 'category_id')) {
            $hasFk = collect(Schema::getForeignKeys('products'))
                ->contains(fn ($foreignKey) => in_array('category_id', $foreignKey['columns'], true));

            if ($hasFk) {
                Schema::table('products', function (Blueprint $table) {
                    $table->dropForeign(['category_id']);
                });
            }

            DB::statement('ALTER TABLE categories RENAME COLUMN id TO category_id');

            Schema::table('products', function (Blueprint $table) {
                $table->foreign('category_id', 'products_category_id_foreign')
                    ->references('category_id')
                    ->on('categories')
                    ->nullOnDelete();
            });
        }

        // 2. products: id -> product_id
        if (Schema::hasColumn('products', 'id') && !Schema::hasColumn('products', 'product_id')) {
            $hasFk = collect(Schema::getForeignKeys('order_items'))
                ->contains(fn ($foreignKey) => in_array('product_id', $foreignKey['columns'], true));

            if ($hasFk) {
                Schema::table('order_items', function (Blueprint $table) {
                    $table->dropForeign(['product_id']);
                });
            }

            DB::statement('ALTER TABLE products RENAME COLUMN id TO product_id');

            Schema::table('order_items', function (Blueprint $table) {
                $table->foreign('product_id', 'order_items_product_id_foreign')
                    ->references('product_id')
                    ->on('products')
                    ->cascadeOnDelete();
            });
        }

        // 3. orders: id -> order_id
        if (Schema::hasColumn('orders', 'id') && !Schema::hasColumn('orders', 'order_id')) {
            $hasFk = collect(Schema::getForeignKeys('order_items'))
                ->contains(fn ($foreignKey) => in_array('order_id', $foreignKey['columns'], true));

            if ($hasFk) {
                Schema::table('order_items', function (Blueprint $table) {
                    $table->dropForeign(['order_id']);
                });
            }

            DB::statement('ALTER TABLE orders RENAME COLUMN id TO order_id');

            Schema::table('order_items', function (Blueprint $table) {
                $table->foreign('order_id', 'order_items_order_id_foreign')
                    ->references('order_id')
                    ->on('orders')
                    ->cascadeOnDelete();
            });
        }

        // 4. users: id -> user_id
        if (Schema::hasColumn('users', 'id') && !Schema::hasColumn('users', 'user_id')) {
            $hasOrderFk = collect(Schema::getForeignKeys('orders'))
                ->contains(fn ($foreignKey) => in_array('user_id', $foreignKey['columns'], true));

            if ($hasOrderFk) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->dropForeign(['user_id']);
                });
            }

            $hasPointsFk = Schema::hasTable('user_points_ledger')
                && collect(Schema::getForeignKeys('user_points_ledger'))
                    ->contains(fn ($foreignKey) => in_array('user_id', $foreignKey['columns'], true));

            if ($hasPointsFk) {
                Schema::table('user_points_ledger', function (Blueprint $table) {
                    $table->dropForeign(['user_id']);
                });
            }

            DB::statement('ALTER TABLE users RENAME COLUMN id TO user_id');

            Schema::table('orders', function (Blueprint $table) {
                $table->foreign('user_id', 'orders_user_id_foreign')
                    ->references('user_id')
                    ->on('users')
                    ->cascadeOnDelete();
            });

            Schema::table('user_points_ledger', function (Blueprint $table) {
                $table->foreign('user_id', 'user_points_ledger_user_id_foreign')
                    ->references('user_id')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Revert columns back to id if needed
    }
};

