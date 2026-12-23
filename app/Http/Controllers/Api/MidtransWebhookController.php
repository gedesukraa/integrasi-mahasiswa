<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Keep raw string values (e.g. "20000.00") so SHA-512 matches Midtrans payload verbatim.
        // Midtrans signs notifications with the Signature Secret Key (Settings > Access Keys > Payment), not the Server Key.
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');

        $expectedSignature = hash(
            'sha512',
            $orderId.$statusCode.$grossAmount.(string) config('services.midtrans.signature_key'),
        );

        if (blank(config('services.midtrans.signature_key')) || ! hash_equals($expectedSignature, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) $request->input('fraud_status', '');

        return DB::transaction(function () use ($orderId, $transactionStatus, $fraudStatus) {
            $membership = Membership::with('plan')
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $membership) {
                return response()->json(['message' => 'Order not found'], 404);
            }

            $isSuccess = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if ($isSuccess) {
                if ($membership->status === 'active') {
                    return response()->json(['message' => 'Notification already processed']);
                }

                $days = (int) $membership->plan->durasi_hari;
                $membership->update([
                    'status' => 'active',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays($days)->toDateString(),
                ]);
            } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)
                && $membership->status === 'pending') {
                $membership->update(['status' => 'expired']);
            }

            return response()->json(['message' => 'Notification processed']);
        });
    }
}
