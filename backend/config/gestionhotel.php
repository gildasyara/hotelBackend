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

    // Paiement en ligne de l'abonnement par le gerant (Orange Money, Moov Money, code OTP).
    // PAIEMENT_PASSERELLE : "simulation" (essais, code 123456, jamais en production) ou "aucune"
    // (paiement hors du logiciel, saisi par l'administrateur). Par defaut : simulation en
    // developpement, aucune en production.
    'paiementEnLigne' => [
        'passerelle' => env('PAIEMENT_PASSERELLE') ?: (env('APP_ENV') === 'production' ? 'aucune' : 'simulation'),
        // Comment le client obtient son code de paiement ; {montant} est remplace par le montant.
        'instructions' => [
            'ORANGE_MONEY' => env('PAIEMENT_INSTRUCTION_ORANGE', 'Composez *144*4*6*{montant}# sur votre téléphone Orange : vous recevez un code de paiement par SMS.'),
            // Moov Money n'est pas encore propose (voir PaiementEnLigneService::OPERATEURS).
            'MOOV_MONEY' => env('PAIEMENT_INSTRUCTION_MOOV', 'Générez un code de paiement de {montant} F depuis le menu Moov Money de votre téléphone.'),
        ],
    ],

    // Sauvegardes (M8) : dossier, duree de conservation et heure de la sauvegarde automatique (UTC).
    'sauvegardes' => [
        'dossier' => env('SAUVEGARDE_DOSSIER') ?: storage_path('app/private/sauvegardes'),
        'conservationJours' => (int) env('SAUVEGARDE_CONSERVATION_JOURS', 14),
        'heure' => env('SAUVEGARDE_HEURE', '02:00'),
    ],
];
