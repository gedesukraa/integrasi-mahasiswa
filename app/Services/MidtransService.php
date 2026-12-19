<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MidtransService
{
    public function createSnapTransaction(string $orderId, int $grossAmount, string $customerName): array
    {
        $url = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->post($url, [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => $customerName,
                ],
            ])
            ->throw()
            ->json();
    }
}
