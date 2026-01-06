<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Midtrans\Notification;

class PaymentCallbackController extends Controller
{
    public function handle(Request $request)
    {
        \Midtrans\Config::$serverKey = config('services.midtrans.serverKey');
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.isProduction');

        try {
            $notif = new Notification();
            $orderIdFull = $notif->order_id;
            $orderId = explode('-', $orderIdFull)[0];

            $transaction = Transaction::where('transaction_number', $orderId)->first();

            if (!$transaction)
                return response()->json(['message' => 'Not Found'], 404);

            $status = $notif->transaction_status;
            if ($status == 'settlement' || $status == 'capture') {
                if ($transaction->status === 'pending') {
                    $transaction->update(['status' => 'success']);

                    // POTONG STOK DI SINI UNTUK QRIS
                    foreach ($transaction->transactionItems as $item) {
                        $product = \App\Models\Product::find($item->product_id);
                        if ($product) {
                            $product->decrement('stock', $item->quantity);
                        }
                    }
                }
            } elseif ($status == 'pending') {
                $transaction->update(['status' => 'pending']);
            } else {
                $transaction->update(['status' => 'failed']);
            }

            return response()->json(['message' => 'OK']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}