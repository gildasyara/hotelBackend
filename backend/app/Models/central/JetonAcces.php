<?php

namespace App\Models\central;

use Laravel\Sanctum\PersonalAccessToken;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Jeton d'API Sanctum, force sur la base CENTRALE.
 * (La table personal_access_tokens est imposee par Sanctum et garde son nom d'origine.)
 */
class JetonAcces extends PersonalAccessToken
{
    use CentralConnection;

    protected $table = 'personal_access_tokens';
}
