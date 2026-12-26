<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DemandeEvenementTest extends TestCase
{
    public function test_request_form_is_rendered_with_required_fields(): void
    {
        $this->get('/demandeEvenement/create')
            ->assertOk()
            ->assertSee('name="nom_evenement"', false)
            ->assertSee('name="contact_organisateur"', false)
            ->assertSee('name="type_evenement"', false)
            ->assertSee('name="description"', false);
    }

    public function test_request_is_forwarded_with_default_status(): void
    {
        Http::fake([
            '*' => Http::response(['status' => true, 'message' => 'Demande enregistrée'], 201),
        ]);

        $this->from('/demandeEvenement/create')
            ->post('/demandeEvenement/send', [
                'nom_evenement' => 'Festival Test',
                'contact_organisateur' => '+243000000000',
                'description' => 'Description de test',
                'type_evenement' => 'Festival',
            ])
            ->assertRedirect('/demandeEvenement/create')
            ->assertSessionHas('success');

        Http::assertSent(function (ClientRequest $request) {
            $data = $request->data();

            return $request->method() === 'POST'
                && str_ends_with($request->url(), '/api/v1/demande-evenement')
                && ($data['nom_evenement'] ?? null) === 'Festival Test'
                && ($data['statut'] ?? null) === 'en_attente';
        });
    }

    public function test_request_validation_returns_errors_to_the_form(): void
    {
        Http::fake();

        $this->from('/demandeEvenement/create')
            ->post('/demandeEvenement/send', [])
            ->assertRedirect('/demandeEvenement/create')
            ->assertSessionHasErrors([
                'nom_evenement',
                'contact_organisateur',
                'description',
                'type_evenement',
            ]);

        Http::assertNothingSent();
    }

    public function test_all_category_is_not_repeated_for_an_event_type_named_all(): void
    {
        Http::fake([
            '*' => Http::response([
                'data' => [[
                    'nom' => 'Événement test',
                    'date_debut' => '2026-12-25',
                    'date_fin' => '2026-12-25',
                    'salle' => 'Salle test',
                    'adresse' => 'Kinshasa',
                    'url_evenement' => 'evenement-test',
                    'type_evenement' => ['nom_type' => 'Toutes'],
                    'type_billets' => [],
                ]],
            ], 200),
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();
        preg_match_all('/data-category="all"/', $html, $allCategoryMatches);

        $this->assertCount(1, $allCategoryMatches[0]);
        $this->assertDoesNotMatchRegularExpression(
            '/<button[^>]+data-category="toutes"[^>]*>/',
            $html
        );
    }
}
