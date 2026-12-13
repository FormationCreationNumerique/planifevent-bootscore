<?php

remove_action('wp_head', 'wp_generator'); // Supprime la balise meta contenant la version
remove_action('wp_head', 'wp_resource_hints', 2); // Masquer les informations de version des plugins et des thèmes
/*
Les URL des fichiers CSS et JS incluent parfois la version de WordPress sous forme de paramètres de requête (?ver=x.x.x). 
Vous pouvez utiliser un code personnalisé dans functions.php pour supprimer cette information :
 */
function remove_wp_version_from_assets($src) {
    if (strpos($src, 'wp-includes/js') || strpos($src, 'wp-includes/css')) {
        $src = remove_query_arg('ver', $src);
    }
    return $src;
}
add_filter('script_loader_src', 'remove_wp_version_from_assets');
add_filter('style_loader_src', 'remove_wp_version_from_assets');

// Supprimer les notifications d'administration pour les utilisateurs non-administrateurs
add_action( 'admin_init', function() {
	global $current_user;
    if ( ! in_array('administrator', $current_user->roles) ) {
        remove_all_actions( 'admin_notices' );  // Supprime toutes les notifications pour les non-administrateurs
    }
} );



/* [V2] wp_child_theme : déplacé dans src/Core/Assets.php (chargement des CSS/JS). */



/* ========================================================================================================
 * 						GESTION du SLUG pour les inscriptons
 * ========================================================================================================
 */



function pe_custom_rewrite_rules() {
    // /Organisateur/Edition/inscription
    add_rewrite_rule(
        '^([^/]+)/([^/]+)/inscription/?$',
        'index.php?pe_organisateur=$matches[1]&pe_edition=$matches[2]&pe_action=inscription',
        'top'
    );

    // /Organisateur/Edition/inscription-voeux
    add_rewrite_rule(
        '^([^/]+)/([^/]+)/inscription-voeux/?$',
        'index.php?pe_organisateur=$matches[1]&pe_edition=$matches[2]&pe_action=inscription-voeux',
        'top'
    );

	// page public benevole
	add_rewrite_rule(
        '^profil/([^/]+)/?$',
        'index.php?pe_public_profile=$matches[1]',
        'top'
    );
}
add_action('init', 'pe_custom_rewrite_rules');

function pe_register_query_vars($vars) {
    $vars[] = 'pe_organisateur';
    $vars[] = 'pe_edition';
    $vars[] = 'pe_action'; // au lieu de pe_pagename
	$vars[] = 'pe_public_profile';
    return $vars;
}
add_filter('query_vars', 'pe_register_query_vars');

function pe_template_redirect() {
    global $wp_query, $wpdb;

    $organisateur_slug = get_query_var('pe_organisateur');
    $edition_slug      = get_query_var('pe_edition');
    $action            = get_query_var('pe_action'); // inscription ou inscription-voeux

    if ($organisateur_slug && $edition_slug && in_array($action, ['inscription', 'inscription-voeux'])) {

        // ⚠️ Vérifie bien le nom de tes tables et colonnes ici
        $event = $wpdb->get_row($wpdb->prepare(
            "SELECT e.ide AS event_id, p.id AS periode_id
             FROM {$wpdb->prefix}events e
             JOIN event_periode p ON p.event_id = e.ide
             WHERE e.slug = %s AND p.slug = %s",
            $organisateur_slug, $edition_slug
        ));

        if ($event) {
            // Compatibilité avec ton template existant
            $_GET['id'] = (int) $event->event_id;
            $_GET['pe'] = (int) $event->periode_id;

            // Inclure le bon template
            if ($action === 'inscription') {
                include get_stylesheet_directory() . '/inscription.php';
            } elseif ($action === 'inscription-voeux') {
                include get_stylesheet_directory() . '/inscription_voeux.php';
            }
            exit;
        } else {
            // Rien trouvé -> 404
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
            include get_query_template('404');
            exit;
        }
    }

	/* -----------------------------------------
	 * GESTION DE LA PAGE PUBLIC
	 * -----------------------------------------
	 */

	$slug = get_query_var('pe_public_profile');
    if (!$slug) return;

    global $wpdb;
	$slug = Config_planif_event::__URL_PROFIL.'/'.$slug;
    $user_id = $wpdb->get_var($wpdb->prepare(
        "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'pe_public_slug' AND meta_value = %s",
        $slug
    ));

    if ($user_id) {
        $enabled = get_user_meta($user_id, 'pe_public_profile', true);
        if ($enabled) {
            // include get_stylesheet_directory() . '/public-profile-badge.php';
			$__user_id = $user_id;
    		$__is_public = true;
			get_header();
			// get_template_part( 'template-parts/planifevent/front-page/cover' );
			// get_template_part( 'template-parts/planifevent/content', 'page' );
			// wp_head();
			echo "<div class='p-5'>";
            include PE_THEME_DIR . '/views/components/mur_benevole.php';
			echo "</div>";
			get_footer();
            exit;
        }
    }

    // Sinon → 404
    // global $wp_query;
    // $wp_query->set_404();
    // status_header(404);
    // nocache_headers();
    // include get_query_template('404');
    // exit;
}
add_action('template_redirect', 'pe_template_redirect');




/**
 * Génère un slug à partir du nom d'un événement ou d'une période.
 *
 * @param string $name Nom de l'événement ou de la période.
 * @param string $table Nom de la table cible (ex: mod17_events ou event_periode).
 * @param string $columnSlug Nom de la colonne slug (ex: slug).
 * @param int|null $id_column le nom de l'id à referencer
 * @param int|null $id_value Id de l'élément en cours (pour éviter conflit avec lui-même).
 * @param int|null $id_periode [V2] id de l'édition en cours de modif (avec $id_column = 'event_id')
 * @return string Slug unique
 */
function pe_generate_unique_slug($name, $table, $columnSlug = 'slug', $id_column = 'id', $id_value = null, $id_periode = null) {
    global $wpdb;

    // slug de base
    // [V2] on décode le html avant : "F&ecirc;te" donnait "fte" au lieu de "fete"
    $base_slug = pe_base_slug($name);
    $slug = $base_slug;
    $suffix = 1;

	// on reset les date_delete si present
	// -----------------------------------------------------------
	try {
		// Récupère la structure de la table
		$columns = $wpdb->get_results("SHOW COLUMNS FROM {$table}");

		// Vérifie si la colonne date_delete existe
		$has_date_delete = false;
		foreach ($columns as $column) {
			if ($column->Field === 'date_delete') {
				$has_date_delete = true;
				break;
			}
		}

		// Exécute la requête uniquement si la colonne existe
		if ($has_date_delete) {
			$result = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET {$columnSlug} = '' WHERE date_delete IS NOT NULL AND 1=%d",
					1 // Valeur bidon pour satisfaire le placeholder
				)
			);
		}
		// if ($result === false) {
		// 	// Gestion de l'erreur
		// 	error_log("Erreur lors de la mise à jour : " . $wpdb->last_error);
		// } else {
		// 	// Succès
		// 	echo "Mise à jour effectuée pour " . $result . " lignes.";
		// }
	} catch (\Throwable $th) {
		error_log("Exception capturée : " . $th->getMessage());
	}

	// [V2] si le nom n'a pas changé on garde le slug actuel : les liens d'inscription déjà diffusés restent bons
	// -----------------------------------------------------------
	$actuel = null;
	if ($table === 'mod17_events' && $id_value) {
		$actuel = $wpdb->get_row($wpdb->prepare("SELECT name AS nom, slug FROM mod17_events WHERE ide = %d", $id_value));
	}
	elseif ($table === 'event_periode' && $id_periode) {
		$actuel = $wpdb->get_row($wpdb->prepare("SELECT name_periode AS nom, slug FROM event_periode WHERE id = %d", $id_periode));
	}
	if (is_object($actuel) && !empty($actuel->slug) && pe_base_slug($actuel->nom) === $base_slug) {
		return $actuel->slug;
	}

	// [V2] une édition est unique dans son événement, le reste est unique dans toute la table
	// avant on comparait l'élément à lui-même : le slug changeait à chaque enregistrement et les doublons passaient
	$where = "";
	$params = [];
	if ($id_column === 'event_id' && $id_value) {
		$where = " AND event_id = %d AND id <> %d";
		$params = [(int) $id_value, (int) $id_periode];
	}
	elseif ($id_value) {
		$where = " AND {$id_column} <> %d";
		$params = [(int) $id_value];
	}

    // on genere le nouveau slug en Vérifiant les doublons
	// -----------------------------------------------------------
    while (true) {
        $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE {$columnSlug} = %s" . $where, $slug, ...$params));
        if ($count == 0) {
            break; // slug dispo
        }
        // sinon, on rajoute un suffixe numérique
        $slug = $base_slug . '-' . $suffix;
        $suffix++;
    }

    return $slug;
}

/**
 * [V2] slug de base d'un nom, qu'il vienne du formulaire ou de la base (accents en html, \ en trop)
 */
function pe_base_slug($name) {
	return sanitize_title(str_replace('\\', '', html_entity_decode((string) $name, ENT_QUOTES, 'UTF-8')));
}




/**
 * Script pour mettre à jour les slugs en BDD
 * l’exécuter une seule fois via WP-CLI ou un plugin temporaire.
 */
function pe_update_all_slugs() {
    global $wpdb;

    // Slugs des événements → unique globalement
    $events = $wpdb->get_results("SELECT ide, name FROM mod17_events");
    foreach ($events as $event) {
        if (empty($event->name)) {
            continue;
        }
        $slug_event = pe_generate_unique_slug(
            html_entity_decode((string) $event->name),
            'mod17_events',
            'slug',
            'ide',
            $event->ide
        );

        $wpdb->update(
            'mod17_events',
            [ 'slug' => $slug_event ],
            [ 'ide'  => $event->ide ],
            [ '%s' ],
            [ '%d' ]
        );
    }

    // Slugs des périodes → unique par event_id
    $periodes = $wpdb->get_results("SELECT id, name_periode, event_id FROM event_periode");
    foreach ($periodes as $periode) {
        if (empty($periode->name_periode)) {
            continue;
        }
        $slug_periode = pe_generate_unique_slug(
            html_entity_decode((string) $periode->name_periode),
            'event_periode',
            'slug',
            'event_id',
            $periode->event_id,
            $periode->id
        );

        $wpdb->update(
            'event_periode',
            [ 'slug' => $slug_periode ],
            [ 'id'   => $periode->id ],
            [ '%s' ],
            [ '%d' ]
        );
    }

    return "✅ Tous les slugs uniques ont été mis à jour";
}


/**
 * http://127.0.0.1/PlanifEvent/?update_slugs=1
 * https://planifevent.fr/?update_slugs=1
 * je lais mis en commentaire mais sert qu'une fois
add_action('init', function() {
	global $current_user;
    if (isset($_GET['update_slugs']) && $current_user->roles[0] == 'administrator' ) {
        echo pe_update_all_slugs();
        exit;
    }
});
 */




/* ========================================================================================================
 * 						GESTION du DATA des objets
 * ========================================================================================================
 */

function getURLEventID(){
	$eventID = null;
	if (isset($_GET['idEvent'])){
		$eventID =  intval(esc_sql($_GET['idEvent']));
	}
	return $eventID;
}



/**
 * Événement demandé (paramètre ou ?idEvent= dans l'URL), seulement si l'utilisateur connecté y a accès.
 * [V2] Délègue à \PlanifEvent\Domain\Evenement\EvenementRepository::findForUser().
 */
function getEventCurentUser($eventIdParam = null){
	$eventID = !empty($eventIdParam) ? (int) $eventIdParam : (int) getURLEventID();
	$e = (new \PlanifEvent\Domain\Evenement\EvenementRepository())->findForUser($eventID, get_current_user_id());

	// Description : mise en forme pour l'affichage (comme avant).
	if ($e && isset($e->descriptif)) {
		$e->descriptif = formatRicheEditor_BDD_to_HTML($e->descriptif);
	}
	return $e;
}

/*
function getEvent($eventIdParam){
	global $wpdb;
	$e = null;

	if (!empty($eventIdParam) ){
		// on remonte tous les events du benevoles
		$rqt = "SELECT *
				FROM mod17_events e 
				WHERE e.ide = $eventIdParam 
				ORDER BY  e.name";
		$e = $wpdb->get_row($rqt );
	}
	return $e;
}*/
/**
 * Un événement par son identifiant (null s'il n'existe pas).
 * [V2] Délègue à EvenementRepository::find() - corrige l'erreur fatale PHP 8 quand l'événement n'existe pas.
 */
function getEvent($eventIdParam){
	return (new \PlanifEvent\Domain\Evenement\EvenementRepository())->find((int) $eventIdParam);
}



/**
 * Libellé des "secteurs" de l'événement, en minuscules.
 * [V2] Délègue à EvenementRepository::secteurLabel().
 */
function getSecteurName($eventIdParam){
	return (new \PlanifEvent\Domain\Evenement\EvenementRepository())->secteurLabel((int) $eventIdParam);
}


/**
 * Vrai si tous les créneaux à quota maximum du secteur sont pleins.
 * [V2] Délègue à SecteurRepository::isFull() (1 requête au lieu d'une par créneau).
 */
function getSecteurIsFull($secteur_id, $idEvent, $idPeriode): bool{
	return (new \PlanifEvent\Domain\Secteur\SecteurRepository())->isFull((int) $secteur_id, (int) $idEvent, (int) $idPeriode);
}


/**
 * Événement + édition fusionnés en un seul objet.
 * [V2] Délègue à EditionRepository::findWithEvent().
 */
function getEventPeriode($eventIdParam, $periodeIdParam){
	return (new \PlanifEvent\Domain\Edition\EditionRepository())->findWithEvent((int) $eventIdParam, (int) $periodeIdParam);
}



/**
 * L'édition seule (avec la dernière déclaration de certification), prête à afficher.
 * [V2] La requête est dans EditionRepository::find() ; la mise en forme reste ici.
 */
function getDataEventPeriode($eventIdParam, $periodeIdParam){
	$e = (new \PlanifEvent\Domain\Edition\EditionRepository())->find((int) $eventIdParam, (int) $periodeIdParam);

	if ($e && isset($e->comment)) {
		$e->comment = formatRicheEditor_BDD_to_HTML($e->comment);   // description de l'édition
		$e->custom_bareme_point = get_event_difficulty_points((int) $periodeIdParam); // barème des points
	}
	return $e;
}


/**
 * fonctionnalité abandoné
 * retour la liste complete des points avec leur custom pour une edition, 
 * si l'id de ledition est fourni
 * @param mixed $event_periode_id
 */
function get_event_difficulty_points($event_periode_id = null) {
    global $wpdb;
    $table_diff = 'game_mission_difficulty';
    $table_event_points = 'game_periode_difficulty_points';

	if (empty($event_periode_id)){
		$query = $wpdb->prepare("
			SELECT 
				d.id,
				d.label,
				d.points_min,
				d.points_max,
				COALESCE(ep.custom_points, ROUND((d.points_min + d.points_max)/2)) AS points
			FROM {$table_diff} d
			LEFT JOIN {$table_event_points} ep
				ON ep.difficulty_id = d.id
			ORDER BY d.id ASC");
	}
	else{
		$query = $wpdb->prepare("
			SELECT 
				d.id,
				d.label,
				d.points_min,
				d.points_max,
				COALESCE(ep.custom_points, ROUND((d.points_min + d.points_max)/2)) AS points
			FROM {$table_diff} d
			LEFT JOIN {$table_event_points} ep
				ON ep.difficulty_id = d.id AND ep.event_periode_id = %d
			ORDER BY d.id ASC
		", $event_periode_id);
	}

    return $wpdb->get_results($query, ARRAY_A);
}

/**
 * fonctionnalité abandoné
 * retour la liste complete des points avec leur custom pour une edition, 
 * si l'id de ledition est fourni
 * @param mixed $event_periode_id
 */
function get_difficulty_points() {
    global $wpdb;
    $table_diff = 'game_mission_difficulty';

	$query = $wpdb->prepare("
						SELECT 
							d.id,
							d.label,
							d.ratio
							, d.color
							, d.icon
						FROM {$table_diff} d
						ORDER BY d.id ASC ");

    return $wpdb->get_results($query);
}

/**
 * Total des points "jeu" d'un bénévole.
 * [V2] Délègue à BenevoleRepository::points() - corrige la requête SQL invalide quand un événement était précisé.
 */
function getPointBenevole($user_id, $event_id = null, $event_periode_id = null){
	return (new \PlanifEvent\Domain\Benevole\BenevoleRepository())->points(
		(int) $user_id,
		$event_id ? (int) $event_id : null,
		$event_periode_id ? (int) $event_periode_id : null
	);
}




/**
 * Fiche d'un secteur pour une édition (liste d'une ligne : lire $data[0]).
 * [V2] Délègue à SecteurRepository::findForEdition().
 */
function getDataSecteur($eventIdParam, $periodeIdParam, $secteurIdParam){
	return (new \PlanifEvent\Domain\Secteur\SecteurRepository())->findForEdition((int) $eventIdParam, (int) $periodeIdParam, (int) $secteurIdParam);
}




/**
 * renvoie l'objet SQL de la table certif_respo
 * @param mixed $periodeIdParam
 */
function getDataCertifResponsable($periodeIdParam){
	global $wpdb;
	$e = null;

	if ( !empty($periodeIdParam) ){
		// on remonte tous les events du benevoles
		$rqt = "SELECT * 
				FROM certification_responsable
				WHERE event_periode_id = $periodeIdParam 
				ORDER BY date_declare DESC LIMIT 1";
		$e = $wpdb->get_row($rqt );
	}
	return $e;
}

/**
 * retour un talbeau/liste des ID des admin et le créateur
 * @return void
 */
function getListCreatorAdmin($idEventParam){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEventParam !== null && $idEventParam !== '') { $idEventParam = (int) $idEventParam; }
	global $wpdb;
	$list = null;
	if ( !empty($idEventParam) ){
		// on remonte tous les events du benevoles
		$rqt = "SELECT user_id
				FROM admin_event
				WHERE event_id = $idEventParam 
				and date_unaffect IS NULL
				and date_delete IS NULL
				UNION
				SELECT user_id
				FROM mod17_events
				WHERE ide = $idEventParam 
				";
		$list = $wpdb->get_results($rqt );
	}
	return $list;
}


/**
 * Événements auxquels participe l'utilisateur (paramètre ou utilisateur connecté).
 * [V2] Délègue à EvenementRepository::listForUser(). Renvoie toujours un tableau.
 */
function getListEventCurentUser($p_user_id = null){
	$userId = !empty($p_user_id) ? (int) $p_user_id : get_current_user_id();
	return (new \PlanifEvent\Domain\Evenement\EvenementRepository())->listForUser($userId);
}



function getThereAreAllowAccesPageSecteur($idEventParam, $idUserParam){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEventParam !== null && $idEventParam !== '') { $idEventParam = (int) $idEventParam; }
	if ($idUserParam !== null && $idUserParam !== '') { $idUserParam = (int) $idUserParam; }
	global $wpdb;
	$listEvent = null;
	$nbAllow = 0;

	if (!empty($idEventParam) && !empty($idUserParam)){
		$rqt = "SELECT Count(ep.allow_acces_page_secteur) nb
				FROM event_periode ep
				LEFT JOIN events_inscrit ei ON ep.event_id = ei.event_id AND ei.event_periode_id = ep.id
				WHERE ep.date_delete is NULL
				AND ep.allow_acces_page_secteur = 1
				AND ep.event_id = $idEventParam 
				AND ei.user_id =  $idUserParam 
				AND ep.date_delete is NULL
				AND ei.date_delete is NULL
				";
		$nbAllow = intval($wpdb->get_row($rqt)->nb);
	}
	return $nbAllow;
}


/**
 * Premier et dernier jour visibles du planning d'une édition { date_prep_min, date_prep_max }.
 * [V2] Délègue à EditionRepository::planningDateRange().
 */
function getDatesPlanningConfigPeriode($periodeIdParam){
	return (new \PlanifEvent\Domain\Edition\EditionRepository())->planningDateRange((int) $periodeIdParam);
}




/**
 * retour les dates de prépartoin defini dans planing config d'une edition
 */
function hasDroitImageSign($periodeIdParam, $userIdParam){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($userIdParam !== null && $userIdParam !== '') { $userIdParam = (int) $userIdParam; }
	global $wpdb;
	$idSign = null;

	if (!empty($periodeIdParam) && !empty($userIdParam) ){

		$idSign = $wpdb->get_row("SELECT id
								FROM droit_image_sign
								WHERE user_id = $userIdParam
								AND event_periode_id = $periodeIdParam
								AND code_sign_valide_datetime IS NOT NULL
							")->id;
	}
	return $idSign;
}

/**
 * retour les dates de prépartoin defini dans planing config d'une edition
 */
function displayDIByUser($eventIdParam, $periodeIdParam, $userIdParam){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($userIdParam !== null && $userIdParam !== '') { $userIdParam = (int) $userIdParam; }
	global $wpdb;
	$idSign = null;

	if (!empty($eventIdParam) && !empty($periodeIdParam) && !empty($userIdParam) ){

		$idSign = $wpdb->get_row("SELECT display_droit_image 
								FROM events_inscrit
								WHERE user_id = $userIdParam
								AND event_id  = $eventIdParam
								AND event_periode_id = $periodeIdParam
							")->display_droit_image ;
	}
	return $idSign;
}

/**
 * retour les datas liée à une inscription
 */
function getDataEventInscrit($eventIdParam, $periodeIdParam, $userIdParam){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($userIdParam !== null && $userIdParam !== '') { $userIdParam = (int) $userIdParam; }
	global $wpdb;
	$idSign = null;

	if (!empty($eventIdParam) && !empty($periodeIdParam) && !empty($userIdParam) ){

		$idSign = $wpdb->get_row("SELECT * 
								FROM events_inscrit
								WHERE user_id = $userIdParam
								AND event_id  = $eventIdParam
								AND event_periode_id = $periodeIdParam
							");
	}
	return $idSign;
}


function getDataCertification($userIdParam, $periodeIdParam){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($userIdParam !== null && $userIdParam !== '') { $userIdParam = (int) $userIdParam; }
	global $wpdb;
	if ( !empty($periodeIdParam) && !empty($userIdParam) ){
		$dataCertif = $wpdb->get_row("SELECT *
								,  CASE 
									WHEN date_end IS NULL OR date_end < date_start THEN TRUE
									ELSE FALSE 
								END AS isDepuis
								FROM certification
								WHERE user_id = $userIdParam
								AND event_periode_id = $periodeIdParam
						"); 
	}
	return $dataCertif;
}

/**
 * met a jour le code_authentification par défaut de planif event
 * la fonction est call quand on clique sur le btn certif
 * @param mixed $periodeIdParam
 */
function setCodeAttestationEdition($periodeIdParam){
	global $wpdb;
	$return = null;

	if ( !empty($periodeIdParam) ){
		$return = generateUniquePassword(6);
		$a = $wpdb->update( "event_periode"
					, array('code_authentification' => $return)
					, array('id' => $periodeIdParam)
				);
	}
	return $return;
}

/**
 * met a jour le code_authentification par défaut de planif event
 * la fonction est call quand on clique sur le btn certif
 * @param mixed $eventIdParam
 * @param mixed $periodeIdParam
 * @param mixed $userIdParam
 */
function setCodeAttestationEventInscrit($eventIdParam, $periodeIdParam, $userIdParam){
	global $wpdb;
	$return = null;

	if (!empty($eventIdParam) && !empty($periodeIdParam) && !empty($userIdParam) ){
		$return = generateUniquePassword(6);
		$a = $wpdb->update( "events_inscrit"
					, array('code_authentification' => $return)
					, array('user_id' 			=> $userIdParam, 
							'event_id' 			=> $eventIdParam,
							'event_periode_id' 	=> $periodeIdParam
							)
				);
	}
	return $return;
}


function getEventPeriodeCurentUser($eventIdParam = null){
	global $current_user;
	global $wpdb;
	$eventID = null;
	$listEvent = null;
	$e = null;

	if (!empty($current_user) && !empty($current_user->ID)){
		if (empty($eventIdParam)){
			$eventID = getURLEventID();
		}
		else {
			$eventID = $eventIdParam;
		}
		$rqt = "SELECT ep.id, ep.name_periode, ep.date_start, ep.date_end, ep.comment, ep.is_visible
				, (SELECT COUNT(*) 
					FROM events_inscrit ei 
					WHERE ei.event_id = $eventID 
					AND ei.event_periode_id = ep.id
					) as NbBenevole
				FROM event_periode ep
				WHERE ep.event_id = $eventID 
				AND ep.date_delete IS NULL
				ORDER BY ep.date_start Desc";
		$listEventPeriode = $wpdb->get_results($rqt );
	}
	return $listEventPeriode;
}



function getDatesLastPeriodeOfUserAndEvent($eventIdParam, $periodeIdParam, $idUserParam){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idUserParam !== null && $idUserParam !== '') { $idUserParam = (int) $idUserParam; }
	global $wpdb;
	$e = null;

	if (!empty($eventIdParam) && !empty($idUserParam)){
		/*$rqt = "SELECT ei.date_update, ei.date_validate
				FROM mod17_events e 
				JOIN event_periode ep ON ep.event_id = e.ide 
				LEFT JOIN events_inscrit ei ON e.ide = ei.event_id

				WHERE ei.event_id = $eventIdParam 
				AND ei.date_delete IS NULL
				AND ep.date_delete IS NULL
				AND ei.event_periode_id = $periodeIdParam
				AND (ei.user_id =  $idUserParam	OR e.user_id =  $idUserParam)
				ORDER BY ei.date_update DESC
				";
			$rqt = "SELECT ei.date_update, ei.date_validate				
					FROM events_inscrit ei
					LEFT JOIN event_periode ep ON ep.event_id = ei.event_id
					WHERE ei.event_id = $eventIdParam 		
					AND ep.id = $periodeIdParam		
					AND ei.date_delete IS NULL				
					AND ep.date_delete IS NULL				
					AND ei.user_id =  $idUserParam			
					ORDER BY ei.date_update DESC";*/
			$rqt = "SELECT date_update, date_validate 
					FROM events_inscrit ei
					WHERE ei.user_id		= $idUserParam 
					AND ei.event_id			= $eventIdParam
					AND ei.event_periode_id = $periodeIdParam";
		$e = $wpdb->get_row($rqt );
	}
	return $e;
}


/**
 * Édition la plus récente d'un événement.
 * [V2] Délègue à EditionRepository::findLatestForEvent().
 */
function getLastPeriodeOfEvent($eventIdParam){
	return (new \PlanifEvent\Domain\Edition\EditionRepository())->findLatestForEvent((int) $eventIdParam);
}




/**
 * Identifiants des éditions d'un événement (plus récente en premier). Toujours un tableau.
 * [V2] Délègue à EditionRepository::listIdsForEvent().
 */
function getListPeriodeOfEvent($eventIdParam){
	return (new \PlanifEvent\Domain\Edition\EditionRepository())->listIdsForEvent((int) $eventIdParam);
}



/**
 * L'édition est-elle clôturée ?
 * [V2] Délègue à EditionRepository::isClosed().
 */
function isPeriodeOfEventClose($idEvent, $idPeriode){
	return (new \PlanifEvent\Domain\Edition\EditionRepository())->isClosed((int) $idEvent, (int) $idPeriode);
}



function getHTMLSelectPeriodPubliOfEvent($idEvent, $all=false, $fctJS=null, $idNameSelect="selectPeriode", $idPeriode=null, $firstAll=true){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	global $wpdb;
	global $current_user;
	$selecteurPeriodeStart 	= "";
	$selecteurPeriodeAll 	= "";
	$selecteurPeriodeEdition= "";
	$selecteurPeriodeEnd 	= "";
	$selecteurPeriodeFull 	= "";
	$displayEditionParamIsPresent  = false;
	// ==> on recupere les périodes de l'event : 
	// - ceux ou je suis inscrit et par férmé 
	// - ou tous si je suis admin ou creator
	// --------------------------------------------------
	$rqt = "SELECT Distinct ep.id, ep.name_periode, ep.date_closed 
			FROM mod17_events e, event_periode ep
			LEFT JOIN events_inscrit ei ON ei.event_id = $idEvent AND ei.event_periode_id = ep.id
			WHERE e.ide = $idEvent  
			AnD ep.event_id = $idEvent 
			AND ep.date_delete IS NULL
			OR (ei.user_id =  $current_user->ID AND e.user_id =  $current_user->ID)
			ORDER BY ep.date_start Desc";
	/*$rqt = "SELECT Distinct ep.id, ep.name_periode, ep.date_closed 
			FROM event_periode ep
			-- LEFT JOIN events_inscrit ei ON ei.event_periode_id = ep.id
			WHERE ep.event_id = $idEvent
			-- AND ei.event_id = $idEvent
			AND ep.date_delete IS NULL
			ORDER BY ep.date_start Desc;";*/
	$listEventPeriode = $wpdb->get_results($rqt );

	if (!empty($listEventPeriode) && is_array($listEventPeriode) && count($listEventPeriode) > 0 ){
		// selecteur des périodes
		if (!empty($fctJS)){
			$selecteurPeriodeStart = "<select id='$idNameSelect' class='text-truncate' data-ide=$idEvent onchange='$fctJS'>";
		}
		else{
			$selecteurPeriodeStart = "<select id='$idNameSelect' class='text-truncate' data-ide=$idEvent >";
		}
		if ($all &&  count($listEventPeriode) > 1 ){
			$selecteurPeriodeAll = '<option value="0" '.( $firstAll ? 'selected' : '' ).' >Tous</option>';
		}
		// recherhce de la presence du l'id periode donnée en param
		if ($idPeriode != null){
			foreach ($listEventPeriode as $key => $periode) {
				if ( $idPeriode == $periode->id ){
					$displayEditionParamIsPresent = true;
					break;
				}
			}
		}
		//creation des options
		if (!$firstAll){
			if ( $displayEditionParamIsPresent){
				foreach ($listEventPeriode as $key => $periode) {
					$selecteurPeriodeEdition .= '<option class="text-truncate" data-closed="'.$periode->date_closed.'" 
													value='.$periode->id.'  '.( $idPeriode == $periode->id ? 'selected' : '').'  >'.$periode->name_periode
												.'</option>';
				}
			}
			else{
				foreach ($listEventPeriode as $key => $periode) {
					$selecteurPeriodeEdition .= '<option class="text-truncate" data-closed="'.$periode->date_closed.'" 
													value='.$periode->id.'  '.( $key == 0 ? 'selected' : '').'  >'.$periode->name_periode
												.'</option>';
				}
			}
		}
		else{
			if ( $displayEditionParamIsPresent){
				foreach ($listEventPeriode as $key => $periode) {
					$selecteurPeriodeEdition .= '<option class="text-truncate" data-closed="'.$periode->date_closed.'" 
													value='.$periode->id.'  '.( $idPeriode == $periode->id ? 'selected' : '').'  >'.$periode->name_periode
												.'</option>';
				}
			}
			else{
				foreach ($listEventPeriode as $key => $periode) {
					$selecteurPeriodeEdition .= '<option class="text-truncate" data-closed="'.$periode->date_closed.'" 
													value='.$periode->id.'    >'.$periode->name_periode
												.'</option>';
				}
			}
		}
		
		$selecteurPeriodeEnd = "</select>";
	}
	return $selecteurPeriodeFull = $selecteurPeriodeStart . $selecteurPeriodeAll . $selecteurPeriodeEdition . $selecteurPeriodeEnd;;
}



function getHTMLCheckBoxPeriodPubliOfEvent($idEvent, $all=false, $fctJS=null, $idNameSelect="selectPeriode", $listIdPeriode=null){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	global $wpdb;
	global $current_user;
	$selecteurPeriode = "";
	// ==> on recupere les périodes de l'event
	// --------------------------------------------------
	$rqt = "SELECT Distinct ep.id, ep.name_periode
			FROM mod17_events e, event_periode ep
			LEFT JOIN events_inscrit ei ON ei.event_id = $idEvent AND ei.event_periode_id = ep.id
			WHERE e.ide = $idEvent  
			AnD ep.event_id = $idEvent 
			AND ep.date_delete IS NULL
			AND (ei.user_id =  $current_user->ID OR e.user_id =  $current_user->ID) 
			ORDER BY ep.date_start Desc";
	$listEventPeriode = $wpdb->get_results($rqt );

	if (!empty($listEventPeriode) && is_array($listEventPeriode) && count($listEventPeriode) > 0 ){
		// selecteur des périodes
		$selecteurPeriode = "";
		/*if ($all &&  count($listEventPeriode) > 1 ){
			$selecteurPeriode .= '<div class="form-check-inline" >
										<input class="form-check-input" type="checkbox" value="0" name="'.$idNameSelect.'[]"
										data-ide='.$idEvent.' onchange="'.$fctJS.'" checked>
										<label class="form-check-label" for="'.$idNameSelect.'">
											Tous
										</label>
									</div>';
		}*/
		foreach ($listEventPeriode as $key => $periode) {
			$selecteurPeriode .= '<div class="form-check-inline" >
										<input class="form-check-input" type="checkbox" value="'.$periode->id.'" name="'.$idNameSelect.'[]"
										data-ide='.$idEvent.' onchange="'.$fctJS.'" '.(is_array($listIdPeriode) && in_array($periode->id, $listIdPeriode) ? 'checked' : '').'>
										<label class="form-check-label" for="'.$idNameSelect.'">
										'.$periode->name_periode.'
										</label>
									</div>';
		}
	}
	return $selecteurPeriode;
}

function isDeleteOrDesinscrit($idbenevoleParam, $idEventParam, $idPeriodeParam = null){
	global $wpdb;
	$return = false;
	if (!empty($idbenevoleParam) && !empty($idEventParam) ){
		$idbenevole = intval($idbenevoleParam);
		$idEvent 	= intval($idEventParam);
		$idPeriode 	= intval($idPeriodeParam);
		//$isDeleted 	= !empty(get_user_meta($idbenevole,'user_email_delete',true)); // pas vide alors c'est supp
		$isDeleted 	= metadata_exists('user', $idbenevole, 'user_email_delete'); // pas vide alors c'est supp
		if ( !$isDeleted ){
			// est-ce qu'il s'est désincris que sur une seule édition
			$rqt = "SELECT ei.id, IFNULL(ei.date_unaffect, 0) date_unaffect, IFNULL(ei.date_delete, 0) date_delete
					FROM events_inscrit ei
					WHERE ei.user_id = $idbenevole
					AND ei.event_id = $idEvent";
			if (!empty($idPeriodeParam)){
				$rqt .= " AND ei.event_periode_id = $idPeriode";
			}
			$rqt .= " ORDER BY date_inscrit DESC, `date_update` DESC
					LIMIT 1
				";
			$sql = $wpdb->get_row($rqt);
			$return = empty($sql) || !empty($sql->date_unaffect) || !empty($sql->date_delete) ? true : false;
		}
		else {
			$return = $isDeleted;
		}
	}
	return $return;
}

/**
 * Le bénévole est-il inscrit à cette édition ?
 * [V2] Délègue à BenevoleRepository::isInscritEdition().
 */
function isInscritOfPeriodeEvent($idbenevole, $idEvent, $idPeriode){
	return (new \PlanifEvent\Domain\Benevole\BenevoleRepository())->isInscritEdition((int) $idbenevole, (int) $idEvent, (int) $idPeriode);
}


/**
 * Le bénévole est-il inscrit à une AUTRE édition du même événement ?
 * [V2] Délègue à BenevoleRepository::isInscritAutreEdition().
 */
function isInscritOfEventNotPeriode($idbenevole, $idEvent, $idPeriode){
	return (new \PlanifEvent\Domain\Benevole\BenevoleRepository())->isInscritAutreEdition((int) $idbenevole, (int) $idEvent, (int) $idPeriode);
}


function isRead($idbenevole, $idEvent, $idPeriode, $idManager){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idbenevole !== null && $idbenevole !== '') { $idbenevole = (int) $idbenevole; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	if ($idManager !== null && $idManager !== '') { $idManager = (int) $idManager; }
	global $wpdb;
	$return = false;
	if (!empty($idbenevole) && !empty($idEvent) && !empty($idPeriode) && !empty($idManager)){
		$rqt = "SELECT IFNULL(date_read, 0) isRead
						FROM inscription_lue il
						JOIN events_inscrit ei ON ei.id = il.event_inscrit
						WHERE il.user_id 	= $idManager
						AND ei.event_id 	= $idEvent
						AND ei.event_periode_id = $idPeriode
						AND ei.user_id 		=  $idbenevole
						-- AND ei.date_unaffect IS NULL
						-- AND ei.date_delete IS NULL
				";
		$dataLu = $wpdb->get_row($rqt );

		$return = !is_object($dataLu) || (int)$dataLu->isRead == 0 ? false : true;
	}
	return $return;
}


/**
 * Statut "bénévole" (URSSAF) coché pour cette inscription ?
 * [V2] Délègue à BenevoleRepository::isStatutBenevole().
 */
function isBenevole($idbenevole, $idEvent, $idPeriode): bool{
	return (new \PlanifEvent\Domain\Benevole\BenevoleRepository())->isStatutBenevole((int) $idbenevole, (int) $idEvent, (int) $idPeriode);
}



function readInscription($idbenevole, $idEvent, $idPeriode, $idManager){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idbenevole !== null && $idbenevole !== '') { $idbenevole = (int) $idbenevole; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$return = false;
	$currDate = new datetime('NOW');
	$currDate = $currDate->format('Y-m-d H:i:s');
	$eventInscriId = null;
	if (!isRead($idbenevole, $idEvent, $idPeriode, $idManager)){
		$rqt = "SELECT id
				FROM events_inscrit ei 
				WHERE ei.event_id 	= $idEvent
				AND event_periode_id = $idPeriode
				AND ei.user_id 		=  $idbenevole
				";
		$eventInscriId = $wpdb->get_row($rqt)->id;

		if (!empty($eventInscriId)){
			$return = $wpdb->insert('inscription_lue'
									, array('date_read' 		=> $currDate
											, 'user_id' 		=> $idManager
											, 'event_inscrit' 	=> $eventInscriId
											)
								);
		}
	}
	return $return;
}



function getEmailBenevoleImportOrNot($idBenevole){
	$email = "";
	if ( !empty($idBenevole)){
		$user_info = get_userdata( $idBenevole );
		$email = $user_info->user_email;
		if ( metadata_exists( 'user', $idBenevole, 'email_import' ) ) {
			$emailImport = get_user_meta($idBenevole, 'email_import',true);
		}
		if ( metadata_exists( 'user', $idBenevole, 'active' ) ) {
			$activeAcount = intval(get_user_meta($idBenevole, 'active',true));
			if( $activeAcount <= 0 ){
				$email = $emailImport;
			}
		}
	}
	return $email;
}


function isInscritOfEvent($idbenevole, $idEvent){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idbenevole !== null && $idbenevole !== '') { $idbenevole = (int) $idbenevole; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	global $wpdb;
	$return = false;
	if (!empty($idbenevole) && !empty($idEvent) ){
		$rqt = 
			"SELECT count(*) nb 
			FROM mod17_events e 
			LEFT JOIN events_inscrit ei ON e.ide = ei.event_id
			WHERE e.ide = $idEvent
			AND e.date_delete IS NULL
			AND ei.date_unaffect IS NULL
			AND (e.user_id =  $idbenevole
				OR ei.user_id =  $idbenevole)
			";
		$sql = $wpdb->get_row($rqt);
		$return = !empty($sql) && intval($sql->nb) >= 1;
	}
	return $return;
}

/**
 * Inscrit un bénévole à une édition (s'il ne l'est pas déjà).
 * [V2] Délègue à BenevoleRepository::ensureInscrit().
 */
function applyInscriptionByManagerOfPeriodeEvent($idbenevole, $idEvent, $idPeriode){
	(new \PlanifEvent\Domain\Benevole\BenevoleRepository())->ensureInscrit((int) $idbenevole, (int) $idEvent, (int) $idPeriode);
	return true;
}



/**
 * ================================================================================
 * 								Gestion des mails
 * ================================================================================
*/


add_filter('wp_mail_from', 'new_mail_from');
add_filter('wp_mail_from_name', 'new_mail_from_name');
function new_mail_from() { return 'contact@planifevent.fr'; }
function new_mail_from_name() { return 'Planif Event.fr'; }

function attachInlineImage() {  
	global $phpmailer;  
	//$file = get_stylesheet_directory() . '/../../uploads/2022/09/cropped-logo.png'; //phpmailer will load this file  
	$file = get_stylesheet_directory().'/assets/images/logo.png';
	$uid = 'logo'; //will map it to this UID  
	$name = 'logo_PlanifEvent.jpg'; //this will be the file name for the attachment  
	if (is_file($file)) {  
	  $phpmailer->AddEmbeddedImage($file, $uid);  
	  //$phpmailer->AddEmbeddedImage($file, 'footer', $name);
	  //$phpmailer->AddEmbeddedImage(__DIR__ . '/img/footer.png', 'footer');
	}  
}  
add_action('phpmailer_init','attachInlineImage');  


/**
 * Active les variables de session.
 * Utilisation : add_action( 'init', 'session_start', 1 );
 * @author Christiane Lagacé
 * Dans ce code, remarquez que la méthode add_action() reçoit la valeur 1 comme troisième paramètre. 
 * Ceci fera en sorte que ce « hook » sera exécuté avant les autres initialisations. 
 */ 
add_action('init', 'custom_session_start', 1  );
function custom_session_start() {

	// [V2] pas de session pendant les requêtes REST / cron, ni si les en-têtes sont déjà envoyés
	if ( session_status() === PHP_SESSION_NONE && ! headers_sent() && ! wp_doing_cron() ) {
		// [V2] read_and_close : la session restait verrouillée jusqu'à la fin, les appels ajax d'un même utilisateur s'attendaient
		// rien n'écrit dans $_SESSION, la lecture suffit
		session_start(['read_and_close' => true]);
	}
}


/**
 * désactiver la page auteur sur WordPress
 * https://planifevent.fr/author/admin...
 * https://www.creativesite.fr/comment-et-pourquoi-desactiver-la-page-auteur-sur-wordpress
 */
function oc_author_page_redirect() {
    if ( is_author() ) {
        wp_redirect( home_url() ) ;
    }
}
add_action( 'template_redirect', 'oc_author_page_redirect' ) ;

add_action( 'wp', 'remove_admin_bar' );
//add_action( 'admin_init', 'remove_admin_bar', 9 );
//add_action('after_setup_theme', 'remove_admin_bar');
function remove_admin_bar() {
	global $current_user;
	//if (!empty($current_user) &&  !empty($current_user->roles) && $current_user->roles[0] == 'administrator') {
	if (!in_array('administrator', $current_user->roles)) {
        show_admin_bar( false );
    }
}


/*
add_action('after_setup_theme', 'remove_admin_bar');
function remove_admin_bar() {
	global $current_user;
	add_filter('show_admin_bar', '__return_false');
	show_admin_bar(false);
	if (!empty($current_user) && $current_user->roles[0] == 'administrator') {
		show_admin_bar(true);
	}
}
*/

/* Favicon code snippet from RealFaviconGenerator */
add_action('wp_head', 'add_favicon');
function add_favicon(){

};

/**
 * Détruit ma variables de session.
 * Utilisation : add_action( 'wp_logout', 'monprefixe_detruire_ma_variable_session' );
 * @author Christiane Lagacé https://christianelagace.com/wordpress/utiliser-des-variables-de-session-dans-wordpress/
 */  
add_action( 'wp_logout', 'monprefixe_detruire_ma_variable_session' ); 
function monprefixe_detruire_ma_variable_session() {
	// [V2] la session est refermée dès le début (read_and_close) : on la rouvre pour pouvoir la détruire
	if ( session_status() === PHP_SESSION_NONE && ! headers_sent() ) { session_start(); }
	if ( session_status() !== PHP_SESSION_ACTIVE ) { return; }
	session_unset();
    session_destroy();
	/*if ( isset( $_SESSION['mavariable'] ) ) {
	   unset( $_SESSION['mavariable'] );
	}*/
}



// [V2] function_ajax.php est désormais inc/legacy/ajax.php, chargé par src/Core/Theme.php



// Ajout du custom CSS
// ---------------------------------------
/* [V2] my_theme_enqueue_styles : déplacé dans src/Core/Assets.php (chargement des CSS/JS). */


/* [V2] myplugin_ajaxurl : déplacé dans src/Core/Assets.php (chargement des CSS/JS). */




/* [V2] bdd_enqueue_scripts : déplacé dans src/Core/Assets.php (chargement des CSS/JS). */


// Ajout du custom CSS pour l'administration back office
// ---------------------------------------
/* [V2] load_custom_wp_admin_style : déplacé dans src/Core/Assets.php (chargement des CSS/JS). */



/* Ajout du custom JS
// ---------------------------------------
add_action('wp_enqueue_scripts', 'add_js_scripts');
function add_js_scripts() {
	wp_enqueue_script( 'script', PE_THEME_URI . '/assets/js/legacy/script.js', array('jquery'), '1.0', true );

	// pass Ajax Url to script.js
	wp_localize_script('script', 'ajaxurl', admin_url( 'admin-ajax.php' ) );
}*/


/**
 * redirection du 404, le .htacces not found :( ErrorDocument 404 "<H1>Page not found</H1>"
 */
add_action( 'template_redirect', 'cyb_redirect_not_found_paths' );
function cyb_redirect_not_found_paths() {
    if( is_404() ) {
		wp_redirect( esc_url(home_url()) );
		exit;
    }
}

/**
 * ===========================================================================
 * Ajout des roles et capacités (privileges)
 * ===========================================================================
 */


// ajout des roles manager et benevoles
// ---------------------------------------
function add_custom_roles_on_plugin_activation() {
	add_option( 'Activated_Plugin', 'Plugin-Slug' );
	//add_role( 'benevole', 'benevoles', array( 'read' => true, 'edit_posts' => false, 'manage_options' => false ) );

	//add_role( 'manager', 'manager des benevoles', array( 'read' => true, 'edit_posts' => false, 'manage_options' => false ) );
   
    // Supprime les rôles existants
	// -------------------------
	// attention pourri la base
	// -------------------------
    // $roles_to_remove = ['benevoles', 'manager', 'moderateur'];
    // foreach ($roles_to_remove as $role) {
    //     if (get_role($role)) {
    //         remove_role($role);
    //     }
    // }
	
    // // Supprime le rôle en double s'il existe
    // if (get_role('benevole')) {
    //     remove_role('benevole');
    // }

	add_role(
        'benevole', 'benevole',
        array(
            'read'         => true,
            'edit_posts'   => false,
            'upload_files' => false,
			'manage_options' => false,
			'edit_published_posts' => false,
			'publish_posts' => false,
			'delete_published_posts' => false,
			'edit_posts' => false,
			'delete_posts' => false,
			'upload_files' => false,
			'edit_pages' => false,
			'edit_others_pages' => false,
			'edit_published_pages' => false,
        )
    );
	/*
	add_role( 'responsable', 'responsable de secteur d\'activité',
		array(
			'read'         => true,
			'edit_posts'   => false,
			'upload_files' => false,
			'manage_options' => false,
			'edit_published_posts' => false,
			'publish_posts' => false,
			'delete_published_posts' => false,
			'edit_posts' => false,
			'delete_posts' => false,
			'upload_files' => false,
			'edit_pages' => false,
			'edit_others_pages' => false,
			'edit_published_pages' => false,
		)
	);*/
	add_role(
        'manager', 'responsable de secteur d\'activité',
        array(
            'read'         => true,
            'edit_posts'   => false,
            'upload_files' => false,
			'manage_options' => false,
			'edit_published_posts' => false,
			'publish_posts' => false,
			'delete_published_posts' => false,
			'edit_posts' => false,
			'delete_posts' => false,
			'upload_files' => false,
			'edit_pages' => false,
			'edit_others_pages' => false,
			'edit_published_pages' => false,
        )
    );
	add_role(
        'moderateur', 'Modérateur des événements',
        array(
            'read'         => true,
            'edit_posts'   => false,
            'upload_files' => false,
			'manage_options' => false,
			'edit_published_posts' => false,
			'publish_posts' => false,
			'delete_published_posts' => false,
			'edit_posts' => false,
			'delete_posts' => false,
			'upload_files' => false,
			'edit_pages' => false,
			'edit_others_pages' => false,
			'edit_published_pages' => false,
        )
    );
}
// [V2] Avant : exécuté à CHAQUE chargement de page (écritures inutiles en base).
// Les rôles sont enregistrés en base par WordPress : il suffit de les créer une fois,
// à l'activation du thème (Apparence -> Thèmes -> Activer).
add_action('after_switch_theme', 'add_custom_roles_on_plugin_activation');

// ===========================
// fonction dangereuse
// ===========================
function reassign_users_to_benevoles_role() {
    // Récupère tous les utilisateurs avec leurs rôles
    $users = get_users(array('fields' => array('ID', 'roles')));

    // Rôle à attribuer
    $new_role = 'benevoles';

    foreach ($users as $user) {
        // Ignore l'utilisateur avec l'ID 1 (administrateur principal)
        if ($user->ID == 1 || $user->ID == 2516 )  {
            continue;
        }

        // Vérifie si l'utilisateur n'a pas de rôle ou avait le rôle 'benevole'
        if (empty($user->roles) || in_array('benevole', $user->roles)) {
            // Met à jour le rôle de l'utilisateur
            $user_obj = new WP_User($user->ID);
            $user_obj->set_role($new_role);

            // Force un tableau indexé à partir de 0 pour les rôles
            $updated_roles = array($new_role);
            update_user_meta($user->ID, 'wp_capabilities', array_fill_keys($updated_roles, true));
        } else {
            // Pour les autres utilisateurs, on s'assure que leurs rôles sont aussi dans un tableau indexé à partir de 0
            $current_roles = array_values($user->roles);
            update_user_meta($user->ID, 'wp_capabilities', array_fill_keys($current_roles, true));
        }
    }

    echo "Les rôles des utilisateurs (sauf ID 1) ont été mis à jour et réorganisés.";
}
// reassign_users_to_benevoles_role();

// ===========================
// fonction dangereuse
// ===========================
function restore_admin_role_for_user_3() {
    $user_id = 1; // ID de l'utilisateur
    $user = new WP_User($user_id);
    $user->set_role('administrator');
}

// [V2] Avant : exécuté à chaque page (réécriture du rôle de l'utilisateur 1 à chaque visite).
// Désormais seulement à l'activation du thème.
add_action('after_switch_theme', 'restore_admin_role_for_user_3');

/**
 * ===========================================================================
 * Verouiiller les accès
 * ===========================================================================

add_action( 'template_redirect', 'private_page' );
function private_page() {
	//if(!current_user_can('update_core')) {
	if ($current_user->roles[0] == 'manager' || $current_user->roles[0] == 'administrator' ) {
	if ( is_page(5) && ! is_user_logged_in() ) {
		wp_redirect( wp_login_url( get_permalink(5) ) );
		exit();
	}
}
 */

/**
 * Modification de la page d'accueil de la zone d'administration
 * ===========================================================================
 **/
add_filter('login_redirect', 'change_landing_page', 10, 3);
/**
 * Page affichée juste après la connexion : le tableau de bord pour tout le monde,
 * sauf les administrateurs du site (WordPress applique alors sa redirection normale).
 *
 * [V2] Corrections :
 *   - la fonction ne renvoyait RIEN (null) pour les administrateurs et quand l'utilisateur
 *     n'était pas encore chargé -> en PHP 8.1+ : "str_contains(): Passing null to parameter #1"
 *     dans wp-login.php. Elle renvoie maintenant toujours une adresse ;
 *   - elle lisait $current_user, qui n'est pas encore rempli à ce moment-là : on utilise
 *     l'utilisateur que WordPress transmet au filtre ($user).
 *
 * @param string           $redirect_to           Adresse prévue par WordPress.
 * @param string           $requested_redirect_to Adresse demandée dans l'URL (?redirect_to=...).
 * @param WP_User|WP_Error $user                  Utilisateur qui vient de se connecter (ou erreur).
 * @return string
 */
function change_landing_page($redirect_to = '', $requested_redirect_to = '', $user = null) {
	$redirect_to = (string) $redirect_to;

	// Échec de connexion ou utilisateur inconnu : on ne change rien.
	if (!($user instanceof WP_User) || empty($user->roles)) {
		return $redirect_to;
	}

	// Tous les utilisateurs sauf les administrateurs arrivent sur le tableau de bord.
	if (!in_array('administrator', (array) $user->roles, true)) {
		return admin_url('index.php');
	}

	return $redirect_to;
}


add_filter( 'logout_redirect', 'wpdocs_logout_redirect', 9999, 3 );
function wpdocs_logout_redirect( $redirect_to, $requested_redirect_to, $user ) {
    $redirect_to = home_url();
    return $redirect_to;
}         

/*
// Vérouiller l'accès à un type de page
add_action( 'template_redirect', 'private_type_of_page' );
function private_type_of_page() {
	if ( is_page_template( 'managerPlanning.php' ) && ! is_user_logged_in() ) {
		wp_redirect( wp_login_url() );
		exit();
	}
}
*/


/**
 * ===========================================================================
 * RESET la page de connexion - 
 * ===========================================================================
 */

/* = Netoyage du <head> */
add_action('init', 'lije_removeHeadLinks');
function lije_removeHeadLinks()
{
    remove_action('wp_head', 'rsd_link');
	remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'wlwmanifest_link');
	// pour retirer Notice: WP_Scripts::localize 
	add_filter('doing_it_wrong_trigger_error', function () {return false;}, 10, 0);
	
}
// functions.php (ou plugin) — place ce code en haut, pas à l'intérieur d'un hook init anonyme
add_filter('wp_kses_allowed_html', 'my_allow_tinymce_tags', 10, 2);
function my_allow_tinymce_tags($tags, $context) {
    // On accepte le filtrage quel que soit le contexte (évite les problèmes si $context n'est pas 'post')
    if (!is_array($tags)) {
        $tags = array();
    }

    // Attributs génériques qu'on veut autoriser
    $attrs = array(
        'style' => true,
        'class' => true,
        'id'    => true,
    );

    // Balises courantes à enrichir
    $common = array('span','p','div','strong','b','em','i','u','a','h1','h2','h3','h4','h5','h6','li','ul','ol','blockquote');

    foreach ($common as $t) {
        if (! isset($tags[$t]) ) {
            $tags[$t] = array();
        }
        $tags[$t] = array_merge($tags[$t], $attrs);
    }

    // Balise <font> si TinyMCE en produit (souvent inutile, mais utile si tu l'as)
    $tags['font'] = isset($tags['font']) ? array_merge($tags['font'], array('color'=>true,'size'=>true,'face'=>true)) :
                                            array('color'=>true,'size'=>true,'face'=>true);

    return $tags;
}

// Autoriser les propriétés CSS utilisées par TinyMCE dans style=""
add_filter('safe_style_css', 'my_allow_tinymce_styles');
function my_allow_tinymce_styles($props) {
    $props = array_merge($props, array(
        'color',
        'background-color',
        'font-size',
        'font-family',
        'text-decoration',
        'font-weight',
        'font-style',
        'text-align',
        'margin',
        'padding',
        'line-height',
        'background',
    ));
    return array_unique($props);
}


add_action( 'login_enqueue_scripts', 'login_enqueue_scripts' );
function login_enqueue_scripts(){
    echo '
    <div></div>
    <style type="text/css" media="screen">
    .locale-fr-fr{
        background:url('.get_stylesheet_directory_uri().'/assets/images/background.jpg) no-repeat center center fixed;
        -webkit-background-size: cover;
        -moz-background-size: cover;
        -o-background-size: cover;
        background-size: cover;
        position:fixed;
        top:0;
        left:0;
        z-index:10;
        overflow: hidden;
        width: 100%;
        height:100%;
    }
    #login{ z-index:9999; position:relative; }
    .login form { box-shadow: 0px 0px 0px 0px !important; }
    .login h1 a { background:url('.get_stylesheet_directory_uri().'/assets/images/logo.png) no-repeat center top !important; }

    #login #backtoblog, #login h1{
        display:none;
    }
	#login #nav{
        background-color: white;
		margin:0px 0px 50px 0px;
		padding: 0 0 30px 25px;
    }


    </style>
    ';
}

/**
 * ===========================================================================
 * RESET la page d'administration 
 * ===========================================================================
 */

add_action('admin_init', 'custom_admin_init');
function custom_admin_init() {
	global $wpdb;
	global $current_user;
	global $pagenow;

    // Only the Admin can see the profile menu
	//if ($current_user->roles[0] != 'administrator') {
	if (!in_array('administrator', $current_user->roles)) {
		/*
		Décochez la case “Afficher la barre d’outils lorsque vous visitez le site”
		Cochez ou décochez la case “Afficher la barre d’outils lorsque vous visitez le site”
		*/ 
		// supprime l'option pour changer la couleur d'interface
		remove_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );
		
		/**
		* Désactiver les messages de mises à jour 
		* ===========================================================================
		*/
		// Désactiver les messages de mises à jour des nouvelles versions de WP
		remove_action( 'init', 'wp_version_check' );
		//add_filter( 'pre_option_update_core', create_function( '$a', "return null;" ) );
		add_filter( 'pre_option_update_core', function($a){ return null;} );
		// filtre qui supprime le message "WordPress 5.8.1 est disponible ! Veuillez mettre à jour maintenant."
		add_filter('pre_site_transient_update_core', function($a){return null;});
		// Supprimer les notifications de thèmes 
		remove_action('load-update-core.php', 'wp_update_themes');
		//add_filter('pre_site_transient_update_themes', create_function('$a', "return null;"));
		add_filter('pre_site_transient_update_themes', function($a){return null;});
		///* Supprimer les notifications de plugins *
		remove_action('load-update-core.php', 'wp_update_plugins');
		add_filter('pre_site_transient_update_plugins', function($a){return null;});

		/**
		 * Supprimer le footer de l’administration le "Merci de faire de WordPress votre outil de création.	Version 5.1.1"
		 * ===========================================================================
		 */
		add_filter( 'admin_footer_text', '__return_empty_string', 11 ); 
		add_filter( 'update_footer', '__return_empty_string', 11 );

		//if($current_user->roles[0] == 'benevole'){
			//$l = getListEventCurentUser();
			//$str = 'admin.php?page=monPlanning&idEvent='.( $l ? $l[0]->event_id : "");
			$str = esc_url(admin_url('admin.php?page=mon-compte'));
			//$str = esc_url(home_url('index.php/mes-evenements/'));
			if($pagenow == 'profile.php'){
				wp_redirect($str); exit;
			}
			// Redirecton vers la page de profil par defaut pour les benevoles
			if($pagenow == 'index.php'){
				wp_redirect( $str ); exit;
			}
		/*}
		else if($current_user->roles[0] == 'manager'){
			if($pagenow == 'profile.php'){
				wp_redirect( 'index.php' ); exit;
			}
		}*/
    }
}


/**
 * supprimer le logo WP de la bar admin qui contient aussi des sous menu (documentation, ...)
 * @param WP_Admin_Bar $wp_admin_bar WP_Admin Bar instance.
 */
add_action( 'admin_bar_menu', 'wpdocs_remove_logo_comments', 999 );
function wpdocs_remove_logo_comments( $wp_admin_bar ) {
    // Remove wp-logo and comments from the menu bar.
	global $current_user;
	global $wpdb;

    if ( !is_user_logged_in() || !is_admin_bar_showing() ) {
        return;
    }

    // Only the Admin can see the profile menu
	if (empty($current_user) || empty($current_user->roles) 
		|| !in_array('administrator', $current_user->roles)
	) {
		/*if (!current_user_can( 'manage_options' )) {
		}*/
		// on retire le logo Wordpress
		$wp_admin_bar->remove_node( 'wp-logo' );
		// on retire l'icone du user avec son accès au profile.php initial
		$wp_admin_bar->remove_menu('edit-profile');
		$wp_admin_bar->remove_node( 'my-account' );

        // Plugin related admin-bar items
        $wp_admin_bar->remove_node('blocksy_preview_hooks');
        // WordPress Core Items 
        $wp_admin_bar->remove_node('updates');
        $wp_admin_bar->remove_node('comments');
        $wp_admin_bar->remove_node('new-content');
        $wp_admin_bar->remove_node('wp-logo');
        $wp_admin_bar->remove_node('site-name');
        //$wp_admin_bar->remove_node('my-account');
        $wp_admin_bar->remove_node('search');
        $wp_admin_bar->remove_node('customize');
		$wp_admin_bar->remove_node('edit');
		$wp_admin_bar->remove_node('litespeed-menu');
		$wp_admin_bar->remove_node('theme-dashboard');
		$wp_admin_bar->remove_node('customize');
		$wp_admin_bar->remove_node('new_draft');

		// logo planif event du site web
		$image = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' );
		$wp_admin_bar->add_node(array(
			'id' => __CLASS__ . 'home',
			'title' => "<img style='vertical-align:middle; height:100%' alt='' src='$image[0]' /> <span class='ab-label'>" . __( 'Accueil' ) . '</span>',
			'href' => home_url(),
			'meta' => array(
				"class" => "menupop site-name", //__CLASS__ . 'toolbar',
				'target' => '_blank',
				'title' => 'Planif Event' 
				),
			));

		if (!empty($current_user->roles) 
			&& count($current_user->roles) > 0 
			//&& $current_user->roles[0] == 'benevole'
			&& in_array("benevole", $current_user->roles)
		) {
			// on ajoute un simpte boutons de deconnexion
			$args = array(
				'id'     => 'logout',           // id of the existing child node (New > Post)
				'title'  => '<span class="ab-icon dashicons dashicons-exit"></span><span class="ab-label">Se déconnecter</span>',   // alter the title of existing node 
				'parent' => 'top-secondary',    // set parent
			);
			$wp_admin_bar->add_node( $args );
			//add_menu_page('Mon compte','Mon compte', 'read', 'mon-compte', 'monCompte', 'dashicons-id');
			
			$args = array(
				'id'    => 'mon-compte',
				'title' => '<span class="ab-icon dashicons dashicons-id"></span> ' . __('<span class="text-success">Mon mur / Mes notifications</span>'),
				'href'  => admin_url('admin.php?page=mon-compte'),
				'meta'  => array(
					'title' => __('Accéder à Mon compte')
				));
			$wp_admin_bar->add_node( $args );
		}
		else {
			$args = array(
				'id'     => 'login',           // id of the existing child node (New > Post)
				'title'  => '<span class="ab-icon dashicons-before dashicons-admin-links"></span><span class="ab-label">Se connecter</span>',   // alter the title of existing node 
				'parent' => 'top-secondary',    // set parent
				'href'		=> home_url('//wp-login.php'),// esc_url(home_url( 'index.php/mon-compte/')),// ,
			);
			$wp_admin_bar->add_node( $args );
		}


		/*// exemple pour ajouter un "lien" sur le toolbar
		$wp_admin_bar->add_node( array(2
			'id'		=> 'editor-menu',
			'title'		=> '<span class="ab-icon"></span><span class="ab-label">' . __( 'Pending posts' ) . '</span>',
			'href'		=> admin_url( 'edit.php?post_status=pending' ),
		) );
		*/
	}
}

/*
function wpb_custom_logo() {
	$urimg = get_stylesheet_directory().'/assets/images/logo.png';
	if ( is_file( $urimg) ){
		echo '
		<style type="text/css">
			#wpadminbar #wp-admin-bar-wp-logo > .ab-item .ab-icon:before {
				background-image: url("' . $urimg. '") !important;
				background-position: 0 0;
				color:rgba(0, 0, 0, 0);
			}
			#wpadminbar #wp-admin-bar-wp-logo.hover > .ab-item .ab-icon {
			background-position: 0 0;
			}
		</style>
		';
	}
}
//hook into the administrative header output
add_action('wp_before_admin_bar_render', 'wpb_custom_logo');


add_action( 'admin_bar_menu', 'custom_wp_toolbar_link', 999 );
function custom_wp_toolbar_link( $wp_admin_bar ) {
    if( current_user_can( 'level_5' ) ){ // Set the permission level or capability here for which user tier can see the link.
 
        $args = array(
            'id' => 'james', // Set the ID of your custom link
            'title' => 'James\' Link', // Set the title of your link
            'href' => 'http://www.starwars.com/', // Define the destination of your link
            'meta' => array(
                'target' => '_self', // Change to _blank for launching in a new window
                'class' => 'james-link', // Add a class to your link
                'title' => 'James\' link to Star Wars' // Add a title to your link
            )
        );
        $wp_admin_bar->add_node($args);
 
    }
}
*/

// supprime du menu contextuel d'aide dans le dashbord qui est à coté des options
add_action( 'admin_head', 'remove_contextual_help' );
function remove_contextual_help() {
	global $current_user;
    // Only the Admin peut voir l'aide
	//if ($current_user->roles[0] != 'administrator') {
	if (!in_array('administrator', $current_user->roles)) {
		$screen = get_current_screen();
		$screen->remove_help_tabs();
	}
	/*
    echo '<style>
			@media screen and (max-width: 782px){
				html {
				margin-top: 0px !important;
				}
			}
		</style>';*/
}



/*
 * ===========================================================================
 * MODIFICATION de la page profil.php 
 * ===========================================================================
 *
 * Show custom user profile fields
 * 
 * @param  object $profileuser A WP_User object
 * @return void
 *
function custom_user_profile_fields( $profileuser ) {
?>
	<table class="form-table">
		<tr>
			<th>
				<label for="user_location"><?php esc_html_e( 'Location' ); ?></label>
			</th>
			<td>
				<input type="text" name="user_location" id="user_location" value="<?php echo esc_attr( get_the_author_meta( 'user_location', $profileuser->ID ) ); ?>" class="regular-text" />
				<br><span class="description"><?php esc_html_e( 'Your location.', 'text-domain' ); ?></span>
			</td>
		</tr>
	</table>
<?php
}
add_action( 'show_user_profile', 'custom_user_profile_fields', 10, 1 );
add_action( 'edit_user_profile', 'custom_user_profile_fields', 10, 1 );


add_filter( 'user_contactmethods', 'modify_user_contact_methods' );
function modify_user_contact_methods( $methods ) {
    // Remove user contact methods
    unset( $methods['admin_bar_front']    );
    unset( $methods['jabber'] );
 
    return $methods;
}



add_action( 'admin_head', 'remove_default_profile_fields' );
function remove_default_profile_fields() {

    global $pagenow;

    if( 'profile.php' != $pagenow) return;

    remove_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );

    // <tr> selectors, each containing a field
    $tr = array(
        "tr.user-rich-editing-wrap",
        "tr.user-comment-shortcuts-wrap",
        "tr.user-first-name-wrap",
        "tr.user-last-name-wrap",
        "tr.user-admin-bar-front-wrap",
        "tr.user-profile-picture",
        "tr.user-user-login-wrap",
        "tr.user-display-name-wrap",
        "h2" // Personally I decided to remove all H2 tags too.
    );

    $selectors = implode(", ", $tr);

    // Hide the fields with css, so even if javascript is disabled they wont show up. 
    echo "<style>{$selectors}{display:none;}</style>"; ?>

    <script type="text/javascript">
        jQuery( document ).ready(function( $ ){
           // Remove selected <tr>'s
           $( '<?= $selectors; ?>' ).remove();
           // Remove any empty table that may have been left over
           $(".form-table:not(:has(tr))").remove();
        });
    </script>

  <?php
}

*/


/**
 * ===========================================================================
 * Ajout de menu pour "manager"
 * ===========================================================================
 */


add_action('admin_menu', 'dashboard_manager_add_page');
function dashboard_manager_add_page() {
	global $current_user;
	//if( $current_user->roles[0] != 'administrator'){
	if (!in_array('administrator', $current_user->roles)) {
		remove_menu_page( 'index.php' ); // Dashboard + submenus
	}
	/* exemple qui marche
	add_menu_page('Mon Plugin', 'Mon Plugin', 'read', __FILE__, 'mon_plugin_management_menu');
	add_submenu_page(__FILE__,'Ajouter', 'Ajouter', 'read', __FILE__, 'mon_plugin_management_menu');
	add_submenu_page(__FILE__,'Supprimer', 'Supprimer', 'read', 'Supprimer', 'mon_plugin_remove_menu');
	*/

	// cutom page profile
	//add_menu_page('Mon compte','Mon compte', 'read', 'mon-compte', 'monCompte', 'dashicons-id');
	// [V2] Parent '' au lieu de null : avec null, WordPress ne retrouve pas le titre de la page
	// et PHP 8.1+ affiche "strip_tags(): Passing null to parameter #1" (wp-admin/admin-header.php).
	$pe_hook_mon_compte = add_submenu_page('', // Parent slug ('' = page cachée, absente du menu)
					'Mon compte', // Titre de la page
					'Mon compte', // Titre du menu (non utilisé ici)
					'read', // Capacité requise pour accéder à la page
					'mon-compte', // Slug de la page
					'monCompte' // Fonction de callback pour afficher le contenu
					);
	// [V2] Sécurité supplémentaire : on fixe nous-mêmes le titre de l'onglet avant l'affichage de l'en-tête.
	if ($pe_hook_mon_compte) {
		add_action('load-' . $pe_hook_mon_compte, static function () {
			$GLOBALS['title'] = __('Mon compte', 'planifevent');
		});
	}
	if (in_array('benevole', $current_user->roles)) {
		add_menu_page('Créer un évènement','<span style="color:#f5fd00;"> Créer un évènement</span>', 'read', 'create-event', 'createEvent', 'dashicons-calendar-alt');
		add_menu_page('Déopser une annonce','<span style="color:#f5fd00;"> Mes Annonce</span>', 'read', 'create-annonce', 'createAnnonce', 'dashicons-megaphone');
	}
	if (in_array('moderateur', $current_user->roles)) {
		add_menu_page('Evénements','<span style="color:#e57300;"> Evénements</span>', 'read', 'moderateur-event', 'moderateurEvent', 'dashicons-welcome-view-site');
		add_menu_page('Annonces','<span style="color:#e57300;"> Annonces</span>', 'read', 'moderateur-annonce', 'moderateurAnnonce', 'dashicons-testimonial');
	}
	foreach (getListEventCurentUser() as $row) {

		if ($row->moderateur_blocked){
			add_menu_page($row->name,  $row->name, 'read', 'event_'.$row->ide, 'monPlanningBlocked', 'dashicons-tagcloud');
			if (  isAdminEvent( $current_user->ID, $row->ide) || isCreatorEvent($current_user->ID, $row->ide) ) {
				add_submenu_page('event_'.$row->ide, 'Configuration', 'Configuration', 'read', 'config_'.$row->ide, 'admin_config', 'dashicons-admin-settings' 	);
			}
			continue;
		}

		add_menu_page($row->name,  $row->name, 'read', 'event_'.$row->ide, 'monPlanning', 'dashicons-tagcloud');
		add_submenu_page('event_'.$row->ide, 'Mon planning', 'Mon planning/Certif', 'read', 'event_'.$row->ide, 'monPlanning', 'dashicons-tagcloud' 	);
		
		if (  isAdminEvent( $current_user->ID, $row->ide) || isCreatorEvent($current_user->ID, $row->ide) ) {
			add_submenu_page('event_'.$row->ide, 'Configuration', 'Configuration', 'read', 'config_'.$row->ide, 'admin_config', 'dashicons-admin-settings' 	);
		}
		
		if ( isResponsableSecteur($current_user->ID, $row->ide)
		|| isAdminEvent( $current_user->ID, $row->ide) 
		|| isCreatorEvent($current_user->ID, $row->ide)  ){
			add_submenu_page('event_'.$row->ide, 'Secteur',  ucfirst(getSecteurName($row->ide)),  'read', 'secteur_'.$row->ide,  'admin_ficheSecteur',  'dashicons-chart-pie');
			add_submenu_page('event_'.$row->ide, 'Benevole', 'Bénévoles', 'read', 'benevole_'.$row->ide, 'admin_ficheBenevole', 'dashicons-groups');
		}
		// s'il ya au moins une autorisation sur une edition/periode
		elseif( getThereAreAllowAccesPageSecteur($row->ide, $current_user->ID) > 0){
			add_submenu_page('event_'.$row->ide, 'Secteur',  ucfirst(getSecteurName($row->ide)),  'read', 'secteur_'.$row->ide,  'admin_ficheSecteur',  'dashicons-chart-pie');
		}

		if (  isAdminEvent( $current_user->ID, $row->ide) || isCreatorEvent($current_user->ID, $row->ide) ) {
			add_submenu_page('event_'.$row->ide, 'Dashbord', 'Tableau de bord',  'read', 'dashbord_'.$row->ide, 'admin_dashbord_event', 'dashicons-admin-settings' 	);
		}
		add_submenu_page('event_'.$row->ide, 'Calendrier', 'Coups de feu', 'read',  'calendrier_'.$row->ide, 'admin_ficheCalendar', 'event_'.$row->ide);
	}
	// obsolete
	//add_menu_page('Se déconnecter','<a class="wp-has-submenu wp-not-current-submenu menu-top toplevel_page_event_1" href="'.wp_logout_url().'"><span style="color:red;">Se déconnecter</span><a>', 'read', 'logout', '', 'dashicons-editor-unlink');





	//suppression de la page de profile dans le menu à droite
	remove_menu_page('profile.php');
	//if(!current_user_can('update_core')) {
		/* DASHBOARD */
		// remove_menu_page( 'about.php' ); // WordPress menu
		// remove_menu_page( 'index.php', 'profile.php');  // Update 
		/* REMOVE DEFAULT MENUS */
		// remove_menu_page( 'edit-comments.php' ); //Comments
		// remove_menu_page( 'plugins.php' ); //Plugins
		// remove_menu_page( 'tools.php' ); //Tools
		// remove_menu_page( 'users.php' ); //Users
		// remove_menu_page( 'edit.php' ); //Posts
		// remove_menu_page( 'upload.php' ); //Media
		// remove_menu_page( 'edit.php?post_type=page' ); // Pages
		// remove_menu_page( 'themes.php' ); // Appearance
		// remove_menu_page( 'options-general.php' ); //Settings
}

add_filter( 'wp_nav_menu_items', 'wti_loginout_menu_link', 10, 2 );
function wti_loginout_menu_link( $items, $args ) {
   if ($args->theme_location == 'primary') {
      if (is_user_logged_in()) {
         $items .= '<li class="right"><a href="'. wp_logout_url() .'">Log Out</a></li>';
      } else {
         $items .= '<li class="right"><a href="'. wp_login_url(get_permalink()) .'">Log In</a></li>';
      }
   }
   return $items;
} 

/* [V2] managerPlanning() supprimée : écran de glisser-déposer abandonné (aucun menu ne l'affichait). */

function moderateurEvent(){
	// add custom JS
	// [V2] le déclarer une 2e fois ici chargeait le script deux fois sur la page
	wp_register_script( 'script_m', PE_THEME_URI . '/assets/js/legacy/script.js', array('jquery', 'pe-ajax'), PE_THEME_VERSION); // [V2] déjà enregistré par src/Core/Assets.php
	wp_enqueue_script( 'script_m' );
	wp_register_script('wp_admin_moderateur', PE_THEME_URI . '/assets/js/legacy/admin_moderateur.js', array('jquery', 'script_m'), PE_THEME_VERSION);
	wp_enqueue_script( 'wp_admin_moderateur' );
	include_once PE_THEME_DIR . '/views/admin/admin_moderateur.php';
}

function moderateurAnnonce(){
	// add custom JS
	// [V2] le déclarer une 2e fois ici chargeait le script deux fois sur la page
	wp_register_script( 'script_m', PE_THEME_URI . '/assets/js/legacy/script.js', array('jquery', 'pe-ajax'), PE_THEME_VERSION); // [V2] déjà enregistré par src/Core/Assets.php
	wp_enqueue_script( 'script_m' );
	include_once PE_THEME_DIR . '/views/admin/admin_moderateur_annonce.php';
}


function createEvent(){
	// add custom JS
	// [V2] le déclarer une 2e fois ici chargeait le script deux fois sur la page
	wp_register_script( 'script_m', PE_THEME_URI . '/assets/js/legacy/script.js', array('jquery', 'pe-ajax'), PE_THEME_VERSION); // [V2] déjà enregistré par src/Core/Assets.php
	wp_enqueue_script( 'script_m' );
	wp_register_script('wp_admin_create_event', PE_THEME_URI . '/assets/js/legacy/admin_create_event.js', array('jquery', 'script_m'), (string) filemtime(PE_THEME_DIR . '/assets/js/legacy/admin_create_event.js')); // [V2] date du fichier : sinon le navigateur garde l'ancien js
	wp_enqueue_script( 'wp_admin_create_event' );
	include_once PE_THEME_DIR . '/create_event.php';
}

/**
 * Fonction pour afficher le contenu de la page "Créer un événement/annonce"
 */
function createAnnonce() {
    // Vérifier les permissions de l'utilisateur
	// Vérifie si l'utilisateur a le rôle 'benevole'
    global $current_user;
	if (empty($current_user->roles) || !in_array('benevole', $current_user->roles)) {
        wp_die(__('Vous n\'avez pas les permissions nécessaires pour accéder à cette page.'));
    }

    // Inclure le template de dépôt d'annonces
    $template_path = locate_template('deposer-annonce.php');

    if ($template_path) {
        // Inclure le template
        include($template_path);
    } else {
        echo '<div class="error notice"><p>Le template de dépôt d\'annonces est introuvable.</p></div>';
    }
}




function admin_config() 	{
	if(!empty($_GET['page'])  && count(explode("_", $_GET['page'])) == 2){
		$idEvent = intval(explode("_", $_GET['page'])[1]);
		if (!empty($idEvent)){
			$_GET['idEvent'] = $idEvent;
			$_REQUEST['idEvent'] = $idEvent;
			// add custom JS
			wp_register_script('wp_admin_parametre', PE_THEME_URI . '/assets/js/legacy/admin_config_event.js', array('jquery', 'script_m'), filemtime(PE_THEME_DIR . '/assets/js/legacy/admin_config_event.js')); // [V2] version = date du fichier, pour vider le cache du navigateur
			wp_enqueue_script( 'wp_admin_parametre' );
			wp_register_script('wp_accordion_structure', PE_THEME_URI . '/assets/js/legacy/accordion_structure.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_accordion_structure' );
			wp_register_script( 'wp_admin_selecteur_data', PE_THEME_URI . '/assets/js/legacy/selecteur-data.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_selecteur_data' );
			wp_register_script( 'wp_admin_selecteur_data_filtre_benevole', PE_THEME_URI . '/assets/js/legacy/selecteur-data-filtre-benevole.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_selecteur_data_filtre_benevole' );
			include_once PE_THEME_DIR . '/views/admin/admin_config_event.php';
		}
	}
}
function monCompte() 	{
	// add custom JS
	wp_register_script('wp_admin_profile_benevole', PE_THEME_URI . '/assets/js/legacy/admin_profile_benevole.js', array('jquery', 'script_m'), (string) filemtime(PE_THEME_DIR . '/assets/js/legacy/admin_profile_benevole.js')); // [V2] date du fichier : sinon le navigateur garde l'ancien js
	wp_enqueue_script( 'wp_admin_profile_benevole' );
	include PE_THEME_DIR . '/admin_profile_benevole.php'; 	

}
function monPlanning() 	{
	if(!empty($_GET['page'])  && count(explode("_", $_GET['page'])) == 2){
		$idEvent = intval(explode("_", $_GET['page'])[1]);
		if (!empty($idEvent)){
			$_GET['idEvent'] = $idEvent;
			$_REQUEST['idEvent'] = $idEvent;
			// add custom JS
			//wp_register_script('wp_admin_ficheBenevole', PE_THEME_URI . '/assets/js/legacy/admin_ficheBenevole.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			//wp_enqueue_script( 'wp_admin_ficheBenevole' );
			wp_register_script('wp_admin_agenda_benevoles', PE_THEME_URI . '/assets/js/legacy/admin_agenda_benevoles.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_agenda_benevoles' );
			wp_register_script( 'wp_admin_selecteur_data', PE_THEME_URI . '/assets/js/legacy/selecteur-data.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_selecteur_data' );
			include PE_THEME_DIR . '/views/admin/admin_agenda_benevole.php';
		}
	}
}

function monPlanningBlocked() 	{
    echo "<div class='alert alert-warning m-5'>Désactivé par les modérateurs</div>";
}



function admin_dashbord_event(){
	if(!empty($_GET['page'])  && count(explode("_", $_GET['page'])) == 2){
		$idEvent = intval(explode("_", $_GET['page'])[1]);
		if (!empty($idEvent)){
			$_GET['idEvent'] = $idEvent;
			$_REQUEST['idEvent'] = $idEvent;
	
			include PE_THEME_DIR . '/views/admin/admin_dashbord_event.php';
		}
	}
}

function admin_ficheBenevole() 	{	
	if(!empty($_GET['page'])  && count(explode("_", $_GET['page'])) == 2){
		$idEvent = intval(explode("_", $_GET['page'])[1]);
		if (!empty($idEvent)){
			$_GET['idEvent'] = $idEvent;
			$_REQUEST['idEvent'] = $idEvent;
			// add custom JS
			wp_register_script('wp_admin_agenda_benevoles', PE_THEME_URI . '/assets/js/legacy/admin_agenda_benevoles.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_agenda_benevoles' );
			wp_register_script('wp_admin_profile_benevoles', PE_THEME_URI . '/assets/js/legacy/admin_profile_benevole.js', array('jquery', 'script_m'), (string) filemtime(PE_THEME_DIR . '/assets/js/legacy/admin_profile_benevole.js')); // [V2] date du fichier : sinon le navigateur garde l'ancien js
			wp_enqueue_script( 'wp_admin_profile_benevoles' );
			wp_register_script('wp_admin_ficheBenevole', PE_THEME_URI . '/assets/js/legacy/admin_ficheBenevole.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_ficheBenevole' );
			//wp_register_script('wp_admin_selecteur_benevole', PE_THEME_URI . '/assets/js/legacy/selecteur-benevole.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			//wp_enqueue_script( 'wp_admin_selecteur_benevole' );
			wp_register_script( 'wp_admin_selecteur_data', PE_THEME_URI . '/assets/js/legacy/selecteur-data.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_selecteur_data' );
			wp_register_script( 'wp_admin_selecteur_data_filtre_benevole', PE_THEME_URI . '/assets/js/legacy/selecteur-data-filtre-benevole.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_selecteur_data_filtre_benevole' );
			include PE_THEME_DIR . '/views/admin/admin_ficheBenevole.php';
		}
	}
}
function admin_ficheSecteur() 	{	
	if(!empty($_GET['page'])  && count(explode("_", $_GET['page'])) == 2){
		$idEvent = intval(explode("_", $_GET['page'])[1]);
		if (!empty($idEvent)){
			$_GET['idEvent'] = $idEvent;
			$_REQUEST['idEvent'] = $idEvent;
			// add custom JS
			wp_register_script( 'wp_admin_ficheSecteur', PE_THEME_URI . '/assets/js/legacy/admin_ficheSecteur.js', array('jquery', 'script_m'), (string) filemtime(PE_THEME_DIR . '/assets/js/legacy/admin_ficheSecteur.js')); // [V2] date du fichier : sinon le navigateur garde l'ancien js
			wp_enqueue_script( 'wp_admin_ficheSecteur' );
			//wp_register_script( 'wp_admin_selecteur_benevole', PE_THEME_URI . '/assets/js/legacy/selecteur-benevole.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			//wp_enqueue_script( 'wp_admin_selecteur_benevole' );
			wp_register_script( 'wp_admin_selecteur_data', PE_THEME_URI . '/assets/js/legacy/selecteur-data.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_selecteur_data' );
			wp_register_script( 'wp_admin_selecteur_data_filtre_benevole', PE_THEME_URI . '/assets/js/legacy/selecteur-data-filtre-benevole.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_selecteur_data_filtre_benevole' );
			include PE_THEME_DIR . '/views/admin/admin_ficheSecteur.php'; 
		}
	}
}

function admin_ficheCalendar() 	{	
	if(!empty($_GET['page'])  && count(explode("_", $_GET['page'])) == 2){
		$idEvent = intval(explode("_", $_GET['page'])[1]);
		if (!empty($idEvent)){
			$_GET['idEvent'] = $idEvent;
			$_REQUEST['idEvent'] = $idEvent;
			// add custom JS
			wp_register_script( 'wp_admin_js_ficheCalendar', PE_THEME_URI . '/assets/js/legacy/admin_ficheCalendar.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_js_ficheCalendar' );
			/*
			wp_register_script( 'wp_admin_js_fullcalendar', PE_THEME_URI . '/assets/vendor/fullcalendar-5.11.0/lib/main.min.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_js_fullcalendar' );
			wp_register_script( 'wp_admin_js_fullcalendar_lang', PE_THEME_URI . '/assets/vendor/fullcalendar-5.11.0/lib/locales-all.min.js', array('jquery', 'script_m'), PE_THEME_VERSION);
			wp_enqueue_script( 'wp_admin_js_fullcalendar_lang' );
			wp_register_style( 'wp_admin_css_fullcalendar',  PE_THEME_URI . '/assets/vendor/fullcalendar-5.11.0/lib/main.min.css', false, '1.0.0' );
			wp_enqueue_style( 'wp_admin_css_fullcalendar' );
			*/
			//echo "<h1>Menu en cours de construction</h1>";
			include PE_THEME_DIR . '/views/admin/admin_ficheCalendar.php'; 
		}
	}
}


/* 
//exemple pour faire une page
function wporg_options_page_html() {
    ?>
    <div class="wrap">
      <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
      <form action="options.php" method="post">
        <?php
        // output security fields for the registered setting "wporg_options"
        settings_fields( 'wporg_options' );
        // output setting sections and their fields
        // (sections are registered for "wporg", each field is registered to a specific section)
        do_settings_sections( 'wporg' );
        // output save settings button
        submit_button( __( 'Save Settings', 'textdomain' ) );
        ?>
      </form>
    </div>
    <?php
}*/

/**
 * ===========================================================================
 * Ajout de widget dans le dashboard "manager"
 * ===========================================================================
 */

/**
 * Supprimer les widget dans le tableau de bord
 * reset des widgets du tableau de bord pour tous sauf admin
 * ===========================================================================
 */
add_action('wp_dashboard_setup', 'remove_dashboard_widgets' );
function remove_dashboard_widgets() {
    global $wp_meta_boxes;
	global $current_user;
    // Only the Admin can see all widget
	if (!in_array('administrator', $current_user->roles)) {
		/*
		unset($wp_meta_boxes['dashboard']['side']['core']['dashboard_quick_press']);
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_incoming_links']);
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_right_now']);
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_plugins']);
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_recent_drafts']);
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_recent_comments']);
		unset($wp_meta_boxes['dashboard']['side']['core']['dashboard_primary']);
		unset($wp_meta_boxes['dashboard']['side']['core']['dashboard_secondary']);
		
		// Main column (left):
		unset($wp_meta_boxes['dashboard']['normal']['high']['dashboard_browser_nag']);
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_activity']);
		*/
		// Remove Welcome panel.
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		// Remove all Dashboard widgets.
		unset( $wp_meta_boxes['dashboard'] );
	}
}



add_action( 'wp_dashboard_setup', 'add_dashboard_widgets_manager' );
function add_dashboard_widgets_manager() {
	global $current_user;
	if (!in_array('administrator', $current_user->roles)) {
		/*
		$nbBenevole = get_nb_benevole();
		wp_add_dashboard_widget( 'dashboard_widget_stat_nb'
								, '<h6><span id="login" class="badge text-bg-info">'.$nbBenevole.'</span><b> benevoles, réparities sur les jours:</b></h6>'
								, 'dashboard_widget_function_nb_benevole' );
		// Globalize the metaboxes array, this holds all the widgets for wp-admin
		global $wp_meta_boxes;
		$my_widget = $wp_meta_boxes['dashboard']['normal']['core']['dashboard_widget_stat_nb'];
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_widget_stat_nb']);
		$wp_meta_boxes['dashboard']['side']['core']['dashboard_widget_stat_nb'] = $my_widget;
 
		wp_add_dashboard_widget( 'dashboard_widget_stat_nb_secteur'
							, '<h6><span id="login" class="badge text-bg-info">'.$nbBenevole.'</span><b> benevoles, réparities sur les secteurs :</b></h6>'
							, 'dashboard_widget_function_nb_benevole_secteur' );
		// Globalize the metaboxes array, this holds all the widgets for wp-admin
		global $wp_meta_boxes;
		$my_widget = $wp_meta_boxes['dashboard']['normal']['core']['dashboard_widget_stat_nb_secteur'];
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_widget_stat_nb_secteur']);
		$wp_meta_boxes['dashboard']['side']['core']['dashboard_widget_stat_nb_secteur'] = $my_widget;
		
		wp_add_dashboard_widget( 'dashboard_custom_query', '<h6><b>Indicateurs personnalisés</b></h6>', 'dashboard_widgets_custom_query' );
		// Globalize the metaboxes array, this holds all the widgets for wp-admin
		global $wp_meta_boxes;
		$my_widget = $wp_meta_boxes['dashboard']['normal']['core']['dashboard_custom_query'];
		unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_custom_query']);
		$wp_meta_boxes['dashboard']['side']['core']['dashboard_custom_query'] = $my_widget;*/
	}
}



/**
 * ===========================================================================
 * GESTION des pages
 * ===========================================================================
 */

/**
 * Cache le titre des pages
 */
function ala_hidetitle_class($classes) {
	if ( is_page() ) :
	$classes[] = 'hidetitle';
	return $classes;
	endif;
	return $classes;
	}
add_filter('post_class', 'ala_hidetitle_class');





/**
 * ===========================================================================
 * fonctions outils
 * ===========================================================================
 */

/**
 * format le riche texte editor pour le mmettre en BASE
 * @param mixed $str_init
 * @return array|string
 */
function formatRicheEditor_HTML_to_BDD($str_init){
	$str = "";
	if (!empty($str_init)){
		$str = esc_sql(stripslashes(htmlentities($str_init))); // addslashes
		$str = str_replace("\\r\\n", "", $str);
		$str = str_replace("\\n", "", $str);
		$str = str_replace("\'", "'", $str);
		//$descriptif = ft_str_suppr_car_spec($descriptif, '');
		/* Ne marche pas : 
		//$descriptif = wp_kses_post(wp_unslash($_POST['descriptif']));
		if ( current_user_can('unfiltered_html') ) {
			$descriptif = wp_unslash( $_REQUEST['descriptif'] );
		} else {
			$descriptif = wp_kses( wp_unslash($_REQUEST['descriptif']), wp_kses_allowed_html('post') );
		}*/
	}
	return $str;
}


function formatRicheEditor_BDD_to_HTML($str_init){
	$str = "";
	if (!empty($str_init)){
			// Remplace les sauts de ligne par <br> pour l'affichage
			$str = str_replace(array("\r\n", "\r", "\n"), '<br>', $str_init);
			// Nettoie les caractères HTML potentiels
			$str = html_entity_decode( wp_kses_post( $str_init ) );

	}
	return $str;
}


function ft_str_noaccent($string){
	$accents   = 'àáâãäçèéêëìíîïñòóôõöùúûüýÿÀÁÂÃÄÇÈÉÊËÌÍÎÏÑÒÓÔÕÖÙÚÛÜÝ';
	$noaccents = 'aaaaaceeeeiiiinooooouuuuyyAAAAACEEEEIIIINOOOOOUUUUY';
	return strtr($string, $accents, $noaccents);
}




 /**
  * 1. Générer un mot de passe aléatoire unique:
  * random_bytes($length / 2): Génère des octets aléatoires sécurisés.
  * bin2hex(): Convertit ces octets en caractères hexadécimaux.
  */

 function generateUniquePassword($length = 12) {
    return bin2hex(random_bytes($length / 2));
}

/*---------------------------------------------------------------*/
/*
    Titre : Copie du contenu d'un dossier en conservant l'arborescence                                                    
                                                                                                                          
    URL   : https://phpsources.net/code_s.php?id=434
    Auteur           : IlbeeNetwork                                                                                       
    Date édition     : 23 Juil 2008                                                                                       
    Date mise à jour : 14 Aout 2019                                                                                      
    Rapport de la maj:                                                                                                    
    - modification de la description                                                                                      
*/
/*---------------------------------------------------------------*/

function CopyDir($origine, $destination) {
	$test = scandir($origine);

	$file = 0;
	$file_tot = 0;

	foreach($test as $val) {
		if($val!="." && $val!="..") {
			if(is_dir($origine."/".$val)) {
				IsDir_or_CreateIt($destination."/".$val);
				CopyDir($origine."/".$val, $destination."/".$val);
			} else {
				$file_tot++;
				if(copy($origine."/".$val, $destination."/".$val)) {
					$file++;
				} else {
					if(!file_exists($origine."/".$val)) {
						echo $origine."/".$val;
					}
				}
			}
		}
	}
	return true;
}

/**
 * Convertit une date ou un timestamp en français
 * echo ft_dateToFrench('2025-08-24', 'D d M Y'); 
 * Affiche : dim. 24 août 2025
 * 
 * echo ft_dateToFrench('2025-08-24', 'l d F Y');
 * Affiche : dimanche 24 août 2025
 * @param mixed $date
 * @param mixed $format
 * @return string
 */
function ft_dateToFrench($date, $format)
{
    // Tableaux de correspondance pour les jours complets
    $english_days_full = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
    $french_days_full = array('lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche');

    // Tableaux de correspondance pour les jours abrégés (3 lettres)
    $english_days_abbr = array('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun');
    $french_days_abbr = array('lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.');

    // Tableaux de correspondance pour les mois complets
    $english_months = array(
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    );
    $french_months = array(
        'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'
    );

    // Tableaux de correspondance pour les mois abrégés
    $english_months_abbr = array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
    $french_months_abbr = array('janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.');

    // On formate d'abord la date selon le format donné
    $formattedDate = date($format, strtotime($date));

    // On remplace dans l'ordre : mois complets → mois abrégés → jours complets → jours abrégés
    $formattedDate = str_replace($english_months, $french_months, $formattedDate);
    $formattedDate = str_replace($english_months_abbr, $french_months_abbr, $formattedDate);
    $formattedDate = str_replace($english_days_full, $french_days_full, $formattedDate);
    $formattedDate = str_replace($english_days_abbr, $french_days_abbr, $formattedDate);

    return $formattedDate;
}

/**
 * supprimer les accents
 * @param mixed $title Apéro théâtre & repas dimanche soir__2025-06-26_12-06-18.pdf
 * @return string Apero theatre  repas dimanche soir__2025-06-26_12-06-18.pdf
 */
function generate_clean_filename($title = '') : string {
	// Forcer l'encodage en UTF-8 (si la source ne l’est pas)
    if (!mb_check_encoding($title, 'UTF-8')) {
        $title = mb_convert_encoding($title, 'UTF-8', 'auto');
    }
    // Décode les entités HTML (ex: &eacute; => é)
    $cleanTitle = html_entity_decode($title, ENT_QUOTES, 'UTF-8');

    // Supprime les caractères non valides pour les noms de fichiers
    $cleanTitle = preg_replace('/[^\p{L}\p{N}_\-\s]/u', '', $cleanTitle);

    // Remplace les espaces multiples par un seul underscore
    $cleanTitle = preg_replace('/[\s]+/', '_', trim($cleanTitle));

    return $cleanTitle;
}


function decode_html_entities($str) {
    return html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}


function remove_accents_pure($string, $strReplace = '-') {
    // Conversion des caractères accentués en leurs équivalents ASCII simples
    $unwanted_array = [
        'À'=>'A', 'Á'=>'A', 'Â'=>'A', 'Ã'=>'A', 'Ä'=>'A', 'Å'=>'A',
        'Æ'=>'AE','Ç'=>'C', 'È'=>'E', 'É'=>'E', 'Ê'=>'E', 'Ë'=>'E',
        'Ì'=>'I', 'Í'=>'I', 'Î'=>'I', 'Ï'=>'I', 'Ð'=>'D', 'Ñ'=>'N',
        'Ò'=>'O', 'Ó'=>'O', 'Ô'=>'O', 'Õ'=>'O', 'Ö'=>'O', 'Ø'=>'O',
        'Ù'=>'U', 'Ú'=>'U', 'Û'=>'U', 'Ü'=>'U', 'Ý'=>'Y', 'Þ'=>'Th',
        'ß'=>'ss',
        'à'=>'a', 'á'=>'a', 'â'=>'a', 'ã'=>'a', 'ä'=>'a', 'å'=>'a',
        'æ'=>'ae','ç'=>'c', 'è'=>'e', 'é'=>'e', 'ê'=>'e', 'ë'=>'e',
        'ì'=>'i', 'í'=>'i', 'î'=>'i', 'ï'=>'i', 'ð'=>'d', 'ñ'=>'n',
        'ò'=>'o', 'ó'=>'o', 'ô'=>'o', 'õ'=>'o', 'ö'=>'o', 'ø'=>'o',
        'ù'=>'u', 'ú'=>'u', 'û'=>'u', 'ü'=>'u', 'ý'=>'y', 'þ'=>'th',
        'ÿ'=>'y'
    ];
	$cleanTitle = strtr($string, $unwanted_array);
	//$cleanTitle = str_replace(array('&','"','\'','(','ç',')','=','+','$','!',':',';',',','<','>','~','#','{','[','|','`','\\','^','@',']','}','¤','£','%','§','/','?',' '), $strReplace, $cleanTitle);	

    return $cleanTitle;
}


/**
 * remplace les accents et remplace les caracteres spéciaux par le '-'
 * @param str à épurer en PHP
 * @return le login épurée
 */
function ft_str_suppr_acc_car_spec($str, $strReplace = '-'){
	$login = $str;
	$tab_accent_brut = "ÀÁÂÃÄÅàáâãäåÒÓÔÕÖØòóôõöøÈÉÊËèéêëÇçÌÍÎÏìíîïÙÚÛÜùúûüÿÑñ";
	$tab_sansAccent_brut = "aaaaaaaaaaaaooooooooooooeeeeeeeecciiiiiiiiuuuuuuuuynn";
	$login = strtr($login, $tab_accent_brut, $tab_sansAccent_brut);
	$accents   = 'àáâãäçèéêëìíîïñòóôõöùúûüýÿÀÁÂÃÄÇÈÉÊËÌÍÎÏÑÒÓÔÕÖÙÚÛÜÝ';
	$noaccents = 'aaaaaceeeeiiiinooooouuuuyyAAAAACEEEEIIIINOOOOOUUUUY';
	$login = strtr($login, $accents, $noaccents);
	//$login = strip_tags($login,"");
	$login = str_replace(array('&','"','\'','(','ç',')','=','+','$','!',':',';',',','<','>','~','#','{','[','|','`','\\','^','@',']','}','¤','£','%','§','/','?',' '), $strReplace, $login);	
	return $login;
}

function ft_str_suppr_acc_car_spec_email($str, $strReplace = '-'){
	$login = $str;
	$tab_accent_brut = "ÀÁÂÃÄÅàáâãäåÒÓÔÕÖØòóôõöøÈÉÊËèéêëÇçÌÍÎÏìíîïÙÚÛÜùúûüÿÑñ";
	$tab_sansAccent_brut = "aaaaaaaaaaaaooooooooooooeeeeeeeecciiiiiiiiuuuuuuuuynn";
	$login = strtr($login, $tab_accent_brut, $tab_sansAccent_brut);
	$accents   = 'àáâãäçèéêëìíîïñòóôõöùúûüýÿÀÁÂÃÄÇÈÉÊËÌÍÎÏÑÒÓÔÕÖÙÚÛÜÝ';
	$noaccents = 'aaaaaceeeeiiiinooooouuuuyyAAAAACEEEEIIIINOOOOOUUUUY';
	$login = strtr($login, $accents, $noaccents);
	//$login = strip_tags($login,"");
	$login = str_replace(array('&','"','\'','(','ç',')','=','+','$','!',':',';',',','<','>','~','#','{','[','|','`','\\','^',']','}','¤','£','%','§','/','?',' '), $strReplace, $login);	
	return $login;
}


function ft_str_suppr_car_spec($str, $strReplace = '-'){
	$login = $str;
	//$login = strip_tags($login,"");
	$login = str_replace(array('&','"','(',')','=','+','$','!',':',';',',','<','>','~','#','{','[','|','\\','^','@',']','}','¤','£','%','§','/','?'), $strReplace, $login);	
	return $login;
}


function ft_str_suppr_car_spec_multiligne($str){
	$ret = "";
	$tabRow = explode('\n', $str);
	$nbRow = count($tabRow);
	foreach ($tabRow as $key => $row) {
		$ret .= ft_str_suppr_car_spec($row, '');
		if ($key < $nbRow-1){
			$ret .= '\n';
		}
	}
	return $ret;
}

function nl2br_html($str){
	$val = "";
	$val = stripslashes(str_replace(array("\\r\\n", "\\r", "\\n"), "<br/>", (string) $str)); // [V2] null refusé par php 8.1+
	// addslashes esc_sql( stripslashes( htmlentities
	return $val;
}
function nl2br_textare($str){
	$val = "";
	$val = stripslashes(str_replace(array("\\r\\n", "\\r", "\\n"), "&#13;", $str));
	// addslashes esc_sql( stripslashes( htmlentities
	return $val;
}

function ft_valide_numero_telephone($telephone){
	$ret = false;
	if( empty($telephone) || (
		is_numeric($telephone)
		//&& preg_match("#(^\+[0-9]{2}|^\+[0-9]{2}\(0\)|^\(\+[0-9]{2}\)\(0\)|^00[0-9]{2}|^0)([0-9]{9}$|[0-9\-\s]{10}$)#", $telephone)
		&& strlen(preg_replace('~[^0-9]~','',$telephone)) == 10
		)
	){
		$ret = true;
	}
	return $ret;
}


function ft_check_moyen_contact($phoneFixeParam, $phoneMobileParam, $emailParam){
	$ret = true;
	/*if ( isset($_POST['phoneFixe']) ) {
		$ret = ft_valide_numero_telephone(ft_str_suppr_acc_car_spec($_POST['phoneFixe'], ""));
	}
	if ( isset($_POST['phoneMobile']) ) {
		$ret &= ft_valide_numero_telephone(ft_str_suppr_acc_car_spec($_POST['phoneMobile'], ""));
	}
	if ( isset($_POST['email']) && !empty($_POST['email']) ) {
		$email =  esc_sql($_POST['email']);
		$ret &= is_string(filter_var($email, FILTER_VALIDATE_EMAIL)) && !ft_is_temp_mail($email);
	}*/
	if ( isset($phoneFixeParam) ) {
		$ret = ft_valide_numero_telephone(ft_str_suppr_acc_car_spec($phoneFixeParam, ""));
	}
	if ( isset($phoneMobileParam) ) {
		$ret &= ft_valide_numero_telephone(ft_str_suppr_acc_car_spec($phoneMobileParam, ""));
	}
	if ( isset($emailParam) && !empty($emailParam) ) {
		$email =  esc_sql($emailParam);
		$ret &= is_string(filter_var($email, FILTER_VALIDATE_EMAIL)) && !ft_is_temp_mail($email);
	}
	return $ret;
}

function ft_is_temp_mail($mail) {
    $mail_domains_ko = array('0815.ru0clickemail.com', '0wnd.net', '0wnd.org', '10minutemail.com', '20minutemail.com', '2prong.com', '3d-painting.com', '4warding.com', '4warding.net', '4warding.org', '9ox.net', 'a-bc.net', 'amilegit.com', 'anonbox.net', 'anonymbox.com', 'antichef.com', 'antichef.net', 'antispam.de', 'baxomale.ht.cx', 'beefmilk.com', 'binkmail.com', 'bio-muesli.net', 'bobmail.info', 'bodhi.lawlita.com', 'bofthew.com', 'brefmail.com', 'bsnow.net', 'bugmenot.com', 'bumpymail.com', 'casualdx.com', 'chogmail.com', 'cool.fr.nf', 'correo.blogos.net', 'cosmorph.com', 'courriel.fr.nf', 'courrieltemporaire.com', 'curryworld.de', 'cust.in', 'dacoolest.com', 'dandikmail.com', 'deadaddress.com', 'despam.it', 'devnullmail.com', 'dfgh.net', 'digitalsanctuary.com', 'discardmail.com', 'discardmail.de', 'disposableaddress.com', 'disposemail.com', 'dispostable.com', 'dm.w3internet.co.uk', 'example.com', 'dodgeit.com', 'dodgit.com', 'dodgit.org', 'dontreg.com', 'dontsendmespam.de', 'dump-email.info', 'dumpyemail.com', 'e4ward.com', 'email60.com', 'emailias.com', 'emailinfive.com', 'emailmiser.com', 'emailtemporario.com.br', 'emailwarden.com', 'ephemail.net', 'explodemail.com', 'fakeinbox.com', 'fakeinformation.com', 'fastacura.com', 'filzmail.com', 'fizmail.com', 'frapmail.com', 'garliclife.com', 'get1mail.com', 'getonemail.com', 'getonemail.net', 'girlsundertheinfluence.com', 'gishpuppy.com', 'great-host.in', 'gsrv.co.uk', 'guerillamail.biz', 'guerillamail.com', 'guerillamail.net', 'guerillamail.org', 'guerrillamail.com', 'guerrillamailblock.com', 'haltospam.com', 'hotpop.com', 'ieatspam.eu', 'ieatspam.info', 'ihateyoualot.info', 'imails.info', 'inboxclean.com', 'inboxclean.org', 'incognitomail.com', 'incognitomail.net', 'ipoo.org', 'irish2me.com', 'jetable.com', 'jetable.fr.nf', 'jetable.net', 'jetable.org', 'junk1e.com', 'kaspop.com', 'kulturbetrieb.info', 'kurzepost.de', 'lifebyfood.com', 'link2mail.net', 'litedrop.com', 'lookugly.com', 'lopl.co.cc', 'lr78.com', 'maboard.com', 'mail.by', 'mail.mezimages.net', 'mail4trash.com', 'mailbidon.com', 'mailcatch.com', 'maileater.com', 'mailexpire.com', 'mailin8r.com', 'mailinator.com', 'mailinator.net', 'mailinator2.com', 'mailincubator.com', 'mailme.lv', 'mailnator.com', 'mailnull.com', 'mailzilla.org', 'mbx.cc', 'mega.zik.dj', 'meltmail.com', 'mierdamail.com', 'mintemail.com', 'moncourrier.fr.nf', 'monemail.fr.nf', 'monmail.fr.nf', 'mt2009.com', 'mx0.wwwnew.eu', 'mycleaninbox.net', 'mytrashmail.com', 'neverbox.com', 'nobulk.com', 'noclickemail.com', 'nogmailspam.info', 'nomail.xl.cx', 'nomail2me.com', 'no-spam.ws', 'nospam.ze.tc', 'nospam4.us', 'nospamfor.us', 'nowmymail.com', 'objectmail.com', 'obobbo.com', 'onewaymail.com', 'ordinaryamerican.net', 'owlpic.com', 'pookmail.com', 'proxymail.eu', 'punkass.com', 'putthisinyourspamdatabase.com', 'quickinbox.com', 'rcpt.at', 'recode.me', 'recursor.net', 'regbypass.comsafe-mail.net', 'safetymail.info', 'sandelf.de', 'saynotospams.com', 'selfdestructingmail.com', 'sendspamhere.com', 'shiftmail.com', '****mail.me', 'skeefmail.com', 'slopsbox.com', 'smellfear.com', 'snakemail.com', 'sneakemail.com', 'sofort-mail.de', 'sogetthis.com', 'soodonims.com', 'spam.la', 'spamavert.com', 'spambob.net', 'spambob.org', 'spambog.com', 'spambog.de', 'spambog.ru', 'spambox.info', 'spambox.us', 'spamcannon.com', 'spamcannon.net', 'spamcero.com', 'spamcorptastic.com', 'spamcowboy.com', 'spamcowboy.net', 'spamcowboy.org', 'spamday.com', 'spamex.com', 'spamfree24.com', 'spamfree24.de', 'spamfree24.eu', 'spamfree24.info', 'spamfree24.net', 'spamfree24.org', 'spamgourmet.com', 'spamgourmet.net', 'spamgourmet.org', 'spamherelots.com', 'spamhereplease.com', 'spamhole.com', 'spamify.com', 'spaminator.de', 'spamkill.info', 'spaml.com', 'spaml.de', 'spammotel.com', 'spamobox.com', 'spamspot.com', 'spamthis.co.uk', 'spamthisplease.com', 'speed.1s.fr', 'suremail.info', 'tempalias.com', 'tempemail.biz', 'tempemail.com', 'tempe-mail.com', 'tempemail.net', 'tempinbox.co.uk', 'tempinbox.com', 'tempomail.fr', 'temporaryemail.net', 'temporaryinbox.com', 'thankyou2010.com', 'thisisnotmyrealemail.com', 'throwawayemailaddress.com', 'tilien.com', 'tmailinator.com', 'tradermail.info', 'trash2009.com', 'trash-amil.com', 'trashmail.at', 'trash-mail.at', 'trashmail.com', 'trash-mail.com', 'trash-mail.de', 'trashmail.me', 'trashmail.net', 'trashymail.com', 'trashymail.net', 'tyldd.com', 'uggsrock.com', 'wegwerfmail.de', 'wegwerfmail.net', 'wegwerfmail.org', 'wh4f.org', 'whyspam.me', 'willselfdestruct.com', 'winemaven.info', 'wronghead.com', 'wuzupmail.net', 'xoxy.net', 'yogamaven.com', 'yopmail.com', 'yopmail.fr', 'yopmail.net', 'yuurok.com', 'zippymail.info', 'jnxjn.com', 'trashmailer.com', 'klzlk.com', 'nospamforus','kurzepost.de', 'objectmail.com', 'proxymail.eu', 'rcpt.at', 'trash-mail.at', 'trashmail.at', 'trashmail.me', 'trashmail.net', 'wegwerfmail.de', 'wegwerfmail.net', 'wegwerfmail.org', 'jetable', 'link2mail', 'meltmail', 'anonymbox', 'courrieltemporaire', 'sofimail', '0-mail.com', 'moburl.com', 'get2mail', 'yopmail', '10minutemail', 'mailinator', 'dispostable', 'spambog', 'mail-temporaire','filzmail','sharklasers.com', 'guerrillamailblock.com', 'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.biz', 'guerrillamail.org', 'guerrillamail.de','mailmetrash.com', 'thankyou2010.com', 'trash2009.com', 'mt2009.com', 'trashymail.com', 'mytrashmail.com','mailcatch.com','trillianpro.com','junk.','joliekemulder','lifebeginsatconception','beerolympics','smaakt.naar.gravel','q00.','dispostable','spamavert','mintemail','tempemail','spamfree24','spammotel','spam','mailnull','e4ward','spamgourmet','mytempemail','incognitomail','spamobox','mailinator.com', 'trashymail.com', 'mailexpire.com', 'temporaryinbox.com', 'MailEater.com', 'spambox.us', 'spamhole.com', 'spamhole.com', 'jetable.org', 'guerrillamail.com', 'uggsrock.com', '10minutemail.com', 'dontreg.com', 'tempomail.fr', 'TempEMail.net', 'spamfree24.org', 'spamfree24.de', 'spamfree24.info', 'spamfree24.com', 'spamfree.eu', 'kasmail.com', 'spammotel.com', 'greensloth.com', 'spamspot.com', 'spam.la', 'mjukglass.nu', 'slushmail.com', 'trash2009.com', 'mytrashmail.com', 'mailnull.com', 'jetable.org','10minutemail.com', '20minutemail.com', 'anonymbox.com', 'beefmilk.com', 'bsnow.net', 'bugmenot.com', 'deadaddress.com', 'despam.it', 'disposeamail.com', 'dodgeit.com', 'dodgit.com', 'dontreg.com', 'e4ward.com', 'emailias.com', 'emailwarden.com', 'enterto.com', 'gishpuppy.com', 'goemailgo.com', 'greensloth.com', 'guerrillamail.com', 'guerrillamailblock.com', 'hidzz.com', 'incognitomail.net ', 'jetable.org', 'kasmail.com', 'lifebyfood.com', 'lookugly.com', 'mailcatch.com', 'maileater.com', 'mailexpire.com', 'mailin8r.com', 'mailinator.com', 'mailinator.net', 'mailinator2.com', 'mailmoat.com', 'mailnull.com', 'meltmail.com', 'mintemail.com', 'mt2009.com', 'myspamless.com', 'mytempemail.com', 'mytrashmail.com', 'netmails.net', 'odaymail.com', 'pookmail.com', 'shieldedmail.com', 'smellfear.com', 'sneakemail.com', 'sogetthis.com', 'soodonims.com', 'spam.la', 'spamavert.com', 'spambox.us', 'spamcero.com', 'spamex.com', 'spamfree24.com', 'spamfree24.de', 'spamfree24.eu', 'spamfree24.info', 'spamfree24.net', 'spamfree24.org', 'spamgourmet.com', 'spamherelots.com', 'spamhole.com', 'spaml.com', 'spammotel.com', 'spamobox.com', 'spamspot.com', 'tempemail.net', 'tempinbox.com', 'tempomail.fr', 'temporaryinbox.com', 'tempymail.com', 'thisisnotmyrealemail.com', 'trash2009.com', 'trashmail.net', 'trashymail.com', 'tyldd.com', 'yopmail.com', 'zoemail.com','deadaddress','soodo','tempmail','uroid','spamevader','gishpuppy','privymail.de','trashmailer.com','fansworldwide.de','onewaymail.com', 'mobi.web.id', 'ag.us.to', 'gelitik.in', 'fixmail.tk', 'shitmail.org');
    foreach($mail_domains_ko as $ko_mail) {
            list(,$mail_domain) = explode('@',$mail);
            if(strcasecmp($mail_domain, $ko_mail) == 0){
                    return true;
            }
    }
    return false;
}
/**
 * verifie si une chaine str est un temps
// Exemples d'utilisation
$time1 = "14:30";
$time2 = "25:00";
$time3 = "12:65";
$time4 = "08:45";
echo str_is_time($time1) ? "$time1 est une heure valide.\n" : "$time1 n'est pas une heure valide.\n";
echo str_is_time($time2) ? "$time2 est une heure valide.\n" : "$time2 n'est pas une heure valide.\n";
echo str_is_time($time3) ? "$time3 est une heure valide.\n" : "$time3 n'est pas une heure valide.\n";
echo str_is_time($time4) ? "$time4 est une heure valide.\n" : "$time4 n'est pas une heure valide.\n";
 * @param mixed $time_string
 * @return return la chaine si ok sinon ""
 */
function str_is_time($time_string) : string {
    // Vérifie si la chaîne correspond au format HH:MM
    if (preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])$/', $time_string)) {
        list($hours, $minutes) = explode(':', $time_string);

        // Vérifie si les heures et les minutes sont dans les plages valides
        if ($hours >= 0 && $hours < 24 && $minutes >= 0 && $minutes < 60) {
            return $time_string;
        }
    }
    return "";
}

/**
 * Si le format de l'heure est valide.
 * Si l'heure est bien un format que PHP peut comprendre.
 * @param mixed $time
 * @return string "14:35:45" ==> Affiche 14:35, si mauvais format , return ""
 */
function formatHeureSansSecondes($time) {
    // Vérifie si l'heure est vide
    if (empty($time)) {
        return "";
    }
    
    // Tente de convertir l'heure en timestamp
    $timestamp = strtotime($time);
    
    // Vérifie si la conversion a échoué
    if ($timestamp === false) {
        return "";
    }
    
    // Retourne l'heure sans les secondes
    return date("H:i", $timestamp);
}



/**
 * Envoie un email au responsable lors qu'il y a un ajout de benevole avec en PJ sa fiche PDF
 */
function sendEmailNotifNewInscrit2($idbenevoleResp, $idEvent, $idPeriode, $idNewbenevole, $nameSecteur = null) {
	global $wpdb;
	global $current_user;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	unset($headers);
	$headers = []; 
	$subject =  "Nouvelle inscription ";
	$__event = null;
	$user_info_bene = null;
	$user_info_bene = null;
	$firstnameResp = "";
	$lastnameResp = "";
	$attachments =  null;
	$verifEmail = true;
	$sent = false;
	$return ='';

	if ( !empty($idbenevoleResp) && !empty($idEvent) && !empty($idPeriode) && !empty($idNewbenevole)
	&& isInscritOfPeriodeEvent($idNewbenevole, $idEvent, $idPeriode) ) {
		$user_info_resp = get_userdata( $idbenevoleResp );
		$firstnameResp = ucwords((string) $user_info_resp->first_name);
		$lastnameResp = strtoupper((string) $user_info_resp->last_name);
		$email = getEmailBenevoleImportOrNot($idbenevoleResp);

		// cas du bene sans email
		if (!empty($email)){
			//  controle de l'emails
			$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($email), ""));
			$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
			if ($verifEmail){
				// le benevole est bien inscrit
				if ( isAdminEvent( $idbenevoleResp, $idEvent) 
				|| isCreatorEvent($idbenevoleResp, $idEvent) 
				|| isResponsableSecteur($idbenevoleResp, $idEvent, $idPeriode) ){

					$__event = getEvent($idEvent);
					$__event_periode = getDataEventPeriode($idEvent, $idPeriode);

					$user_info_bene = get_userdata( $idNewbenevole );
					$firstnameBene = ucwords((string) $user_info_bene->first_name);
					$lastnameBene = strtoupper((string) $user_info_bene->last_name);
					$subject =  html_entity_decode((string) $__event->name).": nouvelle inscription de ".ucwords($firstnameBene).' '.strtoupper($lastnameBene);
				
					$messageHTML = '<html >
					<body>
						<table>
						<tr>
							<td style="vertical-align: top;">
							<!--img alt="Logo Planif Event" src="data:image/png;base64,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"/-->
							<img alt="Planif Event"  src="cid:logo" />
							</td>
							<td>
								<H2 style="">'.$subject.'</H2>
								<H3 style="color: #FFB412;">Bonjour '.$firstnameResp.' '.$lastnameResp.',</H3>
								<span style=";font-size:18px !important;">';
								if (empty($nameSecteur)){
									$messageHTML .= 'En tant qu\'administrateur de <b>'.$__event->name.'</b>
									, une nouvelle inscription est arrivée pour l\'édition <b>'.$__event_periode->name_periode.'</b>.<br>';
								}
								else{
									$messageHTML .= 'En tant que responsable <b>'.$nameSecteur.'</b>
									, une nouvelle inscription est arrivée pour <b>'.$__event->name.' - '.$__event_periode->name_periode.'</b>.<br>';
								}
				$messageHTML .= 'Voici en PJ les détails de l\'inscription de <b>'.$firstnameBene.' '.$lastnameBene.'</b>.
								<br>
								<br>
								Pour ne plus recevoir cette notification, veuillez vous connecter à votre compte.
								<b><a href="https://planifevent.fr/wp-login.php/">Se connecter</a></b>
								<br>
								<br>À bientôt,
								<br>
								<span style="color: #FFB412;"><b>Planif Event</b></span>
								<br>
								</i>Planifier les agendas des bénévoles et des intervenants de votre évènement, sans frais.</i>
								<br>
								<b>Site web : <a href="https://planifevent.fr/">planifevent.fr</a></b>
								</span>
							</td>
						</tr>
						</table>
					</body>
					</html>';

					// version IA
					//--------------------------------

					//php mailer variables
					$headers[]= "MIME-Version: 1.0" . "\r\n";
					$headers[]= "Content-type: text/html; charset=UTF-8" . "\r\n";
					$headers[]= "X-Priority: 1 (Higuest)\r\n";
					$headers[]= "X-MSMail-Priority: High\r\n";
					$headers[]= "Importance: High\r\n";

					$headers[] = "From: $from";
					// generation du PDF
					$attachments = null;
					try {
						$filename = pdf_benevole($idNewbenevole, $idEvent, $idPeriode, true);
						$filelogo = get_stylesheet_directory() . '/../../uploads/2022/09/cropped-logo.png'; //phpmailer will load this file  
						$attachments = array($filename);
					} catch (\Throwable $th) {
						$attachments = array();
					}
					//Here put your Validation and send mail
					$sent = wp_mail($email, $subject, $messageHTML, $headers, $attachments);
					unlink($filename); // Deleation of the created file.
					$return = $sent ? 0: 1 ;
					if ( !empty($idbenevoleResp)  ){
						if ( !$sent ){
							update_user_meta($idbenevoleResp, 'email_error', new Datetime());
						}
						else{
							delete_user_meta($idbenevoleResp, 'email_error');
						}
					}
				}
			}
		}
	}
	return $return;
}


/**
 * Envoie un email au responsable lorsqu'un nouveau bénévole s'inscrit,
 * avec la fiche PDF du bénévole en pièce jointe.
 */
function sendEmailNotifNewInscrit($idbenevoleResp, $idEvent, $idPeriode, $idNewbenevole, $nameSecteur = null) {
    global $wpdb;
    global $current_user;

    $from = "contact@planifevent.fr";
    $headers = [];
    $attachments = null;
    $sent = false;

    if (empty($idbenevoleResp) || empty($idEvent) || empty($idPeriode) || empty($idNewbenevole)) {
        return false;
    }

    // Vérification que le bénévole est bien inscrit
    if (!isInscritOfPeriodeEvent($idNewbenevole, $idEvent, $idPeriode)) {
        return false;
    }

    $user_info_resp = get_userdata($idbenevoleResp);
    $firstnameResp = ucwords((string) $user_info_resp->first_name);
    $lastnameResp = strtoupper((string) $user_info_resp->last_name);
    $email = getEmailBenevoleImportOrNot($idbenevoleResp);

    // Contrôle de l'email
    if (empty($email)) return false;
    $email = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($email), ""));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;

    // Vérifie si le responsable peut recevoir la notif
    if (!isAdminEvent($idbenevoleResp, $idEvent)
        && !isCreatorEvent($idbenevoleResp, $idEvent)
        && !isResponsableSecteur($idbenevoleResp, $idEvent, $idPeriode)) {
        return false;
    }

    $__event = getEvent($idEvent);
    $__event_periode = getDataEventPeriode($idEvent, $idPeriode);

    $user_info_bene = get_userdata($idNewbenevole);
    $firstnameBene = ucwords((string) $user_info_bene->first_name);
    $lastnameBene = strtoupper((string) $user_info_bene->last_name);

    $subject = "[PlanifEvent] Nouvelle inscription : " . ucwords($firstnameBene) . " " . strtoupper($lastnameBene);
    $logo_url = get_stylesheet_directory_uri() . '/assets/images/logo.png';
    if (!file_exists(get_stylesheet_directory() . '/assets/images/logo.png')) {
        $logo_url = 'https://planifevent.fr/wp-content/uploads/logo.png';
    }

    // Corps HTML unifié
    $messageHTML = '
    <html>
    <body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 100%; margin: 0 auto; background-color: #f9f9f9; padding: 20px;">
            <tr>
                <td style="text-align: center; padding: 10px 0; border-bottom: 1px solid #eee;">
                    <img src="' . esc_url($logo_url) . '" alt="PlanifEvent Logo" style="max-width: 200px; height: auto;">
                </td>
            </tr>
            <tr>
                <td style="padding: 20px;">
                    <h2 style="color: #FFB412; margin-bottom: 20px;">Nouvelle inscription de bénévole</h2>

                    <p>Bonjour ' . esc_html($firstnameResp) . ' ' . esc_html($lastnameResp) . ',</p>

                    <p>Un nouveau bénévole vient de s\'inscrire pour votre événement <strong>' . esc_html($__event->name) . '</strong>.</p>

                    <table style="width: 100%; border-collapse: collapse; margin: 20px 0; border: 1px solid #ddd;">
                        <tr style="background-color: #f2f2f2;">
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;" colspan="2">Détails de l\'inscription</th>
                        </tr>
                        <tr>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd; width: 30%;"><strong>Événement :</strong></td>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($__event->name) . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Période :</strong></td>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($__event_periode->label) . '</td>
                        </tr>
                        ' . (!empty($nameSecteur) ? '
                        <tr>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Secteur :</strong></td>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($nameSecteur) . '</td>
                        </tr>' : '') . '
                        <tr>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Bénévole inscrit :</strong></td>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . esc_html($firstnameBene) . ' ' . esc_html($lastnameBene) . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Date d\'inscription :</strong></td>
                            <td style="padding: 10px; border-bottom: 1px solid #ddd;">' . date_i18n('d/m/Y H:i', current_time('timestamp')) . '</td>
                        </tr>
                    </table>

                    <p>La fiche du bénévole est jointe à cet email au format PDF.</p>

                    <p style="margin: 20px 0; text-align: center;">
                        <a href="' . esc_url(admin_url('admin.php?page=manage-event&id=' . intval($idEvent))) . '" 
                           style="display: inline-block; padding: 10px 20px; background-color: #FFB412; color: #fff; text-decoration: none; border-radius: 4px;">
                            Voir les inscrits
                        </a>
                    </p>

                    <p>Cordialement,<br>L\'équipe PlanifEvent</p>
                </td>
            </tr>
            <tr>
                <td style="text-align: center; padding: 10px; background-color: #eee; font-size: 12px; color: #666;">
                    © ' . date('Y') . ' PlanifEvent. Tous droits réservés.
                </td>
            </tr>
        </table>
    </body>
    </html>';

    // En-têtes email
    $headers = [
        "MIME-Version: 1.0",
        "Content-type: text/html; charset=UTF-8",
        "From: PlanifEvent <" . $from . ">",
        "Reply-To: " . esc_attr($from)
    ];

    // Récupère la fiche PDF du bénévole
    //$attachments = getFicheBenevolePDF($idNewbenevole, $idEvent, $idPeriode);// generation du PDF
	$attachments = null;
	try {
		$filename = pdf_benevole($idNewbenevole, $idEvent, $idPeriode, true);
		$attachments = array($filename);
	} catch (\Throwable $th) {
		$attachments = array();
	}
	//Here put your Validation and send mail

    // Envoi
    $sent = wp_mail($email, $subject, $messageHTML, $headers, $attachments);

    if (!$sent) {
        error_log("Échec de l'envoi du mail d'inscription à " . $email);
        return false;
    }

    return true;
}






/**
 * Envoie un email au administraeur lors qu'il y a une demande de certif
 */
function sendEmailNotifCertification($idbenevole, $idbenevoleResp, $idEvent, $idPeriode) {
	global $wpdb;
	global $current_user;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	unset($headers);
	$headers = []; 
	$subject =  "Demande de certification";
	$__event = null;
	$user_info_bene = null;
	$user_info_bene = null;
	$firstnameResp = "";
	$lastnameResp = "";
	$attachments =  null;
	$verifEmail = true;
	$sent = false;
	$return ='';

	if ( !empty($idbenevoleResp) && !empty($idEvent) && !empty($idPeriode) && !empty($idbenevole)
	&& isInscritOfPeriodeEvent($idbenevole, $idEvent, $idPeriode) ) {
		$user_info_resp = get_userdata( $idbenevoleResp );
		$firstnameResp = ucwords((string) $user_info_resp->first_name);
		$lastnameResp = strtoupper((string) $user_info_resp->last_name);
		$email = getEmailBenevoleImportOrNot($idbenevoleResp);

		// cas du bene sans email
		if (!empty($email)){
			//  controle de l'emails
			$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($email), ""));
			$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
			if ($verifEmail){
				// le benevole est bien inscrit
				if ( isAdminEvent( $idbenevoleResp, $idEvent) 
				|| isCreatorEvent($idbenevoleResp, $idEvent)  ){

					$__event = getEvent($idEvent);
					$__event_periode = getDataEventPeriode($idEvent, $idPeriode);

					$user_info_bene = get_userdata( $idbenevole );
					$firstnameBene = ucwords((string) $user_info_bene->first_name);
					$lastnameBene = strtoupper((string) $user_info_bene->last_name);
					$subject =  html_entity_decode((string) $__event->name).": Demande de certification de ".ucwords($firstnameBene).' '.strtoupper($lastnameBene);
				
					$messageHTML = '<html >
					<body>
						<table>
						<tr>
							<td style="vertical-align: top;">
							<!--img alt="Logo Planif Event" src="data:image/png;base64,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"/-->
							<img alt="Planif Event"  src="cid:logo" />
							</td>
							<td>
								<H2 style="">'.$subject.'</H2>
								<H3 style="color: #FFB412;">Bonjour '.$firstnameResp.' '.$lastnameResp.',</H3>
								<span style=";font-size:18px !important;">'
								.'En tant qu\'administrateur de <b>'.$__event->name.'</b>
								,<b>'.$firstnameBene.' '.$lastnameBene.'</b>. a envoyé une demande de certification pour l\'édition <b>'.$__event_periode->name_periode.'</b>.<br>';
								
				$messageHTML .= '<br>Ce document prouvent son engagement au sein de votre structure, lui permettant d\'être reconnu sur le marché professionnel par la suite..
								<br>Vous êtes invité à la valider sur sa fiche, via ce lien <b><a href="https://planifevent.fr/wp-admin/admin.php?page=benevole_'.$idEvent.'&id='.$idbenevole.'">planifevent.fr</a></b>.
								<br>
								<br>À bientôt,
								<br>
								<span style="color: #FFB412;"><b>Planif Event</b></span>
								<br>
								</i>Planifier les agendas des bénévoles et des intervenants de votre évènement, sans frais.</i>
								<br>
								<b>Site web : <a href="https://planifevent.fr/">planifevent.fr</a></b>
								</span>
							</td>
						</tr>
						</table>
					</body>
					</html>';

					//php mailer variables
					$headers[]= "MIME-Version: 1.0" . "\r\n";
					$headers[]= "Content-type: text/html; charset=UTF-8" . "\r\n";
					$headers[]= "X-Priority: 1 (Higuest)\r\n";
					$headers[]= "X-MSMail-Priority: High\r\n";
					$headers[]= "Importance: High\r\n";

					$headers[] = "From: $from";
					// generation du PDF
					$attachments = null;
					try {
						$filename = pdf_benevole($idbenevole, $idEvent, $idPeriode, true);
						$filelogo = get_stylesheet_directory() . '/../../uploads/2022/09/cropped-logo.png'; //phpmailer will load this file  
						$attachments = array($filename);
					} catch (\Throwable $th) {
						$attachments = array();
					}
					//Here put your Validation and send mail
					$sent = wp_mail($email, $subject, $messageHTML, $headers, $attachments);
					unlink($filename); // Deleation of the created file.
					$return = $sent ? 0: 1 ;
					if ( !empty($idbenevoleResp)  ){
						if ( !$sent ){
							update_user_meta($idbenevoleResp, 'email_error', new Datetime());
						}
						else{
							delete_user_meta($idbenevoleResp, 'email_error');
						}
					}
				}
			}
		}
	}
	return $return;
}





/**
 * Envoie un email au administraeur lors qu'il y a une demande de certif
 */
function sendEmailNotifCertificationValider($idbenevole, $idEvent, $idPeriode) {
	global $wpdb;
	global $current_user;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	unset($headers);
	$headers = []; 
	$subject =  "Demande de certification";
	$__event = null;
	$user_info_bene = null;
	$user_info_bene = null;
	$firstnameResp = "";
	$lastnameResp = "";
	$attachments =  null;
	$verifEmail = true;
	$sent = false;
	$return ='';

	if (  !empty($idEvent) && !empty($idPeriode) && !empty($idbenevole)
	&& isInscritOfPeriodeEvent($idbenevole, $idEvent, $idPeriode) ) {

		$email = getEmailBenevoleImportOrNot($idbenevole);
		// cas du bene sans email
		if (!empty($email)){
			//  controle de l'emails
			$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($email), ""));
			$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
			if ($verifEmail){

					$__event = getEvent($idEvent);
					$__event_periode = getDataEventPeriode($idEvent, $idPeriode);

					$user_info_bene = get_userdata( $idbenevole );
					$firstnameBene = ucwords((string) $user_info_bene->first_name);
					$lastnameBene = strtoupper((string) $user_info_bene->last_name);
					$subject =  html_entity_decode((string) $__event->name).": Certification Validée ";
				
					$messageHTML = '<html >
					<body>
						<table>
						<tr>
							<td style="vertical-align: top;">
							<!--img alt="Logo Planif Event" src="data:image/png;base64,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"/-->
							<img alt="Planif Event"  src="cid:logo" />
							</td>
							<td>
								<H2 style="">'.$subject.'</H2>
								<H3 style="color: #FFB412;">Bonjour '.$firstnameBene.' '.$lastnameBene.',</H3>
								<span style=";font-size:18px !important;">
								Votre demande de certification pour <b>'.$__event->name.'</b>
								 - <b> édition </b>
								'.$__event_periode->name_periode.'</b> est validée.'
								.'<br>
								<br>À bientôt,
								<br>
								<span style="color: #FFB412;"><b>Planif Event</b></span>
								<br>
								</i>Planifier les agendas des bénévoles et des intervenants de votre évènement, sans frais.</i>
								<br>
								<b>Site web : <a href="https://planifevent.fr/">planifevent.fr</a></b>
								</span>
							</td>
						</tr>
						</table>
					</body>
					</html>';

					//php mailer variables
					$headers[]= "MIME-Version: 1.0" . "\r\n";
					$headers[]= "Content-type: text/html; charset=UTF-8" . "\r\n";
					$headers[]= "X-Priority: 1 (Higuest)\r\n";
					$headers[]= "X-MSMail-Priority: High\r\n";
					$headers[]= "Importance: High\r\n";

					$headers[] = "From: $from";
					// generation du PDF
					$attachments = null;
					try {
						$filename = pdf_attestation_perso($idbenevole, $idEvent, $idPeriode, true);
						$filelogo = get_stylesheet_directory() . '/../../uploads/2022/09/cropped-logo.png'; //phpmailer will load this file  
						$attachments = array($filename);
					} catch (\Throwable $th) {
						$attachments = array();
					}
					//Here put your Validation and send mail
					$sent = wp_mail($email, $subject, $messageHTML, $headers, $attachments);
					unlink($filename); // Deleation of the created file.
					$return = $sent ? 0: 1 ;
					if ( !empty($idbenevoleResp)  ){
						if ( !$sent ){
							update_user_meta($idbenevoleResp, 'email_error', new Datetime());
						}
						else{
							delete_user_meta($idbenevoleResp, 'email_error');
						}
					}
			}
		}
	}
	return $return;
}







/**
 * Question personalisé
 * ---------------------------------------------------------------------------
 */

/**
 * admin_ficheBenevole.php et inscription.php
 * Retourne le tableau des questions
 */
function ft_get_dataCustomQuestionActif($idEvent, $idPeriode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	$queries = "";
	if ($idEvent>0){
		global $wpdb;
		// on prend les questions non supprimées(statut=-1) et visible (statut=0)
		$rqt = "SELECT  id, label, label_sumup, comment, type, list_value, statut, rang, requis
				FROM query
				WHERE statut = 0 
				AND event_id = $idEvent 
				AND event_periode_id = $idPeriode 
				ORDER BY rang";
		//$rqt 			 = $wpdb->prepare($rqt);
		$queries = $wpdb->get_results($rqt);
	}
	return $queries;
}


/**
 * admin_ficheBenevole.php et inscription.php
 * retourn le HTML des inputs des questions
 * @param tabCustomQuery le talveu SQL des données, si null appele de  ft_get_dataCustomQuestionActif()
 */
function ft_get_inputCustomQuestion($idEvent, $idPeriode, $tabCustomQuery = null){
	$row = "";
	$attRequired = "";
	if (!empty($idEvent)){
		if (empty($tabCustomQuery)) $tabCustomQuery = ft_get_dataCustomQuestionActif($idEvent, $idPeriode);
		if (!isPeriodeOfEventClose($idEvent, $idPeriode)){
			if ( !empty($tabCustomQuery) ){
				foreach ($tabCustomQuery as $keyQ => $currQ) {
					$list_value = null;
					if (isset($currQ->list_value)){
						$list_value = explode("\\n", (string) $currQ->list_value);
					}
					$row .= "
						<div class='row'>
							<div class='form-check col-12'>";
	
								if ($currQ->requis == 1 ){
									$row .= "<span class='badge text-bg-warning'>Requis</span>";	
									$attRequired = "required";
								}
								else{
									$attRequired = "";
								}
								$row .= "<label for='q_$currQ->id' class='form-check-label fw-bold'> $currQ->label </label>
										<p>".nl2br_html($currQ->comment)."</p>";
	
					$row .= "</div></div>
						<div class='mb-3 row'>
							<div class='form-check'>";
								switch (intval($currQ->type)) {
									case 1: // Zone libre 1 ligne
										$row .= "<input class='form-control' type='text'
													name='q_$currQ->id'
													id='q_$currQ->id'
													value='".( property_exists($currQ, 'query_value') && $currQ->query_value != null ? $currQ->query_value : '' )."'
													$attRequired>";
										break;
									case 2: // Zone libre multi ligne*
										$row .= "<textarea class='form-control'
													name='q_$currQ->id'
													id='q_$currQ->id'
													value='".( property_exists($currQ, 'query_value') && $currQ->query_value != null ? $currQ->query_value : '' )."'
													rows='4' cols='50'></textarea>";
										break;
									case 3: // select
										$row .= "<select class='form-control'
													name='q_$currQ->id'
													id='q_$currQ->id'
													value='".( property_exists($currQ, 'query_value') && $currQ->query_value != null ? $currQ->query_value : '' )."'
													$attRequired>";
										foreach ($list_value as $keyV => $value) {
											$row .= "<option value='$keyV'>$value</option>";
										}
										$row .= "</select>";
										break;
									case 4: // radio
										foreach ($list_value as $keyV => $value) {
											$row .= $tt ='<div class="form-check-label">
															<input type="radio" id="q_'.$currQ->id.'-'.$keyV.'" name="q_'.$currQ->id.'" '.$attRequired.' value='.$keyV.' ';
											if (property_exists($currQ, 'query_value') && $currQ->query_value != null && $currQ->query_value == $keyV ){
												$row .= 'checked="true"  >';
											}else if ($keyV == 0){
												$row .= 'checked="true"  >';
											}else{
												$row .= ' >';
											}
													$row .= '<label for="q_'.$currQ->id.'-'.$keyV.'">'.$value.'</label>
														</div>
												';
										}
										break;
									case 5: // Case à cocher
										$list_value_checked = null;
										if (property_exists($currQ, 'query_value') && $currQ->query_value != null ){
											$list_value_checked = explode(",", (string) $currQ->query_value);
										}
										foreach ($list_value as $keyV => $value) {
											$row .= '<div class="form-check-label">
														<input type="checkbox" id="q_'.$currQ->id.'-'.$keyV.'" name="q_'.$currQ->id.'[]" value='.$keyV.' ';
											if ($list_value_checked != null && in_array($keyV, $list_value_checked) ){
												$row .= 'checked="true"  >';
											}else{
												$row .= ' >';
											}
												$row .= '<label for="q_'.$currQ->id.'-'.$keyV.'">'.$value.'</label>
													</div>';
										}
										break;
								
									case 6: // date
										$row .= "<input class='form-control' type='date'
													name='q_$currQ->id'
													id='q_$currQ->id'
													value='".( property_exists($currQ, 'query_value') && $currQ->query_value != null ? $currQ->query_value : '' )."'
													   $attRequired>";
										break;
								
									case 7: // number
										$row .= "<input class='form-control' type='number'
													name='q_$currQ->id'
													id='q_$currQ->id'
													value='".( property_exists($currQ, 'query_value') && $currQ->query_value != null ? $currQ->query_value : '' )."'
													$attRequired>";
										break;
	
									default:
										break;
								}
							
							$row .= "
							</div>
					</div>";
				}
			}
		}
		else{
			$row .= "<span class='badge text-bg-warning'>Edition cloturée. Vous ne pouvez plus saisir les informations.</span>";	
		}
	}
	return $row;
}

/**
 * admin_ficheBenevole.php et inscription.php
 * controle dans une requete POSTE le inputs des questions
 * @param tabCustomQuery le talveu SQL des données, si null appele de  ft_get_dataCustomQuestionActif()
 */
function ft_checkInputRequisInPostCustomQuestion($idEvent, $idPeriode, $tabCustomQuery = null){
	$etat = true;
	if (empty($tabCustomQuery)) $tabCustomQuery = ft_get_dataCustomQuestionActif($idEvent, $idPeriode);
	if ( !empty($tabCustomQuery) ){
		foreach ($tabCustomQuery as $keyQ => $currQ) {
			// si requis ok
			if ($currQ->requis == 1){
				if ( isset($_POST["q_$currQ->id"]) ){
					$q = $_POST["q_$currQ->id"];
					if ( !is_array($q) && strlen($q) == 0 ){
						$etat = false;
						break;
					}
				}
				else{
					$etat = false;
					break;
				}
			}
		}
	}
	return $etat;
}



/**
 * admin_ficheBenevole.php et inscription.php
 * controle dans une requete POSTE le inputs des questions
 * @param tabCustomQuery le talveu SQL des données, si null appele de  ft_get_dataCustomQuestionActif()
 */
function ft_checkInputFormatOKInPostCustomQuestion($typeQuery, $valueAnswer){
	$etat = false;
	if ( !empty($typeQuery) ){
		if (empty($valueAnswer)){
			$etat = true;
		}
		else{
			switch (intval($typeQuery)) {
			// Number
			case 6: 
				$etat = date('Y-m-d', strtotime($valueAnswer)) == $valueAnswer;
				break;
			case 7: 
				$etat = is_numeric($valueAnswer);
				break;
			default:
				$etat = true;
				break;
			}
		}
	}
	return $etat;
}


/**
 * admin_ficheBenevole.php et inscription.php
 * renvoie les reponse aux questions personnalisé d'un user donnée
 * @param userId : id de l'user
 */
function ft_get_answerCustomQuestion($userId, $eventId, $idPeriode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($userId !== null && $userId !== '') { $userId = (int) $userId; }
	if ($eventId !== null && $eventId !== '') { $eventId = (int) $eventId; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	$row = "";
	if ( !empty($userId) && !empty($eventId) && !empty($idPeriode) ){
		global $wpdb;
		// on prend les questions non supprimées(statut=-1) et visible (statut=0)
		$rqt = "SELECT  q.id, q.label, IF(q.label_sumup IS NULL or q.label_sumup = '', q.label, q.label_sumup) label_sumup, q.type, q.list_value, a.query_value
				FROM query q LEFT JOIN answer a ON a.query_id = q.id AND a.user_id = $userId 
				WHERE q.statut = 0 
				AND q.event_id = $eventId
				AND q.event_periode_id = $idPeriode
				ORDER BY rang";
		$tabCustomQuery = $wpdb->get_results($rqt);
		if ( $tabCustomQuery != null){
			foreach ($tabCustomQuery as $keyQ => $currQ) {
				$list_value = null;
				if (!empty($currQ->list_value)){
					$list_value = explode("\\n", (string) $currQ->list_value);
				}
				$row .= "$currQ->label_sumup :&nbsp;";
				// cas des questions apres création des comptes benevoles
				if ( $currQ->query_value != null ){
					switch ($currQ->type) {
						case 1: // Zone libre 1 ligne
							$row .= "<b>$currQ->query_value</b>";
							break;
						case 2: // Zone libre multi ligne
							$row .= "<b>$currQ->query_value</b>";
							break;
						case 3: // select
							$list_value = explode("\\n", (string) $currQ->list_value);
							// CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
							if ( count($list_value) > intval($currQ->query_value) ){
								$row .= "<b>".$list_value[intval($currQ->query_value)] ."</b>";
							}
							break;
						case 4: // radio
							$list_value = explode("\\n", (string) $currQ->list_value);
							// CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
							if ( count($list_value) > intval($currQ->query_value) ){
								$row .= "<b>".$list_value[intval($currQ->query_value)] ."</b>";
							}
							break;
						case 5: // Case à cocher
							if (strlen((string) $currQ->query_value) > 0 ){
								$list_value = explode("\\n", (string) $currQ->list_value);
								$list_value_checked = explode(",", (string) $currQ->query_value);
								$nb_cb = count($list_value);
								foreach ($list_value_checked as $key => $value) {
									// CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
									if ( $nb_cb > intval($value) ){
										if ($nb_cb>1) $row .= "<br>";
										$row .= "<b>".$list_value[intval($value)] ."</b>";
									}
								}
							}
							break;
						case 6: // Date
							if (date('Y-m-d', strtotime($currQ->query_value)) == $currQ->query_value){
								$row .= "<b>".ft_dateToFrench($currQ->query_value, "l d F Y")."</b>";
							}
							break;
							
						case 7: // number
							$row .= "<b>".intval($currQ->query_value)."</b>";
							break;
						default:
							break;
					}
				}
				$row .= "<br>";
			}
		}
	}
	return $row;
}


function ft_create_unique_login($firstname, $lastname){
	$login = "";
	$currDate = new datetime('NOW');
	$currDate = $currDate->format('Y-m-d-H-i-s');
	if (!empty($firstname) && !empty($lastname) ){
		$login = ft_str_suppr_acc_car_spec( $firstname.'.'. $lastname )."-".$currDate."-".rand();
		while (username_exists($login)){
			$login = ft_str_suppr_acc_car_spec( $firstname.'.'. $lastname ).$currDate."-".rand();
		}
	}
	return strtolower($login);
}

/**
 * identifant WP limit à 60 caracteres
 */
function ft_create_login_by_contact($email, $phoneMobile, $phoneFixe){
	$login = null;
	if(!empty($email) && is_string(filter_var($email, FILTER_VALIDATE_EMAIL)) && !ft_is_temp_mail($email) ){
		$login = ft_str_suppr_acc_car_spec($email);
	}
	else if ( !empty($phoneMobile) && ft_valide_numero_telephone(ft_str_suppr_acc_car_spec($phoneMobile, "")) ) {
		$login = $phoneMobile;
	}
	else if ( !empty($phoneFixe) && ft_valide_numero_telephone(ft_str_suppr_acc_car_spec($phoneFixe, "")) ) {
		$login = $phoneFixe;
	}
	# identifant WP limit à 60 caracteres
	return substr($login, 0, 60);
}


/**
 * identifant WP limit à 60 caracteres
 */
function ft_create_login_by_import($firstname, $lastname){
	$login = "";
	$currDate = new datetime('NOW');
	$currDate = $currDate->format('Y-m-d-H-i');
	$login = null;
	if( !empty($firstname) && !empty($lastname) ){
		$login = ft_str_suppr_acc_car_spec($firstname).".".ft_str_suppr_acc_car_spec($lastname);
		$login = "__import_".substr(md5($login), 0, (60-26))."_".$currDate; # identifant WP limit à 60 caracteres
	}
	return $login;
}



/**
 * affiche la liste de tous les secteurs
 * @param idEvent
 */
function ft_createHTMLSelectListSecteur($idEvent){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	global $wpdb;
	$rqt = "SELECT s.id, s.name
			FROM secteurs s
			WHERE s.id_event = $idEvent
			GROUP BY s.name, s.id
			ORDER BY s.name ASC"; // 2 : oui, peu m'importe ou
	
	$ListSecteurWithDay = $wpdb->get_results($rqt );
	$ListSecteurInStr = "<option class='text-start  text-truncate' value='-1' data-jour-matin='[-1]' data-jour-aprem='[-1]' > --- Tous ---</option>";
	foreach ($ListSecteurWithDay as $row) {
		$ListSecteurInStr .= "<option class='text-start  text-truncate' value='".$row->id."' >".$row->name."</option>";
	}
    return $ListSecteurInStr;
}





/**
 * administrateur et createur
 * ---------------------------------------------------------------------------
 */


/**
 * L'utilisateur est-il administrateur de l'événement ?
 * [V2] Délègue à \PlanifEvent\Security\Permissions::isAdmin() (résultat mis en cache pendant la requête).
 */
function isAdminEvent($idAdmin, $idEvent){
	return (new \PlanifEvent\Security\Permissions())->isAdmin((int) $idAdmin, (int) $idEvent);
}




/**
 * L'utilisateur a-t-il créé l'événement ?
 * [V2] Délègue à Permissions::isCreator().
 */
function isCreatorEvent($idAdmin, $idEvent){
	return (new \PlanifEvent\Security\Permissions())->isCreator((int) $idAdmin, (int) $idEvent);
}


/**
 * vrai si il demande d'etre notifier lors d'un nouvel inscrit sur l'agenda (mode = 0) ou sur les voeux (mode = 1) 
 */
function creatorIsNotifNewBeneAgenda($idCreator, $idEvent, $mode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idCreator !== null && $idCreator !== '') { $idCreator = (int) $idCreator; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	global $wpdb;
	$etat = false;
	if(isset($idCreator) && !empty($idCreator)
	&& isset($idEvent) && !empty($idEvent)){
		$rqt = "SELECT notif_new_inscrit_agenda, notif_new_inscrit_voeux FROM mod17_events
			    WHERE user_id= $idCreator
				AND ide = $idEvent";
		$data = $wpdb->get_row($rqt);
		if ( $data != null){
			if ($mode == 0){
				$etat = ($data->notif_new_inscrit_agenda > 0 ?  true : false );
			}
			else{
				$etat = ($data->notif_new_inscrit_voeux  > 0 ?  true : false );
			}
		}
	}
	return $etat;
}


/**
 * vrai si il demande d'etre notifier lors d'un nouvel inscrit sur l'agenda (mode = 0) ou sur les voeux (mode = 1) 
 */
function adminIsNotifNewBeneAgenda($idAdmin, $idEvent, $mode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idAdmin !== null && $idAdmin !== '') { $idAdmin = (int) $idAdmin; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	global $wpdb;
	$etat = false;
	if(isset($idAdmin) && !empty($idAdmin)
	&& isset($idEvent) && !empty($idEvent)){
		$rqt = "SELECT notif_new_inscrit_agenda, notif_new_inscrit_voeux FROM admin_event
			    WHERE user_id= $idAdmin
				AND event_id = $idEvent
				AND date_unaffect IS NULL ";
		$data = $wpdb->get_row($rqt);
		if ( $data != null){
			if ($mode == 0){
				$etat = ($data->notif_new_inscrit_agenda > 0 ?  true : false );
			}
			else{
				$etat = ($data->notif_new_inscrit_voeux  > 0 ?  true : false );
			}
		}
	}
	return $etat;
}



/**
 * responsable
 * ---------------------------------------------------------------------------
 */


/**
 * vrai si il demande d'etre notifier lors d'un nouvel inscrit uniquement l'agenda
 * le mode voeux ne concerne pas les responsables
 */
function responsableIsNotifNewBeneAgenda($idbenevole, $idEvent, $idPeriode, $idSecteur){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idbenevole !== null && $idbenevole !== '') { $idbenevole = (int) $idbenevole; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	if ($idSecteur !== null && $idSecteur !== '') { $idSecteur = (int) $idSecteur; }
	global $wpdb;
	$etat = false;
	if(isset($idbenevole) && !empty($idbenevole)
	&& isset($idEvent) && !empty($idEvent)
	&& isset($idPeriode) && !empty($idPeriode)
	&& isset($idSecteur) && !empty($idSecteur)
	){
		$rqt = "SELECT notif_inscrit 
				FROM responsables_secteurs rs
			    WHERE rs.user_id= $idbenevole
				AND rs.event_id = $idEvent
				AND rs.event_periode_id = $idPeriode
				AND rs.secteur_id = $idSecteur
				AND rs.date_delete IS NULL
				AND rs.date_unaffect IS NULL";
		$data = $wpdb->get_row($rqt);
		if ( $data != null){
			$etat = ($data->notif_inscrit > 0 ?  true : false );
		}
	}
	return $etat;
}




/**
 * L'utilisateur est-il responsable de secteur ? (-1 = "peu importe" pour chaque filtre)
 * [V2] Délègue à Permissions::isResponsable().
 */
function isResponsableSecteur($idResp, $idEvent = -1, $idPeriode = -1, $idSecteur = -1){
	$f = static fn ($v) => ($v === null || (int) $v < 0) ? null : (int) $v;
	return (new \PlanifEvent\Security\Permissions())->isResponsable((int) $idResp, $f($idEvent), $f($idPeriode), $f($idSecteur));
}




/**
 * @param idResp id user
 * @param idSecteur si -1 alors on retoune seulement vrai si le user est un respoanble, sinon, vrai s'il est resp du secteur donnée
 * @param idEvent event id
 * @return la liste des secteurs dont est resp le user id
 */
function getListResponsableOfSecteur($idEvent, $idPeriode, $idSecteur){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	if ($idSecteur !== null && $idSecteur !== '') { $idSecteur = (int) $idSecteur; }
	global $wpdb;
	$data = array();
	if(isset($idResp)){
		$rqt = "SELECT distinct rs.user_id, u.user_email 
					, UCASE(LEFT(firstN.meta_value, 1)), SUBSTRING(firstN.meta_value, 2)) first_name
					, UCASE(lastN.meta_value) last_name
					, CONCAT(UCASE(lastN.meta_value), ' ', UCASE(LEFT(firstN.meta_value, 1)), SUBSTRING(firstN.meta_value, 2)) fullname
					, up.phoneFixe
					, up.phoneMobile
				FROM responsables_secteurs rs
				JOIN secteurs s on  rs.secteur_id = s.id AND s.id = $idSecteur
				JOIN ".$wpdb->prefix."users u ON u.ID = rs.user_id
				JOIN ".$wpdb->prefix."usermeta firstN ON firstN.user_id = u.id and firstN.meta_key = \"first_name\"
				JOIN ".$wpdb->prefix."usermeta lastN ON lastN.user_id = u.id and lastN.meta_key = \"last_name\"
				JOIN user_plus up ON up.userIdWP = rs.user_id
			    WHERE rs.date_delete IS NULL
				AND rs.date_unaffect IS NULL
				AND s.is_visible = 1
				AND s.date_delete IS NULL 
				AND rs.event_id = $idEvent
				AND rs.event_periode_id= $idPeriode
				AND rs.secteur_id = $idSecteur";
		$data = $wpdb->get_row($rqt);
	}
	return $data;
}


/**
 * @param idEvent
 * @param idPeriode
 * @param idPlanning
 * @return la liste des id responsable et le nom du secteur
 */
function getListRespFromPlanning($idEvent, $idPeriode, $idPlanning){
	global $wpdb;
	$liste = [];
	// [V2] sécurité : $idPlanning vient directement du formulaire public d'inscription
	// (cases cochées) -> requête préparée, sinon injection SQL possible.
	if(!empty($idEvent) && !empty($idPeriode) && !empty($idPlanning)){
		$rqt = "SELECT distinct rs.user_id, s.name secteur_name, s.id secteur_id
				FROM planning p, responsables_secteurs rs
				, secteurs_periodes sp, secteurs s
			    WHERE p.id = %d
				AND rs.secteur_id = s.id
				AND p.secteur = rs.secteur_id
				AND rs.date_delete IS NULL
				AND rs.date_unaffect IS NULL
				-- AND sp.is_visible = 1
				AND sp.date_delete IS NULL 
				AND rs.event_id = %d
				AND rs.event_periode_id= %d";
		$liste = $wpdb->get_results($wpdb->prepare($rqt, $idPlanning, $idEvent, $idPeriode), ARRAY_A);
		/*if ( $data != null){
			//foreach ($data as $currData) {
				$liste[] = $data->user_id;
			//}
		}*/
	}
	return $liste;
}


// ---------------------------------------------------------------
// ---------------- INSCRIPTION  -----------------------
// ---------------------------------------------------------------


/**
 * GESTION DES DOC
 * Fiche inscription
 * @param idEvent
 * @param idPeriode
 */
function getHTMLListDoc($idEvent, $idPeriode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$listDoc = '';
	$return = "";
	$icon_type = array("application/pdf" => '<i class="fa-regular fa-file-pdf"></i>'
						, "application/vnd.openxmlformats-officedocument.wordprocessingml.document" => '<i class="fa-regular fa-file-word"></i>'// docx
						, "application/msword" => '<i class="fa-regular fa-file-word"></i>'// doc
						, "application/vnd.oasis.opendocument.text" => '<i class="fa-regular fa-file-word"></i>'// writer
						, "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" => '<i class="fa-regular fa-file-excel"></i>'
						, "application/vnd.ms-excel" => '<i class="fa-regular fa-file-excel"></i>'
						, "application/vnd.oasis.opendocument.spreadsheet" => '<i class="fa-regular fa-file-excel"></i>' // ods
						);

	if (!empty($idEvent) && !empty($idPeriode) ){
					
		$rqtDoc = "SELECT  *
				FROM doc_periode
				WHERE event_id = $idEvent
				AND event_periode_id = $idPeriode
				AND picture_display = 0
				ORDER BY rang";
		//$rqt 			 = $wpdb->prepare($rqt);
		$doc = $wpdb->get_results($rqtDoc);
		if ( $doc != null){
			$currType = '<i class="fa-regular fa-file"></i>';
			foreach ($doc as $currDoc) {
				if (array_key_exists($currDoc->type, $icon_type)){
					$currType = $icon_type[$currDoc->type];
				}
				$listDoc .= "<li class='btn list-group-item list-group-item-action d-flex justify-content-between align-items-center '>
							<div style='cursor:pointer;' class='col-md-10 text-start text-truncate '>
								<a href='$currDoc->doc_url' target='blank'>
									$currType
									<b>$currDoc->label</b>
								</a>
							</div>
							</li>";
			}
			$return = "<ul class='list-group sortable-list'>$listDoc</ul>";
		}
	}
	return $return;
}



/**
 * GESTION DES l'image d'acueil
 * Fiche inscription
 * @param idEvent
 * @param idPeriode
 */
function getHTMLPictureHome($idEvent, $idPeriode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$listDoc = '';
	$return = "";

	if (!empty($idEvent) && !empty($idPeriode) ){
		$rqtDoc = "SELECT  *
				FROM doc_periode
				WHERE event_id = $idEvent
				AND event_periode_id = $idPeriode
				AND picture_display = 1
				ORDER BY rang";
		//$rqt 			 = $wpdb->prepare($rqt);
		$doc = $wpdb->get_row($rqtDoc);
		if ( $doc != null){
			$return = "<div style='width: 100%; height: 300px; overflow: hidden; display: flex; justify-content: center; align-items: center;'>
							<img style='min-width: 100%; min-height: 100%; object-fit: none;' src='$doc->doc_url' />
						</div>";


		}
	}
	return $return;
}

/**
 * affiche la liste de tous les secteurs avec data:*
 * data-desc		='".nl2br_html(esc_html($row->descriptif))."'
 * data-loc-event='".esc_html($eventData->localisation)."'
 * data-loc		='".esc_html($row->localisation)."'
 * data-loc-more =\"".$all_loc_secteur_str."\"
 * data-zoom		='".$zoom."'
 * data-url-map	='".$urlSecteurPub."'
 * data-url-qr	='".$urlQRCode."'
 * data-jour-matin='[".$row->jour_matin."]'
 * data-nb-matin ='".json_encode($nbMatin)."'
 * data-jour-aprem='[".$row->jour_aprem."]' 
 * data-nb-aprem ='".json_encode($nbAprem)."'
 * data-jour-soir ='[".$row->jour_soir."]'
 * data-nb-soir ='".json_encode($nbSoir)."'
 * data-ide		 =$idEvent
 * data-idp		 =$idPeriode
 * @param idEvent
 */
function createOptionForAllSelect($idEvent, $idPeriode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$ListSecteurInStr = "";
	$eventData = null;

	if (!empty($idEvent) && !empty($idPeriode) ){
		$eventData = getEvent($idEvent);
		$all_GPS_sect= getAllPointGPSMainSecteur($idEvent, $idPeriode);
		// préparation pour l'encodage en JS
		$all_GPS_sect_str = str_replace('"', "'", json_encode($all_GPS_sect));

		$ListSecteurInStr = "<option class='text-start  text-truncate' value='-1' 
								data-loc-event='".esc_html($eventData->localisation)."'
								data-loc	  ='".esc_html($eventData->localisation)."'
								data-loc-more =\"".$all_GPS_sect_str."\"
								data-zoom		='".esc_html($eventData->zoom)."'
								data-jour-matin='[-1]' 
								data-jour-aprem='[-1]'  
								data-jour-soir='[-1]' > --- Tous ---</option>";

		$rqt = "SELECT s.id, s.name, s.descriptif, IF(IFNULL(s.localisation, '') = '[, ]', '',s.localisation) localisation, IFNULL(s.zoom, 13) zoom
					, GROUP_CONCAT( DISTINCT pMatin.jour) jour_matin, GROUP_CONCAT(DISTINCT concat(pMatin.jour, ':', pMatin.id)) nbMatin
					, GROUP_CONCAT( DISTINCT pAprem.jour) jour_aprem, GROUP_CONCAT(DISTINCT concat(pAprem.jour, ':', pAprem.id)) nbAprem
					, GROUP_CONCAT( DISTINCT pSoir.jour)  jour_soir,  GROUP_CONCAT(DISTINCT concat(pSoir.jour, ':', pSoir.id))   nbSoir
				FROM secteurs s
				JOIN secteurs_periodes sp ON sp.secteur_id = s.id AND sp.event_periode_id = $idPeriode
				LEFT JOIN planning pMatin ON s.id = pMatin.secteur and pMatin.horaire BETWEEN \"00:00:00\" AND \"11:59:00\"
				LEFT JOIN planning pAprem ON s.id = pAprem.secteur and pAprem.horaire BETWEEN \"12:00:00\" AND \"18:59:00\"
				LEFT JOIN planning pSoir  ON s.id = pSoir.secteur  and pSoir.horaire  BETWEEN \"19:00:00\" AND \"24:00:00\"
				WHERE s.id_event = $idEvent
				AND  s.is_visible = 1 
				AND s.date_delete IS NULL 
				AND sp.date_delete IS NULL 
				GROUP BY s.name, s.id
				ORDER BY s.name ASC"; // 2 : oui, peu m'importe ou
		$ListSecteurWithDay = $wpdb->get_results($rqt );
		foreach ($ListSecteurWithDay as $row) {
			$urlSecteurPub = home_url( '/index.php/equipe?id='.$idEvent.'&pe='.$idPeriode.'&ids='.$row->id);
			$urlQRCode 	   = genere_qrcode($urlSecteurPub, $idEvent, $idPeriode, true);
			/* ancien version avec le QR directement sur le google map
			$urlMap = genere_url_gmap(esc_html($row->localisation));
			$urlQRCode = "";
			$urlQRCode = (!empty($row->localisation) ? genere_qrcode_gmap($row->localisation, true) : "");
			*/
			$zoom = intval(esc_html($row->zoom)) <= 0 ? 13 : intval(esc_html($row->zoom));
			// gestion des nb créneau
			$nbMatin = [];
			$tabIdDay = explode(",", (string) $row->jour_matin);
			foreach ($tabIdDay as $idDay) {
				$nbMatin[intval($idDay)] = substr_count((string) $row->nbMatin, "$idDay:");
			}
			$nbAprem = [];
			$tabIdDay = explode(",", (string) $row->jour_aprem);
			foreach ($tabIdDay as $idDay) {
				$nbAprem[intval($idDay)] = substr_count((string) $row->nbAprem, "$idDay:");
			}
			$nbSoir = [];
			$tabIdDay = explode(",", (string) $row->jour_soir);
			foreach ($tabIdDay as $idDay) {
				$nbSoir[intval($idDay)] = substr_count((string) $row->nbSoir, "$idDay:");
			}
			// récuperation des autrs points de localisation:
			// -------------------------------------------------------
			$all_loc_secteur = getAllPointGPSOfSecteur($row->id);
			// préparation pour l'encodage en JS
			$all_loc_secteur_str = str_replace('"', "'", json_encode($all_loc_secteur));

			$ListSecteurInStr .= "<option class='text-start  text-truncate' value='".$row->id."' 
									  data-desc		='".nl2br_html(esc_html($row->descriptif))."'
									  data-loc-event='".esc_html($eventData->localisation)."'
									  data-loc		='".esc_html($row->localisation)."'
									  data-loc-more =\"".$all_loc_secteur_str."\"
									  data-zoom		='".$zoom."'
									  data-url-map	='".$urlSecteurPub."'
									  data-url-qr	='".$urlQRCode."'
									  data-jour-matin='[".$row->jour_matin."]'
									  data-nb-matin ='".json_encode($nbMatin)."'
									  data-jour-aprem='[".$row->jour_aprem."]' 
									  data-nb-aprem ='".json_encode($nbAprem)."'
									  data-jour-soir ='[".$row->jour_soir."]'
									  data-nb-soir ='".json_encode($nbSoir)."'
									  data-ide		 =$idEvent
									  data-idp		 =$idPeriode
									   >"
									.$row->name."</option>";
		}
	}
    return $ListSecteurInStr;
}


 /**
  * @return retour les td des agendas vides
  */
function getAgendaEmpty($idEvent){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	global $wpdb;
	$return = null;
	$rqt = "SELECT pc.label_jour
			, pc.color_day
			, pc.id jour_id
			FROM planning_config pc
			WHERE pc.event_id = $idEvent
			AND pc.event_periode_id = ".getLastPeriodeOfEvent($idEvent)->id
			." AND pc.is_visible = 1
			ORDER by pc.ordre";
	$data = $wpdb->get_results($rqt);
	if ( $data != null){
        foreach ($data as $key => $currData) {
			$return .= '<tr>
							<td class="align-middle">
								<div class="row justify-content-between">
									<div class="col-12  text-start  text-truncate"><b style="color:'.$currData->color_day.';" >'.$currData->label_jour.'</b>
										<div class="row">
											<div class="col-4 text-center">
											</div>
											<div class="col-4 text-center">
											</div>
											<div class="col-4 text-center">
											</div>
										</div>
									</div>
								</div>
							</td>
						</tr>';
		}
	}
	return $return;
 }


 
 /**
  * retour les td des agendas vides
  * @param idEvent
  */
  function getAgendaEmptyToInscription($idEvent, $idPeriode, $modeVoeux = 0){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$return = null;
	$rqt = "SELECT pc.label_jour
			, pc.color_day
			, pc.id jour_id
			, count(DISTINCT CASE WHEN p.horaire BETWEEN '00:00' AND '11:59' THEN p.id ELSE NULL END) nb_creneaux_matin
			, COUNT(DISTINCT CASE WHEN p.horaire BETWEEN '12:00' AND '18:59' THEN p.id ELSE NULL END) nb_creneaux_aprem
			, COUNT(DISTINCT CASE WHEN p.horaire BETWEEN '19:00' AND '24:00' THEN p.id ELSE NULL END) nb_creneaux_soir
			FROM secteurs s
			JOIN secteurs_periodes sp ON sp.secteur_id = s.id AND sp.event_periode_id = $idPeriode
			JOIN planning p ON  p.secteur = s.id 
			JOIN planning_config pc ON pc.id = p.jour
			WHERE pc.event_id = $idEvent
			AND pc.event_periode_id = $idPeriode
			AND pc.is_visible = 1
			AND p.jour = pc.id 
			AND p.secteur = s.id
			AND sp.date_delete IS NULL 
			and s.is_visible = 1
			and s.date_delete IS NULL
			GROUP BY pc.label_jour, pc.color_day, jour_id
			ORDER by pc.ordre";
	$data = $wpdb->get_results($rqt);
	if ( $data != null){
        foreach ($data as $key => $currData) {
			$return .= 
			'<tr>
				<td class="align-middle">
					<div class="row justify-content-between">
						<div class="col-12  text-start  text-truncate"><b style="color:'.$currData->color_day.'">'.$currData->label_jour.'</b>
							<div class="row">
								<div class="col-4 text-center">
									<div data-jour-matin='.$currData->jour_id.'>';
						if ($currData->nb_creneaux_matin > 0){
							$return .= '<p class="fw-bold NbBesoinsAll">'.$currData->nb_creneaux_matin.' besoins</p>
										<p class="fw-bold NbBesoins hidden">'.$currData->nb_creneaux_matin.' besoins</p>
										<button class="btn badge text-bg-info btn-info " type="button" onclick="addMission(this, '.$idEvent.', '.$idPeriode.', \''.$currData->label_jour.'\', '.$currData->jour_id.', 1, '.$modeVoeux.')"><i class="fa fa-edit"></i> Se positionner</button>
										&nbsp&nbsp
										<button class="btn badge text-bg-warning btn-warning " type="button" onclick="eraseMission(this)"><i class="fa fa-eraser"></i> Effacer</button>';
						}	
									$return .= '
									</div>
									<div><input type="hidden" name="selectDispo[]" value="" ></div>
								</div>


								<div class="col-4 text-center">
									<div data-jour-aprem='.$currData->jour_id.'>';
						if ($currData->nb_creneaux_aprem > 0){
							$return .= '<p class="fw-bold NbBesoinsAll">'.$currData->nb_creneaux_aprem.' besoins</p>
										<p class="fw-bold NbBesoins hidden">'.$currData->nb_creneaux_aprem.' besoins</p>
										<button class="btn badge text-bg-info btn-info " type="button" onclick="addMission(this, '.$idEvent.', '.$idPeriode.', \''.$currData->label_jour.'\', '.$currData->jour_id.', 2, '.$modeVoeux.')"><i class="fa fa-edit"></i> Se positionner</button>
										&nbsp&nbsp
										<button class="btn badge text-bg-warning btn-warning " type="button" onclick="eraseMission(this)"><i class="fa fa-eraser"></i> Effacer</button>';
						}
									$return .= '
									</div>
									<div><input type="hidden" name="selectDispo[]" value="" ></div>
								</div>

								
								<div class="col-4 text-center">
									<div data-jour-soir='.$currData->jour_id.'>';
						if ($currData->nb_creneaux_soir > 0){
							$return .= '<p class="fw-bold NbBesoinsAll">'.$currData->nb_creneaux_soir.' besoins</p>
										<p class="fw-bold NbBesoins hidden">'.$currData->nb_creneaux_soir.' besoins</p>
										<button class="btn badge text-bg-info btn-info " type="button" onclick="addMission(this, '.$idEvent.', '.$idPeriode.', \''.$currData->label_jour.'\', '.$currData->jour_id.', 3, '.$modeVoeux.')"><i class="fa fa-edit"></i> Se positionner</button>
										&nbsp&nbsp
										<button class="btn badge text-bg-warning btn-warning " type="button" onclick="eraseMission(this)"><i class="fa fa-eraser"></i> Effacer</button>';
						}
									$return .= '
									</div>
									<div><input type="hidden" name="selectDispo[]" value="" ></div>
								</div>
							</div>
						</div>
					</div>
				</td>
			</tr>';
		}
	}
	return $return;
 }

/**
 * Verrouille le créneau si son quota maximum est atteint (option "verrouillage automatique").
 * [V2] Délègue à AffectationRepository::updateAutoLock().
 */
function checkAutoVerrouAffectation($idEvent, $idPeriode, $planningId){
	(new \PlanifEvent\Domain\Affectation\AffectationRepository())->updateAutoLock((int) $planningId, (int) $idEvent, (int) $idPeriode);
}




/**
 * retourne tous les points GPS d'un secteur deefinir à la journée (planning_config) ou a l'heure (plannig)
 * @param mixed $seteur_id
 * @return array{name: mixed, tabGPS: mixed[]}
 */
function getAllPointGPSOfSecteur($seteur_id):array{
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($seteur_id !== null && $seteur_id !== '') { $seteur_id = (int) $seteur_id; }
	$all_loc_secteur= []; // tableau des auters points de localisation:
	global $wpdb;

	if (!empty($seteur_id)){
		// récuperation des autrs points de localisation:
		// -------------------------------------------------------
		$rql = "SELECT localisation, zoom, concat(pc.label_jour,' toute la journées') as name
				FROM secteur_gps_planning_config s_gps_pc
				INNER JOIN planning_config pc ON pc.id = s_gps_pc.planning_config_id
				WHERE s_gps_pc.secteur_id = $seteur_id
				";
		$tabLocMore = $wpdb->get_results($rql);
		if (is_array($tabLocMore)){
			foreach ($tabLocMore as $curLocMore) {
				$all_loc_secteur[] = array("name"=>$curLocMore->name, "tabGPS"=>$curLocMore->localisation);
			}
		}
		$rql = "SELECT localisation, zoom
					, CONCAT(pc.label_jour, ' ', TIME_FORMAT(p.horaire, \"%Hh%i\"), ' ', TIME_FORMAT(p.horaire_fin, \"%Hh%i\")) as name
				FROM secteur_gps_planning s_gps_p 
				INNER JOIN planning p ON p.id = s_gps_p.planning_id
				INNER JOIN planning_config pc ON pc.id = p.jour
				WHERE s_gps_p.secteur_id = $seteur_id
				AND p.secteur = s_gps_p.secteur_id
				";
		$tabLocMore = $wpdb->get_results($rql);
		if (is_array($tabLocMore)){
			foreach ($tabLocMore as $curLocMore) {
				$all_loc_secteur[] = array("name"=>$curLocMore->name, "tabGPS"=>$curLocMore->localisation);
			}
		}
	}
	return $all_loc_secteur;
}


/**
 * retourne tous les points GPS principal des seecteurs d'un event 
 * @param mixed $event_id
 * @param mixed $periode_id
 * @return array{name: mixed, tabGPS: mixed[]}
 */
function getAllPointGPSMainSecteur($event_id, $periode_id):array{
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($event_id !== null && $event_id !== '') { $event_id = (int) $event_id; }
	if ($periode_id !== null && $periode_id !== '') { $periode_id = (int) $periode_id; }
	$all_loc_secteur= []; // tableau des auters points de localisation:
	global $wpdb;

	if (!empty($event_id)  && !empty($periode_id)){
		// récuperation des autrs points de localisation:
		// -------------------------------------------------------
		$rql = "SELECT s.name, s.localisation as tabGPS
				FROM secteurs s
				INNER JOIN secteurs_periodes sp ON s.id = sp.secteur_id
				WHERE sp.event_periode_id = $periode_id
				AND sp.date_delete IS NULL
				AND s.is_visible = 1
				AND s.date_delete IS NULL
				AND id_event = $event_id
				AND s.localisation IS NOT NULL
				";
		$all_loc_secteur = $wpdb->get_results($rql);
		/*$tabLocMoretabLocMore = $wpdb->get_results($rql);
		if (is_array($tabLocMore)){
			foreach ($tabLocMore as $curLocMore) {
				$all_loc_secteur[] = array("name"=>$curLocMore->name, "tabGPS"=>$curLocMore->localisation);
			}
		}*/
	}
	return $all_loc_secteur;
}




/* 
==================================================================================
 UPLOAD IMAGE / FILE
==================================================================================
 */


/**
 * @param id event
 * @param id periode
 * @param nameInput nom du champ input de type file => $_FILE
 * @param is_picture autoriser a envouer des images
 */
function add_or_update_file_event_periode($idEvent, $idPeriode, $nameInput, $is_picture){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	$url = "";
	$allowed_types = array("application/pdf"
					, "application/vnd.openxmlformats-officedocument.wordprocessingml.document" // docx
					, "application/msword" // doc
					, "application/vnd.oasis.opendocument.text" // writer
					, "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
					, "application/vnd.ms-excel"
					, "application/vnd.oasis.opendocument.spreadsheet" // ods
					);

	if ($is_picture == 1){
		$allowed_types[] = 'image/jpeg';
		$allowed_types[] = 'image/jpg';
		$allowed_types[] = 'image/png';
	}

	if ( isset($idEvent) && !empty($idEvent)
	&&  isset($idPeriode) && !empty($idPeriode)
	&& isset($_FILES[$nameInput]) && !empty($_FILES[$nameInput]) 
	){
		$currName = $_FILES[$nameInput]['name'];
		$file = array(
			'name' 		=> $currName,
			'type' 		=> $_FILES[$nameInput]['type'],
			'tmp_name' 	=> $_FILES[$nameInput]['tmp_name'],
			'size' 		=> $_FILES[$nameInput]['size'],
			'error' 	=> $_FILES[$nameInput]['error'],
		);

		// Vérification de la taille du fichier
		if ($file['size'] > 5 * 1024 * 1024) { // <= 5000 000 000
			wp_send_json_error('La taille de l\'image ne doit pas dépasser 50 Mo.');
		}

		// Vérification du type de fichier pour les images
		if (!in_array($file['type'], $allowed_types)) {
			wp_send_json_error('Seuls les fichiers JPEG, JPG et PNG sont autorisés.');
		}

		$type = $file['type'];
		if ( ! function_exists( 'wp_handle_upload' ) ){
			require_once( ABSPATH . 'wp-admin/includes/file.php' );
		}
		require_once( ABSPATH . 'wp-admin/includes/image.php' );
		
		// add_filtre pour déplacement dans le dossier avatar
		//$upload_dir = wp_upload_dir();

    // Upload du fichier
    // require_once(ABSPATH . 'wp-admin/includes/media.php');
    // $attachment_id = media_handle_upload('edition_pic', 0);
    // if (is_wp_error($attachment_id)) {
    //     wp_send_json_error($attachment_id->get_error_message());
    // }
    // // Sauvegarde de l'ID de l'image dans la base de données
    // update_post_meta($edition_id, '_edition_picture_id', $attachment_id);


		
		$_REQUEST['idEvent'] = $idEvent;
		$_REQUEST['idPeriode'] = $idPeriode;
		add_filter('upload_dir', 'my_upload_dir_file_event_periode');
		$movefile = wp_handle_upload( $file , array( 'test_form' => false ) );
		remove_filter('upload_dir', 'my_upload_dir_file_event_periode');

		if ( $movefile && !isset( $movefile['error'] ) ) {
			$filePath = $movefile['file'];
			$url = $movefile['url'];
			$type = $movefile['type'];  
		}
	}
	return $url;
}



/**
 * @param id event user id
 * @param nameInput nom du champ input de type file => $_FILE
 */
function add_or_update_logo_event($idEvent, $nameInput){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	$url = "";
	if ( isset($idEvent) && !empty($idEvent)
	&& isset($_FILES[$nameInput]) && !empty($_FILES[$nameInput]) ){
		$currNameLogo = $_FILES[$nameInput]['name'];
		$file = array(
			'name' 		=> $idEvent.'_'.md5($currNameLogo).'.'.substr($currNameLogo, strlen($currNameLogo)-3),
			'type' 		=> $_FILES[$nameInput]['type'],
			'tmp_name' 	=> $_FILES[$nameInput]['tmp_name'],
			'size' 		=> $_FILES[$nameInput]['size'],
			'error' 	=> $_FILES[$nameInput]['error'],
		);
		$type = $file['type'];
		if ( $file['size'] <= 5000000000 && (str_contains($type, 'jpg') ||str_contains($type, 'jpeg') || str_contains($type, 'png')) ){
			if ( ! function_exists( 'wp_handle_upload' ) ){
				require_once( ABSPATH . 'wp-admin/includes/file.php' );
			}
			require_once( ABSPATH . 'wp-admin/includes/image.php' );
			
			// add_filtre pour déplacement dans le dossier avatar
			//$upload_dir = wp_upload_dir();
			
			$_REQUEST['idEvent'] = $idEvent;
			add_filter('upload_dir', 'my_upload_dir_logo_event');
			$movefile = wp_handle_upload( $file , array( 'test_form' => false ) );
			remove_filter('upload_dir', 'my_upload_dir_logo_event');

			if ( $movefile && !isset( $movefile['error'] ) ) {
				$filePath = $movefile['file'];
				$url = $movefile['url'];
				$type = $movefile['type'];  
			}
		}
	}
	return $url;
}





//add_filter('get_wp_user_avatar', 'custom_user_avatar', 1, 5);
function custom_user_avatar($idbenevole = NULL, $size = NULL, $align = NULL, $alt = NULL) {

	$upload_dir = wp_upload_dir();
	$avatar= '<img src="'.$upload_dir["baseurl"]."\avatar\\".'user_icon.png"  width="'.$size.'" height="'.$size.'" alt="avatar" 
				class="avatar avatar-'.$size.' wp-user-avatar wp-user-avatar-'.$size.' alignnone photo">';
	if(isset($idbenevole)){

		$isDeleted = !empty(get_user_meta($idbenevole,'user_email_delete',true));
		if( empty($size) ) $size = 54;
		$user_pic = get_user_meta($idbenevole,'_user_img_url',true);
		if($user_pic && !$isDeleted){
			$avatar = '<img src="' . $user_pic . '" width="'.$size.'" height="'.$size.'" alt="avatar" 
					class="avatar avatar-'.$size.' wp-user-avatar wp-user-avatar-'.$size.' alignnone photo">';
		}
	}
	return $avatar;
}


/**
 * @param idBenvole user id
 * @param nameInput nom du champ input de type file => $_FILE
 */
function add_or_update_user_avatar($idbenevole, $nameInput){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idbenevole !== null && $idbenevole !== '') { $idbenevole = (int) $idbenevole; }
	if ( isset($idbenevole) && !empty($idbenevole)
	&& isset($_FILES[$nameInput]) && !empty($_FILES[$nameInput]) ){
		$file = array(
			'name' 		=> $idbenevole.'_'.$_FILES[$nameInput]['name'],
			'type' 		=> $_FILES[$nameInput]['type'],
			'tmp_name' 	=> $_FILES[$nameInput]['tmp_name'],
			'size' 		=> $_FILES[$nameInput]['size'],
			'error' 	=> $_FILES[$nameInput]['error'],
		);
		$type = $file['type'];
		if ( $file['size'] <= 5000000000 && (str_contains($type, 'jpg') ||str_contains($type, 'jpeg') || str_contains($type, 'png')) ){
			if ( ! function_exists( 'wp_handle_upload' ) ){
				require_once( ABSPATH . 'wp-admin/includes/file.php' );
			}
			require_once( ABSPATH . 'wp-admin/includes/image.php' );
			
			// add_filtre pour déplacement dans le dossier avatar
			//$upload_dir = wp_upload_dir();
			add_filter('upload_dir', 'my_upload_dir_avatar');
			$movefile = wp_handle_upload( $file , array( 'test_form' => false ) );
			remove_filter('upload_dir', 'my_upload_dir_avatar');

			if ( $movefile && !isset( $movefile['error'] ) ) {
				$filePath = $movefile['file'];
				$url = $movefile['url'];
				$type = $movefile['type'];
				//delete_user_meta($idbenevole, '_user_img_url');
				//$updated = add_user_meta( $idbenevole, 'user_mob', $tel, true );  


				$user_pic = get_user_meta($idbenevole,'_user_img_url',true);
				if(!empty($user_pic)){
					$upload_dir = wp_upload_dir();
					wp_delete_file($upload_dir["basedir"]."\avatar\\".basename($user_pic));
				}
				
				$updated = update_user_meta($idbenevole, '_user_img_url', $url);

				//media_handle_upload( $file_handler, 0 );
				// Create attachment : pour apparaitre ds la mediatheque
				/* 
				$upload_name = $_FILES[$nameInput]['name'];
				$attachment = array(
					'guid'			=> preg_replace('/\.[^.]+$/', '', $upload_name).'-'.$idbenevole,
					//'post_mime_type' => $wp_filetype['type'],
					'post_mime_type'=> $type ,
					'post_title' 	=> preg_replace('/\.[^.]+$/', '', $upload_name),
					'post_content' => 'Image for '.$upload_name,
					'post_status' 	=> 'inherit'
				);
				
				$attach_id=wp_insert_attachment( $attachment, $filePath, 0);
				$attach_data = wp_generate_attachment_metadata( $attach_id, $filePath );
				wp_update_attachment_metadata( $attach_id, $attach_data ); 

				// Attach avatar to user
				$old_attach = get_user_meta($idbenevole, '_user_img_url', true);
				if(is_numeric($old_attach)){
					wp_delete_attachment($old_attach, true);
				}
				//delete_metadata('post', null, '_wp_attachment_wp_user_avatar', $idbenevole, true);
				//update_user_meta($idbenevole, $wpdb->get_blog_prefix($blog_id) . 'user_avatar', $attach_id);
				*/
				// avatar
				/* $wp_user_avatar_id = get_user_meta( $idbenevole, $wpdb->get_blog_prefix($blog_id).'user_avatar', true );
				$wp_user_avatar = wp_get_attachment_url( $wp_user_avatar_id );
				add_user_meta( $idbenevole, '_user_img_url', $filePath); */
			}
			/*		
			$imageUrl = $_FILES[$nameInput];
			//$imageUrl     = wp_upload_bits($_FILES["userpic"]["name"], null, file_get_contents($_FILES["userpic"]["tmp_name"]));

			$user_id = $idbenevole;
			$upload_dir = wp_upload_dir();
			// Download file by url and save it
			// to our file system into $upload_dir
			$file = $upload_dir.DIRECTORY_SEPARATOR.$user_id.'avatar_'.basename($imageUrl["name"]);
			copy($imageUrl, $file);

			// Create attachment
			$wp_filetype = wp_check_filetype(basename($file), null);
			$attachment = array(
				'guid' => $upload_dir['url'] .
					DIRECTORY_SEPARATOR . basename($file),
				'post_mime_type' => $wp_filetype['type'],
				'post_title' => preg_replace('/\.[^.]+$/', '', basename($file)),
				'post_content' => '',
				'post_status' => 'inherit'
			);
			$attach_id = wp_insert_attachment($attachment, $file);
			$attach_data = wp_generate_attachment_metadata($attach_id, $file);
			wp_update_attachment_metadata($attach_id, $attach_data);

			*/
		}		
	}
}


function my_upload_dir_avatar($upload) {
	$upload['subdir'] = '/avatar' ;
	$upload['path']   = $upload['basedir'] . $upload['subdir'];
	$upload['url']    = $upload['baseurl'] . $upload['subdir'];
	return $upload;
}


/**
 * indique ou mettre les fichiers de l'event periode
 * @param idEvent event id fournit via le  request
 * @param idPeriode  id fournit via le  request
 */
function my_upload_dir_file_event_periode($upload) {
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])
	&& isset($upload) && !empty($upload)
	) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		// uploader
		$tempDirWeb = $upload["baseurl"]."/events/";
		$tempDir 	= $upload["basedir"]."/events/";
		// generate folder Event_periode
		$dirEvent 	= "E$idEvent-".md5("Event$idEvent");
		$dirPeriode = "P$idPeriode-".md5("Event$idEvent---Periode$idPeriode");
		// creation du dossier event si pas existant
		$pathEvPer 	= $tempDir.$dirEvent;
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		
		// creation du dossier periode si pas existant dans event
		$pathEvPer .= "/$dirPeriode";
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		// creation du dossier DOC event si pas existant dans periode
		$pathEvPer .= "/doc";
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		$upload['subdir'] = "/events/$dirEvent/$dirPeriode/doc" ;
		$upload['path']   = $upload['basedir'] . $upload['subdir'];
		$upload['url']    = $upload['baseurl'] . $upload['subdir'];
	}

	return $upload;
}


/**
 * indique ou mettre le logo de l'event
 * @param idEvent event id fournit via le  request
 */
function my_upload_dir_logo_event($upload) {
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($upload) && !empty($upload)
	) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		// uploader
		$tempDirWeb = $upload["baseurl"]."/events/";
		$tempDir 	= $upload["basedir"]."/events/";
		// generate folder Event_periode
		$dirEvent 	= "E$idEvent-".md5("Event$idEvent");
		$dirPeriode = ""; //"P$idPeriode-".md5("Event$idEvent---Periode$idPeriode");
		// creation du dossier event si pas existant
		$pathEvPer 	= $tempDir.$dirEvent;
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		/*
		// creation du dossier periode si pas existant dans event
		$pathEvPer .= "/$dirPeriode";
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants*/
		// creation du dossier LOGO event si pas existant dans periode
		$pathEvPer .= "/logo/";
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		$upload['subdir'] = "/events/$dirEvent/logo/$dirPeriode" ;
		$upload['path']   = $upload['basedir'] . $upload['subdir'];
		$upload['url']    = $upload['baseurl'] . $upload['subdir'];
	}

	return $upload;
}

function my_upload_dir_QRCODE($upload) {
	$upload['subdir'] = '/qr_code/' ;
	$upload['path']   = $upload['basedir'] . $upload['subdir'];
	$upload['url']    = $upload['baseurl'] . $upload['subdir'];
	return $upload;
}


/**
 * @param id event user id
 * @param nameInput nom du champ input de type file => $_FILE
 */
function add_image_annonce($nameInput){
	$url = "";
	if ( isset($_FILES[$nameInput]) && !empty($_FILES[$nameInput]) ){
		$currNameLogo = $_FILES[$nameInput]['name'];
		$file = array(
			'name' 		=> md5($currNameLogo).'.'.substr($currNameLogo, strlen($currNameLogo)-3),
			'type' 		=> $_FILES[$nameInput]['type'],
			'tmp_name' 	=> $_FILES[$nameInput]['tmp_name'],
			'size' 		=> $_FILES[$nameInput]['size'],
			'error' 	=> $_FILES[$nameInput]['error'],
		);
		$type = $file['type'];
		if ( $file['size'] <= 5000000000 && (str_contains($type, 'jpg') ||str_contains($type, 'jpeg') || str_contains($type, 'png')) ){
			if ( ! function_exists( 'wp_handle_upload' ) ){
				require_once( ABSPATH . 'wp-admin/includes/file.php' );
			}
			require_once( ABSPATH . 'wp-admin/includes/image.php' );
			
			// add_filtre pour déplacement dans le dossier avatar
			//$upload_dir = wp_upload_dir();
			
			add_filter('upload_dir', 'my_upload_dir_image_annonce');
			$movefile = wp_handle_upload( $file , array( 'test_form' => false ) );
			remove_filter('upload_dir', 'my_upload_dir_image_annonce');

			if ( $movefile && !isset( $movefile['error'] ) ) {
				$filePath = $movefile['file'];
				$url = $movefile['url'];
				$type = $movefile['type'];  
			}
		}
	}
	return $url;
}

/**
 * indique ou mettre le logo de l'event
 * @param idEvent event id fournit via le  request
 */
function my_upload_dir_image_annonce($upload) {
	if ( isset($upload) && !empty($upload)
	) {
		// uploader
		$tempDirWeb = $upload["baseurl"]."/annonces/";
		$tempDir 	= $upload["basedir"]."/annonces/";
		// creation du dossier event si pas existant
		$pathEvPer 	= $tempDir;
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		$upload['subdir'] = "/annonces" ;
		$upload['path']   = $upload['basedir'] . $upload['subdir'];
		$upload['url']    = $upload['baseurl'] . $upload['subdir'];
	}

	return $upload;
}



function genere_url_gmap($gps){
	$urlMap = "";
	if ( !empty($gps) ){
		$gps = str_replace("[", "", $gps);
		$gps = str_replace("]", "", $gps);
		$gps = str_replace(" ", "", $gps);
		//$urlMap = "https://www.google.fr/maps/dir/44.5334959,3.462293//@44.5307426,3.455684,14z";
		$urlMap = "https://www.google.fr/maps/dir//$gps/@$gps,14z";
	}
	return $urlMap;
}

function genere_qrcode_gmap($gps, $pathURL = false){
	$return = "";
	if ( !empty($gps) ){
		$urlMap 	= genere_url_gmap($gps);
		$upload_dir = wp_upload_dir();
		$tempDirWeb = $upload_dir["baseurl"]."/qr_code/";
		$tempDir 	= $upload_dir["basedir"]."/qr_code/";
		// we need to generate filename somehow, 
		// with md5 or with database ID used to obtains $urlMap...
		$fileName = 'QR_'.md5($urlMap).'.png'; 
		// [V2] phpqrcode remplacé par chillerlan/php-qrcode (voir src/Export/QrCodeGenerator.php)
		\PlanifEvent\Export\QrCodeGenerator::png($urlMap, $tempDir.$fileName);

		if ($pathURL){
			$return = $tempDirWeb.$fileName;
		}
		else{
			$return = $tempDir.$fileName;
		}
		
		//$return = $pathLib;

		/*
		ob_start();
		require('CustomPDFS_image.php');
		$pdf = new PDF();
		$pdf->Header();
		$pdf->Output();

		ob_end_flush();
		*/
		/*
		if ( ! function_exists( 'wp_handle_upload' ) ){
			require_once( ABSPATH . 'wp-admin/includes/file.php' );
		}
		require_once( ABSPATH . 'wp-admin/includes/image.php' );
		
		// add_filtre pour déplacement dans le dossier avatar
		//$upload_dir = wp_upload_dir();
		add_filter('upload_dir', 'my_upload_dir_QRCODE');
		$movefile = wp_handle_upload( $pngAbsoluteFilePath , array( 'test_form' => false ) );
		remove_filter('upload_dir', 'my_upload_dir_QRCODE');*/
	}
	return $return;
}

function genere_qrcode($urlToQR, $idEvent, $idPeriode, $returnPathURL = false){
	$return = "";
	if ( !empty($urlToQR) ){
		// uploader
		$upload_dir = wp_upload_dir();
		$tempDirWeb = $upload_dir["baseurl"]."/events/";
		$tempDir 	= $upload_dir["basedir"]."/events/";
		// generate folder Event_periode
		$dirEvent 	= "E$idEvent-".md5("Event$idEvent");
		$dirPeriode = "P$idPeriode-".md5("Event$idEvent---Periode$idPeriode");
		// creation du dossier event si pas existant
		$pathEvPer 	= $tempDir.$dirEvent;
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		// creation du dossier periode si pas existant dans event
		$pathEvPer .= "/$dirPeriode";
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants
		// creation du dossier QRcode event si pas existant dans periode
		$pathEvPer .= "/qr_code/";
		// [V2] mkdir(..., true) : sinon erreur quand le dossier de l'événement ou de l'année n'existe pas encore
		wp_mkdir_p($pathEvPer); // [V2] crée aussi les dossiers parents manquants

		// we need to generate filename somehow, 
		// with md5 or with database ID used to obtains $urlToQR...
		$fileName 	= 'QR_'.md5($urlToQR).'.png'; 
		// [V2] phpqrcode remplacé par chillerlan/php-qrcode (voir src/Export/QrCodeGenerator.php)
		\PlanifEvent\Export\QrCodeGenerator::png($urlToQR, $pathEvPer.$fileName);

		if ($returnPathURL){
			$return = $tempDirWeb;
		}
		else{
			$return = $tempDir;
		}
		$return .= "$dirEvent/$dirPeriode/qr_code/$fileName";
	}
	return $return;
}


add_action('wp_ajax_nopriv_getAddressFromGPS','ajax_getAddressFromGPS');
add_action('wp_ajax_getAddressFromGPS','ajax_getAddressFromGPS');
function ajax_getAddressFromGPS() {
    // check_ajax_referer('planif_event_security', 'security_nonce');
	$return = null;

	if ( isset($_REQUEST['RG_Lat'])  && !empty($_REQUEST['RG_Lat']) 
	&& isset($_REQUEST['RG_Lon'])  && !empty($_REQUEST['RG_Lon']) 
	&& isset($_REQUEST['modeString'])  
	){
		$RG_Lat		= floatval(esc_sql($_REQUEST['RG_Lat']));
		$RG_Lon		= floatval(esc_sql($_REQUEST['RG_Lon']));
		$modeString	= boolval(esc_sql($_REQUEST['modeString']));
		$return = getAddressFromGPS($RG_Lat, $RG_Lon, $modeString);
		$return = json_encode($return);
	}

	echo $return;
	wp_die();
}


/**
 * exemple : retourn une adresse depuis une coorodonnées
 * $lon = 100.753;
 * $lat = 13.69362;
 * $modeString = true donc 1 c'est du texte
 */
function getAddressFromGPS($RG_Lat, $RG_Lon, $modeString = true){
	$return = "";
	if (!empty($RG_Lat) && !empty($RG_Lon)){
		
		$json = "https://nominatim.openstreetmap.org/reverse?format=json&lat=".$RG_Lat."&lon=".$RG_Lon."&zoom=27&addressdetails=1";
			$opts = [
			'http' => [
				'method'=>"GET",
				'header'=>"User-Agent: Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:59.0) \r\n"
			]
			];
			$context = stream_context_create($opts);
			$jsonfile = file_get_contents($json, false, $context);
			
		$RG_array = json_decode($jsonfile,true);
		/*
		foreach ($RG_array as $name => $value)
		{
			if($name == "display_name")
			{
				$RG_address = $value;
				break;
			}
		}*/

		$ville = "";
		if (isset($RG_array["address"]["town"])) { $ville = $RG_array["address"]["town"]; }
		elseif (isset($RG_array["address"]["village"])) { $ville = $RG_array["address"]["village"]; }
		elseif (isset($RG_array["address"]["city_district"])) { $ville = $RG_array["address"]["city_district"]; }
		elseif (isset($RG_array["address"]["city"])) { $ville = $RG_array["address"]["city"]; }
		elseif (isset($RG_array["address"]["municipality"])) { $ville = $RG_array["address"]["municipality"]; }
		
		if ($modeString == true){
			$return = 
					(isset($RG_array["address"]["amenity"]) ? $RG_array["address"]["amenity"] . " " : "") .
					(isset($RG_array["address"]["house_number"]) ? $RG_array["address"]["house_number"] . " " : "") .
					(isset($RG_array["address"]["road"]) ? $RG_array["address"]["road"] . " " : "") .
					(isset($RG_array["address"]["neighbourhood"]) ? $RG_array["address"]["neighbourhood"] . " " : "") .
					(isset($RG_array["address"]["isolated_dwelling"]) ? $RG_array["address"]["isolated_dwelling"] . " " : "") .
					(isset($RG_array["address"]["postcode"]) ? $RG_array["address"]["postcode"] . " " : "") .
					$ville;

		}
		else{
			$return = [];
			$return[] = (isset($RG_array["address"]["amenity"]) ? $RG_array["address"]["amenity"] . " " : "") .
						(isset($RG_array["address"]["house_number"]) ? $RG_array["address"]["house_number"] . " " : "") .
						(isset($RG_array["address"]["road"]) ? $RG_array["address"]["road"] . " " : "") .
						(isset($RG_array["address"]["neighbourhood"]) ? $RG_array["address"]["neighbourhood"] . " " : "") .
						(isset($RG_array["address"]["isolated_dwelling"]) ? $RG_array["address"]["isolated_dwelling"] . " " : ""); 		// quartier;
			$return[] = (isset($RG_array["address"]["postcode"]) ? $RG_array["address"]["postcode"] . " " : "") ;												// code postal
			$return[] = $ville; // ville
		}
		/*
		$tabAdress = explode(',', $RG_array["display_name"]);
		$NBAdress = sizeof($tabAdress);
		$indexPays = $NBAdress-1; //pays: France
		$indexNMoinsCP = $NBAdress-2; // CP : 48000
		$indexNMoinsSuPay = $NBAdress-3; // sub pays : France métropolitaine
		$indexNMoinsRegion = $NBAdress-4; // region : Occitanie
		$indexNMoinsDep = $NBAdress-5; // dept  : Lozère
		$indexNMoinsVPref = $NBAdress-6; // prefecteur  : Lozère
		$indexNMoinsVille = $NBAdress-7; // ville  : Lozère
		if ($modeString == true){
			for ($i=0; $i<$NBAdress; $i++){
				if ( $i != $indexPays 
					&& $i != $indexNMoinsCP 
					&& $i != $indexNMoinsSuPay 
					&& $i != $indexNMoinsRegion 
					&& $i != $indexNMoinsDep
					&& $i != $indexNMoinsVPref
					&& $i != $indexNMoinsVille ){
					$return .= " " . $tabAdress[$i];
				}
			}
			$return .= "<br>" . $tabAdress[$indexNMoinsCP]. " " . $tabAdress[$indexNMoinsVille];
		}
		else{
			$return = array();
			$return[0] = "";
			$return[1] = "";
			$return[2] = "";
			for ($i=0; $i<$NBAdress; $i++){
				if ( $i != $indexPays 
					&& $i != $indexNMoinsCP 
					&& $i != $indexNMoinsSuPay 
					&& $i != $indexNMoinsRegion 
					&& $i != $indexNMoinsDep
					&& $i != $indexNMoinsVPref
					&& $i != $indexNMoinsVille ){
					$return[0] .= " " . $tabAdress[$i];
				}
			}
			$return[1] .= $tabAdress[$indexNMoinsCP];
			$return[2] .= $tabAdress[$indexNMoinsVille];
		}*/
	}


	return $return;
}



function import_new_site(){
	global $wpdb;
	$rqt 			 = "SELECT id
						FROM mod17_users
						WHERE id > 3";
	//$rqt 			 = $wpdb->prepare($rqt);
	$list_user = $wpdb->get_results($rqt);
	$currDate = new datetime('NOW');
	$currDate = $currDate->format('Y-m-d H:i:s');

	foreach($list_user as $k => $user){
		$userid = intval($user->id);
		$date_inscrit = get_user_meta($userid, 'agenda_date', true);
		$date_validate = get_user_meta($userid, 'is_validate', true);
		$return = $wpdb->insert(
							'events_inscrit',
							array(
								'user_id' 			=> $userid,
								'event_id' 			=> 1,
								'event_periode_id'	=> 1,
								'date_inscrit' 		=> empty( $date_inscrit) ? $currDate : $date_inscrit->format('Y-m-d H:i:s'),
								'date_update' 		=> empty( $date_inscrit) ? $currDate : $date_inscrit->format('Y-m-d H:i:s'),
								'date_validate' 	=> empty( $date_validate) ? $currDate : $date_validate->format('Y-m-d H:i:s'),
								'date_unaffect' 	=> null,
								'date_delete' 		=> null,
							)
						);
		echo $return;
	}
}

/**
 * recupere les heures d'un benevole pour la certification (pdf et formulaire)
 * @param mixed $idbenevole
 * @param mixed $idEvent
 * @param mixed $idPeriode
 */
function getVolumeHoraire($idbenevole, $idEvent, $idPeriode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idbenevole !== null && $idbenevole !== '') { $idbenevole = (int) $idbenevole; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$dataVolumHoraire = null;
	// remonté automatique
	if (!empty($idbenevole) && !empty($idEvent) && !empty($idPeriode) ) {
		$sqlVolumHoraire = "SELECT
			pc.dateDay, s.name,
			sum(CASE
				WHEN p.horaire_fin IS NULL THEN
					CASE
						WHEN HOUR(p.horaire) < 12 THEN
							TIMESTAMPDIFF(HOUR, p.horaire, CAST(STR_TO_DATE('12:00:00', '%H:%i:%s') AS TIME))
						WHEN HOUR(p.horaire) < 19 THEN
							TIMESTAMPDIFF(HOUR, p.horaire, CAST(STR_TO_DATE('19:00:00', '%H:%i:%s') AS TIME))
						ELSE
							TIMESTAMPDIFF(HOUR, p.horaire, CAST(STR_TO_DATE('00:00:00', '%H:%i:%s') AS TIME))
					END
				ELSE
					TIMESTAMPDIFF(HOUR, p.horaire, p.horaire_fin)
			END) AS hours_diff,
			sum(CASE
				WHEN p.horaire_fin IS NULL THEN
					CASE
						WHEN HOUR(p.horaire) < 12 THEN
							MOD(TIMESTAMPDIFF(MINUTE, p.horaire, CAST(STR_TO_DATE('12:00:00', '%H:%i:%s') AS TIME)), 60)
						WHEN HOUR(p.horaire) < 19 THEN
							MOD(TIMESTAMPDIFF(MINUTE, p.horaire, CAST(STR_TO_DATE('19:00:00', '%H:%i:%s') AS TIME)), 60)
						ELSE
							MOD(TIMESTAMPDIFF(MINUTE, p.horaire, CAST(STR_TO_DATE('00:00:00', '%H:%i:%s') AS TIME)), 60)
					END
				ELSE
					MOD(TIMESTAMPDIFF(MINUTE, p.horaire, p.horaire_fin), 60)
			END) AS minutes_diff
			, round(sum(40*(1+(d.ratio)))) nb_points
			, d.icon mission_icon
			, d.color mission_color
		FROM agenda a 
		INNER JOIN planning p on p.id = a.planningId
		INNER JOIN planning_config pc on pc.id=p.jour
		inner join secteurs_periodes sp on sp.secteur_id = p.secteur
		INNER JOIN game_mission_difficulty d ON d.id =  sp.difficulty_id
		inner join secteurs s on sp.secteur_id = s.id and p.secteur = s.id
		WHERE a.userId= $idbenevole
		and a.event_id = $idEvent
		and a.event_periode_id = $idPeriode
		and sp.event_periode_id = $idPeriode
		and sp.date_delete IS NULL
		and s.is_visible = 1
		and s.date_delete IS NULL
		GROUP By pc.dateDay, s.name
		ORDER by pc.dateDay;
		";
		$dataVolumHoraire = $wpdb->get_results($sqlVolumHoraire);
	}
	return $dataVolumHoraire;
}
