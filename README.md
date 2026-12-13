# PlanifEvent – gestion des bénévoles d'un événement

![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![WordPress](https://img.shields.io/badge/WordPress-th%C3%A8me%20enfant-21759B?logo=wordpress&logoColor=white)
![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5%20(Bootscore)-7952B3?logo=bootstrap&logoColor=white)
![Composer](https://img.shields.io/badge/Composer-PSR--4-885630?logo=composer&logoColor=white)

**PlanifEvent** ([planifevent.fr](https://planifevent.fr)) est une application web, en production, qui
aide les associations à organiser les bénévoles d'un événement : un festival, une course, une fête de
village. L'organisateur découpe l'événement en secteurs et en créneaux horaires. Les bénévoles s'inscrivent
en ligne, l'organisateur les affecte, puis l'application produit les plannings, les exports et les documents.

Ce dépôt contient la **version 2** du thème WordPress qui porte toute l'application. Je l'ai conçue,
développée et maintenue. Cette version modernise une base de code de plusieurs années, **sans arrêter le
service** :

- **migration de PHP 7 à PHP 8.3** de l'ensemble du code (≈ 40 000 lignes de PHP) ;
- passage de **Bootstrap 4 à Bootstrap 5** ;
- **nouvelle architecture orientée objet** dans `src/`, vers laquelle l'ancien code migre progressivement ;
- **renforcement de la sécurité** : CSRF, contrôle des droits, requêtes préparées.

| Planning d'un secteur (organisateur) | Inscription sur les créneaux (bénévole) |
|---|---|
| ![Planning d'un secteur](docs/images/planning-secteur.jpg) | ![Inscription d'un bénévole](docs/images/inscription-benevole.jpg) |
| **Tableau de bord** | **Garde-fou : modifications non enregistrées** |
| ![Tableau de bord](docs/images/tableau-de-bord.jpg) | ![Alerte avant de quitter sans enregistrer](docs/images/garde-fou-enregistrement.jpg) |

*Captures réalisées sur un environnement de test, avec un événement et des comptes fictifs.*

---

## Fonctionnalités

- **Organisation** : événements, éditions annuelles, jours, secteurs d'activité géolocalisés sur une carte,
  créneaux avec quota et verrouillage automatique quand le quota est atteint.
- **Bénévoles** : inscription en ligne sur les créneaux ou par vœux (matin, après-midi, soir), compte
  personnel, signature électronique du droit à l'image, demande d'attestation de bénévolat.
- **Équipe d'organisation** : affectation des bénévoles, rôles (créateur, administrateur, responsable de
  secteur), repérage des créneaux qui manquent de monde, messages groupés, badges.
- **Documents** : exports Excel (plannings, listes, équipes), PDF (plannings, attestations, droit à l'image),
  récapitulatif pour l'URSSAF, attestations vérifiables en ligne par un code, QR codes vers la fiche et la
  carte de chaque secteur.

---

## Ce que j'ai réalisé dans cette version

### 1. Migration de PHP 7 à PHP 8.3

- Remplacement des bibliothèques abandonnées par des paquets **Composer** maintenus :
  - PHPExcel par **PhpSpreadsheet**. Une couche `SheetCompat` conserve la numérotation des colonnes de
    l'ancienne API, ce qui m'a évité de réécrire les 6 exports.
  - phpqrcode (2010) par **chillerlan/php-qrcode**.
  - FPDF, présente en deux copies, par **setasign/fpdf**.
- Correction des ruptures de PHP 8 :
  - propriétés écrites sur `null` (erreurs fatales) ;
  - `count()` et `implode()` appliqués à des valeurs qui ne sont pas des tableaux ;
  - `utf8_decode()`, obsolète, remplacé par `Encoding::toPdf()`, qui gère aussi €, œ et les guillemets ;
  - fonctions déclarées dans plusieurs fichiers ;
  - chemins d'`include` relatifs.
- **335 modifications** de l'ancien code, chacune repérée par la marque `[V2]` et une ligne qui explique
  pourquoi, pour faciliter la relecture.

### 2. Passage à Bootstrap 5

- Environ **1 300 remplacements** dans le PHP et le JavaScript (`data-bs-*`, utilitaires `ms-`/`me-`,
  `form-switch`, `btn-close`, etc.).
- Deux filets de sécurité pour le HTML construit dynamiquement : un script et une feuille de style de
  compatibilité Bootstrap 4.
- Nouveau thème parent **Bootscore**, avec une charte graphique en SCSS.

### 3. Architecture : une migration progressive vers la POO

Réécrire tout le code d'un coup aurait bloqué l'application pendant des mois. J'ai donc mis en place une
architecture cible dans `src/`, vers laquelle l'ancien code migre **une fonctionnalité à la fois**. Les deux
mondes cohabitent :

- les anciennes fonctions existent toujours, mais elles délèguent leurs requêtes SQL aux nouvelles classes ;
- une action AJAX migrée garde **le même nom, les mêmes paramètres et la même réponse** : le JavaScript
  existant n'a pas à changer.

```
src/                      namespace PlanifEvent\, autoload PSR-4
├── Core/                 démarrage du thème, configuration, chargement CSS/JS, mise en page
├── Security/             AjaxGuard (CSRF), ExportGuard, Permissions (droits), Request (entrées)
├── Database/             AbstractRepository (requêtes préparées), Tables
├── Domain/               une notion métier par dossier : Evenement, Edition, Jour, Secteur,
│                         Benevole, Affectation (Repositories)
├── Ajax/                 AbstractAjaxAction, AjaxRegistry et les actions migrées
├── Export/               SheetCompat (Excel), QrCodeGenerator
└── Support/              Encoding (texte des PDF)

inc/legacy/               ancien code procédural, remis à niveau PHP 8.3, en cours de migration
views/                    écrans d'administration, composants, générateurs PDF
```

**Repères :**
- 29 classes, toutes en `declare(strict_types=1)`, dont 25 déclarées `final`.
- `functions.php` ne fait plus qu'une vingtaine de lignes : il charge l'autoload puis lance
  `Theme::boot()`.
- L'hébergement de production (mutualisé) ne permet pas d'exécuter Composer. Un autoloader de secours
  charge donc les classes du thème si `vendor/` est absent : le site reste en ligne, et seuls les exports
  signalent proprement l'absence des bibliothèques.

Exemple d'action migrée ([`src/Ajax/Affectation/UpdateAgendaBenevoleAction.php`](src/Ajax/Affectation/UpdateAgendaBenevoleAction.php)) :
le jeton CSRF est déjà contrôlé en amont par `AjaxGuard`, et les droits sont vérifiés avant toute écriture.

```php
protected function handle(string $action): void
{
    $currentUser = $this->currentUserId();
    $benevoleId  = Request::int('idbenevole', $currentUser);
    $eventId     = Request::int('idEvent');
    $editionId   = Request::int('idPeriode');

    // 1) Paramètres et droits
    if ($benevoleId <= AffectationRepository::RESERVED_USER_MAX_ID
        || !(new EditionRepository())->belongsToEvent($editionId, $eventId)
        || !$this->canEditAgendaOf($benevoleId, $eventId, $editionId)) {
        $this->respondLegacy('-1');
    }
    // 2) ... 4) inscription automatique, puis remplacement des affectations,
    //    en ne gardant que les créneaux qui appartiennent bien à cette édition
}
```

### 4. Sécurité

| Problème trouvé | Correction |
|---|---|
| Aucune protection CSRF sur les appels AJAX | Jeton (nonce) vérifié de façon centralisée sur **toutes** les actions du thème (`AjaxGuard`), ajouté automatiquement côté JavaScript (`pe-ajax.js`) |
| Exports de listes de bénévoles sans contrôle des droits | `ExportGuard` : seule l'équipe de l'événement (créateur, administrateurs, responsables de secteur) peut exporter |
| Un organisateur pouvait modifier l'édition d'un autre événement | Vérification « l'édition appartient à l'événement » avant chaque écriture |
| Le navigateur pouvait écrire dans n'importe quelle colonne d'une édition | Liste fermée des options modifiables (`EditionOption`) |
| Actions inutilisées mais accessibles, avec une injection SQL possible | 5 actions supprimées, après vérification qu'aucun écran ne les appelait |
| Requêtes SQL construites par concaténation | Requêtes préparées (`$wpdb->prepare()`) dans tout le nouveau code |

### 5. Expérience utilisateur

- **Garde-fous** : confirmation avant de clôturer une édition, et alerte quand on quitte un planning sans
  avoir enregistré les affectations modifiées (fenêtre de confirmation et alerte du navigateur).
- Correction de bugs de production : enregistrement de l'heure de clôture, cartes des secteurs, PDF du droit
  à l'image en erreur 500 sous PHP 8, attestations personnalisées vides…
- **32 tutoriels vidéo** sous-titrés et un guide de 134 pages pour les organisateurs et les bénévoles
  (produits à part, non inclus dans ce dépôt).

---

## Pile technique

| Domaine | Outils |
|---|---|
| Back-end | PHP 8.3 (typage strict, POO, PSR-4), WordPress (thème enfant), MySQL avec `wpdb` |
| Front-end | Bootstrap 5 via Bootscore, SCSS, jQuery (existant), FullCalendar, Leaflet |
| Documents | PhpSpreadsheet (Excel), FPDF (PDF), chillerlan/php-qrcode |
| Outils | Composer, Git, déploiement FTP sur un hébergement mutualisé |

---

## Feuille de route

La migration est volontairement progressive. Il reste :

1. **101 actions AJAX** dans `inc/legacy/ajax.php`, à migrer par ordre de risque : d'abord celles qui écrivent
   en base ou manipulent des données personnelles. Le plan par lot est dans [`docs/MIGRATION.md`](docs/MIGRATION.md).
2. Environ 300 requêtes de l'ancien code à passer en requêtes préparées. Elles ne présentent pas de risque
   d'injection, car les identifiants sont convertis en entiers, mais elles doivent rejoindre les
   Repositories au fil des migrations.
3. **Tests automatisés** : la recette est aujourd'hui manuelle ([`docs/TESTS.md`](docs/TESTS.md)). Les
   Repositories, qui reçoivent `wpdb` par leur constructeur, sont prêts à être testés avec PHPUnit.

---

## Documentation

- [Installation et maintenance](docs/INSTALLATION.md) : poste local, Composer, mise en production.
- [Migration PHP 7 → 8.3 et POO](docs/MIGRATION.md) : ce qui a changé, correspondance des anciennes
  fonctions, recette pour migrer une action AJAX.
- [Recette avant mise en production](docs/TESTS.md).

## Installation rapide

```bash
composer install --no-dev
```

Le thème nécessite WordPress, le thème parent **Bootscore** et PHP 8.1 ou plus. Le détail est dans
[`docs/INSTALLATION.md`](docs/INSTALLATION.md).

---

Conception et développement : **Frédéric Mirman** – [planifevent.fr](https://planifevent.fr)
