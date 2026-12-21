<?php

namespace App\Providers;

use App\Models\central\JetonAcces;
use App\Services\paiement\PasserelleAucune;
use App\Services\paiement\PasserellePaiement;
use App\Services\paiement\PasserelleSimulation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /** Tentatives de connexion autorisees par minute (par identifiant et par adresse IP). */
    private const TENTATIVES_CONNEXION_PAR_MINUTE = 5;

    /** Inscriptions d'hotel autorisees par heure et par adresse IP. */
    private const INSCRIPTIONS_PAR_HEURE = 5;

    /** Sauvegardes telechargees par un meme gerant (M8) : chacune exporte toute la base. */
    private const SAUVEGARDES_PAR_HEURE = 10;

    /** Paiements en ligne tentes par un meme gerant en une minute (codes OTP faux en serie). */
    private const PAIEMENTS_PAR_MINUTE = 5;

    public function register(): void
    {
        // Paiement en ligne de l'abonnement. La simulation n'est jamais active en production :
        // sinon un hotel pourrait prolonger son abonnement avec le code d'essai.
        $this->app->bind(PasserellePaiement::class, fn () => match (config('gestionhotel.paiementEnLigne.passerelle')) {
            'simulation' => $this->app->isProduction() ? new PasserelleAucune : new PasserelleSimulation,
            default => new PasserelleAucune,
        });
    }

    public function boot(): void
    {
        // Les jetons Sanctum restent dans la base CENTRALE, meme apres bascule sur la base d'un hotel.
        Sanctum::usePersonalAccessTokenModel(JetonAcces::class);

        // Reponses JSON sans enveloppe "data" : { ... } ou [ ... ] directement.
        JsonResource::withoutWrapping();

        // Regle de mot de passe commune a toute l'application : 8 caracteres, lettres et chiffres.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->configurerLimitesDeTentatives();
    }

    /**
     * Protection contre les essais de mots de passe en serie et les inscriptions abusives.
     */
    private function configurerLimitesDeTentatives(): void
    {
        RateLimiter::for('connexion', fn (Request $request) => Limit::perMinute(self::TENTATIVES_CONNEXION_PAR_MINUTE)
            ->by(mb_strtolower((string) $request->input('login')).'|'.$request->ip()));

        RateLimiter::for('inscription', fn (Request $request) => Limit::perHour(self::INSCRIPTIONS_PAR_HEURE)
            ->by($request->ip()));

        // Paiement en ligne : quelques essais de code OTP par minute et par gerant.
        RateLimiter::for('paiement', fn (Request $request) => Limit::perMinute(self::PAIEMENTS_PAR_MINUTE)
            ->by((string) $request->user()?->getAuthIdentifier()));

        RateLimiter::for('sauvegarde', fn (Request $request) => Limit::perHour(self::SAUVEGARDES_PAR_HEURE)
            ->by((string) $request->user()?->getAuthIdentifier()));
    }
}
