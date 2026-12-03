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
}
