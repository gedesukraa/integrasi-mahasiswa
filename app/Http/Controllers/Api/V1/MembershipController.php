<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function plans()
    {
        return response()->json(MembershipPlan::orderBy('id')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mahasiswa_id' => ['required', 'exists:mahasiswas,id'],
            'membership_plan_id' => ['required', 'exists:membership_plans,id'],
        ]);

        $membership = Membership::create([
            ...$validated,
            'status' => 'pending',
        ]);

        return response()->json($membership->load(['mahasiswa', 'plan']), 201);
    }

    public function show(Membership $membership)
    {
        return response()->json($membership->load(['mahasiswa', 'plan']));
    }

    public function checkout(Membership $membership, MidtransService $midtrans)
    {
        $membership->load(['mahasiswa', 'plan']);

        $orderId = 'MEM-'.$membership->id.'-'.now()->timestamp;
        $membership->update([
            'order_id' => $orderId,
            'status' => 'pending',
        ]);

        // Always read authoritative price from membership_plans in DB, never from client input.
        $snap = $midtrans->createSnapTransaction(
            $orderId,
            (int) $membership->plan->harga,
            $membership->mahasiswa->nama,
        );

        return response()->json([
            'order_id' => $orderId,
            'gross_amount' => (int) $membership->plan->harga,
            'token' => $snap['token'] ?? null,
            'redirect_url' => $snap['redirect_url'] ?? null,
            'status' => $membership->status,
        ]);
    }
}
