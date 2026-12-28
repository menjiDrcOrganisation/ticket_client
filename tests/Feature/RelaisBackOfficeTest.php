<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RelaisBackOfficeTest extends TestCase
{
    /** @var array<int, array> options Guzzle réellement utilisées */
    private array $options = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.backoffice.url' => 'https://api.test/', 'services.backoffice.proxy_secret' => 'secret-partage']);
        Http::fake(function (ClientRequest $request, array $options) {
            $this->options[] = $options;

            return Http::response(['success' => true, 'status' => true, 'data' => [], 'statut' => 'paye', 'download_url' => 'https://api.test/billet.pdf']);
        });
    }

    private function appelerToutesLesRoutes(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '41.0.0.7']);
        $this->get('/')->assertOk();
        $this->postJson('/api/v1/transactions/initier', ['type_billet' => 2]);
        $this->getJson('/api/v1/transactions/TX-1/recapitulatif');
        $this->postJson('/api/v1/transactions/TX-1/valider-paiement');
        $this->getJson('/api/v1/transactions/TX-1/confirmation');
        $this->post('/ticket/telecharger-billet', ['transaction_reference' => 'TX-1'])->assertRedirect('https://api.test/billet.pdf');
        $this->post('/demandeEvenement/send', [
            'nom_evenement' => 'E', 'contact_organisateur' => 'C', 'description' => 'D', 'type_evenement' => 'T', 'statut' => 'en_attente',
        ])->assertSessionHas('success');
    }

    public function test_l_ip_de_l_acheteur_est_transmise_avec_le_secret(): void
    {
        $this->appelerToutesLesRoutes();

        Http::assertSentCount(7);
        $this->assertCount(7, Http::recorded(fn (ClientRequest $r) => str_starts_with($r->url(), 'https://api.test/api/v1/')
            && $r->hasHeader('X-Kimia-Client-Ip', '41.0.0.7') && $r->hasHeader('X-Kimia-Proxy-Secret', 'secret-partage')));
    }

    public function test_une_ip_envoyee_par_le_navigateur_est_ignoree(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '41.0.0.7'])
            ->getJson('/api/v1/transactions/TX-1/confirmation', ['X-Kimia-Client-Ip' => '9.9.9.9', 'X-Forwarded-For' => '9.9.9.9']);

        Http::assertSent(fn (ClientRequest $r) => $r->header('X-Kimia-Client-Ip') === ['41.0.0.7']);
    }

    public function test_sans_secret_aucun_en_tete_n_est_envoye(): void
    {
        config(['services.backoffice.proxy_secret' => null]);
        $this->getJson('/api/v1/transactions/TX-1/confirmation')->assertOk();

        Http::assertSent(fn (ClientRequest $r) => ! $r->hasHeader('X-Kimia-Client-Ip') && ! $r->hasHeader('X-Kimia-Proxy-Secret'));
    }

    public function test_le_certificat_du_back_office_est_toujours_verifie(): void
    {
        $this->appelerToutesLesRoutes();

        $this->assertCount(7, $this->options);
        foreach ($this->options as $options) {
            $this->assertNotFalse($options['verify'] ?? true);
        }
    }

    public function test_les_generateurs_de_billets_publics_sont_retires(): void
    {
        $this->get('/ticket/pdf')->assertNotFound();
        $this->post('/ticket/generate-pdf')->assertNotFound();
        $this->get('/ticket/test')->assertNotFound();
    }
}
