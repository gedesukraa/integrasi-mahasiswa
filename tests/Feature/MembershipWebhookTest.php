<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Membership;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MembershipWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $serverKey = 'SB-Mid-server-test-key';

    private string $signatureKey = 'Mid-server-test-signature-key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => $this->serverKey]);
        config(['services.midtrans.signature_key' => $this->signatureKey]);
        config(['services.midtrans.is_production' => false]);
    }

    private function sign(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$this->signatureKey);
    }

    private function seedStudentAndPlan(): array
    {
        $mahasiswa = Mahasiswa::create([
            'nim' => '230001',
            'nama' => 'Ayu Lestari',
            'angkatan' => 2023,
            'jurusan' => 'Teknologi Informasi',
        ]);
        $plan = MembershipPlan::create([
            'nama' => 'Premium',
            'harga' => 20000,
            'durasi_hari' => 30,
        ]);

        return [$mahasiswa, $plan];
    }

    public function test_new_membership_starts_pending(): void
    {
        [$mahasiswa, $plan] = $this->seedStudentAndPlan();

        $this->postJson('/api/v1/memberships', [
            'mahasiswa_id' => $mahasiswa->id,
            'membership_plan_id' => $plan->id,
        ])->assertStatus(201)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('mahasiswa.nim', '230001')
            ->assertJsonPath('plan.harga', 20000);
    }

    public function test_checkout_uses_database_price_and_ignores_client_amount(): void
    {
        [$mahasiswa, $plan] = $this->seedStudentAndPlan();
        $membership = Membership::create([
            'mahasiswa_id' => $mahasiswa->id,
            'membership_plan_id' => $plan->id,
            'status' => 'pending',
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'fake-snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/fake-snap-token',
            ], 201),
        ]);

        $response = $this->postJson("/api/v1/memberships/{$membership->id}/checkout", [
            'gross_amount' => 1, // Attempted price tampering from client must be ignored.
        ]);

        $response->assertOk()
            ->assertJsonPath('gross_amount', 20000)
            ->assertJsonPath('token', 'fake-snap-token');

        Http::assertSent(fn ($req) => $req['transaction_details']['gross_amount'] === 20000
            && str_starts_with($req['transaction_details']['order_id'], "MEM-{$membership->id}-"));
    }

    public function test_webhook_rejects_everything_when_signature_key_is_not_configured(): void
    {
        config(['services.midtrans.signature_key' => null]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'MEM-UNKNOWN-999',
            'status_code' => '200',
            'gross_amount' => '20000.00',
            'signature_key' => hash('sha512', 'MEM-UNKNOWN-99920020000.00'),
        ])->assertForbidden();
    }

    public function test_webhook_rejects_invalid_signature_without_changing_data(): void
    {
        [$mahasiswa, $plan] = $this->seedStudentAndPlan();
        $membership = Membership::create([
            'mahasiswa_id' => $mahasiswa->id,
            'membership_plan_id' => $plan->id,
            'status' => 'pending',
            'order_id' => 'MEM-1-1000',
        ]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'MEM-1-1000',
            'status_code' => '200',
            'gross_amount' => '20000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403)
            ->assertJson(['message' => 'Invalid signature']);

        $this->assertSame('pending', $membership->fresh()->status);
        $this->assertNull($membership->fresh()->start_date);
    }

    public function test_webhook_activates_membership_and_is_idempotent_on_replay(): void
    {
        [$mahasiswa, $plan] = $this->seedStudentAndPlan();
        $membership = Membership::create([
            'mahasiswa_id' => $mahasiswa->id,
            'membership_plan_id' => $plan->id,
            'status' => 'pending',
            'order_id' => 'MEM-2-2000',
        ]);

        $payload = [
            'order_id' => 'MEM-2-2000',
            'status_code' => '200',
            'gross_amount' => '20000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $this->sign('MEM-2-2000', '200', '20000.00'),
        ];

        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson(['message' => 'Notification processed']);

        $activated = $membership->fresh();
        $this->assertSame('active', $activated->status);
        $this->assertSame(now()->toDateString(), $activated->start_date->toDateString());
        $this->assertSame(now()->addDays(30)->toDateString(), $activated->end_date->toDateString());

        // Move clock forward and replay identical notification — end_date must NOT extend.
        $this->travel(5)->days();

        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson(['message' => 'Notification already processed']);

        $replayed = $membership->fresh();
        $this->assertSame($activated->start_date->toDateString(), $replayed->start_date->toDateString());
        $this->assertSame($activated->end_date->toDateString(), $replayed->end_date->toDateString());
    }

    public function test_webhook_unknown_order_id_returns_404_and_keeps_other_rows(): void
    {
        [$mahasiswa, $plan] = $this->seedStudentAndPlan();
        $existing = Membership::create([
            'mahasiswa_id' => $mahasiswa->id,
            'membership_plan_id' => $plan->id,
            'status' => 'pending',
            'order_id' => 'MEM-3-3000',
        ]);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'MEM-UNKNOWN-999',
            'status_code' => '200',
            'gross_amount' => '20000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $this->sign('MEM-UNKNOWN-999', '200', '20000.00'),
        ])->assertStatus(404)
            ->assertJson(['message' => 'Order not found']);

        $this->assertSame('pending', $existing->fresh()->status);
    }

    public function test_graphql_exposes_membership_and_plan_relations(): void
    {
        [$mahasiswa, $plan] = $this->seedStudentAndPlan();
        $membership = Membership::create([
            'mahasiswa_id' => $mahasiswa->id,
            'membership_plan_id' => $plan->id,
            'status' => 'pending',
        ]);

        $this->postJson('/graphql', [
            'query' => 'query CheckMembership($id: ID!) {
                membershipPlans { id nama harga durasi_hari }
                membership(id: $id) {
                    id status
                    mahasiswa { nim nama }
                    plan { nama harga }
                }
            }',
            'variables' => ['id' => $membership->id],
        ])->assertOk()
            ->assertJsonPath('data.membershipPlans.0.nama', 'Premium')
            ->assertJsonPath('data.membership.mahasiswa.nim', '230001')
            ->assertJsonPath('data.membership.plan.harga', 20000);
    }
}
