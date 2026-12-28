<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // Aucun appel réel : le test ne dépend pas d'un back-office lancé.
        Http::fake(['*' => Http::response(['data' => []])]);

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
