<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminUploadController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'image' => 'required|file|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        $upload = $this->uploadToCloudinary($validated['image'], 'posmart/products');
        if ($upload instanceof \Illuminate\Http\JsonResponse) {
            return $upload;
        }

        return response()->json([
            'status'     => 'success',
            'message'    => 'Gambar berhasil diunggah.',
            'image_name' => $upload['secure_url'],
            'image_url'  => $upload['secure_url'],
        ]);
    }

    public function logo(Request $request)
    {
        $validated = $request->validate([
            'logo' => 'required|file|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $upload = $this->uploadToCloudinary($validated['logo'], 'posmart/store');
        if ($upload instanceof \Illuminate\Http\JsonResponse) {
            return $upload;
        }

        Setting::updateOrCreate(['key' => 'store_logo'], ['value' => $upload['secure_url']]);

        return response()->json([
            'status'    => 'success',
            'image_url' => $upload['secure_url'],
        ]);
    }

    private function uploadToCloudinary($file, string $folder): array|\Illuminate\Http\JsonResponse
    {
        $cloudName = (string) config('services.cloudinary.cloud_name');
        $apiKey = (string) config('services.cloudinary.api_key');
        $apiSecret = (string) config('services.cloudinary.api_secret');

        if ($cloudName === '' || $apiKey === '' || $apiSecret === '') {
            Log::error('Cloudinary upload is not configured.');

            return response()->json([
                'status'  => 'error',
                'message' => 'Penyimpanan gambar belum dikonfigurasi.',
            ], 503);
        }

        $parameters = [
            'folder'    => $folder,
            'public_id' => Str::uuid()->toString(),
            'timestamp' => time(),
        ];
        ksort($parameters);
        $signature = sha1(collect($parameters)
            ->map(fn ($value, $key) => $key . '=' . $value)
            ->implode('&') . $apiSecret);

        try {
            $response = Http::timeout(20)
                ->asMultipart()
                ->attach('file', $file->getContent(), $file->getClientOriginalName())
                ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                    ...$parameters,
                    'api_key'   => $apiKey,
                    'signature' => $signature,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('Cloudinary upload connection failed: ' . $exception->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak dapat terhubung ke penyimpanan gambar.',
            ], 502);
        }

        if (!$response->successful() || empty($response->json('secure_url'))) {
            Log::error('Cloudinary rejected an image upload.', [
                'status' => $response->status(),
                'body'   => $response->json(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Penyimpanan gambar menolak unggahan.',
            ], 502);
        }

        return $response->json();
    }
}
