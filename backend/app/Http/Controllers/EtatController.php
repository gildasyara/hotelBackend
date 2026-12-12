<?php

namespace App\Http\Controllers;

use App\Etats\Etat;
use App\Services\EtatService;
use App\Services\ExportEtatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Etats imprimables (M6), en JSON (affichage), PDF ou Excel : ?format=pdf|xlsx.
 *
 * - Recettes et sejours d'une periode : gerant et comptable.
 * - Registre des clients presents : tous les roles.
 */
class EtatController extends Controller
{
    /** Periode maximale d'un etat, en jours. */
    public const JOURS_MAX = 366;

    public function __construct(
        private readonly EtatService $etats,
        private readonly ExportEtatService $export,
    ) {}

    /**
     * GET /api/etats/recettes?du=&au=&format=
     */
    public function recettes(Request $request): Response
    {
        [$du, $au] = $this->periode($request);

        return $this->sortie($request, $this->etats->recettes($du, $au), $du->toDateString().'-au-'.$au->toDateString());
    }

    /**
     * GET /api/etats/sejours?du=&au=&format=
     */
    public function sejours(Request $request): Response
    {
        [$du, $au] = $this->periode($request);

        return $this->sortie($request, $this->etats->sejours($du, $au), $du->toDateString().'-au-'.$au->toDateString());
    }

    /**
     * GET /api/etats/clients-presents?date=&format= (aujourd'hui par defaut)
     */
    public function presents(Request $request): Response
    {
        $parametres = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'format' => ['nullable', Rule::in(ExportEtatService::FORMATS)],
        ], [
            'date.before_or_equal' => 'Choisissez aujourd\'hui ou une date passée.',
        ]);

        $date = isset($parametres['date']) ? Carbon::parse($parametres['date']) : Carbon::today();

        return $this->sortie($request, $this->etats->presents($date), $date->toDateString());
    }

    // ------------------------------------------------------------------

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function periode(Request $request): array
    {
        $parametres = $request->validate([
            'du' => ['required', 'date_format:Y-m-d'],
            'au' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:du',
                function (string $attribut, mixed $valeur, \Closure $echec) use ($request) {
                    if (Carbon::parse($request->input('du'))->diffInDays(Carbon::parse($valeur)) >= self::JOURS_MAX) {
                        $echec('Un état couvre au plus '.self::JOURS_MAX.' jours.');
                    }
                },
            ],
            'format' => ['nullable', Rule::in(ExportEtatService::FORMATS)],
        ]);

        return [Carbon::parse($parametres['du']), Carbon::parse($parametres['au'])];
    }

    private function sortie(Request $request, Etat $etat, string $suffixe): Response
    {
        return match ($request->query('format')) {
            'pdf' => $this->export->pdf($etat, $request->user()->societe, $suffixe),
            'xlsx' => $this->export->excel($etat, $request->user()->societe, $suffixe),
            default => new JsonResponse($etat->versTableau()),
        };
    }
}
