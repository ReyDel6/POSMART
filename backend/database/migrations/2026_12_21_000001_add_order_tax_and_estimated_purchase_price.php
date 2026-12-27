<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'tax_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedInteger('tax_amount')->default(0);
            });
        }

        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'purchase_price_is_estimated')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('purchase_price_is_estimated')->default(false);
            });
        }

        if (Schema::hasTable('order_items') && !Schema::hasColumn('order_items', 'list_price')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->unsignedInteger('list_price')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'tax_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('tax_amount');
            });
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'purchase_price_is_estimated')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('purchase_price_is_estimated');
            });
        }

        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'list_price')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('list_price');
            });
        }
    }
};
