<?php

namespace App\Services;

use Midtrans\Snap;
use Midtrans\Config;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        Config::$isProduction = false;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function generateSnapToken($order, $items)
    {
        $params = [
            'transaction_details' => [
                'order_id' => $order->transaction_number . '-' . time(),
                'gross_amount' => (int) $order->total,
            ],
            'customer_details' => [
                'first_name' => substr($order->name ?? 'Umum', 0, 20),
            ],
            'enabled_payments' => ['qris', 'gopay', 'shopeepay'],
        ];

        return Snap::getSnapToken($params);
    }
}