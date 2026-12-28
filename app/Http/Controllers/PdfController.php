<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;


class PdfController extends Controller
{
  public function generateTicket(Request $request)
{
    $validated = $request->validate([
        'name_user' => 'required|string|max:255',
        'name_event' => 'required|string|max:255',
        'location' => 'nullable|string|max:255',
        'type' => 'nullable|string|max:255',
        'quantity' => 'required|integer|min:1',
        'price' => 'required|numeric|min:0',
        'devise' => 'nullable|string|max:20',
        'qrcode' => 'required|string|max:1000',
        'date_achat' => 'required|date',
        'debut' => 'required|date',
        'heure' => 'required|string',
        'photo_affiche' => 'nullable|string|max:2000',
    ]);

    $poster = $this->resolvePosterUrl($validated['photo_affiche'] ?? null);

    // Texte pour le QR code (utilisez un ID unique)
    $qrText = $validated['qrcode'];
    
    // Générer l'URL du QR code via une API
    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&format=png&data=" . urlencode($qrText);
    
    $data = [
        'ticket' => [
            'user_name' => htmlspecialchars($validated['name_user']),
            'event_name' => htmlspecialchars($validated['name_event']),
            'location' => htmlspecialchars($validated['location'] ?? ''),
            'type' => htmlspecialchars($validated['type'] ?? ''),
            'quantity' => (int) $validated['quantity'],
            'price' => number_format((float) $validated['price'], 2, ',', ' '),
            'devise' => htmlspecialchars($validated['devise'] ?? ''),
            'total' => number_format((float) $validated['price'] * (int) $validated['quantity'], 2, ',', ' '),
            'qrcode_url' => $qrCodeUrl, // IMPORTANT: URL du QR code
            'purchase_date' => \Carbon\Carbon::parse($validated['date_achat'])->format('d/m/Y'),
            'event_date' => \Carbon\Carbon::parse($validated['debut'])->format('d/m/Y'),
            'event_time' => \Carbon\Carbon::parse($validated['heure'])->format('H:i'),
            'photo_affiche' => $validated['photo_affiche'] ?? null,
            'poster_url' => $poster,
            'ticket_id' => strtoupper(substr(md5($qrText), 0, 8)),
        ]
    ];
  
    
    $pdf = PDF::loadView('pdf.billet', $data);
    
    $pdf->setOptions([
        'isHtml5ParserEnabled' => true,
        'isRemoteEnabled' => true,
        'isPhpEnabled' => true,
        'defaultFont' => 'sans-serif',
        'chroot' => public_path(), 
    ]);
    
    return $pdf->download('ticket.pdf');
}

  private function resolvePosterUrl(?string $photoAffiche): ?string
{
    $photoAffiche = trim((string) $photoAffiche);

    if ($photoAffiche === '') {
        return null;
    }

    if (preg_match('#^https?://#i', $photoAffiche)) {
        return $photoAffiche;
    }

    $baseUrl = rtrim((string) env('ENV_POINT_URL', ''), '/');
    if ($baseUrl === '') {
        return null;
    }

    $path = ltrim($photoAffiche, '/');
    if (str_starts_with($path, 'storage/')) {
        return $baseUrl . '/' . $path;
    }

    return $baseUrl . '/storage/app/public/' . $path;
}


 public function testTicket(Request $request)
{
   
    
    $data = [
                'ticket' => [
                    'user_name' => "gg",
                    'event_name' => "gg",
                    'location' => "gg",
                    'type' => "gg",
                    'quantity' => "gg",
                    'price' => "gg",
                    'devise' => "gg",
                    'total' => "gg",
                    'qrcode_url' => "gg",
                    'purchase_date' => "gg",
                    'event_date' => "gg",
                    'event_time' => "gg",
                    'photo_affiche' => "gg",
                    'ticket_id' => "gg",
                ]
            ];
         $pdf = PDF::loadView('pdf.billet',  $data);

    return view('pdf.billet',$data);// Télécharger  
}



}
