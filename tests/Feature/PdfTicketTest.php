<?php

namespace Tests\Feature;

use Tests\TestCase;

class PdfTicketTest extends TestCase
{
    public function test_ticket_view_accepts_relative_poster_path(): void
    {
        config(['ENV_POINT_URL' => 'https://api.example.com']);

        $html = view('pdf.billet', [
            'ticket' => [
                'photo_affiche' => 'affiches/test.png',
                'poster_url' => 'https://api.example.com/storage/app/public/affiches/test.png',
            ],
        ])->render();

        $this->assertStringContainsString(
            "background-image: url('https://api.example.com/storage/app/public/affiches/test.png')",
            $html
        );
    }

    public function test_ticket_view_accepts_absolute_poster_url_without_path_duplication(): void
    {
        $absoluteUrl = 'https://example.com/affiches/test.png';

        $html = view('pdf.billet', [
            'ticket' => [
                'photo_affiche' => $absoluteUrl,
                'poster_url' => $absoluteUrl,
            ],
        ])->render();

        $this->assertStringContainsString(
            "background-image: url('https://example.com/affiches/test.png')",
            $html
        );
        $this->assertStringNotContainsString(
            'storage/app/public/https://example.com',
            $html
        );
    }
}
