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
}
