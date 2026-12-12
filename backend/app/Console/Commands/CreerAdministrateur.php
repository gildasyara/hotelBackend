<?php

namespace App\Console\Commands;

use App\Models\central\Administrateur;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Cree un administrateur de la plateforme, ou change le mot de passe d'un administrateur existant :
 *
 *   php artisan gestionhotel:admin
 *
 * Le mot de passe est saisi dans le terminal (masque) : il n'est jamais ecrit dans un fichier.
 */
class CreerAdministrateur extends Command
{
    protected $signature = 'gestionhotel:admin';

    protected $description = 'Cree un administrateur de la plateforme (ou change son mot de passe)';

    private const LONGUEUR_MIN_MOT_DE_PASSE = 8;

    public function handle(): int
    {
        $login = mb_strtolower(trim((string) $this->ask('Identifiant (login) de l\'administrateur')));

        if (! preg_match('/^[a-z0-9._-]{3,50}$/', $login)) {
            $this->error('Identifiant invalide : 3 à 50 caractères (lettres, chiffres, point, tiret, tiret bas).');

            return self::FAILURE;
        }

        $administrateur = Administrateur::query()->where('login', $login)->first();

        if ($administrateur !== null) {
            if (! $this->confirm("L'administrateur « {$login} » existe déjà. Changer son mot de passe ?", false)) {
                return self::SUCCESS;
            }
        } else {
            $nomPrenom = trim((string) $this->ask('Nom et prénom'));
            if ($nomPrenom === '') {
                $this->error('Le nom est obligatoire.');

                return self::FAILURE;
            }
        }

        $motDePasse = (string) $this->secret('Mot de passe ('.self::LONGUEUR_MIN_MOT_DE_PASSE.' caractères au moins)');
        $validation = Validator::make(['motDePasse' => $motDePasse], ['motDePasse' => ['required', 'string', 'min:'.self::LONGUEUR_MIN_MOT_DE_PASSE, 'max:100']]);

        if ($validation->fails()) {
            $this->error('Mot de passe trop court : '.self::LONGUEUR_MIN_MOT_DE_PASSE.' caractères au moins.');

            return self::FAILURE;
        }

        if ((string) $this->secret('Confirmez le mot de passe') !== $motDePasse) {
            $this->error('Les deux mots de passe sont différents.');

            return self::FAILURE;
        }

        if ($administrateur !== null) {
            $administrateur->update(['motDePasse' => $motDePasse, 'actif' => true]);
            $administrateur->tokens()->delete();
            $this->info("Mot de passe de « {$login} » modifié. Ses sessions ouvertes sont fermées.");
        } else {
            Administrateur::create(['nomPrenom' => $nomPrenom, 'login' => $login, 'motDePasse' => $motDePasse]);
            $this->info("Administrateur « {$login} » créé. Connexion : page /admin/connexion de l'application.");
        }

        return self::SUCCESS;
    }
}
