<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;

class ApiController extends Controller
{
    private function baseUrl(): string
    {
        return rtrim((string) config('services.backoffice.url'), '/');
    }

    /**
     * Client HTTP vers le back-office (certificat TLS toujours vérifié). L'IP de l'acheteur est transmise avec le
     * secret partagé pour que la limite de requêtes s'applique à chaque acheteur, et non à tout le site.
     */
    private function backoffice(array $headers = []): PendingRequest
    {
        $secret = (string) config('services.backoffice.proxy_secret');
        if ($secret !== '') {
            $headers += ['X-Kimia-Client-Ip' => (string) request()->ip(), 'X-Kimia-Proxy-Secret' => $secret];
        }

        return Http::withHeaders($headers);
    }

    public function initierTransaction(Request $request)
    {
        // Clé d'idempotence du navigateur : relayée si son format est valide (le backend la contrôle aussi).
        $cle = (string) $request->header('Idempotency-Key', '');
        $headers = preg_match('/^[A-Za-z0-9_\-]{8,64}$/', $cle) ? ['Idempotency-Key' => $cle] : [];

        return $this->proxyTransactionApi('POST', '/transactions/initier', $request->only([
            'type_billet',
            'nombre_reel',
            'nom_complet_client',
            'numero_client',
            'service',
            'id_evenement',
            'devise',
        ]), $headers);
    }

    public function getRecapitulatifTransaction(string $reference)
    {
        return $this->proxyTransactionApi(
            'GET',
            '/transactions/' . rawurlencode($reference) . '/recapitulatif'
        );
    }

    public function validerPaiementTransaction(string $reference)
    {
        return $this->proxyTransactionApi(
            'POST',
            '/transactions/' . rawurlencode($reference) . '/valider-paiement'
        );
    }

    public function getConfirmationTransaction(string $reference)
    {
        return $this->proxyTransactionApi(
            'GET',
            '/transactions/' . rawurlencode($reference) . '/confirmation'
        );
    }

    private function proxyTransactionApi(string $method, string $path, array $payload = [], array $headers = [])
    {
        $baseUrl = $this->baseUrl();

        if ($baseUrl === '') {
            return response()->json([
                'status' => false,
                'message' => 'Configuration API manquante.',
            ], 500);
        }

        try {
            $request = $this->backoffice($headers)->acceptJson()->asJson();
            $response = $method === 'POST'
                ? $request->post($baseUrl . '/api/v1' . $path, $payload)
                : $request->get($baseUrl . '/api/v1' . $path);
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Impossible de joindre le service de paiement.',
            ], 502);
        }

        $proxied = response($response->body(), $response->status())
            ->header('Content-Type', $response->header('Content-Type', 'application/json'));

        if ($response->header('Idempotent-Replayed') !== '') {
            $proxied->header('Idempotent-Replayed', $response->header('Idempotent-Replayed'));
        }

        return $proxied;
    }

    // Récupérer tous les événements
    public function getEvenements()
    {
        $response = $this->backoffice()->get($this->baseUrl() . '/api/v1/evenements');

        if ($response->successful()) {
            $data = $response->json();
            
            return view('evenements', ['evenements' => $data['data']]);
        } else {
            return view('evenements', ['evenements' => [], 'error' => 'Impossible de récupérer les données']);
        }
    }

    // Récupérer un événement spécifique via short_url
    public function getEvenement($short_url)
    {
        $response = $this->backoffice()->get($this->baseUrl() . '/api/v1/evenements/' . rawurlencode($short_url));

        if ($response->successful()) {
            $data = $response->json();

            if ($data['success']) {
                $evenement = $data['data'];
                return view('evenementsiggle', compact('evenement'));
            } else {
                return view('evenementsiggle', ['error' => 'Événement non trouvé']);
            }
        } else {
            return view('evenementsiggle', ['error' => 'Erreur lors de la récupération des données']);
        }
    }

public function sendDemandeEvenement(Request $request)
{
    $validated = $request->validate([
        'nom_evenement' => 'required|string|max:255',
        'contact_organisateur' => 'required|string|max:255',
        'description' => 'required|string',
        'type_evenement' => 'required|string|max:255',
        'affiche' => 'nullable|image|max:5120',
        'statut' => 'nullable|string|max:255',
    ]);

    $baseUrl = $this->baseUrl();
    if ($baseUrl === '') {
        return redirect()->route('demandeEvenement.create')
            ->withInput()
            ->with('error', 'Configuration API manquante.');
    }

    $payload = [
        'nom_evenement' => $validated['nom_evenement'],
        'contact_organisateur' => $validated['contact_organisateur'],
        'description' => $validated['description'],
        'type_evenement' => $validated['type_evenement'],
        'statut' => $validated['statut'] ?? 'en_attente',
    ];

    try {
        $http = $this->backoffice();

        $file = $request->file('affiche');
        $response = $file
            ? $http->attach(
                'affiche',
                fopen($file->getRealPath(), 'rb'),
                $file->getClientOriginalName(),
                ['Content-Type' => $file->getMimeType()]
            )->post($baseUrl . '/api/v1/demande-evenement', $payload)
            : $http->asJson()->post($baseUrl . '/api/v1/demande-evenement', $payload);

        if ($response->successful()) {
            return redirect()->route('demandeEvenement.create')
                ->with('success', 'Demande envoyée avec succès, vous serez contacté dans les plus brefs délais');
        }

        $responseData = $response->json();
        $message = is_array($responseData) && !empty($responseData['message'])
            ? $responseData['message']
            : 'Impossible d\'envoyer la demande pour le moment.';

        return redirect()->route('demandeEvenement.create')
            ->withInput()
            ->with('error', $message);
    } catch (\Throwable $exception) {
        report($exception);

        return redirect()->route('demandeEvenement.create')
            ->withInput()
            ->with('error', 'Impossible d\'envoyer la demande pour le moment.');
    }
}

public function telechargerBilletParCode(Request $request)
{
    $validated = $request->validate([
        'transaction_reference' => 'required|string|max:100',
    ]);

    $baseUrl = $this->baseUrl();
    $reference = strtoupper(trim($validated['transaction_reference']));

    if ($baseUrl === '') {
        return redirect()->back()->withInput()->with('ticket_download_error', 'Configuration API manquante.');
    }

    try {
        $confirmationResponse = $this->backoffice()->get($baseUrl . '/api/v1/transactions/' . rawurlencode($reference) . '/confirmation');

        $confirmationData = $confirmationResponse->json();

        if (!$confirmationResponse->successful() || !($confirmationData['status'] ?? false)) {
            $message = $confirmationData['message'] ?? 'Code transaction introuvable.';
            return redirect()->back()->withInput()->with('ticket_download_error', $message);
        }

        $statut = strtolower((string) ($confirmationData['statut'] ?? ''));
        if (!in_array($statut, ['paye', 'paye_sans_billet'], true)) {
            return redirect()->back()->withInput()->with('ticket_download_error', 'Paiement non valide pour ce code transaction.');
        }

        $downloadUrl = (string) ($confirmationData['download_url'] ?? '');
        if ($downloadUrl === '') {
            return redirect()->back()->withInput()->with('ticket_download_error', 'Billet indisponible pour le moment.');
        }

        return redirect()->away($downloadUrl);
    } catch (\Throwable $e) {
        return redirect()->back()->withInput()->with('ticket_download_error', 'Impossible de télécharger le billet pour le moment.');
    }
}

    public function createDemandeEvenement(Request $request)
    {
        return view('demandeEvenement.create');
    }

    }

