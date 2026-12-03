<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Socle de l'API : disponibilite, CORS pour Angular, protection des routes hotel.
 */
class ApiTest extends TestCase
{
    public function test_ping_repond_et_autorise_le_frontend(): void
    {
        $this->getJson('/api/ping', ['Origin' => 'http://localhost:4200'])
            ->assertOk()
            ->assertJson(['statut' => 'OK'])
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:4200');
    }

    public function test_les_routes_hotel_exigent_un_jeton(): void
    {
        $this->getJson('/api/moi')->assertUnauthorized();
    }

    public function test_les_erreurs_http_sont_en_francais_et_sans_trace_meme_en_mode_debogage(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/adresse-inexistante')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Élément introuvable.']);

        $this->deleteJson('/api/ping')
            ->assertMethodNotAllowed()
            ->assertExactJson(['message' => 'Cette action n\'est pas possible à cette adresse.']);
    }
}
