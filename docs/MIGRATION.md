# Migration v1 (wp-bootstrap-4-child, PHP 7) → v2 (planifevent-bootscore, PHP 8.3)

Ce document explique **ce qui a changé** et **comment poursuivre** la migration vers l'orienté objet.
Dans le code, chaque modification de l'ancien code est repérée par le commentaire **`[v2]`**
(recherche dans l'éditeur : `[v2]`).

---

## 1. Ce qui a été fait

### 1.1 Compatibilité PHP 8.3

| Problème (PHP 8) | Correction |
|---|---|
| **PHPExcel** abandonnée, plante en PHP 8 | remplacée par **PhpSpreadsheet** (Composer). `SheetCompat` garde la numérotation des colonnes à partir de 0 de PHPExcel, pour ne décaler aucune colonne des 6 exports. Formats `Excel5` → `Xls`, `Excel2007` → `Xlsx`. |
| **phpqrcode** (2010, 440 fichiers) | remplacée par `chillerlan/php-qrcode` via `src/Export/QrCodeGenerator.php`. Mêmes noms de fichiers, mêmes dossiers. |
| **FPDF 1.81** copiée 2 fois | FPDF 1.86 installée par Composer (`setasign/fpdf`). |
| `utf8_decode()` / `utf8_encode()` obsolètes (8.2) | `\PlanifEvent\Support\Encoding::utf8Decode()` : gère aussi €, œ, « » (avant : « ? »). |
| Fonctions `htmlToText()`, `hex2dec()`… définies dans 4 fichiers PDF → *Cannot redeclare* | définies une seule fois dans `inc/legacy/compat.php`. |
| Écrire une propriété sur `null` = **erreur fatale** (`$president->civilite = ""` quand la requête ne trouve rien) | 10 endroits protégés (`if (!is_object($x)) { $x = new stdClass(); }`). `getEvent()` ne plante plus si l'événement n'existe pas. |
| `implode()` / `array_values()` sur une valeur non tableau = **TypeError** | conversion `(array)` sur les réponses de formulaire. |
| `$current_user->id` (propriété obsolète) | `$current_user->ID`. |
| `include 'composants/x.php'` (chemin relatif au dossier courant, fragile) | `include PE_THEME_DIR . '/views/components/x.php'`. Corrige aussi `require('pdf_fiche_inscription.php')` qui pointait au mauvais endroit. |
| `session_start()` à chaque requête, même en tâche planifiée | seulement si aucune session n'est ouverte et que les en-têtes ne sont pas partis. |
| Création des rôles et réécriture du rôle de l'utilisateur 1 **à chaque page** | à l'activation du thème uniquement (`after_switch_theme`). |

### 1.2 Bootstrap 4 → Bootstrap 5 (Bootscore)

Conversion automatique dans tout le PHP et le JS (≈ 1 300 remplacements) :
`data-toggle` → `data-bs-toggle` (et `target`, `dismiss`, `parent`…), `ml-/mr-/pl-/pr-` → `ms-/me-/ps-/pe-`,
`text-left/right` → `text-start/end`, `badge-xxx` → `text-bg-xxx`, `form-group` → `mb-3`,
`custom-control custom-switch` → `form-check form-switch`, `font-weight-bold` → `fw-bold`,
`class="close"` + `&times;` → `class="btn-close"`, `jumbotron` → utilitaires Bootstrap 5…

Deux filets de sécurité pour le HTML fabriqué par concaténation (ex. `'badge-' + couleur`) :
`assets/js/bs4-compat.js` (attributs `data-*`) et `assets/scss/_bs4-compat.scss` (classes).

Fichiers de l'ancien thème parent **supprimés** (Bootscore les fournit) : `header.php`, `footer.php`, `index.php`.
Boutons du menu → `template-parts/header/actions.php` ; liens du pied de page → `src/Core/Layout.php`.

### 1.3 Fichiers retirés

| Fichier | Raison |
|---|---|
| `PHPExcel.php`, `PHPExcel/`, `phpqrcode/`, `fpdf.php`, `CustomPDF/fpdf.php`, `font/` | remplacés par Composer |
| `functions_old.php`, `functions.php.bak`, `create_event copy.php`, `POC_admin_managerPlanning.php`, `composants/OLDselecteur_benevole.php` | anciennes copies, non chargées |
| `inscription_dev.php` | copie de développement de `inscription.php` portant le **même** nom de modèle « Inscription » (WordPress n'en gardait qu'un) |
| `template-parts-child/front-page/services.php` | non utilisé, dépendait de fonctions de l'ancien parent |
| `assets/js/minify/`, `*.zip`, `fullcalendar-5.11.0/examples/` | doublons / archives |
| `mon_style.css`, ancien `style.css` | repris dans `assets/scss/_planifevent.scss` |

### 1.4 Correspondance des anciennes fonctions

Les anciennes fonctions **existent toujours** (les templates les appellent) mais ne contiennent plus de SQL :
elles appellent les classes. Le nouveau code doit appeler directement les classes.

| Ancienne fonction | Nouvelle méthode |
|---|---|
| `getEvent($id)` | `(new EvenementRepository())->find($id)` |
| `getEventCurentUser($id)` | `EvenementRepository::findForUser($id, $userId)` |
| `getListEventCurentUser()` | `EvenementRepository::listForUser($userId)` |
| `getSecteurName($idEvent)` | `EvenementRepository::secteurLabel($idEvent)` |
| `getDataEventPeriode($e, $p)` | `EditionRepository::find($e, $p)` |
| `getEventPeriode($e, $p)` | `EditionRepository::findWithEvent($e, $p)` |
| `getListPeriodeOfEvent($e)` | `EditionRepository::listIdsForEvent($e)` |
| `getLastPeriodeOfEvent($e)` | `EditionRepository::findLatestForEvent($e)` |
| `isPeriodeOfEventClose($e, $p)` | `EditionRepository::isClosed($e, $p)` |
| `getDatesPlanningConfigPeriode($p)` | `EditionRepository::planningDateRange($p)` |
| `getDataSecteur($e, $p, $s)` | `SecteurRepository::findForEdition($e, $p, $s)` |
| `getSecteurIsFull($s, $e, $p)` | `SecteurRepository::isFull($s, $e, $p)` (1 requête au lieu de N) |
| `getPointBenevole($u, $e, $p)` | `BenevoleRepository::points($u, $e, $p)` (**bug SQL corrigé** : manquait `AND`) |
| `isInscritOfPeriodeEvent()` | `BenevoleRepository::isInscritEdition()` |
| `isInscritOfEventNotPeriode()` | `BenevoleRepository::isInscritAutreEdition()` |
| `isBenevole()` | `BenevoleRepository::isStatutBenevole()` |
| `isCreatorEvent()` / `isAdminEvent()` | `Permissions::isCreator()` / `isAdmin()` (mis en cache) |
| `isResponsableSecteur()` | `Permissions::isResponsable()` |

### 1.5 Actions AJAX migrées en classes

| Anciennes fonctions (9) | Nouvelle classe |
|---|---|
| `BDD_setVisibleHomePage`, `BDD_setIsBlocked`, `BDD_isMultiTimeEvent`, `BDD_allowAgendaCalendarEmpty`, `BDD_allowWishCalendarEmpty`, `BDD_optionIsDisplayPeriode`, `BDD_isAllowEditBenevole`, `BDD_isAllowEditResponsable`, `BDD_isAllowAccesPageSecteur` | `src/Ajax/Edition/UpdateEditionOptionAction.php` |
| `getObjectEdition` | `src/Ajax/Edition/GetEditionAction.php` — **droits ajoutés** (avant : toute édition lisible par tout utilisateur connecté) |
| `BDD_updateAgenda` | `src/Ajax/Affectation/UpdateAgendaBenevoleAction.php` — créneaux vérifiés (appartiennent à l'édition), vraie transaction |
| `BDD_updateAffectationSecteur` | `src/Ajax/Affectation/UpdateAffectationsSecteurAction.php` — droits vérifiés **avant** toute écriture, responsable limité à **son** secteur, créneaux vérifiés, plus de doublons dans `secteurs_periodes` |
| `getCalendarByUser` | `src/Ajax/Affectation/GetCalendarBenevoleAction.php` — reste **publique** (voulu : retrouver le planning d'un bénévole pour s'inscrire sur les mêmes affectations) ; requête préparée et HTML échappé |

Supprimées (code mort **et** dangereux) : `getUserFreeByDay`, `getSecteurByDay`, `getUserAffectedOnSecteurByDay`,
`updateUserAffectedOnSecteurByDay`, `updateDBBenevoleSecteur` ainsi que l'écran `admin_managerPlanning.php`.
Elles n'étaient plus appelées par aucun écran, mais restaient accessibles à tout utilisateur connecté :
injection SQL possible (`beforOrAfterTime` inséré tel quel dans la requête) et modification ou suppression
des affectations de n'importe quel événement.

Les fonctions `applyInscriptionByManagerOfPeriodeEvent()` et `checkAutoVerrouAffectation()` appellent désormais
`BenevoleRepository::ensureInscrit()` et `AffectationRepository::updateAutoLock()`.

Mêmes noms d'action, mêmes paramètres, même réponse : **le JavaScript n'a pas changé**.

---

## 2. Recette pour migrer une action AJAX

Exemple réel : `BDD_closeOpenPeriode` (clôturer / rouvrir une édition).

**1. Créer la classe** `src/Ajax/Edition/CloseEditionAction.php` :

```php
<?php
declare(strict_types=1);

namespace PlanifEvent\Ajax\Edition;

use PlanifEvent\Ajax\AbstractAjaxAction;
use PlanifEvent\Domain\Edition\EditionRepository;
use PlanifEvent\Security\Request;

defined('ABSPATH') || exit;

/** Clôture ou réouverture d'une édition (bouton « Clôturer » de la configuration). */
final class CloseEditionAction extends AbstractAjaxAction
{
    public function actions(): array
    {
        return ['BDD_closeOpenPeriode']; // même nom que l'ancienne action → JS inchangé
    }

    protected function handle(string $action): void
    {
        // 1. Lire les paramètres (typés, nettoyés)
        $eventId   = Request::int('idEvent');
        $editionId = Request::int('idPeriode');

        // 2. Vérifier les droits (le nonce est déjà vérifié par AjaxGuard)
        if (!$this->canManageEdition($eventId, $editionId)) {
            $this->respondLegacy('-1');
        }

        // 3. Appeler le Repository (ajouter la méthode close() dans EditionRepository)
        $ok = (new EditionRepository())->close($editionId, Request::bool('close'));

        // 4. Répondre au format attendu par le JS existant
        $this->respondLegacy($ok ? '1' : '-1');
    }
}
```

**2. L'inscrire** dans `src/Ajax/AjaxRegistry.php` (`Edition\CloseEditionAction::class`).

**3. Supprimer** l'ancienne fonction `ajax_BDD_closeOpenPeriode` **et** son `add_action` dans `inc/legacy/ajax.php`,
en laissant un commentaire `/* [v2] … → migrée dans … */`.

**4. Tester** l'écran concerné (voir `docs/TESTS.md`).

---

## 3. Feuille de route : 102 actions restantes

Ordre conseillé : d'abord ce qui **écrit** en base ou expose des **données personnelles**.

| Lot | Actions | Repository cible | Priorité |
|---|---|---|---|
| **Affectations : affichage** | `editCalendarByUser`, `DISPLAY__ToolbarAgendaBenevole`, `DISPLAY__ToolbarAgendaBenevoleParPeriode`, `DISPLAY__ToolbarAgendaSecteurParPeriode` (≈ 900 lignes de HTML construit en PHP ; les droits sont déjà vérifiés) | `AffectationRepository` + gabarits dans `views/` | 🟠 |
| **Bénévoles** | `BDD_createUser`, `BDD_updateDataBenevole`, `BDD_updateDataBenevoleNoActif`, `BDD_importBenevole`, `BDD_activeBenevole`, `BDD_deteleBenevole*` (3), `BDD_updatePassword`, `BDD_updateBenevoleIsValidate`, `BDD_updateFicheInsc*` (2), `getDataBenevole`, `getHTMLFicheBenevoleForManager`, `getHTMLDataPersoBenevole`, `getListSelecteurBenevole`, `getFiltreSelecteurBenevole`, `getListBenevoleByUserName`, `moveToFicheBenevole`, `getBadgesBenevole`, `BDD_updateBadgeBenevole` | `BenevoleRepository` | 🔴 données personnelles |
| **Exports** | `pdf_*` (7), `xls_*` (5), `csv_*` (2) | `Export\…` | 🟠 droits déjà vérifiés |
| **Secteurs / activités** | `BDD_addSecteur`, `BDD_updateSecteur`, `BDD_deleteSecteur`, `BDD_updatePlanningSecteur`, `BDD_CRUD_Secteur_GPS`, `BDD_renameSecteurLabelle`, `BDD_updateResponsableSecteur`, `BDD_updateSecteurIsValidate`, `getHTMLFicheSecteur`, `getHTMLFormPlanningOfSecteur`, `getListSelecteurSecteur`, `editCalendarBySecteur`, `getListSecteur`, `getSecteurByDay`, `getListSecteurByDay`, `getHTMLSecteurByCalendar`, `getHTMLSecteurGPS`, `getAddressFromGPS` | `SecteurRepository` | 🟠 |
| **Événement / édition** | `BDD_CUD_EventConfig`, `BDD_UpdateEventConfig`, `BDD_updatePeriode`, `BDD_DeletePeriode`, `BDD_importPeriode`, `BDD_closeOpenPeriode`, `BDD_updateDescPeriode`, `BDD_updateAdminEvent`, `BDD_deleteEvent`, `BDD_saveOrganisme`, `BDD_saveConfig*` (3), `BDD_notif*` (2), `BDD_activatePagePublic`, `update_event_field`, `getHTMLFicheEvent`, `getHTMLFormEvent`, `getHTMLFormEditPeriode`, `getDescPeriode`, `getDataEventTitle`, `getListSelecteurEdition`, `DISPLAY__ToolbarEdition`, `BDD_R_getNbAtt` | `EvenementRepository`, `EditionRepository` | 🟡 |
| **Jours** | `getDayConfig`, `BDD_CUD_DayConfig` | `JourRepository` | 🟡 |
| **Questions & documents** | `BDD_CUD_Query`, `BDD_R_getQueryConfig`, `getQueryCustom`, `updateQueryCustom`, `getHTMLQueryCustom`, `getHTMLInputCustomQuestion`, `BDD_CUD_Document`, `BDD_R_getDocConfig` | à créer : `QuestionRepository` | 🟡 |
| **Certification / droit à l'image** | `getHTMLCertification`, `BDD_Certification`, `BDD_Certification_valider`, `getHTMLDroitImage`, `sendCodeSign`, `validerDroitImage`, `BDD_displayPopupDroitImage`, `noDisplayDIByUser` | à créer : `CertificationRepository` | 🟡 |
| **E-mails** | `sendEmail`, `sendEmailResponsable`, `sendEmailBySecteur` | à créer : `Mail\Mailer` | 🟡 |

**Point d'attention** : la table `secteurs_periodes` est en moteur **MyISAM**, qui ignore les transactions.
Si d'autres tables métier le sont aussi, `START TRANSACTION / ROLLBACK` n'annule rien sur elles. Pour le vérifier
dans phpMyAdmin : onglet *Structure* de la base, colonne *Type*. Conversion (après sauvegarde) :
`ALTER TABLE secteurs_periodes ENGINE=InnoDB;`

---

## 4. Limites connues

- Les **avertissements « Deprecated »** de PHP 8.1+ (ex. `strlen(): Passing null…`) peuvent apparaître dans
  `debug.log` : ils sont sans effet sur le fonctionnement et disparaîtront au fil de la migration en classes.
  Sur le serveur de production, garder `WP_DEBUG_DISPLAY` à `false`.
- Les calculs sur une chaîne vide (`"" * 40`) provoquent une erreur en PHP 8. Les cas évidents ont été traités ;
  si une erreur `Unsupported operand types` apparaît dans `debug.log`, entourer la valeur de `(int)` ou `(float)`.
- Les **réglages du Personnaliseur** (logo, couleurs) sont propres à chaque thème : à refaire une fois (voir INSTALLATION.md)
