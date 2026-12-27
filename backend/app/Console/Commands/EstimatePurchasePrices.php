<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class EstimatePurchasePrices extends Command
{
    protected $signature = 'products:estimate-purchase-prices {--apply : Save estimates for products with a zero purchase price}';

    protected $description = 'Estimate missing product purchase prices as 80% of selling price.';

    public function handle(): int
    {
        $products = Product::where('purchase_price', 0)->where('price', '>', 0);
        $count = (clone $products)->count();

        $this->info("{$count} produk memiliki harga beli nol dan harga jual positif.");
        if (!$this->option('apply')) {
            $this->comment('Pratinjau saja. Tambahkan --apply untuk menyimpan estimasi.');

            return self::SUCCESS;
        }

        $products->orderBy('product_id')->eachById(function (Product $product) {
            $product->update([
                'purchase_price' => (int) round($product->price * 0.8),
                'purchase_price_is_estimated' => true,
            ]);
        }, column: 'product_id');

        $this->warn('Harga beli sintetis telah disimpan sebagai estimasi, bukan biaya aktual.');

        return self::SUCCESS;
    }
}
