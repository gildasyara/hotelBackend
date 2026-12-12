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
];
