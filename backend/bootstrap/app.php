<?php

use App\Http\Middleware\EstAdministrateur;
use App\Http\Middleware\InitialiserHotel;
use App\Http\Middleware\VerifierAbonnement;
use App\Http\Middleware\VerifierRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            // Bascule sur la base de l'hotel de l'utilisateur connecte (a placer apres auth:sanctum).
            'hotel' => InitialiserHotel::class,
            // Reserve une route a certains roles : role:GERANT ou role:GERANT,COMPTABLE
            'role' => VerifierRole::class,
            // Abonnement expire : consultation seule (a placer apres hotel).
            'abonnement' => VerifierAbonnement::class,
            // Administrateur de la plateforme (a placer apres auth:sanctum).
            'admin' => EstAdministrateur::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $estApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($estApi);

        // Messages d'erreur de l'API en francais, au meme format { message, errors? }.
        $exceptions->render(function (ValidationException $e, Request $request) use ($estApi) {
            if ($estApi($request)) {
                return response()->json([
                    'message' => 'Les données saisies sont invalides.',
                    'errors' => $e->errors(),
                ], $e->status);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($estApi) {
            if ($estApi($request)) {
                return response()->json(['message' => 'Vous n\'êtes pas connecté ou votre session a expiré.'], 401);
            }
        });

        // Toutes les erreurs HTTP (abort(403, '...'), 404, 405, 429...) : { message } en francais,
        // sans trace technique. Les messages ecrits par l'application (en francais) sont conserves ;
        // les messages generiques en anglais du framework sont remplaces.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($estApi) {
            if (! $estApi($request)) {
                return null;
            }

            $statut = $e->getStatusCode();
            $entetes = $e->getHeaders();

            $message = match ($statut) {
                404 => 'Élément introuvable.',
                405 => 'Cette action n\'est pas possible à cette adresse.',
                429 => 'Trop de tentatives. Réessayez dans '.(int) ($entetes['Retry-After'] ?? 60).' secondes.',
                default => $e->getMessage(),
            };

            $messagesGeneriques = ['', 'This action is unauthorized.', SymfonyResponse::$statusTexts[$statut] ?? ''];
            if (in_array($message, $messagesGeneriques, true)) {
                $message = match ($statut) {
                    403 => 'Vous n\'avez pas les droits pour effectuer cette action.',
                    503 => 'Le service est momentanément indisponible.',
                    default => 'La demande n\'a pas pu aboutir.',
                };
            }

            return response()->json(['message' => $message], $statut, $entetes);
        });
    })->create();
