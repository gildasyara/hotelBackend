import { Observable } from 'rxjs';

/** Délai avant de libérer la mémoire d'un fichier ouvert ou téléchargé. */
const DUREE_VIE_FICHIER_MS = 60_000;

/**
 * Ouvre un PDF produit par l'API dans un nouvel onglet.
 * L'onglet est ouvert tout de suite (pendant le clic) pour ne pas être bloqué par le navigateur ;
 * s'il l'est quand même, le fichier est téléchargé.
 */
export function ouvrirPdf(requete: Observable<Blob>, nomFichier: string): void {
  const onglet = window.open('', '_blank');
  onglet?.document.write('<p style="font-family: sans-serif">Préparation du document…</p>');

  requete.subscribe({
    next: (pdf) => {
      if (onglet) {
        const url = URL.createObjectURL(pdf);
        onglet.location.href = url;
        setTimeout(() => URL.revokeObjectURL(url), DUREE_VIE_FICHIER_MS);
      } else {
        enregistrerFichier(pdf, nomFichier);
      }
    },
    error: () => onglet?.close(),
  });
}

/**
 * Télécharge un fichier produit par l'API (ex. export Excel, sauvegarde).
 * En cas d'erreur, le message est déjà affiché par l'intercepteur d'erreurs.
 */
export function telechargerFichier(requete: Observable<Blob>, nomFichier: string): void {
  requete.subscribe({
    next: (fichier) => enregistrerFichier(fichier, nomFichier),
    error: () => undefined,
  });
}

function enregistrerFichier(fichier: Blob, nomFichier: string): void {
  const url = URL.createObjectURL(fichier);
  const lien = document.createElement('a');
  lien.href = url;
  lien.download = nomFichier;
  lien.click();
  setTimeout(() => URL.revokeObjectURL(url), DUREE_VIE_FICHIER_MS);
}
