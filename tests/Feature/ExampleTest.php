<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        Http::fake([
            'https://github.com/*' => Http::response('', 503),
            'https://api.chess.com/*' => Http::response([], 503),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Tirtanusa Kurnia Adhi Perdana');
        $response->assertSee('info@tirtanusa.dev');
        $response->assertSee('tirtanusa.dev');
        $response->assertSee('Full Stack Developer');
        $response->assertSee('Web Development Intern');
        $response->assertSee('Research Assistant (NLP)');
        $response->assertSee('Laboratory Assistant');
        $response->assertSee('CineSuggest');
        $response->assertSee('Project Overwatch');
        $response->assertSee('Mobile Programming Capstone');
        $response->assertSee('SPEML POC');
        $response->assertSee('Barber.ID');
        $response->assertSee('Simple Wallet App');
        $response->assertSee('Fullstack Web Development Batch 2');
        $response->assertSee('Universitas Ahmad Dahlan');
        $response->assertSee('CV-Tirtanusa-Kurnia-Adhi-Perdana.pdf');
        $this->assertFileExists(public_path('CV-Tirtanusa-Kurnia-Adhi-Perdana.pdf'));
    }
}
