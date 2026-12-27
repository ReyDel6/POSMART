<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_revokes_the_current_personal_access_token(): void
    {
        $user = User::create([
            'name' => 'Logout User',
            'email' => 'logout@t.dev',
            'password' => 'password',
            'role' => 'user',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/user/logout.php')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_product_endpoint_rejects_negative_price_and_stock(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'products-admin@t.dev',
            'password' => 'password',
            'role' => 'admin',
        ]);
        Sanctum::actingAs($admin);

        $this->postJson('/admin/products.php', [
            'name' => 'Produk negatif',
            'price' => -100,
            'stock' => -1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['price', 'stock']);

        $this->assertDatabaseMissing('products', ['name' => 'Produk negatif']);
    }

    public function test_product_upload_uses_configured_cloudinary_and_returns_remote_url(): void
    {
        config([
            'services.cloudinary.cloud_name' => 'test-cloud',
            'services.cloudinary.api_key' => 'test-key',
            'services.cloudinary.api_secret' => 'test-secret',
        ]);
        Http::fake([
            'https://api.cloudinary.com/*' => Http::response([
                'secure_url' => 'https://res.cloudinary.com/test-cloud/image/upload/test.png',
                'public_id' => 'posmart/products/test',
            ]),
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'upload-admin@t.dev',
            'password' => 'password',
            'role' => 'admin',
        ]);
        Sanctum::actingAs($admin);

        $this->postJson('/admin/upload_product_image.php', [
            'image' => UploadedFile::fake()->create('product.png', 10, 'image/png'),
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('image_url', 'https://res.cloudinary.com/test-cloud/image/upload/test.png');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/v1_1/test-cloud/image/upload'));
    }

    public function test_purchase_price_estimation_command_is_preview_only_without_apply(): void
    {
        $product = Product::create([
            'barcode' => 'EST-001',
            'name' => 'Estimasi',
            'price' => 10000,
            'purchase_price' => 0,
            'category' => 'Food',
            'stock' => 5,
            'image' => 'placeholder.jpg',
        ]);

        Artisan::call('products:estimate-purchase-prices');
        $this->assertSame(0, $product->fresh()->purchase_price);
        $this->assertFalse($product->fresh()->purchase_price_is_estimated);

        Artisan::call('products:estimate-purchase-prices', ['--apply' => true]);
        $this->assertSame(8000, $product->fresh()->purchase_price);
        $this->assertTrue($product->fresh()->purchase_price_is_estimated);
    }
}
