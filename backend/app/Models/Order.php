<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    const UPDATED_AT = null;

    protected $primaryKey = 'order_id';

    protected $appends = ['id'];

    public function getIdAttribute()
    {
        return $this->attributes['order_id'] ?? null;
    }

    protected $fillable = [
        'user_id',
        'customer_name',
        'phone',
        'address',
        'courier',
        'shipping_zone_id',
        'shipping_fee',
        'discount',
        'points_used',
        'points_discount',
        'tax_amount',
        'total_price',
        'status',
        'midtrans_order_id',
        'snap_token',
        'snap_redirect_url',
        'qr_string',
        'payment_status',
        'payment_mode',
        'payment_method',
        'payment_type',
        'paid_at',
        'pickup_at',
        'pickup_deadline',
        'stock_released_at',
    ];

    protected function casts(): array
    {
        return [
            'total_price'       => 'float',
            'shipping_fee'      => 'float',
            'discount'          => 'integer',
            'points_used'       => 'integer',
            'points_discount'   => 'integer',
            'tax_amount'        => 'integer',
            'paid_at'           => 'datetime',
            'pickup_at'         => 'datetime',
            'pickup_deadline'   => 'datetime',
            'stock_released_at' => 'datetime',
        ];
    }

    /**
     * Kembalikan stok yang sempat dikunci, aman dipanggil berulang kali.
     * Stok hanya dilepas satu kali (ditandai kolom stock_released_at).
     */
    public function releaseItemsStock(): bool
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $order = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            if ($order->stock_released_at !== null || $order->payment_status === 'paid') {
                return false;
            }

            $order->load('items');
            foreach ($order->items as $item) {
                if ($item->product_id > 0 && $item->qty > 0) {
                    Product::where('product_id', $item->product_id)->increment('stock', $item->qty);
                }
            }

            $order->update(['stock_released_at' => now()]);
            $this->setAttribute('stock_released_at', $order->stock_released_at);

            return true;
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }
}
