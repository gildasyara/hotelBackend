# Guide d'utilisation

Gestion Hôtel s'utilise dans un navigateur (Chrome, Edge, Firefox), sur ordinateur ou tablette,
à l'adresse communiquée par la plateforme. Chaque hôtel ne voit que ses propres données.

---

## 1. Les rôles

| Rôle | Pour qui | Ce qu'il peut faire |
|---|---|---|
| **Gérant** | le responsable de l'hôtel | tout : paramétrage, utilisateurs, abonnement, sauvegarde, en plus de la réception et des états |
| **Réceptionniste** | l'accueil | clients, réservations, arrivées, encaissements, départs, état des chambres |
| **Comptable** | la comptabilité | consultation de tout, états des recettes et des séjours ; aucune saisie |

Le menu de gauche n'affiche que les pages autorisées pour le rôle connecté.

---

## 2. Premiers pas (gérant)

1. **Inscrire l'hôtel** : sur la page de connexion, bouton **« Créer mon espace »**. On saisit le nom
   et le téléphone de l'hôtel, puis le compte du gérant (identifiant et mot de passe).
   L'hôtel bénéficie de **30 jours d'essai gratuits**.
2. **Mon hôtel** : compléter l'adresse, l'e-mail, l'en-tête des documents (n° IFU, RCCM…) et ajouter
   le logo. Ils apparaissent sur les factures et les fiches de police.
3. **Catégories** : créer les catégories de chambres (Standard, Climatisée, Suite…).
4. **Chambres** : bouton **Ajouter** pour chaque chambre : numéro, catégorie, nombre de lits,
   capacité, équipements et prix de la nuitée.
5. **Utilisateurs** : bouton **Ajouter** pour créer les comptes des réceptionnistes et du comptable,
   puis leur communiquer leur identifiant et leur mot de passe. Ce mot de passe est provisoire : à leur
   première connexion, ils doivent choisir le leur.

---

## 3. Le travail quotidien

### Tableau de bord

C'est la page d'accueil. Elle montre l'état des chambres, l'activité du jour et, pour le gérant
et le comptable, les recettes. Les listes **Arrivées attendues** et **Départs prévus** ont chacune
un bouton **Arrivée** ou **Départ** pour aller plus vite.

### Clients

- Obligatoire : nom et prénom, type et numéro de pièce d'identité (exigés pour la fiche de police).
- Un numéro de pièce ne peut appartenir qu'à un seul client : si le client est déjà venu,
  recherchez-le au lieu de le recréer.

### Réservations

1. menu **Réservations**, bouton **Nouvelle réservation** : client (ou **Nouveau client**), chambre, dates d'arrivée
   et de départ, nombre de personnes. Le montant est calculé automatiquement ; le prix peut être remisé.
   Une avance peut être encaissée tout de suite.
2. La réservation est **En attente**, puis **Confirmée** (bouton **Confirmer**).
3. **Annuler la réservation** libère la chambre ; la réservation reste dans l'historique.
4. Le **Planning** montre l'occupation des chambres jour par jour.

Une chambre ne peut pas être réservée deux fois pour les mêmes nuits : le logiciel le refuse.

### Arrivée d'un client (séjour)

- Client avec réservation : sur la réservation (ou le tableau de bord), bouton **Arrivée du client**.
  Les informations sont reprises et l'avance devient le premier versement.
- Client sans réservation : menu **Séjours**, bouton **Arrivée d'un client**.

La chambre doit être **Libre** ; elle passe à **Occupée**.

### Pendant le séjour

Sur la fiche du séjour :

- **Encaisser** : enregistrer un versement (espèces, Orange Money, Moov Money, carte).
- **Prolonger ou modifier** : changer la date de départ prévue.
- **Fiche de police** : document PDF à imprimer.

### Départ du client

Bouton **Départ du client** (fiche du séjour ou tableau de bord). Le logiciel facture les nuits
réellement passées : le client règle ce qui reste, ou on lui rend le trop-perçu.
La **facture** PDF est alors disponible, et la chambre passe à **À nettoyer**.

### État des chambres

Après le ménage, la réception remet la chambre à **Libre** (page Chambres). Une chambre en travaux
se met **En maintenance** : elle ne peut plus être réservée. L'état **Occupée** est posé et retiré
automatiquement par les arrivées et les départs.

---

## 4. Les états (rapports)

Menu **États** : choisir l'état et la période (ou un raccourci : Aujourd'hui, Ce mois, Mois précédent),
puis l'afficher à l'écran ou l'exporter en **PDF** ou **Excel**.

| État | Contenu | Rôles |
|---|---|---|
| Recettes | l'argent encaissé, jour par jour et par mode de paiement | gérant, comptable |
| Séjours | les séjours de la période et leur montant | gérant, comptable |
| Clients présents | le registre des clients présents à une date | tous |

---

## 5. Gestion de l'hôtel (gérant)

### Utilisateurs

- Un utilisateur n'est jamais supprimé : on le **désactive**, pour garder la trace de ce qu'il a saisi.
- Le gérant peut réinitialiser le mot de passe d'un utilisateur ; ses sessions ouvertes sont alors fermées.
- Un mot de passe fixé par le gérant (nouveau compte ou réinitialisation) est **provisoire** : la liste
  affiche « Mot de passe à changer ». À sa connexion, l'utilisateur arrive sur **Mon compte** et doit
  choisir son propre mot de passe avant de pouvoir utiliser le logiciel. Personne ne connaît donc le mot de
  passe d'un autre.
- Chacun change son propre mot de passe dans **Mon compte**.

### Abonnement

La page **Abonnement** affiche la formule, la date de fin des droits, les limites (chambres et
utilisateurs) et l'historique des paiements.

- **Payer en ligne** (bouton sur la page, s'il est proposé) :
  1. Choisir la formule et la durée : le montant s'affiche.
  2. Le paiement en ligne se fait par Orange Money : composer `*144*4*6*montant#` sur son téléphone
     (la fenêtre affiche le montant exact) pour recevoir un code de paiement par SMS.
  3. Saisir le numéro qui a reçu le code, puis le code, et cliquer sur **Payer**.

  Dès que l'opérateur accepte, les droits sont prolongés et le paiement apparaît dans l'historique avec la
  mention « Payé en ligne ». Si le code est refusé, le motif s'affiche en haut de la fenêtre : générer un
  nouveau code et recommencer. Le paiement en ligne reste possible quand l'hôtel est en consultation seule.
- **Payer auprès de la plateforme** : l'hôtel paie (Orange Money, Moov Money ou espèces) avec les
  coordonnées indiquées sur la page ; l'administrateur enregistre le paiement et les droits sont prolongés.
- Dans les deux cas, la nouvelle période commence à la fin de la période en cours : aucun jour n'est perdu.
- Un bandeau en haut de l'écran prévient quand la fin approche.
- Après la fin des droits, **7 jours de grâce** : tout fonctionne encore.
- Ensuite, **consultation seule** : on peut tout consulter et imprimer, mais plus rien enregistrer,
  jusqu'au paiement.

| Formule | Chambres | Utilisateurs actifs | Prix par mois |
|---|---|---|---|
| Basique | 15 | 2 | 15 000 F |
| Standard | 50 | 5 | 35 000 F |
| Premium | illimité | 20 | 75 000 F |

### Sauvegarde des données

Les données de l'hôtel sont sauvegardées automatiquement **chaque nuit**. Sur **Mon hôtel**, le bouton
**Télécharger une sauvegarde** donne une copie complète (fichier `.zip`) à conserver en lieu sûr,
même en consultation seule. En cas de besoin (erreur grave de saisie, problème technique),
l'administrateur de la plateforme peut remettre les données d'une date précédente.

---

## 6. Espace administrateur de la plateforme

Adresse de connexion : `/admin/connexion` (par exemple `https://hotel.exemple.com/admin/connexion`).
Aucun lien n'y mène depuis la page de connexion des hôtels, réservée aux gérants et aux employés :
ajoutez cette adresse aux favoris de votre navigateur. En développement, l'adresse est
`http://localhost:4200/admin/connexion`.

Le compte est créé sur le serveur avec `php artisan gestionhotel:admin`. Cette session est distincte
de celle des hôtels : un identifiant d'hôtel est refusé ici, et inversement.

- **Liste des hôtels** : recherche, et filtres **À relancer** (fin des droits proche ou dépassée)
  et **Suspendus**.
- **Fiche d'un hôtel** :
  - **Enregistrer un paiement** : formule, durée (1, 3, 6 ou 12 mois), montant (proposé selon le tarif),
    mode et référence du paiement. La nouvelle période commence le lendemain de la fin des droits,
    ou le jour même s'ils sont déjà terminés.
  - Annuler le **dernier** paiement, en cas d'erreur de saisie.
  - **Paiements en ligne** : toutes les tentatives du gérant, avec l'opérateur, le numéro, les références et
    le résultat (Réussie, Échouée avec le motif, ou En attente). Une tentative **En attente** est restée sans
    réponse de l'opérateur : vérifier auprès de lui avec la référence, puis enregistrer le paiement à la main
    s'il a bien été reçu.
  - **Suspendre** : plus personne de l'hôtel ne peut se connecter (les données sont conservées).
    **Réactiver** rétablit l'accès.
  - **Sauvegardes** : sauvegarder maintenant, télécharger, ou **restaurer**. Pour restaurer, il faut taper
    le nom exact de l'hôtel. L'état actuel est d'abord sauvegardé (« Avant restauration ») : on peut
    toujours revenir en arrière. Les comptes et l'abonnement ne sont pas modifiés.
- **Formules** (barre du haut) : prix par mois, nombre maximum de chambres (ou illimité) et d'utilisateurs
  actifs de chaque formule (Basique, Standard, Premium), avec le nombre d'hôtels qui l'utilisent. Bouton
  **Modifier** sur chaque ligne.
  - Un nouveau prix vaut pour les prochains paiements ; les paiements déjà enregistrés gardent leur montant.
  - Les hôtels voient les nouvelles limites tout de suite. Si une limite est abaissée, un hôtel qui la
    dépasse déjà garde ses chambres et ses comptes, mais ne peut plus en ajouter. Ces hôtels sont listés
    après l'enregistrement, avec un lien vers leur fiche.
  - Les formules ne se créent ni ne se suppriment, et leur nom ne change pas.
- **Utilisateurs** (fiche d'un hôtel) : comptes de l'hôtel, en lecture. Pour un **gérant** qui a oublié son
  mot de passe, bouton **Réinitialiser le mot de passe** :
  - vérifiez d'abord que c'est bien lui qui le demande (par exemple en rappelant le numéro de l'hôtel) ;
  - un mot de passe provisoire est créé et affiché **une seule fois**, avec un bouton pour le copier :
    transmettez-le au gérant par téléphone ou SMS ;
  - son ancien mot de passe ne fonctionne plus et ses sessions sont fermées ; à sa connexion, il choisit
    le sien dans **Mon compte**.

  Les autres comptes de l'hôtel sont réinitialisés par le gérant lui-même.
- **Sauvegardes** (barre du haut) : sauvegardes de la base centrale (hôtels, comptes, abonnements).
  Elles se restaurent uniquement sur le serveur (voir le [guide d'installation](installation-production.md#11-sauvegardes)).

---

## 7. Questions fréquentes

| Question | Réponse |
|---|---|
| J'ai oublié mon mot de passe. | Le gérant le réinitialise dans **Utilisateurs**. Un gérant qui a oublié le sien s'adresse à un autre gérant de l'hôtel, ou à l'administrateur de la plateforme, qui lui donne un mot de passe provisoire. |
| « Session expirée » | Reconnectez-vous : par sécurité, une session ne reste pas ouverte indéfiniment. |
| Impossible de créer une chambre ou un utilisateur. | La limite de la formule est atteinte : passer à une formule supérieure (page **Abonnement**). |
| Plus rien ne s'enregistre, un bandeau rouge s'affiche. | L'abonnement est expiré : l'hôtel est en consultation seule jusqu'au paiement. |
| Le paiement en ligne est refusé. | Le motif s'affiche en haut de la fenêtre (code faux ou expiré, solde insuffisant). Générer un nouveau code et recommencer. |
| Mon compte a été débité mais l'abonnement n'est pas prolongé. | L'opérateur n'a pas répondu à temps. Contacter la plateforme en donnant la référence affichée (elle commence par GH) : l'administrateur vérifie et enregistre le paiement. |
| La chambre ne peut pas être choisie pour une arrivée. | Elle n'est pas **Libre** (à nettoyer, en maintenance) ou elle est réservée par un autre client sur ces dates. |
| Le PDF ne s'ouvre pas. | Autorisez les fenêtres surgissantes (pop-ups) pour le site dans le navigateur. |
