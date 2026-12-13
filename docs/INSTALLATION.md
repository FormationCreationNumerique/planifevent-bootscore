# Installation et maintenance — thème PlanifEvent (v2.0)

Thème enfant WordPress de **planifevent.fr** : gestion des bénévoles d'un événement.
Il remplace `wp-bootstrap-4-child`. Les deux grands changements :

- **PHP 8.3** : le code tourne maintenant sous PHP 8.1 à 8.3 ;
- **Bootscore** (Bootstrap 5) remplace WP Bootstrap 4 comme thème parent, avec un design modernisé.

> Vocabulaire métier utilisé partout dans le code :
> un **bénévole** est **affecté** à une **activité** (= *secteur*) pendant un **créneau**
> d'un **jour** d'une **édition** (= *période*) d'un **événement**.

---

## 1. Installation (poste local EasyPHP, puis production)

1. **Sauvegarder** la base de données et le dossier `wp-content/themes/wp-bootstrap-4-child`.
2. **Passer EasyPHP en PHP 8.3** (module PHP 8.3 dans le tableau de bord EasyPHP).
3. **Installer le thème parent Bootscore** : *Apparence → Thèmes → Ajouter* → rechercher « Bootscore » → *Installer* (ne pas l'activer).
4. **Installer les bibliothèques** (Excel, PDF, QR code) : dans une invite de commandes, depuis le dossier du thème :
   ```
   cd "C:\Program Files (x86)\EasyPHP-Devserver-17\eds-www\PlanifEvent\wp-content\themes\planifevent-bootscore"
   composer install --no-dev
   ```
   Cela crée le dossier `vendor/`. Il faut l'envoyer aussi sur le serveur de production.
   Sans lui, le site fonctionne, mais les exports Excel/PDF et les QR codes affichent un message d'erreur clair.
5. Dans `wp-config.php`, pour la recette :
   ```php
   define('WP_DEBUG', true);
   define('WP_DEBUG_LOG', true);      // erreurs dans wp-content/debug.log
   define('WP_DEBUG_DISPLAY', false);
   define('PE_AJAX_NONCE_MODE', 'log'); // facultatif : voir § 4
   ```
6. **Activer le thème** *PlanifEvent (Bootscore)*. L'activation crée les rôles « benevole » et « manager ».
7. **Réglages à refaire** (ils sont propres à chaque thème) :
   - *Apparence → Menus* : affecter le menu à l'emplacement **Main Menu** ;
   - *Apparence → Personnaliser → Identité du site* : logo (sinon `assets/images/logo.png` est utilisé) ;
   - *Réglages → Permaliens* : **ne rien changer**. Le code construit ses liens en `/index.php/…` : la structure
     doit rester celle du site (en local EasyPHP : structure personnalisée `/index.php/%postname%/`). Passer à des
     adresses courtes (`/%postname%/`) sans réécriture Apache active donne des erreurs 404 sur tout le site.
8. Dérouler la recette : [`docs/TESTS.md`](TESTS.md).

---

## 2. Organisation des dossiers

```
planifevent-bootscore/
├── style.css               Déclaration du thème (parent : bootscore)
├── functions.php           Point d'entrée : autoload + démarrage (≈ 20 lignes)
├── composer.json           Bibliothèques : PhpSpreadsheet, FPDF, php-qrcode
│
├── src/                    ★ NOUVEAU CODE ORIENTÉ OBJET (espace de noms PlanifEvent\)
│   ├── Core/               Theme (démarrage), Config, Assets (CSS/JS), Layout (en-tête/pied Bootscore)
│   ├── Security/           AjaxGuard (nonce), ExportGuard, Permissions (droits), Request (lecture de $_POST)
│   ├── Database/           Tables (noms des tables), AbstractRepository (requêtes préparées)
│   ├── Domain/             Le métier, un dossier par notion :
│   │   ├── Evenement/        EvenementRepository
│   │   ├── Edition/          EditionRepository, EditionOption (options oui/non)
│   │   ├── Jour/             JourRepository
│   │   ├── Secteur/          SecteurRepository (activités)
│   │   ├── Benevole/         BenevoleRepository (inscriptions, points)
│   │   └── Affectation/      AffectationRepository (agenda)
│   ├── Ajax/               Actions AJAX en classes (AbstractAjaxAction + AjaxRegistry)
│   ├── Export/             SheetCompat (Excel), QrCodeGenerator
│   └── Support/            Encoding (accents dans les PDF)
│
├── inc/legacy/             Ancien code procédural, CORRIGÉ PHP 8.3, à migrer petit à petit
│   ├── functions.php         (ex functions.php)
│   ├── ajax.php              (ex function_ajax.php — 102 actions restant à migrer)
│   ├── compat.php            fonctions partagées par les PDF
│   └── Config_planif_event.php
│
├── views/
│   ├── admin/              Écrans d'administration (ex admin_*.php)
│   ├── components/         Morceaux réutilisables (ex composants/)
│   └── pdf/                Générateurs PDF (ex CustomPDF/)
│
├── *.php (racine)          Modèles de page (inscription.php, listEvent.php…) — noms INCHANGÉS
│                           car WordPress mémorise le nom du fichier pour chaque page.
├── template-parts/         header/actions.php (boutons du menu), planifevent/ (contenu, bandeau)
├── assets/
│   ├── scss/               Styles (charte dans _bootscore-variables.scss)
│   ├── css/                CSS compilés (main.css = site, admin.css = administration)
│   ├── js/                 pe-ajax.js, bs4-compat.js, legacy/ (ancien JS), vendor/
│   ├── vendor/             FullCalendar, langue française de TinyMCE
│   └── images/
├── resources/excel/        Modèles Excel (Template-*.xls)
└── docs/                   INSTALLATION.md, MIGRATION.md, TESTS.md, images/, sql/
```

**Règle d'or** : pour savoir où se trouve une requête SQL, cherchez le *Repository* de la notion
concernée (`src/Domain/<Notion>/<Notion>Repository.php`).

---

## 3. Styles (design)

- Les couleurs, arrondis et polices se règlent dans `assets/scss/_bootscore-variables.scss`
  (palette tirée du logo : bleu nuit `#1d2b4f` + jaune `#f5b301`).
- Les styles de l'application sont dans `assets/scss/_planifevent.scss`.
- **Site public** : Bootscore recompile tout seul `main.scss` → `assets/css/main.css`
  quand un fichier SCSS est modifié (avec `WP_DEBUG` actif).
- **Administration** : `admin.scss` → `assets/css/admin.css` n'est **pas** recompilé
  automatiquement. Après modification, le plus simple est de supprimer `assets/css/admin.css` :
  il faut alors le régénérer avec un compilateur Sass, par exemple
  `npx sass --load-path=../bootscore/assets/scss assets/scss/admin.scss assets/css/admin.css --style=compressed`.

---

## 4. Sécurité ajoutée

| Protection | Où | Effet |
|---|---|---|
| Nonce sur **toutes** les actions AJAX du thème | `src/Security/AjaxGuard.php` + `assets/js/pe-ajax.js` | bloque les attaques CSRF ; aucun JS à modifier |
| Droits sur 4 exports qui n'en avaient pas | `src/Security/ExportGuard.php` | plus de fuite des listes de bénévoles d'un autre événement |
| Liste fermée des options d'une édition | `src/Domain/Edition/EditionOption.php` | le navigateur ne peut plus écrire dans n'importe quelle colonne |
| Vérification « l'édition appartient à l'événement » | `AbstractAjaxAction::canManageEdition()` | un organisateur ne peut plus modifier l'édition d'un autre |
| Requêtes préparées dans tous les Repositories | `src/Database/AbstractRepository.php` | plus d'injection SQL dans le nouveau code |

**Mode recette** : si un écran affiche « Votre session a expiré », c'est qu'un appel AJAX passe
sans nonce. Ajoutez `define('PE_AJAX_NONCE_MODE', 'log');` dans `wp-config.php` : les appels passent
et chaque cas est noté dans `debug.log` (`[PlanifEvent] Action AJAX "…" appelée sans nonce`).
Retirez cette ligne avant la mise en production.

---

## 5. Pour aller plus loin

- Ce qui a changé, fichier par fichier, et comment migrer les actions AJAX restantes :
  [`docs/MIGRATION.md`](MIGRATION.md)
- Recette avant mise en production : [`docs/TESTS.md`](TESTS.md)
