<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransactionApiProxyTest extends TestCase
{
    public function test_transaction_creation_is_forwarded_and_upstream_response_is_preserved(): void
    {
        $payload = [
            'type_billet' => 2,
            'nombre_reel' => 1,
            'nom_complet_client' => 'Acheteur Test',
            'numero_client' => '+243000000000',
            'service' => 'MPESA',
            'id_evenement' => 20,
            'devise' => 'CDF',
        ];

        Http::fake([
            '*' => Http::response([
                'status' => true,
                'transaction' => ['reference' => 'TX-123'],
            ], 201),
        ]);

        $response = $this->postJson('/api/v1/transactions/initier', $payload);

        $response->assertStatus(201)->assertJsonPath('transaction.reference', 'TX-123');
        Http::assertSent(function (ClientRequest $request) use ($payload) {
            return $request->method() === 'POST'
                && str_ends_with($request->url(), '/api/v1/transactions/initier')
                && $request->data() === $payload;
        });
    }

    public function test_transaction_recap_route_preserves_upstream_not_found_status(): void
    {
        Http::fake([
            '*' => Http::response(['status' => false, 'message' => 'Transaction introuvable.'], 404),
        ]);

        $this->getJson('/api/v1/transactions/TX-UNKNOWN/recapitulatif')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Transaction introuvable.');

        Http::assertSent(function (ClientRequest $request) {
            return $request->method() === 'GET'
                && str_ends_with($request->url(), '/api/v1/transactions/TX-UNKNOWN/recapitulatif');
        });
    }

    public function test_idempotency_key_is_forwarded_and_replay_header_preserved(): void
    {
        $cle = '6f1c2b8e-4a7d-4e3b-9c1a-2d5e8f0a7b31';
        Http::fake([
            '*' => Http::response(['status' => true, 'transaction' => ['reference' => 'TX-123']], 200, ['Idempotent-Replayed' => 'true']),
        ]);

        $this->postJson('/api/v1/transactions/initier', ['type_billet' => 2], ['Idempotency-Key' => $cle])
            ->assertOk()
            ->assertHeader('Idempotent-Replayed', 'true');

        Http::assertSent(fn (ClientRequest $request) => $request->hasHeader('Idempotency-Key', $cle));
    }

    public function test_malformed_idempotency_key_is_not_forwarded(): void
    {
        Http::fake(['*' => Http::response(['status' => true, 'transaction' => ['reference' => 'TX-1']], 201)]);

        $this->postJson('/api/v1/transactions/initier', ['type_billet' => 2], ['Idempotency-Key' => "abc\r\nX-Injected: 1"])
            ->assertCreated()
            ->assertHeaderMissing('Idempotent-Replayed');

        Http::assertSent(fn (ClientRequest $request) => ! $request->hasHeader('Idempotency-Key'));
    }

    public function test_payment_conflict_code_is_passed_through_to_the_browser(): void
    {
        Http::fake([
            '*' => Http::response(['status' => false, 'code' => 'active_payment', 'message' => 'Un paiement est déjà en cours.'], 409),
        ]);

        $this->postJson('/api/v1/transactions/TX-123/valider-paiement')
            ->assertStatus(409)
            ->assertJsonPath('code', 'active_payment');
    }
}
