<?php

/*
|--------------------------------------------------------------------------
| Messages de validation en francais
|--------------------------------------------------------------------------
|
| Les noms de champs (camelCase) sont traduits en libelles lisibles dans "attributes".
| A completer au fil des modules.
|
*/

return [
    'accepted' => 'Le champ :attribute doit être accepté.',
    'after' => 'Le champ :attribute doit être une date postérieure au :date.',
    'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale au :date.',
    'alpha_dash' => 'Le champ :attribute ne peut contenir que des lettres, des chiffres, des tirets et des underscores.',
    'array' => 'Le champ :attribute doit être une liste.',
    'before' => 'Le champ :attribute doit être une date antérieure au :date.',
    'before_or_equal' => 'Le champ :attribute doit être une date antérieure ou égale au :date.',
    'between' => [
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
        'string' => 'Le champ :attribute doit contenir entre :min et :max caractères.',
    ],
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'current_password' => 'Le mot de passe actuel est incorrect.',
    'date' => 'Le champ :attribute n\'est pas une date valide.',
    'date_format' => 'Le champ :attribute ne correspond pas au format :format.',
    'different' => 'Les champs :attribute et :other doivent être différents.',
    'digits' => 'Le champ :attribute doit contenir :digits chiffres.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'enum' => 'La valeur du champ :attribute est invalide.',
    'exists' => 'La valeur du champ :attribute est introuvable.',
    'gt' => [
        'numeric' => 'Le champ :attribute doit être supérieur à :value.',
    ],
    'gte' => [
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :value.',
    ],
    'image' => 'Le champ :attribute doit être une image.',
    'in' => 'La valeur du champ :attribute est invalide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'lt' => [
        'numeric' => 'Le champ :attribute doit être inférieur à :value.',
    ],
    'lte' => [
        'numeric' => 'Le champ :attribute doit être inférieur ou égal à :value.',
    ],
    'max' => [
        'array' => 'Le champ :attribute ne peut pas contenir plus de :max éléments.',
        'file' => 'Le fichier :attribute ne peut pas dépasser :max Ko.',
        'numeric' => 'Le champ :attribute ne peut pas être supérieur à :max.',
        'string' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
    ],
    'mimes' => 'Le fichier :attribute doit être de type : :values.',
    'min' => [
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
        'file' => 'Le fichier :attribute doit faire au moins :min Ko.',
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'not_in' => 'La valeur du champ :attribute est invalide.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'password' => [
        'letters' => 'Le champ :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le champ :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le champ :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'Ce :attribute apparaît dans une fuite de données. Choisissez-en un autre.',
    ],
    'present' => 'Le champ :attribute doit être présent.',
    'regex' => 'Le format du champ :attribute est invalide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'required_if' => 'Le champ :attribute est obligatoire quand :other vaut :value.',
    'required_with' => 'Le champ :attribute est obligatoire quand :values est renseigné.',
    'same' => 'Les champs :attribute et :other doivent être identiques.',
    'size' => [
        'numeric' => 'Le champ :attribute doit valoir :size.',
        'string' => 'Le champ :attribute doit contenir :size caractères.',
    ],
    'string' => 'Le champ :attribute doit être une chaîne de caractères.',
    'unique' => 'Ce :attribute est déjà utilisé.',

    'custom' => [],

    /*
     * Libelles des champs (nom de colonne camelCase => texte affiche).
     */
    'attributes' => [
        // Societe
        'designation' => 'nom',
        'telephone' => 'téléphone',
        'email' => 'e-mail',
        'adresse' => 'adresse',
        // Utilisateur
        'nomPrenom' => 'nom et prénom',
        'login' => 'identifiant',
        'motDePasse' => 'mot de passe',
        'motDePasseActuel' => 'mot de passe actuel',
        'nouveauMotDePasse' => 'nouveau mot de passe',
        'role' => 'rôle',
        'actif' => 'actif',
        // Parametrage de l'hotel (M2)
        'entete' => 'en-tête des documents',
        'logo' => 'logo',
        'numeroChambre' => 'numéro de chambre',
        'idCategorieChambre' => 'catégorie',
        'nombreLits' => 'nombre de lits',
        'capacite' => 'capacité',
        'climatisation' => 'climatisation',
        'television' => 'télévision',
        'ventile' => 'ventilateur',
        'prix' => 'prix de la nuitée',
        'etat' => 'état',
        // Client (M3)
        'dateNaissance' => 'date de naissance',
        'lieuNaissance' => 'lieu de naissance',
        'nationalite' => 'nationalité',
        'profession' => 'profession',
        'typePiece' => 'type de pièce',
        'numeroPiece' => 'numéro de pièce',
        'dateDelivrancePiece' => 'date de délivrance',
        'lieuDelivrancePiece' => 'lieu de délivrance',
        // M4 : reservations
        'idClient' => 'client',
        'idChambre' => 'chambre',
        'dateArriveePrevue' => 'date d\'arrivée',
        'heureArriveePrevue' => 'heure d\'arrivée',
        'dateDepartPrevue' => 'date de départ',
        'heureDepartPrevue' => 'heure de départ',
        'nombrePersonnes' => 'nombre de personnes',
        'prixNuitee' => 'prix de la nuitée',
        'avancePayee' => 'avance',
        'modePaiement' => 'mode de paiement',
        // M5 : sejours
        'idReservation' => 'réservation',
        'nombreNuitees' => 'nombre de nuitées',
        'provenance' => 'provenance',
        'destination' => 'destination',
        'motif' => 'motif du séjour',
        'moyenTransport' => 'moyen de transport',
        'immatriculation' => 'immatriculation',
        'montantVerse' => 'montant versé',
        'montant' => 'montant',
        'du' => 'date de début',
        'au' => 'date de fin',
        // Inscription (champs imbriques)
        'hotel.designation' => 'nom de l\'hôtel',
        'hotel.telephone' => 'téléphone de l\'hôtel',
        'hotel.email' => 'e-mail de l\'hôtel',
        'hotel.adresse' => 'adresse de l\'hôtel',
        'gerant.nomPrenom' => 'nom et prénom du gérant',
        'gerant.login' => 'identifiant',
        'gerant.motDePasse' => 'mot de passe',
    ],
];
