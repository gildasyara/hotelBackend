<?php

/*
| Parametres propres a Gestion Hotel.
*/
return [
    // Coordonnees de la plateforme, affichees aux hotels pour payer leur abonnement (M7).
    'plateforme' => [
        'nom' => env('PLATEFORME_NOM', 'Gestion Hôtel'),
        'telephone' => env('PLATEFORME_TELEPHONE'),
        'email' => env('PLATEFORME_EMAIL'),
    ],

    // Sauvegardes (M8) : dossier, duree de conservation et heure de la sauvegarde automatique (UTC).
    'sauvegardes' => [
        'dossier' => env('SAUVEGARDE_DOSSIER') ?: storage_path('app/private/sauvegardes'),
        'conservationJours' => (int) env('SAUVEGARDE_CONSERVATION_JOURS', 14),
        'heure' => env('SAUVEGARDE_HEURE', '02:00'),
    ],
];
