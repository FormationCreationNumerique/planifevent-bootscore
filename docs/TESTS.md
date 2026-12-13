# Recette avant mise en production

À dérouler sur l'environnement local (EasyPHP, PHP 8.3) avec `WP_DEBUG_LOG` actif.
Après chaque bloc, ouvrir `wp-content/debug.log` : aucune ligne `Fatal error` ne doit apparaître.

Cocher au fur et à mesure. Les rôles : **O** = organisateur (créateur/administrateur),
**R** = responsable de secteur, **B** = bénévole, **V** = visiteur non connecté.

## 0. Installation
- [ ] `composer install` terminé, dossier `vendor/` présent
- [ ] Thème « PlanifEvent (Bootscore) » activé sans message d'erreur
- [ ] Menu affecté à « Main Menu » ; permaliens inchangés (`/index.php/%postname%/` en local)
- [ ] Console du navigateur (F12) : aucune erreur rouge sur la page d'accueil

## 1. Site public (V)
- [ ] Page d'accueil / liste des événements : bandeau, carte Leaflet, liste
- [ ] Menu sur mobile (bouton ☰ → panneau latéral)
- [ ] Boutons « Vérifier un certificat » et « Se connecter »
- [ ] `/organisateur/edition/inscription` : formulaire complet, choix des créneaux, envoi
- [ ] `/organisateur/edition/inscription-voeux` : idem en mode vœux
- [ ] Question personnalisée de type « cases à cocher » (1 case, puis plusieurs)
- [ ] Recherche d'un bénévole par nom/prénom puis affichage de son planning, **sans être connecté**
- [ ] Création de compte, puis connexion
- [ ] Profil public `/profil/<slug>` (mur du bénévole)
- [ ] Page de vérification de certificat

## 2. Espace bénévole (B)
- [ ] Tableau de bord : menu des événements
- [ ] « Mon planning » : agenda, modification si l'édition l'autorise
- [ ] Mon compte : modifier ses données, changer son mot de passe, avatar
- [ ] Attestation PDF : accents, €, apostrophes corrects
- [ ] Droit à l'image : code par e-mail, signature, PDF
- [ ] Badges / points

## 3. Organisation (O)
- [ ] Configuration → **chaque interrupteur** (liens visibles, inscriptions bloquées, multi-créneaux,
      agenda vide, droits bénévoles/responsables, accès page secteurs, affichage adresse/téléphones,
      calendriers) : message « Mise à jour réussie » puis **recharger la page** et vérifier l'état
- [ ] Créer / modifier / supprimer une édition ; clôturer / rouvrir
- [ ] Jours : ajout, modification (couleur), masquage
- [ ] Secteurs : création, carte GPS, responsables, planning, quotas, validation
- [ ] Bénévoles : fiche, modale e-mail, import, validation, suppression
- [ ] Fiche secteur : affecter / retirer des bénévoles sur plusieurs créneaux, enregistrer, recharger la page
- [ ] Fiche secteur en tant que **responsable** : son secteur → enregistré ; un autre secteur → refusé
- [ ] Agenda d'un bénévole (organisateur, responsable, bénévole lui-même) : cocher / décocher des créneaux
- [ ] Verrouillage automatique : remplir un créneau « auto-verrouillage » jusqu'au quota → créneau verrouillé
- [ ] Un bénévole affecté à une édition où il n'était pas inscrit apparaît bien dans la liste des inscrits
- [ ] Calendrier « Coups de feu » (FullCalendar en français)
- [ ] Éditeur de texte riche (TinyMCE en français)
- [ ] Questions personnalisées et documents

## 4. Exports
- [ ] Excel : Planning, Liste par secteur, Liste complète, Toutes éditions — colonnes **non décalées**
      (comparer avec un export de l'ancienne version)
- [ ] PDF : fiche secteur (QR code), fiche bénévole, attestation, attestation URSSAF, droit à l'image
- [ ] Un bénévole (B) qui ouvre l'URL d'un export Excel d'un autre événement → « Accès refusé »

## 5. Sécurité
- [ ] Laisser un écran de configuration ouvert plus de 24 h puis cliquer un interrupteur
      → message « Votre session a expiré »
- [ ] (O de l'événement A) modifier l'identifiant d'édition dans la requête vers une édition de B → refusé (-1)
- [ ] Écran Configuration : les interrupteurs se positionnent bien au changement d'édition (action getObjectEdition)

## 6. Administration WordPress (administrateur)
- [ ] Les écrans standard (Articles, Extensions, Réglages) gardent leur apparence normale
- [ ] Modérateur : écrans Événements et Annonces
