import { HttpErrorResponse, HttpInterceptorFn, HttpStatusCode } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';

import { ErreurApi } from '../models/session';
import { AuthentificationService } from '../services/authentification.service';
import { espaceDeLaRequete } from '../services/jeton.service';
import { NotificationService } from '../services/notification.service';
import { SessionAdministrateurService } from '../services/session-administrateur.service';

/**
 * Traitement commun des erreurs HTTP.
 *
 * - 401 : session expirée ou révoquée -> retour à la page de connexion (de l'hôtel ou de l'administrateur) ;
 * - 402 (abonnement expiré : consultation seule), 403, 404, 429, 5xx, serveur injoignable -> message à l'écran ;
 * - 422 (erreurs de saisie) : laissées aux formulaires, qui les affichent sous chaque champ.
 *
 * L'erreur est toujours renvoyée à l'appelant, qui peut la traiter en plus.
 */
export const erreurInterceptor: HttpInterceptorFn = (requete, suivant) => {
  const authentification = inject(AuthentificationService);
  const sessionAdministrateur = inject(SessionAdministrateurService);
  const notification = inject(NotificationService);
  const router = inject(Router);

  return suivant(requete).pipe(
    catchError((erreur: unknown) => {
      if (!(erreur instanceof HttpErrorResponse)) {
        return throwError(() => erreur);
      }

      const message = (erreur.error as ErreurApi | null)?.message;

      switch (erreur.status) {
        case HttpStatusCode.Unauthorized:
          // Plusieurs requêtes peuvent échouer en même temps : un seul message et une seule redirection.
          if (espaceDeLaRequete(requete.url) === 'admin') {
            if (sessionAdministrateur.estConnecte()) {
              sessionAdministrateur.fermerSession();
              notification.erreur('Votre session a expiré. Veuillez vous reconnecter.');
              void router.navigate(['/admin/connexion']);
            }
          } else if (authentification.estConnecte()) {
            authentification.fermerSession();
            notification.erreur('Votre session a expiré. Veuillez vous reconnecter.');
            void router.navigate(['/connexion'], { queryParams: { retour: router.url } });
          }
          break;

        case HttpStatusCode.UnprocessableEntity:
          break;

        case 0:
          notification.erreur('Le serveur est injoignable. Vérifiez votre connexion internet.');
          break;

        default:
          if (erreur.status === HttpStatusCode.BadGateway && message) {
            // Service extérieur sans réponse (paiement en ligne) : le message du serveur dit quoi faire.
            notification.erreur(message);
          } else if (erreur.status >= HttpStatusCode.InternalServerError) {
            notification.erreur('Une erreur inattendue est survenue. Réessayez dans un instant.');
          } else if (erreur.error instanceof Blob) {
            // Téléchargement (PDF, Excel, sauvegarde) : le message JSON du serveur arrive sous forme de fichier.
            void messageDuFichier(erreur.error).then((texte) =>
              notification.erreur(texte ?? 'La demande n\'a pas pu aboutir.'),
            );
          } else {
            notification.erreur(message ?? 'La demande n\'a pas pu aboutir.');
          }
      }

      return throwError(() => erreur);
    }),
  );
};

/** Message d'une erreur JSON reçue à la place d'un fichier, ou null. */
async function messageDuFichier(fichier: Blob): Promise<string | null> {
  try {
    return (JSON.parse(await fichier.text()) as ErreurApi).message ?? null;
  } catch {
    return null;
  }
}
