<?php

// [V2] Config_planif_event est chargé par src/Core/Theme.php

/* [V2] ajax_getObjectEdition -> migrée dans src/Ajax/Edition/GetEditionAction.php (contrôle des droits ajouté) */




 
add_action('wp_ajax_BDD_activatePagePublic','ajax_BDD_activatePagePublic');
function ajax_BDD_activatePagePublic() {
	global $wpdb;
	global $current_user;
	$return ='';
	$idEvent = null;
	$idPeriode = null;
	$numLink = null;
	$url_public = "";
	$user_id =  $current_user->ID;

	if (!current_user_can('edit_user', $user_id)) {
		wp_send_json_error([
			'message' => "Erreur: user n'a pas les droits"
			,'statu' => 0
		]);
	}

    $enabled = isset($_POST['pe_public_profile']) && !empty($_POST['pe_public_profile']) ? 1 : 0;
    update_user_meta($user_id, 'pe_public_profile', $enabled);

    if ($enabled) {
        $slug = get_user_meta($user_id, 'pe_public_slug', true);
        if (!$slug) {
            $user = get_userdata($user_id);
            $base_slug = strtolower($user->first_name . '-' . $user->last_name);
            $slug = Config_planif_event::__URL_PROFIL.'/'.pe_generate_unique_slug($base_slug, $GLOBALS['wpdb']->usermeta, 'meta_value', 'user_id', $user_id);
            update_user_meta($user_id, 'pe_public_slug', $slug);
			$url_public = esc_url(home_url('/'. $slug . '/')); 
        }
    }
	else{
		if ( metadata_exists( 'user', $user_id, 'pe_public_slug' ) ) {
			update_user_meta($user_id, 'pe_public_slug', "");
		}
	}
	wp_send_json_success(['message' => $url_public,'statu'	=> 1]);
	wp_die();
}


/**
 * ===========================================================================
 * Requete AJAX pour create_event
 * ===========================================================================
 */


/*
add_action('wp_ajax_BDD_createUser','ajax_BDD_createUser');
add_action('wp_ajax_nopriv_BDD_createUser', 'ajax_BDD_createUser' );
function ajax_BDD_createUser() {
	// initialisation des variables
	global $wpdb;
	$firstname 		= null;
	$lastname 		= null;
	$login 			= null;
	$password 		= null;
	$email 			= null;
	$phoneFixe 		= null;
	$phoneMobile 	= null;
	$adresse 		= null;
	$CP 			= null;
	$ville 			= null;
	// message de retour
	$messageModalIscriptionEmptyContact = '<h4>Il manque des informations ou elles sont mal renseignées.</h4>'
											.'<br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>.'
											.'<br>que vous avez mis au moins un moyen de contact :'
											.'<br>- pour le(s) numéro(s) de téléphone, il faut 10 chiffres'
											.'<br>- votre email soit bien saisie'
											.'<br>Veuillez saisir un créneau sur le calendrier.'
											.'<br> Merci.';
	$messageModalIscriptionError = '<span class="badge text-bg-dark"><h4> Erreur </h4></span><br>La site web a rencontré une erreur.<br>Veuillez refaire svp.';
	$messageModalIscriptionLoginAlready = '<span class="badge text-bg-dark"><h4> Vous avez déjà une compte ! </h4></span><br>Le prénom et nom existe déjà dans la base de donnée.<br>Veuillez ressaisir svp.';
	$messageModalIscriptionEmailAlready = '<span class="badge text-bg-dark"><h4> Vous avez déjà une compte ! </h4></span><br>Votre email existe déjà dans la base de donnée.<br>Veuillez ressaisir svp.';
	$messageModalIscriptionOneDispo = '<span class="badge text-bg-dark"><h4> Manque des informations: </h4></span><br>Pour valider une inscription, il faut au moins une affectation à un secteur de la semaine.<br>Veuillez ressaisir svp.';
	$messageModalIscriptionOk = '<span class="badge text-bg-success"><h4> Félicitation ! </h4></span><br>Inscription Validée';
	$messageModalIscription = null;
	
	if (isset($_REQUEST['firstname']) && !empty($_REQUEST['firstname']) ) {
		$firstname = intval(esc_sql($_REQUEST['firstname']));
	}
	if (isset($_REQUEST['lastname']) && !empty($_REQUEST['lastname']) ) {
		$lastname = intval(esc_sql($_REQUEST['lastname']));
	}
	if (isset($_REQUEST['password']) && !empty($_REQUEST['password']) ) {
		$password = intval(esc_sql($_REQUEST['password']));
	}
	if (isset($_REQUEST['email']) && !empty($_REQUEST['email']) ) {
		$email = intval(esc_sql($_REQUEST['email']));
	}
	if (isset($_REQUEST['phoneFixe']) && !empty($_REQUEST['phoneFixe']) ) {
		$phoneFixe = intval(esc_sql($_REQUEST['phoneFixe']));
	}
	if (isset($_REQUEST['phoneMobile']) && !empty($_REQUEST['phoneMobile']) ) {
		$phoneMobile = intval(esc_sql($_REQUEST['phoneMobile']));
	}
	if (isset($_REQUEST['adresse']) && !empty($_REQUEST['adresse']) ) {
		$adresse = intval(esc_sql($_REQUEST['adresse']));
	}
	if (isset($_REQUEST['CP']) && !empty($_REQUEST['CP']) ) {
		$CP = intval(esc_sql($_REQUEST['CP']));
	}
	if (isset($_REQUEST['ville']) && !empty($_REQUEST['ville']) ) {
		$ville = intval(esc_sql($_REQUEST['ville']));
	}

	if ( !empty($firstname) && !empty($lastname) && !empty($email) 
	// password
	&& isset($_POST['password']) && !empty($_POST['password']) 
	){
		if ( username_exists( $login ) == null) {	// fonction interne à wordpress
			if ( email_exists($email) == false ) {	// fonction interne à wordpress
				$login 			= ft_str_suppr_acc_car_spec( $firstname.'.'. $lastname );
				$userdata = array(
					'user_login' 	=>  $login,
					'user_pass' 	=>  $password, 	//	NULL, When creating a new user, `user_pass` is expected.
					'first_name'	=>  strtolower($firstname),
					'last_name' 	=>  strtoupper($lastname),
					'user_email'    =>  $email,
					'role'    		=>  "benevole"
				);
				$userid = wp_insert_user( $userdata ) ;
				//var_dump( $wpdb->last_query );   	// affiche la derniere rqt sql de wordpress
				
				//On success
				if ( !$wpdb->last_error  && !is_wp_error( $userid ) ) {
					wp_set_password($password, $userid );
				}
				else{
					$messageModalIscription = $messageModalIscriptionError;
				}
			}
			else{
				$messageModalIscription = $messageModalIscriptionEmailAlready;
			}
		}
		else{
			$messageModalIscription = $messageModalIscriptionLoginAlready;
		}

		$wpdb->insert(
			'user_plus',
			array(
				'userIdWP' 			=> $userid,
				'phoneFixe' 		=> $phoneFixe,
				'phoneMobile' 		=> $phoneMobile,
				'Adresse' 			=> $adresse,
				'CodePostal' 		=> $CP,
				'Ville' 			=> $ville
			)
		);
		$messageModalIscription = 0;
	}
	else{
		$messageModalIscription = $messageModalIscriptionEmptyContact;
	}

	echo $messageModalIscription;
	wp_die();

}
*/

/**
 * ===========================================================================
 * Requete AJAX pour admin_config_event
 * ===========================================================================
 */





/**
 * fonction appeler par  admin_ficheBenevoler.php et  admin_fichesecteur.php via le selecteur de benevole
 */
add_action('wp_ajax_getListSelecteurEdition','ajax_getListSelecteurEdition');
function ajax_getListSelecteurEdition() {
    global $wpdb;
	$rowListHTML = "";
	$return = '<li class="list-group-item vide">Aucun(e) édition inscrite</li>';
	$user_info 	 = null;
	$nbAffectation 	 = 0;
	$isValidate  = 0;
	$iconOk  	 = "";
	$listRespId  = array();
	$listPeriode = [];
	$nbPeriode = 0;
	$listBadgeNbInscrit = '';
	$idEvent = null;
	$idPeriode = null;
	$isMutliSelect = 0; // selection simple sinon multiple
	$listBenevoleId = [];
	$idSecteur = null;
	$tempo = null;
	$idPlanning = null;
	$listNbVoeux = [];
	$listBadgeVoeux = "";

	
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	
	
	if (isset($_REQUEST['isMutliSelect']) && !empty($_REQUEST['isMutliSelect']) ) {
		$isMutliSelect = intval(esc_sql($_REQUEST['isMutliSelect']));
	}


	
	if (!empty($idEvent)){

		// recherche des périodes
		//---------------------------------------------
		$rqt = 'SELECT * , ep.date_closed
						, (SELECT COUNT(*) 
							FROM events_inscrit ei 
							WHERE ei.event_id ='.$idEvent.'
								AND ei.event_periode_id = ep.id
								AND ei.date_delete IS NULL 
								AND ei.date_unaffect IS NULL 
							) as NbBenevole
				FROM `event_periode` ep
				WHERE date_delete IS NULL 
				AND  `event_id` = '.$idEvent
				.' ORDER BY date_start DESC';
		$sqlPeriode = $wpdb->get_results($rqt);
		$return = "";
		foreach ($sqlPeriode as $currPeriode) {
			$isClosed 		= !empty($currPeriode->date_closed);
			// nb inscrit
			// ------------------------ 
			$listBadgeNbInscrit = '
				<div class="bagdeNbEvent" >
					<span class="badge text-bg-primary" title="'.$currPeriode->NbBenevole.' inscrits sur ">'
						.$currPeriode->NbBenevole.' inscrit(s)
					</span>&nbsp;
				</div>';
			// nb inscrit
			// ------------------------ 
			$listBadgeClosed = '
				<div class="bagdeNbEvent" >
					<span class="badge badge-'.($isClosed ? 'secondary' : 'success' ).'" title="Edition '.($isClosed ? 'cloturée' : 'ouverte' ).'">
						 '.($isClosed ? 'Close' : 'Ouverte' ).'
					</span>&nbsp;
				</div>';
	
			if ( $isMutliSelect == 0 ) {
				$return .= '<li class="btn list-group-item list-group-item-action align-items-center"
								data-id="'.$currPeriode->id.'" 
								 data-nb-sect=['.$currPeriode->NbBenevole.'] 
								 data-name="'.$currPeriode->name_periode.'"
								 data-is-ok="'.$isClosed.'" 
								 data-closed="'.$isClosed.'" 
								 
								onclick="activeElementOnlySelect(this); resetAllConfigEdition();"
								>
								<div class="d-flex" style="cursor:pointer;">
									<div class="flex-grow-1 text-start text-truncate '.($isClosed ? 'text-secondary' : 'text-primary').'" 
										title="'.$currPeriode->name_periode.'">'
										.($currPeriode->is_visible == 1	|| $currPeriode->link_wish_is_visible == 1		
													? '<i class="fa-solid fa-eye"  title="Edition visible sur la page d\'accueil"></i>&nbsp;' 
													: '<i class="fa-solid fa-eye-slash"  title="Edition caché sur la page d\'accueil"></i>&nbsp;' )
										.$currPeriode->name_periode
									.'</div>'
									.$listBadgeClosed.$listBadgeNbInscrit
								.'</div>
							</li>';
			}
			else{
				$return .= '';
			}
	
	
	
		} // end for de la liste des périodes
	}
	else {
		$return = "";
	}
	echo $return;
	die();
}



 
/* [V2] ajax_BDD_setVisibleHomePage -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */


 
 
/* [V2] ajax_BDD_setIsBlocked -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */



/* [V2] ajax_BDD_isMultiTimeEvent -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */


/* [V2] ajax_BDD_allowAgendaCalendarEmpty -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */



/* [V2] ajax_BDD_allowWishCalendarEmpty -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */



 
/* [V2] ajax_BDD_optionIsDisplayPeriode -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */






/* [V2] ajax_BDD_isAllowEditBenevole -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */





/* [V2] ajax_BDD_isAllowEditResponsable -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */



/* [V2] ajax_BDD_isAllowAccesPageSecteur -> migrée dans src/Ajax/Edition/UpdateEditionOptionAction.php */






add_action('wp_ajax_BDD_deleteEvent','ajax_BDD_deleteEvent');
function ajax_BDD_deleteEvent() {
	global $wpdb;
	global $current_user;
	$return ='';
	$idEvent = null;
	$today = new DateTime();
	$str = '';

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		// [V2] id forcé en int : "5 OR 1=1" passait le contrôle des droits puis supprimait tous les événements
		$idEvent = intval($_REQUEST['idEvent']);
	}

	if (!empty($idEvent) && isCreatorEvent($current_user->ID, intval($idEvent)) ){
		// on desactive les accès : PAS de suppression
		// on desabonne tous les user admin
		//--$return = $wpdb->update('admin_event', 			 array('date_unaffect' => $today->date), array('event_id' => $idEvent));
		//--$return = $wpdb->update('responsables_secteurs', array('date_unaffect' => $today->date), array('event_id' => $idEvent));
		//$ret = $wpdb->delete('mod17_events ', array('ide' => $idEvent));
		//$ret = $wpdb->delete('event_periode ', array('event_id' => $idEvent), array( '%d' ) );
		//$ret = $wpdb->delete('event_periode ', array('event_id' => $idEvent) );

		try{
			// Start Transaction
			$wpdb->query( "START TRANSACTION" );
			$rqt = "delete from mod17_events where ide = $idEvent ";
			$delete = $wpdb->get_row($rqt);
			$rqt = "delete from event_periode where event_id = $idEvent ";
			$delete = $wpdb->get_row($rqt);
			// delete des planning
			$rqt = "SELECT id FROM `planning_config` WHERE `event_id` = $idEvent";
			$listPC = $wpdb->get_results($rqt);
			if (is_array($listPC))
			foreach ($listPC as $key => $value) {
				$rqt = "delete from planning where jour = $value->id ";
				$delete = $wpdb->get_row($rqt);
			}
			$rqt = "delete from planning_config where event_id = $idEvent ";
			$delete = $wpdb->get_row($rqt);
			$rqt = "delete from secteurs where id_event = $idEvent ";
			$delete = $wpdb->get_row($rqt);
			$rqt = "delete from query where event_id = $idEvent ";
			$delete = $wpdb->get_row($rqt);
			// All ok, save the changes
			$wpdb->query( "COMMIT" );
			//$str = esc_url(home_url('index.php/mes-evenements/'));
			$str = admin_url('admin.php?page=mon-compte');
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
		echo $str;
		exit;
		die();
	}
}

add_action('wp_ajax_getHTMLFicheEvent','ajax_getHTMLFicheEvent');
function ajax_getHTMLFicheEvent($idEventParam = null) {
	global $wpdb;
	global $current_user;
	$return ='';
	$idEvent = null;
	
	$HTMLLinkCreator = "";
	$HTMLListAdmin = "";
	$htmlBtEdit = "";
	$htmlBtnAddAdmin = "";
	$htmlBtnSupp = "";
	$ListAdmin = "";
	$card = "";

	if (isset($idEventParam) && !empty($idEventParam) ) {
		$idEvent = intval($idEventParam) ;
	}
	else if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	$isCreator = isCreatorEvent($current_user->ID, $idEvent);
	if (!empty($idEvent) 
	&& (isAdminEvent($current_user->ID, $idEvent) || $isCreator) ){
		$event = getEventCurentUser($idEvent);
		if ( !empty($event) ){
			// recherche du creator event
			//---------------------------------------------
			$rqt = 'SELECT user_id FROM `mod17_events` WHERE `ide` = '.$idEvent;
			$sqlCreator = $wpdb->get_row($rqt);
			if (!empty($sqlCreator)) {
				$user_info = get_userdata( $sqlCreator->user_id );
				$firstname = ucwords((string) $user_info->first_name);
				$lastname = strtoupper((string) $user_info->last_name);
				$color = "";
				$tootip = $firstname." ".$lastname;
				/* pas de sens pr le createur
				if ( isDeleteOrDesinscrit($sqlCreator->user_id, $idEvent) ){
					$firstname = substr($firstname, 0, 2)."...";
					$lastname = substr($lastname, 0, 2)."...";
					$color = "text-warning";
					$tootip = "Le bénévole a supprimé son compte ou s'est désinscrit à votre évènement";
				}*/
				$HTMLLinkCreator = '<a title="'.$tootip.'" class="'.$color.'" href="'
									.admin_url('admin.php?page=benevole_'.$idEvent.'&id='.$sqlCreator->user_id).'" >' 
									.$lastname ." ".$firstname
									."</a>";
			}

			// recherche des user id qui sont admin
			//---------------------------------------------
			$rqt = 'SELECT GROUP_CONCAT(user_id) as listAdminId
					FROM `admin_event` WHERE date_unaffect IS NULL AND `event_id` = '.$idEvent;
			$sqlAdmin = $wpdb->get_row($rqt);
			if(!empty($sqlAdmin) && !empty($sqlAdmin->listAdminId)){
				$listAdmin = explode(",", (string) $sqlAdmin->listAdminId);
				foreach ($listAdmin as $currAdmin) {
					$user_info = get_userdata( $currAdmin );
					$firstname = ucwords((string) $user_info->first_name);
					$lastname = strtoupper((string) $user_info->last_name);
					$color = "";
					$tootip = $firstname." ".$lastname;
					if ( isDeleteOrDesinscrit($currAdmin, $idEvent) ){
						$firstname = substr($firstname, 0, 2)."...";
						$lastname = substr($lastname, 0, 2)."...";
						$color = "text-warning";
						$tootip = "Le bénévole a supprimé son compte ou s'est désinscrit à votre évènement";
					}
					$HTMLListAdmin .= '<a title="'.$tootip.'" class="'.$color.'" href="'
										.admin_url('admin.php?page=benevole_'.$idEvent.'&id='.$currAdmin).'" >' 
										.$lastname." "
										.$firstname
										."</a> <br> ";
				}
			}


			// il y a des inscrit ?
			// ----------------------------------
			$rqtNBInscrit = "SELECT count(*) nb
							FROM `events_inscrit` 
							WHERE `event_id` = $idEvent
							AND date_delete IS NULL";
			$haveInscrit = intval($wpdb->get_row($rqtNBInscrit)->nb) > 0 ? true : false ;

			// préparation des boutons
			$htmlBtEdit = '
			<button class="btn btn-sm btn-info" type="button" onclick="displayModalEditEvent(true)"  >
				<div><i class="fas fa-edit"></i> Modifier</div>
			</button>';
			$htmlBtnAddAdmin = '
			<button class="btn btn-sm btn-info" type="button" onclick="showModalAddAdmin('.$idEvent.', ['.$sqlAdmin->listAdminId.'])">
				<div><i class="fas fa-user-shield"></i> Ajouter un administrateur</div>
			</button>';
			$htmlBtnSupp = '';
			if ($isCreator){
				$htmlBtnSupp = '
				<button class="btn btn-sm btn-danger" type="button" onclick="displayModalDeleteEvent('.$idEvent.')">
					<div><i class="fa-solid fa-trash-can"></i> Supprimer</div>
				</button>';
			}
			$htmlBtnNoSupp = '<div>Ayant des inscrits sur vos manifestations, il n\'est plus possible de supprimer l\'évènement</div>';
			
			$ListAdmin ='
			<div class="alert alert-info" role="alert">
				<div class="row">
					<div class="col-sm-12 text-start" >
						<b>Créateur:</b>
						<span class="col-sm-12 text-start text-break" >'
							.$HTMLLinkCreator
						.'</span>
					</div>
				</div>
				<div class="row">
					<div class="col-sm-12 text-start " >
						<b>Administrateurs:</b>
					</div>
				</div>
				<div class="row">
					<div class="col-sm-12 text-start " >
						<div class="col-sm-12 text-start text-break" >'
							.$HTMLListAdmin
						.'</div>
					</div>
				</div>
			</div>
			';
			// carte 
			$card = '
			<div class="card" style="max-width: none; padding:0px; marging:0px ">
				<div class="card-header '.($event->is_visible == 1 ? '' : 'bg-danger' ).'"> 
					<div class="row ">';
			// gestion du logo
			if (!empty($event->logo_url)){
				$card .= "
				<div class='col-md-1 text-center m-0 p-0'>
					<img title='$event->name' src='$event->logo_url' 
						style=\"max-width:40px;max-height:40px;\" />
				</div>
				<div class='col-md-11'>";
			}
			else{
				$card .= "<div class='col-md-12'>";
			}

			$card .= 		'<div class="d-inline-block text-truncate fw-bolder">'
								.($event->is_visible == 1 ?  '<i class="fa-solid fa-eye"></i> ' : '<i class="fa-solid fa-eye-slash"></i> ')
								.'&nbsp;'.($event->is_visible == 1 ? '' : "<span class='badge text-bg-light'>Privé</span> &nbsp").$event->name.'
							</div> 
							<div class="float-end"> '
								.$htmlBtEdit.' &nbsp; '.$htmlBtnAddAdmin.($haveInscrit ? '' : $htmlBtnSupp).' &nbsp;
								<button class="btn btn-sm btn-info" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDetail" aria-expanded="false" aria-controls="collapseDetail">
									<i class="fa-solid fa-circle-info"></i> Voir les détails
								</button>
							</div> 
						</div>
					</div>
				 </div>

				<div class="collapse" id="collapseDetail">
					<div class="card-body">
						<div class="row">
							<div class="col-md-8">
								<div class="row">
									<div class="col-md-12">
										'.($haveInscrit ? $htmlBtnNoSupp : '').'
										<b><i class="fa fa-globe"></i> Site web</b>:
										<a href="'. ($event->siteweb ? $event->siteweb : '#').'"  target="_blank">'.$event->siteweb.'</a>
										<br>
										<b><i class="fa-solid fa-map-location-dot"></i> Adresse</b>: '.$event->adresse.' '.$event->CP.' '.$event->ville.'
									</div>
								</div>
								<div class="row">
									<div class="col-md-12 border border-secondary rounded m-1 p-2">
									'./* nl2br_html*/ $event->descriptif.'
									</div>
								</div>
							</div>
							<div class="col-md-4 ">
							'.$ListAdmin.'
							</div>
						</div>
					</div><!-- card body -->
			   	</div>
			</div><!-- card -->
			';

			$return = "$card<hr>";
		}
	}
	echo $return;
	if (!isset($idEventParam) ||empty($idEventParam) ) {
		exit;
		die();
	}
}






add_action('wp_ajax_DISPLAY__ToolbarEdition','ajax_DISPLAY__ToolbarEdition');
function ajax_DISPLAY__ToolbarEdition() {
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	$currEvent = getEvent($idEvent);
	$currPeriode = getDataEventPeriode($idEvent, $idPeriode);

	// $urlForm 		= esc_url(home_url( '/index.php/inscription?id='.$idEvent.'&pe='.$idPeriode));
	// $urlFormVoeux 	= esc_url(home_url( '/index.php/inscription-voeux?id='.$idEvent.'&pe='.$idPeriode));
	$urlForm 	  = esc_url(home_url( '/' . $currEvent->slug . '/' . $currPeriode->slug . '/inscription/' ));
	$urlFormVoeux = esc_url(home_url( '/' . $currEvent->slug . '/' . $currPeriode->slug . '/inscription-voeux/' ));



	$isClosed 		= !empty($currPeriode->date_closed);
	$listPeriode    = '
					<div class="row">
						<div class="col-md-12">
							<div class="subtitle">
							Intitulé : '.$currPeriode->name_periode.'
							</div> 
						</div> 
					</div> 

					<div class="row">
						<div class="col-md-6 text-end">
							Ouvert au public du <b>'.ft_dateToFrench($currPeriode->date_start, "l d F Y").' au '.ft_dateToFrench($currPeriode->date_end, "l d F Y")
							.'</b>
						</div>
						<div class="col-md-6 float-end">
				';

				if ($isClosed == false){
					$listPeriode .= 
							'
							<button id="closeOpenP-'.$currPeriode->id.'" class="btn btn-sm btn-info" type="button" onclick="ModalEditEdition()">
								<i class="fas fa-edit"></i> Modifier
							</button>
							<button id="closeOpenP-'.$currPeriode->id.'" class="btn btn-sm btn-info" type="button" onclick="ModalImportEdition('. $currPeriode->id .')">
								<i class="fa-brands fa-stack-overflow"></i> Importer
							</button>
							<button id="closeOpenP-'.$currPeriode->id.'" class="btn btn-sm btn-warning" type="button" onclick="closeOpenPeriode('. $currPeriode->id .')">
								<i class="fa-solid fa-door-closed"></i> Cloturer
							</button>
							<button id="closeOpenP-'.$currPeriode->id.'" class="btn btn-sm btn-danger" type="button" onclick="ModalSuppEdition('. $currPeriode->id .')">
								<i class="fas fa-trash-alt"></i> Supprimer
							</button>
							';
				}
				else{
					$listPeriode .= '<button id="closeOpenP-'.$currPeriode->id.'" class="btn btn-sm btn-success" type="button" onclick="closeOpenPeriode('.$currPeriode->id * -1 .')">
										<i class="fa-solid fa-door-open"></i> Ouvrir
									</button>';
				}
			$listPeriode .= '
						</div><!-- col float btn -->
					</div><!-- row -->

					<div class="card mt-1 mb-3 border border-secondary rounded" style="max-width: none; padding:0px" >
						<h5 class="card-header">
							<i class="fa-solid fa-list-check"></i>
							Liens des formulaires d\'inscription à communiquer
						</h5><!-- card-header -->

				
						<div class="card-body" >
							<div class="row ">
								<div class="col-md-12">
								Vous pouvez demander au bénévole soit de :
								</div>
							</div>
							<div class="row">
								<div class="col-md-12">
									<a href="'.$urlForm.'" class="">
										<i class="fa-solid fa-link"></i> Saisir son agenda :
									</a>l\'intervenant se positionne sur des créneaux horaires, que vous définisez dans "'.getSecteurName($idEvent).'".
								</div>
							</div>
							<div class="row mb-3 ms-3">
								<div class="col-md-2" onclick="navigator.clipboard.writeText(\''.$urlForm.'\');" style="cursor:pointer;">
									<div class="border border-info rounded" >
										&nbsp;Copier <i class="fa-regular fa-copy fa-edit"></i>
									</div>
								</div>

								<div class="col-md-5">
									<div class="form-check form-switch">
										<input type="checkbox" role="switch" class="form-check-input" 
											id="switchAgendaIsVisibleHomePage" '.($currPeriode->is_visible ? 'checked' : '').'
											onclick="setIsVisibleHomePage( Number(jQuery(this).is(\':checked\')), 1 )" >
										<label class="form-check-label" for="switchAgendaIsVisibleHomePage">
											Visible sur la page d\'accueil
										</label>
									</div>
								</div>
								<div class="col-md-5">
									<div class="form-check form-switch">
										<input type="checkbox" role="switch" class="form-check-input" 
											id="switchAgendaIsBlocked" '.($currPeriode->is_blocked ? 'checked' : '').'
											onclick="setIsBlocked( Number(jQuery(this).is(\':checked\')) , 1)" >
										<label class="form-check-label" for="switchAgendaIsBlocked">
											Arrêtez les nouvelles inscriptions.
										</label>
									</div>
								</div>
							</div>
							<hr>
							<div class="row">
								<div class="col-md-12">
									<a href="'.$urlFormVoeux.'" class="">
										<i class="fa-solid fa-link"></i> Saisir ses voeux :
									</a>l\'intervenant se positionne sur des voeux (matin, après-midi, soir) de "'.getSecteurName($idEvent).'", selon les créneaux horaires, que vous définisez dans "'.getSecteurName($idEvent).'".
									L\'agenda des intervenants avec les heures, sera à définir par vous et/ou vos responsables de "'.getSecteurName($idEvent).'".
									<br>Pour le "Mode voeux", pensez à retirer, "Autoriser la modification des agendas par les bénévoles", ci-dessous:
								</div>
							</div>
							<div class="row ms-3">
								<div class="col-md-2"  onclick="navigator.clipboard.writeText(\''.$urlFormVoeux.'\');" style="cursor:pointer;">
									<div class="border border-info rounded" >
										&nbsp;Copier <i class="fa-regular fa-copy fa-edit"></i>
									</div>
								</div>
								
								<div class="col-md-5">
									<div class="form-check form-switch">
										<input type="checkbox" role="switch" class="form-check-input" 
											id="allowWishIsVisibleHomePage"  '.($currPeriode->link_wish_is_visible ? 'checked' : '').'
											onclick="setIsVisibleHomePage( Number(jQuery(this).is(\':checked\')), 2 )" >
										<label class="form-check-label" for="allowWishIsVisibleHomePage">
											Visible sur la page d\'accueil
										</label>
									</div>
								</div>
								<div class="col-md-5">
									<div class="form-check form-switch">
										<input type="checkbox" role="switch" class="form-check-input" 
											id="allowWishIsBlocked" '.($currPeriode->link_wish_is_blocked ? 'checked' : '').'
											onclick="setIsBlocked( Number(jQuery(this).is(\':checked\')), 2)" >
										<label class="form-check-label" for="allowWishIsBlocked">
											Arrêtez les nouvelles inscriptions.
										</label>
									</div>
								</div>
							</div>
						</div><!-- card-body -->
					</div><!-- card -->
		';
	echo $listPeriode;
	if (!isset($idEventParam) ||empty($idEventParam) ) {
		exit;
		die();
	}
}

add_action('wp_ajax_getDataEventTitle','ajax_getDataEventTitle');
function ajax_getDataEventTitle() {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$listAdminId = null;
	$return = -1; // error

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if ( isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent) ){
		$rqt = "SELECT  * FROM mod17_events WHERE ide  = $idEvent";
		$data = $wpdb->get_row($rqt);
		$return = json_encode($data);
	}
	echo $return;
	wp_die();
}



add_action('wp_ajax_BDD_importPeriode','ajax_BDD_importPeriode');
function ajax_BDD_importPeriode() {
	global $wpdb;
	global $current_user;
	$idEvent_src 	= null;
	$idPeriode_src 	= null;
	$idEvent_dest 	= null;
	$idPeriode_dest = null;
	$mode			= 0;
	$copyConfig		= 0;
	$copyTxt		= 0;
	$copyDoc		= 0;
	$copyQ			= 0;
	$return = -1; // error

	if (isset($_REQUEST['idEvent_src']) && !empty($_REQUEST['idEvent_src'])
	&& isset($_REQUEST['idPeriode_src']) && !empty($_REQUEST['idPeriode_src'])  
	&& isset($_REQUEST['idEvent_dest']) && !empty($_REQUEST['idEvent_dest'])  
	&& isset($_REQUEST['idPeriode_dest']) && !empty($_REQUEST['idPeriode_dest']) 
	) {
		$idEvent_src 	= intval(esc_sql($_REQUEST['idEvent_src']));
		$idPeriode_src 	= intval(esc_sql($_REQUEST['idPeriode_src']));
		$idEvent_dest 	= intval(esc_sql($_REQUEST['idEvent_dest']));
		$idPeriode_dest = intval(esc_sql($_REQUEST['idPeriode_dest']));
		
		if (isset($_REQUEST['mode']) && !empty($_REQUEST['mode'])) 	$mode = intval(esc_sql($_REQUEST['mode']));
		if (isset($_REQUEST['copyConfig']) && !empty($_REQUEST['copyConfig'])) $copyConfig = intval(esc_sql($_REQUEST['copyConfig']));
		if (isset($_REQUEST['copyTxt']) && !empty($_REQUEST['copyTxt'])) $copyTxt	= intval(esc_sql($_REQUEST['copyTxt']));
		if (isset($_REQUEST['copyDoc']) && !empty($_REQUEST['copyDoc'])) $copyDoc	= intval(esc_sql($_REQUEST['copyDoc']));
		if (isset($_REQUEST['copyQ']) && !empty($_REQUEST['copyQ'])) 	 $copyQ		= intval(esc_sql($_REQUEST['copyQ']));
	}
	if ( isCreatorEvent($current_user->ID, $idEvent_src) && isCreatorEvent($current_user->ID, $idEvent_dest)
	||  (isAdminEvent($current_user->ID, $idEvent_src) && $idEvent_src == $idEvent_dest)
	){
		if ($copyDoc > 0){
			// uploader
			$upload_dir = wp_upload_dir();
			$tempDirWeb = $upload_dir["baseurl"]."/events/";
			$tempDir 	= $upload_dir["basedir"]."/events/";
			// generate folder Event_periode
			$dirEvent 	= "E$idEvent_dest-".md5("Event$idEvent_dest");
			$dirPeriode = "P$idPeriode_dest-".md5("Event$idEvent_dest---Periode$idPeriode_dest");
			$keyHashDest = "$dirEvent/$dirPeriode";
			// creation du dossier event si pas existant
			$pathEvPer 	= $tempDir.$dirEvent;
			if (!is_dir( $pathEvPer) ){
				mkdir($pathEvPer,0705);
			}
			// creation du dossier DOC event si pas existant dans periode
			$pathEvPer .= "/$dirPeriode";
			if (!is_dir( "$pathEvPer") ){
				mkdir("$pathEvPer", 0705);
			}
			// creation du dossier DOC event si pas existant dans periode
			$pathEvPer .= "/doc";
			if (!is_dir( "$pathEvPer") ){
				mkdir("$pathEvPer", 0705);
			}
			
			$dirEventSrc   = "E$idEvent_src-".md5("Event$idEvent_src");
			$dirPeriodeSrc = "P$idPeriode_src-".md5("Event$idEvent_src---Periode$idPeriode_src");
			$keyHashSrc = "$dirEventSrc/$dirPeriodeSrc";
			$origine = $tempDir."$dirEventSrc/$dirPeriodeSrc/doc" ;
			// si dossier source existant on copie
			if ( is_dir( $origine) ){
				// copie de tous les fichiers
				CopyDir($origine , $pathEvPer);
				// Start Transaction
				try{
					$wpdb->query( "START TRANSACTION" );
					$rqt_insert_doc = "INSERT INTO doc_periode (event_id, event_periode_id,  label, type, doc_url, rang, requis)
										SELECT  $idEvent_dest, $idPeriode_dest, label, type, REPLACE(doc_url, '$keyHashSrc', '$keyHashDest'), rang, requis
										FROM doc_periode
										where event_id = $idEvent_src
										AND event_periode_id = $idPeriode_src";
					$return = $wpdb->get_results($rqt_insert_doc);
					$wpdb->query( "COMMIT" );
				} catch (Exception $ex) {
					//var_dump($ex->getMessage());
					// Error occured, don't save any changes
					$wpdb->query( "ROLLBACK" );
				}
			}

		}
		if ($mode > 0 || $copyConfig > 0 || $copyTxt > 0 || $copyQ > 0){
			$rqt = "CALL CopieEdition($idEvent_src, $idPeriode_src, $idEvent_dest,  $idPeriode_dest, $mode, $copyConfig, $copyTxt, $copyQ); ";
			$return = $wpdb->get_row($rqt);
		}
	}
	echo $return;
	wp_die();
}


/**
 * Ferme et ouvre une periode
 */
add_action('wp_ajax_BDD_closeOpenPeriode','ajax_BDD_closeOpenPeriode');
function ajax_BDD_closeOpenPeriode() {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$listAdminId = null;
	// [V2] heure wordpress au bon format (avant "Y-m-d h:s:m" : heure sur 12h, minutes et secondes inversées)
	$today = current_time('mysql');
	$return = -1; // error

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if ( isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	 ){
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		if ($idPeriode < 0 ){ // si negatif alors on ouvre
			$today = null;
			$idPeriode *= -1;
		}
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			$return = $wpdb->update('event_periode'
							, array('date_closed' => $today)
							, array('id' => $idPeriode));
			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die();
}


add_action('wp_ajax_getHTMLFormEvent','ajax_getHTMLFormEvent');
function ajax_getHTMLFormEvent() {
	global $wpdb;
	global $current_user;
	$return ='';
	$idEvent = null;
	$event = (object) array('name' => ''
							, 'siteweb' => ''
							, 'logo_url' => ''
							, 'is_visible' => 0
							, 'adresse' => ''
							, 'CP' => ''
							, 'ville' => ''
							, 'localisation' => '[45.7713547044504, 3.0844277264462]'	// centre de frande / Clt Ferrant
							, 'zoom' => 5
							, 'descriptif' => '');
	$isNew = true;
	$adresseEvent = '';
	$CPEvent 	  = '';
	$villeEvent   = '';
	$onlyEvent = false;

	$upload_dir = wp_upload_dir();
	$eventpic_default = $upload_dir["baseurl"]."/events/logo.png";

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$isNew = false;
		$isCreator = isCreatorEvent($current_user->ID, $idEvent);
		if (!empty($idEvent) 
		&& (isAdminEvent($current_user->ID, $idEvent) || $isCreator) ){
			$event = getEventCurentUser($idEvent);
		}
	}
	else {
		$nameEvent 	  = isset($_POST['nameEvent']) 	? esc_sql($_POST['nameEvent']) 		: '';
		$siteweb 	  = isset($_POST['siteweb']) 	? esc_sql($_POST['siteweb']) 		: '';
		$statut 	  = isset($_POST['statut']) 	? esc_sql($_POST['statut']) 		: 0;
		$adresseEvent = \PlanifEvent\Security\Request::text('adresseEvent'); // [V2] valeur réaffichée dans le formulaire : pas d'esc_sql
		$CPEvent  	  = isset($_POST['CPEvent']) 	? esc_sql($_POST['CPEvent']) 		: '';
		$villeEvent   = \PlanifEvent\Security\Request::text('villeEvent'); // [V2] idem
		$localisation = isset($_POST['locLat']) && isset($_POST['locLong']) 
						? '['.esc_sql($_POST['locLat']).','.esc_sql($_POST['locLong']).']' 
						: '[45.7713547044504, 3.0844277264462]'; // [V2] des points et pas des virgules, sinon json_decode renvoie null (warning sur le formulaire)
		$zoom   	  = isset($_POST['zoom']) && !empty($_POST['zoom']) ? intval(esc_sql($_POST['zoom']))	: 5;
		$desc 		  = isset($_POST['desc']) 		? esc_sql($_POST['desc']) 			: '';
		$event 		  = (object) array('name' => $nameEvent
									, 'siteweb' 	=> $siteweb
									, 'logo_url'	=> ''
									, 'is_visible' 	=> intval($statut)
									, 'adresse' 	=> $adresseEvent
									, 'CP' 	 		=> $CPEvent
									, 'ville' 	 	=> $villeEvent
									, 'localisation'=> $localisation
									, 'zoom'		=> $zoom
									, 'descriptif'  => $desc);
	}
	
	if (isset($_REQUEST['onlyEvent']) ) {
		$onlyEvent = true;
	}

	if ( !empty($event)  ){
		if ( !isset($event->localisation) || empty($event->localisation) ){
			$event->localisation = '[45.7713547044504, 3.0844277264462]';
			$event->zoom = 5;
		}
		$return = '
		<div class="row">
		<div class="col-md-12">
			<div class="mb-3 row">
				<div class="col-md-3 text-end">
					<span class="badge text-bg-warning">Requis</span>
					<b><label for="nameEvent" class="col-form-label">Nom de l\'évènement: </label></b>
				</div>
				<div class="col-md-8">
					<input type="text" class="form-control" name="nameEvent" id="nameEvent"
						aria-describedby="nameEventHelp" placeholder="Le nom de l\'évènement" value="'.$event->name.'" required>
				</div>
			</div>
			<div class="mb-3 row">
				<div class="col-md-3 text-end">
					<b><label for="eventpic" class="col-md-3 col-form-label">Logo:</label></b>
					<br>
					(50 Mo max, JPEG, JPG, PNG)
				</div>
				<div class="col-md-8 ">
					<input type="file" name="eventpic" id="eventpic"  accept=".jpg,.jpeg,.png" onchange="loadFile(event, \'output\')" >
					<br>
					<div class="hidden alert alert-warning" id="alertImage" role="alert"></div>
					<img id="output" width="200px" src="'.(!empty($event->logo_url) ? $event->logo_url :$eventpic_default).'" 
						style="width:200px;" />
				</div>
			</div>

			<div class="mb-3 row '.(empty($idEvent) ? "hidden" : "").'">
				<div class="col-md-3">
					<b><label for="statut" class=" col-form-label">Visible sur la page d\'accueil:</label></b>
				</div>
				<div class="col-md-9">
					<div class="btn-group btn-group-toggle" data-bs-toggle="buttons">
						<label class="btn btn-info  '.($event->is_visible == 0 ? 'active' : '').'">
							<input type="radio" name="statut" id="isNoVisible" autocomplete="off" value="0" '.($event->is_visible == 0 ? 'checked' : '').'> Non
						</label>
						<label class="btn btn-info '.($event->is_visible == 1 ? 'active' : '').'">
							<input type="radio" name="statut" id="isVisible" autocomplete="off" value="1" '.($event->is_visible == 1 ? 'checked' : '').'> Oui
						</label>
					</div>
					<p>Il vous est conseillé de le publier après avoir définir votre agenda des actions</p>
				</div>
			</div>
			<div class="mb-3 row">
				<div class="col-md-3 text-end">
					<b><label for="nameEvent" class="col-form-label">Site web: </label></b>
				</div>
				<div class="col-md-8">
					<input type="text" class="form-control" name="siteweb"
						aria-describedby="sitewebHelp" placeholder="L\'url de votre évènement (site web ou Facebook ou Instagram, ...)" value="'.$event->siteweb.'">
				</div>
			</div>';
			/*
			<div class="mb-3 row">
				<div class="col-md-3 text-end">
					<b><label for="nameEvent" class="col-form-label">Localisation: </label></b>
					<button type="button" class="btn btn-primary" onclick="displayMapAdresse()" >
					Afficher sur la carte
					</button>
				</div><!-- oninput="displayMapAdresse()" -->
				<div class="col-sm-8" id="inputAdressFull">
					<div class="mb-3 row">
						<div class="col-sm-12">
							<input type="text" class="form-control" name="adresseEvent"  value="'. htmlspecialchars((string) $event->adresse).'"
								 placeholder="Votre adresse">
						</div>
					</div>
					<div class="row">
						<div class="col-sm-3">
							<input type="text" name="CPEvent" class="form-control bfh-phone" value="'. htmlspecialchars((string) $event->CP).'"
								 data-format="ddddd" size=5 placeholder="Le code postal">
						</div>
						<div class="col-sm-9">
							<input type="text" class="form-control" name="villeEvent"  value="'. htmlspecialchars((string) $event->ville).'"
								 placeholder="La ville">
						</div>
					</div>
					<div class="row">
						<b><label for="nameEvent" class="col-form-label">
							Le marqueur bleu sur la carte est déplaçable pour plus de précision.
						</label></b>
					</div>
				</div>
			</div>
			<!--div class="mb-3 row">
				<div class="col-sm-3">
				</div>
				<div class="col-sm-8">
					<select id="listAddrFind" ></select>
				</div>
			</div-->
			<div class="mb-3 row">
				<div class="col-sm-3 ">
					Latitude:<br>
					<input type="number" step="0.00001" class="form-control"  id="locLat" name="locLat"
						 aria-describedby="locHelp" placeholder="" value="'. json_decode(htmlspecialchars((string) $event->localisation))[0] .'" >
					Longitude:<br>
					<input type="number" step="0.00001" class="form-control" id="locLong"  name="locLong"
						 aria-describedby="locHelp" placeholder="" value="'. json_decode(htmlspecialchars((string) $event->localisation))[1] .'" >
					Zoom:<br>
					<input type="number" step="1" class="form-control" id="locZoom"  name="locZoom"
						 aria-describedby="locHelp" placeholder="" value="'. htmlspecialchars((string) $event->zoom).'" >
				</div>
				<div class="col-sm-8">
					<div id="containerMap"></div>
				</div>
			</div>
			*/
ob_start(); // Démarre la mise en tampon de sortie
$__event =$event;
include PE_THEME_DIR . '/views/components/form_map.php'; // Ce fichier sera chargé "dans le tampon"
$return .= ob_get_clean(); // Récupère le contenu du tampon et nettoie


	$return .= '<div class="mb-3 row">
				<div class="col-md-3 text-end">
					<b><label for="desc" class="col-form-label  text-end">Texte de présentation: </label></b>
				</div>
				<div class="col-md-8">
					<textarea class="form-control rich-editor" name="desc" id="desc" rows="4" class="col-md-12" 
					aria-describedby="descHelp"  placeholder="Saisir les explications nécéssaires">'
					.($event->descriptif)
					.'</textarea>
				</div>
			</div>'; // .nl2br_textare($event->descriptif)s
/*
$return .= '<div class="mb-3 row">
    <div class="col-md-3 text-end">
        <b><label for="desc-editor" class="col-form-label text-end">Texte de présentation :</label></b>
    </div>
    <div class="col-md-8">
        <div id="desc-editor">'. wp_kses_post( $event->descriptif ) .'</div>
        <input type="hidden" name="desc" id="desc">
    </div>
</div>';*/

			
			if ( !$onlyEvent ) {
				$return .= '*
				<div class="row">
					<div class="col-md-12">
						<b><label for="desc" class="col-form-label">Vos périodes de manifestation / les éditions de votre évènement</label></b>
					</div>
				</div>
				<div class="mb-3 row">
					<div class="col-sm-12">
					';
				if (!empty($idEvent) ){
					$return .= '<div>Il est impossible de supprimer une période contenant des inscrits</div>';
				}
				else{
					$return .= '
						<div class="">Ajoutez autant d\'édition que vous le désirez. Il en faut au moins une.</div>
						';
				}

				$return .= '
					</div>
				</div>
				<div class="mb-3 row">
					<div class="col-sm-2 ">
						<button type="button" class="btn btn-secondary"  onclick="addPeriodeForm()" >Ajouter</button>
					</div>
				</div>
				<div class="mb-3 row">
					<div class=" col-md-12 ">
					<ul id="containerPeriode" class="list-group sortable-list">
					'.createHTMLFormPeriode($isNew ? null : $idEvent)
					.'
					</ul>
					</div>
				</div>';
			}
		$return .= '
			</div>
		</div>';

	}
	echo $return;
	if (!$isNew){
		exit;
		die();
	}
}


function createHTMLFormPeriode($idEvent){
	global $wpdb;
	global $current_user;
	$currDate = (new DateTime())->format('Y-m-d');
	$currYear = (new DateTime())->format('Y');
	$rowHtml = '';
	if (empty($idEvent)){
		$namePeriode 	= isset($_POST['namePeriode']) ? esc_sql($_POST['namePeriode']) : $currYear;
		$visible 		= isset($_POST['visible']) ? intval(esc_sql($_POST['visible'])) : 0;
		$dateStart 		= isset($_POST['dateStart']) ? esc_sql($_POST['dateStart']) : $currDate;
		$dateEnd 		= isset($_POST['dateEnd']) ? esc_sql($_POST['dateEnd']) : $currDate;
		$comment 		= isset($_POST['comment']) ? esc_sql($_POST['comment']) : '';
		$comment 		= ft_str_suppr_car_spec($comment, '');
		$listEventPeriode = [];
		if (is_array($namePeriode)){
			foreach ($namePeriode as $key => $value) {
				$listEventPeriode[] = (object) array('id' => -1
											, 'name_periode' => $value
											, 'date_start' 	=> $dateStart[$key]
											, 'date_end' 	=> $dateEnd[$key]
											, 'is_visible' 	=> $visible[$key]
											, 'comment' 	=> $comment[$key]
											, 'NbBenevole' => $key > 0 ? 0 : -1); // sert pour afficher le btn de suppression
			}
		}
		else{
			$listEventPeriode = array((object) array('id' => -1
							, 'name_periode' => $namePeriode
							, 'date_start' => $dateEnd
							, 'date_end' => $dateEnd
							, 'is_visible' => $visible
							, 'comment' => $comment
							, 'NbBenevole' => -1) // sert pour afficher le btn de suppression
		);
		}
	}
	else{
		$listEventPeriode = getEventPeriodeCurentUser($idEvent);
	}

	foreach ($listEventPeriode as $key => $periode) {
		$dateS = new DateTime($periode->date_start);
		$dateE = new DateTime($periode->date_end);
		//$rowHtml .=' <li class="btn list-group-item  justify-content-between align-items-center " id="liP_'.$periode->id.'">';
		$rowHtml .='
		<div class="card" style="max-width: none; padding:0px" id="liP_'.$periode->id.'">
  			<div class="card-header">
				<div class="row">
					<div class="col-sm-4">
						<span class="badge text-bg-warning">Requis</span>&nbsp;
						<b><label for="namePeriode" class="col-form-label">Nom de l\'édition:</label></b>
					</div>
					<div class="col-sm-8">
						<input type="text" class="form-control" name="namePeriode[]" id="namePeriode_'.$periode->id.'" aria-describedby="namePeriodeHelp" 
							value="'.$periode->name_periode.'"  required>
						<input type="hidden" name="periodeId[]" value="'.$periode->id.'">
					</div>
				</div>
			</div>
			<div class="card-body" style="padding:0px">
				<div class="mb-3 row">
					<div class="col-md-4 offset-md-1">
						<div class="">
							<span class="badge text-bg-warning">Requis</span>&nbsp;
							<b><label for="dateStart" class="col-form-label">Dates:</label></b>
						</div>
						<div class="row">
							<div class="col-md-12 form-inline">
								Du :&nbsp;<input type="date" class="form-control" name="dateStart[]" id="dateStart_'.$periode->id.'" aria-describedby="dateStartHelp" 
								value='.$dateS->format('Y-m-d').' onChange="ft_inputDateStartEnd(\'#dateStart_'.$periode->id.'\', \'#dateEnd_'.$periode->id.'\');" required>
							</div>
						</div>
						<div class="row">
							<div class="col-md-12 form-inline">
								Au :&nbsp;<input type="date" class="form-control" name="dateEnd[]" id="dateEnd_'.$periode->id.'" aria-describedby="dateEndHelp"
								value='.$dateE->format('Y-m-d').' min="'.$dateS->format('Y-m-d').'" required>
							</div>
						</div>
					</div>
					<div class="col-md-6">
						<div class="">
							<b><label for="comment" class=" col-form-label">Descriptif:</label></b>
						</div>
						<textarea class="form-control" name="comment[]" id="comment_'.$periode->id.'" rows="3" class="col-md-12" 
							aria-describedby="descHelp"  placeholder="Saisir les explications nécéssaires">'.nl2br_textare($periode->comment).'</textarea>
					</div>
				</div><!-- row -->
			';
	$rowHtml .='<div class="card-footer" style="padding:5px">
					<div class="row">';

		// BTM suppression
		if ($periode->NbBenevole == 0){
			/*$rowHtml .=	'<div class="col-md-4 text-center">
							<i class="fas fa-trash-alt " onclick="jQuery(\'#liP_'.$periode->id.'\').remove();"></i>
						</div>';*/
			$rowHtml .=	"<div class=\"col-md-4 text-center\"  onclick=\"jQuery('#liP_".$periode->id."').remove();\">
							<button type=\"button\" class=\"btn btn-sm btn-secondary\" >
								<i class=\"fas fa-trash-alt \" ></i>&nbsp;supprimer l'édition
							</button>
						</div>";
		}
		else{
			/*$rowHtml .=	'<div class="col-md-4 text-center">
							<i class="fas fa-ban"></i>
						</div>'; //'<i class="fas fa-trash-alt-can-slash"></i>';
						*/
			$rowHtml .=	"<div class=\"col-md-4 text-center\" >
							<button type=\"button\" class=\"btn btn-sm btn-outline-secondary\" disabled>
								<i class=\"fas fa-ban \" ></i>&nbsp;supprimer l'édition
							</button>
						</div>";
		}
		// BTM Publier
		if (!empty($idEvent)){
			$rowHtml .='<div class="col-md-4 text-center">
							<h5><span class="badge text-bg-dark">'.$periode->NbBenevole.' inscrit(s)</span></h5>
						</div>
						<div class="col-md-4 text-center">
							<b><label for="statut" class=" col-form-label">Publier:</label></b>
							<div class="btn-group btn-group-toggle" data-bs-toggle="buttons">
								<label class="btn btn-info '.($periode->is_visible == 0 ? 'active' : '').'">
									<input type="radio" name="visible[]" id="isNoVisible" autocomplete="off" value="0" '.($periode->is_visible == 0 ? 'checked' : '').'> Non
								</label>
								<label class="btn btn-info '.($periode->is_visible == 1 ? 'active' : '').'">
									<input type="radio" name="visible[]" id="isVisible" autocomplete="off" value="1" '.($periode->is_visible == 1 ? 'checked' : '').'> Oui
								</label>
							</div>
						</div>';
		}

	$rowHtml .= '
				</div><!-- row btn -->
			</div><!-- card footer -->
		</div><!-- card body -->
		</div>
		';
	}
		

	return $rowHtml;
}

/**
 * recupere le descriptif d'une periode /edition
 */
add_action('wp_ajax_getDescPeriode','ajax_getDescPeriode');
function ajax_getDescPeriode(){
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$idPeriode = null;
	$periode = null;
	$forTextare = false;
	$return = -1; // error

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['forTextare']) ) {
		$forTextare = true;
	}

	if ( !empty($idPeriode) 
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	){
		$return = getDataEventPeriode($idEvent, $idPeriode)->comment;
		//$return = $forTextare ? nl2br_textare($return) : nl2br_html($return);
	}
	echo $return;
	wp_die();
}



/**
 * met a jour le descriptif d'une periode /edition
 */
add_action('wp_ajax_BDD_updateDescPeriode','ajax_BDD_updateDescPeriode');
function ajax_BDD_updateDescPeriode(){
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$idPeriode = null;
	$periode = null;
	$return = -1; // error

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	if ( !empty($idPeriode) 
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	){
		$comment = isset($_POST['periodeDesc']) ? $_POST['periodeDesc'] : '';
		//$comment = esc_sql(stripslashes(htmlentities($comment)));
		$comment = formatRicheEditor_HTML_to_BDD($comment);
		$return = $wpdb->update('event_periode', 
							array(
								'comment'	=> $comment
								, 'date_delete'	=> null
								)
							,
							array('event_id' => $idEvent
								, 'id'		 => esc_sql($idPeriode)
							));
	}
	echo $return;
	wp_die();
}




add_action('wp_ajax_getHTMLFormEditPeriode','ajax_getHTMLFormEditPeriode');
function ajax_getHTMLFormEditPeriode(){
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$idPeriode = null;
	$periode = null;
	$return = -1; // error

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	if ( !empty($idPeriode) 
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	){
		if ( $idPeriode >= 0 ){
			$periode = getDataEventPeriode($idEvent, $idPeriode);
		}
		else{
			$periode = (object)["name_periode" => "", "date_start" => "", "date_end" => ""];
		}
		$dateS = new DateTime($periode->date_start);
		$dateE = new DateTime($periode->date_end);
		//$rowHtml .=' <li class="btn list-group-item  justify-content-between align-items-center " id="liP_'.$periode->id.'">';
		$return ='
				<div class="row mb-3 ">
					<div class="col-sm-4">
						<span class="badge text-bg-warning">Requis</span>&nbsp;
						<b><label for="periodeName" class="col-form-label">Intitulé de l\'édition:</label></b>
					</div>
					<div class="col-sm-8">
						<input type="text" class="form-control" name="periodeName" id="periodeName" aria-describedby="periodeNameHelp" 
							value="'.$periode->name_periode.'"  required>
					</div>
				</div>
				<div class="row">
					<div class="col-sm-4">
						<span class="badge text-bg-warning">Requis</span>&nbsp;
						<b><label for="periodeDateS" class="col-form-label">Dates ouvertes au public:</label></b>
					</div>
					<div class="col-sm-8"">
						<div class="row">
							<div class="col-sm-12">
								<div class="form-inline">
								Du :&nbsp;<input type="date" class="form-control" name="periodeDateS" id="periodeDateS" aria-describedby="dateStartHelp" 
								value='.$dateS->format('Y-m-d').' onChange="ft_inputDateStartEnd(\'#periodeDateS\', \'#periodeDateE\');" required>
								</div><!-- form-inline -->
							</div><!-- col -->
						</div><!-- row -->
						<div class="row">
							<div class="col-sm-12">
								<div class="form-inline">
								Au :&nbsp;<input type="date" class="form-control" name="periodeDateE" id="periodeDateE" aria-describedby="periodeDateEHelp"
								value='.$dateE->format('Y-m-d').' min="'.$dateS->format('Y-m-d').'" required>
						</div><!-- form-inline -->
					</div><!-- col -->
				</div><!-- row -->
		';
	}
	echo $return;
	wp_die();
}


add_action('wp_ajax_BDD_updatePeriode','ajax_BDD_updatePeriode');
function ajax_BDD_updatePeriode() {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$idPeriode = null;
	$periodeName = "Vide";
	$slug_periode = "";
	$periodeDateS = null;
	$periodeDateE = null;
	$periodeVisible = null;
	$periodeDesc = "";
	$return = -1; // error

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	if ( !empty($idPeriode) 
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	){
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			if (isset($_REQUEST['periodeName']) && !empty($_REQUEST['periodeName']) ) {
				$periodeName = $_REQUEST['periodeName'];
				//$periodeName = ft_str_suppr_car_spec($periodeName, '');
				$slug_periode = pe_generate_unique_slug( $periodeName,  'event_periode', 'slug', "event_id", $idEvent, $idPeriode > 0 ? $idPeriode : null); // [V2] id de l'édition pour garder son slug
			}
			if (isset($_REQUEST['periodeDateS']) && !empty($_REQUEST['periodeDateS']) ) {
				$periodeDateS = $_REQUEST['periodeDateS'];
			}
			if (isset($_REQUEST['periodeDateE']) && !empty($_REQUEST['periodeDateE']) ) {
				$periodeDateE = $_REQUEST['periodeDateE'];
			}
			if ( $idPeriode > 0 ){
				$return = $wpdb->update('event_periode', 
									array(
										'name_periode'	=> esc_sql(stripslashes(htmlentities($periodeName) ) )
										, 'slug'		=> $slug_periode
										, 'date_start'	=> esc_sql($periodeDateS)
										, 'date_end'	=> esc_sql($periodeDateE)
										, 'date_delete'	=> null
										)
									,
									array('event_id' => $idEvent
										, 'id'		 => esc_sql($idPeriode)
									));
			}
			// insert
			else{
				$return = $wpdb->insert('event_periode', 
										array('event_id' => $idEvent
											, 'name_periode'=> esc_sql(stripslashes(htmlentities($periodeName) ) )
											, 'slug'		=> $slug_periode
											, 'date_start'	=> esc_sql($periodeDateS)
											, 'date_end'	=> esc_sql($periodeDateE)
											/*, 'comment'		=> ''
											, 'is_visible'	=> 0
											, 'is_blocked'	=> 0
											, 'link_wish_is_visible'	=> 0
											, 'link_wish_is_blocked'	=> 0*/
											, 'date_delete'=> null
										));
			}
			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die();
}


add_action('wp_ajax_BDD_updateAdminEvent','ajax_BDD_updateAdminEvent');
function ajax_BDD_updateAdminEvent() {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$listAdminNew = null;
	$return = -1; // error
	$today = new DateTime();

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['listAdminId']) && !empty($_REQUEST['listAdminId']) ) {
		// [V2] chaque id de la liste devient un nombre, une valeur trafiquée devient 0
		$listAdminNew = array_map('intval', (array) $_REQUEST['listAdminId']); // [V2] ids entiers
		// vide pour vider la liste des admin
	}
	if ( (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	){
		// on recupere les actuels admin
		$rqt = 'SELECT GROUP_CONCAT(user_id) as listAdminId
				FROM `admin_event` WHERE `event_id` = '.$idEvent;
		$retSQL = $wpdb->get_row($rqt);
		$listAdminOld = explode(",", (string) $retSQL->listAdminId);

		// pour ceux deja desabonnées
		$rqt = 'SELECT user_id, date_unaffect
				FROM `admin_event` WHERE `event_id` = '.$idEvent;
		$retSQL = $wpdb->get_results($rqt);

		// on desabonne tous les user admin sans changer la date de ceux desabonnés
        foreach($retSQL as $oldAdmin){
			if ( empty($oldAdmin->date_unaffect) ){
				$return = $wpdb->update('admin_event'
											, array('date_unaffect' => current_time('mysql')) // [V2] avant "Y-m-d h:s:m" : date fausse
											, array('event_id' => $idEvent, 'user_id' => $oldAdmin->user_id));
			}
		}
		// on abonne les nouveaux et anciens
        foreach($listAdminNew as $newAdminId){
			// ancien
			if (in_array($newAdminId, $listAdminOld) ){
            	$return = $wpdb->update('admin_event', 
									array('date_unaffect'=>null)
									,
									array('event_id' => $idEvent
										, 'user_id'=>esc_sql($newAdminId)
									));

			}
			// nouveau
			else{
            	$return = $wpdb->insert('admin_event', 
										array('event_id' => $idEvent
											, 'date_admin'=> current_time('mysql') // [V2] avant "Y-m-d h:s:m" : date fausse
											, 'user_id'=>esc_sql($newAdminId)
										));
			}
        }
	}
	echo $return;
	wp_die();
}



add_action('wp_ajax_BDD_UpdateEventConfig','ajax_BDD_UpdateEventConfig');
function ajax_BDD_UpdateEventConfig($isNoAjax = null) {
	global $wpdb;
	global $current_user;
	$return = -1; // error
	$idEvent = null;
	$name = null;
	$slug_event = null;
	$siteweb = null;
	$adresseEvent = null;
	$CPEvent = null;
	$villeEvent = null;
	$descriptif = null;
	$isVisible = 0;
	$listPeriodeId = null;
	$periodeName = null;
	$periodeDateS = null;
	$periodeDateE = null;
	$periodeVisible = null;
	$periodeDesc = null;
	$periodeIsOK = true;
	$today = new DateTime();

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['name']) && !empty($_REQUEST['name']) ) {
		$name = esc_sql(stripslashes(htmlentities((string) $_REQUEST['name'])));
		//$name = ft_str_suppr_car_spec($name, '');
		$slug_event = pe_generate_unique_slug($name,  'mod17_events', 'slug', "ide", $idEvent);
	}
	if (isset($_REQUEST['siteweb']) && !empty($_REQUEST['siteweb']) ) {
		$siteweb = esc_sql($_REQUEST['siteweb']);
	}
	if (isset($_REQUEST['adresseEvent']) && !empty($_REQUEST['adresseEvent']) ) {
		// [V2] esc_sql retiré : update()/insert() échappe déjà, chaque enregistrement ajoutait des \ (Saint-Chély-d\'Apcher)
		$adresseEvent = str_replace('\\', '', \PlanifEvent\Security\Request::text('adresseEvent'));
	}
	if (isset($_REQUEST['CPEvent']) && !empty($_REQUEST['CPEvent']) ) {
		$CPEvent = esc_sql($_REQUEST['CPEvent']);
	}
	if (isset($_REQUEST['villeEvent']) && !empty($_REQUEST['villeEvent']) ) {
		$villeEvent = str_replace('\\', '', \PlanifEvent\Security\Request::text('villeEvent')); // [V2] idem adresse
	}
	if (isset($_REQUEST['localisation']) && !empty($_REQUEST['localisation']) ) {
		$localisation = esc_sql($_REQUEST['localisation']);
	}
	if (isset($_REQUEST['zoom']) && !empty($_REQUEST['zoom']) ) {
		$zoom = intval(esc_sql($_REQUEST['zoom']));
	}
	if (isset($_REQUEST['descriptif']) ) {
		$descriptif = formatRicheEditor_HTML_to_BDD($_REQUEST['descriptif']);
	}
	if (isset($_REQUEST['isVisible']) ) {
		$isVisible = intval(esc_sql($_REQUEST['isVisible']));
	}

	//update event
	if ( !empty($idEvent) && !empty($name) 
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)) ){
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			$return = $wpdb->update( "mod17_events"
									, array(
										'name' 			 => $name
										, 'slug' 	 	 => $slug_event
										, 'siteweb' 	 => $siteweb
										, 'adresse' 	 => $adresseEvent
										, 'CP' 			 => intval($CPEvent)
										, 'ville' 		 => $villeEvent
										, 'localisation' => $localisation
										, 'zoom' 		 => intval($zoom)
										, 'descriptif'	 => $descriptif 
										, 'is_visible' 	 => intval($isVisible )
									) 
									, array( 'ide' 	=> $idEvent)
									);
			if ($return === false) {
				echo "Erreur SQL : " . $wpdb->last_error;
			}

			// gestion de l'image : on met a jour s'il ya dy changement
			$logo_url = "";
			if ( !empty($_FILES['eventpic']) ) {
				$logo_url = add_or_update_logo_event($idEvent, 'eventpic');
				$return = $wpdb->update( "mod17_events"
										, array( 'logo_url' => $logo_url) 
										, array( 'ide' 		=> $idEvent)
										);
			}

			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die();
}




add_action('wp_ajax_BDD_CUD_EventConfig','ajax_BDD_CUD_EventConfig');
function ajax_BDD_CUD_EventConfig($isNoAjax = null) {
	global $wpdb;
	global $current_user;
	$return = -1; // error
	$idEvent = null;
	$name = null;
	$slug_event = null;
	$slug_periode = null;
	$siteweb = null;
	$adresseEvent = null;
	$CPEvent = null;
	$villeEvent = null;
	$descriptif = null;
	$isVisible = 0;
	$listPeriodeId = null;
	$periodeName = null;
	$periodeDateS = null;
	$periodeDateE = null;
	$periodeVisible = null;
	$periodeDesc = null;
	$periodeIsOK = true;
	$idEventNew = null;
	$today = new DateTime();

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['name']) && !empty($_REQUEST['name']) ) {
		$name = esc_sql(stripslashes(htmlentities((string) $_REQUEST['name'])));
		$slug_event = pe_generate_unique_slug($name, 'mod17_events', 'slug', "ide", $idEvent);
			
		//$name = ft_str_suppr_car_spec($name, '');
	}
	if (isset($_REQUEST['siteweb']) && !empty($_REQUEST['siteweb']) ) {
		$siteweb = esc_sql($_REQUEST['siteweb']);
	}
	if (isset($_REQUEST['adresseEvent']) && !empty($_REQUEST['adresseEvent']) ) {
		// [V2] esc_sql retiré : update()/insert() échappe déjà, chaque enregistrement ajoutait des \ (Saint-Chély-d\'Apcher)
		$adresseEvent = str_replace('\\', '', \PlanifEvent\Security\Request::text('adresseEvent'));
	}
	if (isset($_REQUEST['CPEvent']) && !empty($_REQUEST['CPEvent']) ) {
		$CPEvent = esc_sql($_REQUEST['CPEvent']); 
		$CPEvent = substr($CPEvent, 0, 5);
	}
	if (isset($_REQUEST['villeEvent']) && !empty($_REQUEST['villeEvent']) ) {
		$villeEvent = str_replace('\\', '', \PlanifEvent\Security\Request::text('villeEvent')); // [V2] idem adresse
	}
	if (isset($_REQUEST['localisation']) && !empty($_REQUEST['localisation']) ) {
		$localisation = esc_sql($_REQUEST['localisation']);
		$localisation = "[$localisation]";
		$localisation = (empty($localisation)  || $localisation == "," ? "[,]" : $localisation);
	}
	if (isset($_REQUEST['zoom']) && !empty($_REQUEST['zoom']) ) {
		$zoom = intval(esc_sql($_REQUEST['zoom']));
	}
	if (isset($_REQUEST['descriptif']) ) {
		$descriptif = esc_sql(stripslashes(htmlentities((string) $_REQUEST['descriptif']))); // addslashes
		//$descriptif = ft_str_suppr_car_spec($descriptif, '');
	}
	if (isset($_REQUEST['isVisible']) ) {
		$isVisible = intval(esc_sql($_REQUEST['isVisible']));
	}
	if (isset($_REQUEST['periodeId']) && !empty($_REQUEST['periodeId']) ) {
		$listPeriodeId = esc_sql($_REQUEST['periodeId']);
		if (!is_array($listPeriodeId))
			$listPeriodeId = explode(",", $listPeriodeId);
	}
	if (isset($_REQUEST['periodeName']) && !empty($_REQUEST['periodeName']) ) {
		$periodeName = $_REQUEST['periodeName'];
		if (!is_array($periodeName)){
			$periodeName = explode(",", $periodeName);
		}
		//$periodeName = ft_str_suppr_car_spec($periodeName, '');
		// [V2] slug calculé plus bas, pour chaque édition : ici $periodeName est un tableau, php 8 plantait (TypeError)
	}
	if (isset($_REQUEST['periodeDateS']) && !empty($_REQUEST['periodeDateS']) ) {
		$periodeDateS = $_REQUEST['periodeDateS'];
		if (!is_array($periodeDateS))
			$periodeDateS = explode(",", $periodeDateS);
	}
	if (isset($_REQUEST['periodeDateE']) && !empty($_REQUEST['periodeDateE']) ) {
		$periodeDateE = $_REQUEST['periodeDateE'];
		if (!is_array($periodeDateE))
			$periodeDateE = explode(",", $periodeDateE);
	}
	if (isset($_REQUEST['periodeVisible']) && !empty($_REQUEST['periodeVisible']) ) {
		$periodeVisible = $_REQUEST['periodeVisible'];
		if (!is_array($periodeVisible))
			$periodeVisible = explode(",", $periodeVisible);
	}
	if (isset($_REQUEST['periodeDesc']) && !empty($_REQUEST['periodeDesc']) ) {
		$periodeDesc = $_REQUEST['periodeDesc'];
		if (!is_array($periodeDesc))
			$periodeDesc = explode(",", $periodeDesc);
	}

	
	// controle des dates et valeurs requis des periodes
	if ( !empty($listPeriodeId) && is_array($listPeriodeId) && count($listPeriodeId)>0){
		foreach($listPeriodeId as $k => $pId){
			if ( is_array($periodeName) && count($periodeName)>$k && !empty($periodeName[$k])
			&&  is_array($periodeDateS) && count($periodeDateS)>$k && !empty($periodeDateS[$k])
			&&  is_array($periodeDateE) && count($periodeDateE)>$k && !empty($periodeDateE[$k]) ){
				$dateS = new DateTime($periodeDateS[$k]);
				$dateE = new DateTime($periodeDateE[$k]);
				if ( $dateS > $dateE){
					$periodeIsOK = false;
				}
			}
			else{
				$periodeIsOK = false;
			}
		}
	}
	else{
		$periodeIsOK = false;
	}
	// Start Transaction
	try{
		$wpdb->query( "START TRANSACTION" );
		if ( $periodeIsOK && !empty($current_user->ID)){
			// new event
			if ( empty($idEvent) ){
				$return = $wpdb->insert( "mod17_events"
										, array(
											'name' 			 => $name
											, 'slug' 	 	 => $slug_event
											, 'siteweb' 	 => $siteweb
											, 'adresse' 	 => $adresseEvent
											, 'CP' 			 => $CPEvent
											, 'ville' 		 => $villeEvent
											, 'localisation' => $localisation
											, 'zoom' 		 => $zoom
											, 'user_id'		 => $current_user->ID 
											, 'descriptif'	 => $descriptif 
											, 'is_visible' 	 => $isVisible 
										));
				if ($return){
					$idEventNew = $wpdb->insert_id;
					
					// gestion de l'image
					$logo_url = "";
					if ( !empty($_FILES['eventpic']) ) {
						$logo_url = add_or_update_logo_event($idEventNew, 'eventpic');
						$return = $wpdb->update( "mod17_events"
												, array('logo_url' 	=> $logo_url) 
												, array( 'ide' 		=> $idEventNew)
												);
					}
					foreach($listPeriodeId as $k => $pId){
						// [V2] un slug par édition, unique dans l'événement
						$slug_periode = pe_generate_unique_slug($periodeName[$k] ?? 'edition', 'event_periode', 'slug', 'event_id', $idEventNew);
						$return = $wpdb->insert('event_periode', 
												array('event_id' 	=> $idEventNew
													, 'name_periode'=> (is_array($periodeName) && count($periodeName)>$k ? esc_sql(stripslashes(htmlentities((string) $periodeName[$k]))) : "Nom vide")
													, 'slug' 	 	=> $slug_periode
													, 'comment'		=> (is_array($periodeDesc) && count($periodeDesc)>$k ? esc_sql(stripslashes(htmlentities((string) $periodeDesc[$k]))) : null )
													, 'is_visible'	=> (is_array($periodeVisible) && count($periodeVisible)>$k ? esc_sql($periodeVisible[$k]) : 0)
													, 'date_start'	=> (is_array($periodeDateS) && count($periodeDateS)>$k ? esc_sql($periodeDateS[$k]) : $today->date)
													, 'date_end'	=> (is_array($periodeDateE) && count($periodeDateE)>$k ? esc_sql($periodeDateE[$k]) : $today->date)
													, 'date_delete'	=> null
												));

					}
					$return = admin_url('admin.php?page=config_'.$idEventNew);
				}
				else{
					$err = $wpdb->last_error;
					$return = admin_url('');
				}

			}
			//update event
			else if ( !empty($name)
			&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)) ){
				// gestion de l'image
				$logo_url = "";
				if ( !empty($_FILES['eventpic']) ) {
					$logo_url = add_or_update_logo_event($idEventNew, 'eventpic');
				}
				$return = $wpdb->update( "mod17_events"
										, array(
											'name' 			 => $name
											, 'siteweb' 	 => $siteweb
											, 'logo_url' 	 => $logo_url
											, 'adresse' 	 => $adresseEvent
											, 'CP' 			 => $CPEvent
											, 'ville' 		 => $villeEvent
											, 'localisation' => $localisation
											, 'zoom' 		 => $zoom
											, 'descriptif'	 => $descriptif 
											, 'is_visible' 	 => $isVisible 
										) 
										, array( 'ide' 	=> $idEvent)
										);
				// gestion des periodes
				// ---------------------------------------------------------
				// on recupere les actuels periodes non delete meme avec inscription (on remet à jour apres FUAX => AND id NOT IN (SELECT DISTINCT event_periode_id FROM events_inscrit))
				$rqt = 'SELECT GROUP_CONCAT(id) as list
						FROM `event_periode` WHERE date_delete IS NULL 
						AND `event_id` = '.$idEvent;
				$retSQL = $wpdb->get_row($rqt);
				$listPeriodeOld = explode(",", (string) $retSQL->list);

				// on desabonne tous les user admin
				$return = $wpdb->update('event_periode', array('date_delete' => $today->format("Y-m-d h:m:s")), array('event_id' => $idEvent));
				// on abonne les nouveaux et anciens
				foreach($listPeriodeId as $k => $pId){
					// ancien
					if (in_array($pId, $listPeriodeOld) ){
						$return = $wpdb->update('event_periode', 
											array(
												'name_periode'=> (is_array($periodeName) && count($periodeName)>$k ?  esc_sql(stripslashes(htmlentities((string) $periodeName[$k]))) : "Nom vide")
												, 'comment'=> (is_array($periodeDesc) && count($periodeDesc)>$k ?  esc_sql(stripslashes(htmlentities((string) $periodeDesc[$k]))) : null )
												, 'is_visible'=> (is_array($periodeVisible) && count($periodeVisible)>$k ? esc_sql($periodeVisible[$k]) : 0)
												, 'date_start'=> (is_array($periodeDateS) && count($periodeDateS)>$k ? esc_sql($periodeDateS[$k]) : $today->date)
												, 'date_end'=> (is_array($periodeDateE) && count($periodeDateE)>$k ? esc_sql($periodeDateE[$k]) : $today->date)
												, 'date_delete'=> null
												)
											,
											array('event_id' => $idEvent
												, 'id'=>esc_sql($pId)
											));

					}
					// nouveau
					else{
						$return = $wpdb->insert('event_periode', 
												array('event_id' => $idEvent
													, 'slug' => pe_generate_unique_slug($periodeName[$k] ?? 'edition', 'event_periode', 'slug', 'event_id', $idEvent) // [V2] manquait
													, 'name_periode'=> (is_array($periodeName) && count($periodeName)>$k ? esc_sql(stripslashes(htmlentities((string) $periodeName[$k]))) : "Nom vide")
													, 'comment'=> (is_array($periodeDesc) && count($periodeDesc)>$k ? esc_sql(stripslashes(htmlentities((string) $periodeDesc[$k]))) : null )
													, 'is_visible'=> (is_array($periodeVisible) && count($periodeVisible)>$k ? esc_sql($periodeVisible[$k]) : 1)
													, 'date_start'=> (is_array($periodeDateS) && count($periodeDateS)>$k ? esc_sql($periodeDateS[$k]) : $today->date)
													, 'date_end'=> (is_array($periodeDateE) && count($periodeDateE)>$k ? esc_sql($periodeDateE[$k]) : $today->date)
													, 'date_delete'=> null
												));
					}
				}

			}
			$wpdb->query( "COMMIT" );
		}
		else{
			$wpdb->query( "ROLLBACK" );
			$return = -1;
		}
	} catch (Exception $ex) {
		//var_dump($ex->getMessage());
		// Error occured, don't save any changes
		$wpdb->query( "ROLLBACK" );
	}



	if ( empty($isNoAjax) ){
		echo $return;
		exit;
		die();
	}
	else{
		return $return;
	}
}

add_action('wp_ajax_BDD_DeletePeriode','ajax_BDD_DeletePeriode');
function ajax_BDD_DeletePeriode() {
	global $wpdb;
	global $current_user;
	$return = -1; // error
	$today = new DateTime();
	
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));

		if (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent) ){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				$return = $wpdb->update('event_periode'
									, array('date_delete' => $today->format("Y-m-d h:m:s"))
									, array('id' => $idPeriode, 'event_id' => $idEvent));
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
	}

	echo $return;
	wp_die();
}

 
add_action('wp_ajax_getDayConfig','ajax_getDayConfig');
function ajax_getDayConfig() {
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {

		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		
		echo createListDayPlanningConfig($idEvent, $idPeriode);
	}
	wp_die();
}

/***
 * @return le tableau HTML avec les jours et les selecteurs d'heures
 * @param idEvent
 */
function createListDayPlanningConfig($idEvent, $idPeriode){
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	global $current_user;
	$secteur_name = htmlspecialchars(getSecteurName($idEvent), ENT_QUOTES);

	$return = "<li class='btn list-group-item list-group-item-action d-flex justify-content-between align-items-center fw-bold' >0 jour</li>";

	if (!empty($idEvent) && !empty($idPeriode)
	&&  (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	){
		$isClose= isPeriodeOfEventClose($idEvent, $idPeriode);
		$rqt 	= "SELECT  pc.id, pc.label_jour, pc.color_day, pc.ordre, pc.dateDay, pc.is_visible
						, (select Min(ordre) FROM planning_config WHERE event_id = $idEvent and event_periode_id = $idPeriode) min_rang
						, (select Max(ordre) FROM planning_config WHERE event_id = $idEvent and event_periode_id = $idPeriode) max_rang
						, (SELECT Group_concat(concat(\"- \", s.name) ORDER BY s.name  SEPARATOR \"\n\")
							FROM secteurs s
							WHERE s.id in (SELECT DISTINCT secteur FROM planning p WHERE p.jour=pc.id)
							AND s.date_delete IS NULL
							) as ListNameSecteur 
					FROM planning_config pc
					WHERE pc.event_id = $idEvent
					and pc.event_periode_id = $idPeriode
					ORDER BY ordre;"; 
		//$rqt 			 = $wpdb->prepare($rqt);
		$planning_config = $wpdb->get_results($rqt);

		if ( $planning_config != null){
			$return = "";
			if ( $isClose ){ // edition cloturée
				foreach ($planning_config as $currDayConfig) {
					$nbSecteur = count(explode("\n", (string) $currDayConfig->ListNameSecteur));
					$listNameSecteur_local = htmlspecialchars(html_entity_decode((string) $currDayConfig->ListNameSecteur, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
					$upRang   = intval($currDayConfig->ordre)-1;
					$downRang = intval($currDayConfig->ordre)+1;
					$return .= "<li class='btn list-group-item list-group-item-action d-flex justify-content-between align-items-center'>
								<div style='color:$currDayConfig->color_day' class='col-md-9 text-start text-break '>
									<span class=''>"
										.($currDayConfig->is_visible == 1			
											? "<i class='fa-solid fa-eye'></i>&nbsp;" 
											: "<i class='fa-solid fa-eye-slash'></i>&nbsp;" )
											.
										"</span>&nbsp;&nbsp;
									<span class='badge text-bg-secondary'>".ft_dateToFrench($currDayConfig->dateDay, "d F Y")."</span>
									<b class='' >$currDayConfig->label_jour</b>
								</div>
									<div class='col-md-2 float-end text-end' >
										<span class='badge text-bg-secondary' title='Nombre de $secteur_name sur ce jour :\n$listNameSecteur_local' >
										$nbSecteur
										</span>
										&nbsp;
										<i class='fas fa-ban'></i>s
									</div>
								</li>";
				}
			}
			else{
				foreach ($planning_config as $currDayConfig) {
					$nbSecteur = count(explode("\n", (string) $currDayConfig->ListNameSecteur));
					$listNameSecteur_local = htmlspecialchars(html_entity_decode((string) $currDayConfig->ListNameSecteur, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
					$upRang   = intval($currDayConfig->ordre)-1;
					$downRang = intval($currDayConfig->ordre)+1;
					$return .= "<li class='btn list-group-item list-group-item-action d-flex justify-content-between align-items-center'
								data-id='$currDayConfig->id'
								data-name='$currDayConfig->label_jour' 
								data-date-day='$currDayConfig->dateDay' 
								data-color-day='$currDayConfig->color_day' 
								data-is-visible='$currDayConfig->is_visible'
								>
								<div style='cursor:pointer;color:$currDayConfig->color_day' class='col-md-9 text-start text-break '>
									<span class=''>"
										.($currDayConfig->is_visible == 1			
											? "<i class='fa-solid fa-eye' 
											onclick='displayModalEditAddDay($currDayConfig->id)'></i>&nbsp;" 
											: "<i class='fa-solid fa-eye-slash' 
											onclick='displayModalEditAddDay($currDayConfig->id)'></i>&nbsp;" )
											.($currDayConfig->ordre == $currDayConfig->min_rang || 	 $currDayConfig->min_rang == $currDayConfig->max_rang		
												? "&nbsp;&nbsp;&nbsp;&nbsp;" 
												: "<i class='fa-solid fa-arrow-up'  
												 	onclick='moveList(1, $currDayConfig->id, $currDayConfig->ordre, $upRang)'></i>&nbsp;")
											.($currDayConfig->ordre == $currDayConfig->max_rang || 	 $currDayConfig->min_rang == $currDayConfig->max_rang	
												? "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;" 
												: "<i class='fa-solid fa-arrow-down' 
													onclick='moveList(1, $currDayConfig->id, $currDayConfig->ordre, $downRang)'></i>&nbsp;").
										"</span>&nbsp;&nbsp;
									<span onclick='displayModalEditAddDay( $currDayConfig->id)'>
										<i class='fa-solid fa-edit '></i>
										<span class='badge text-bg-secondary'>".ft_dateToFrench($currDayConfig->dateDay, "d F Y")."</span>
										<b class='' >$currDayConfig->label_jour</b>
									</span>
								</div>
								".
								($nbSecteur > 0 
								? "<div class='col-md-2 float-end text-end'>
										<span class='badge text-bg-secondary' style='cursor:pointer;' 
											onclick='displayModalEditAddDay( $currDayConfig->id)'
											title='Nombre de $secteur_name sur ce jour:\n$listNameSecteur_local' >
										$nbSecteur
										</span>
										&nbsp;
										<i class='fas fa-ban'></i>
									</div>" 
								: "<div class='col-md-2 float-end text-end'>
										<span class='badge text-bg-warning' style='cursor:pointer;'
											onclick='displayModalEditAddDay( $currDayConfig->id)'
											title='Nombre de $secteur_name sur ce jour' >
											0
										</span>&nbsp;
										<i class='fas fa-trash-alt' style='cursor:pointer;' onclick='deleteDay( $currDayConfig->id)'></i>
									</div>"
								)
								."
							</li>";
				}
			}
		}
		$return .= '';
	}
	return $return;
}

add_action('wp_ajax_BDD_CUD_DayConfig','ajax_BDD_CUD_DayConfig');
function ajax_BDD_CUD_DayConfig() {
	global $wpdb;
	global $current_user;
	$return = -1; // error
	$idDay = null;
	$name = null;
	$dateDay = null;
	$colorDay = null;

	if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ) {
		$idDay = intval(esc_sql($_REQUEST['id']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['name']) && !empty($_REQUEST['name']) ) {
		$name = esc_sql(stripslashes(htmlentities((string) $_REQUEST['name'])));
		//$name = ft_str_suppr_car_spec($name, '');
	}
	if (isset($_REQUEST['dateDay']) && !empty($_REQUEST['dateDay']) ) {
		$dateDay = esc_sql($_REQUEST['dateDay']);
	}
	if (isset($_REQUEST['colorDay']) ) {
		$colorDay = esc_sql($_REQUEST['colorDay']);
	}
	if (isset($_REQUEST['isVisible']) ) {
		$isVisible = intval(esc_sql($_REQUEST['isVisible']));
	}
	
	if (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)
	&& !isPeriodeOfEventClose($idEvent, $idPeriode)){
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			// si nouveau => CREATE
			if (empty($idDay) || $idDay == 0 ){
				$return = $wpdb->insert( "planning_config", array( 'event_id' 		=> $idEvent
															, 'event_periode_id' 	=> $idPeriode
															, 'label_jour' 			=> $name
															, 'color_day' 			=> $colorDay
															, 'dateDay' 			=> $dateDay 
															, 'is_visible' 			=> $isVisible 
															) );
				//gestion du rang du nouveau => on prende le max +1
				if ($return){
					$rqt_max = "SELECT  max(ordre) max
								FROM planning_config
								WHERE event_id = $idEvent
								and event_periode_id = $idPeriode";
					$pc_ordre_max = $wpdb->get_results($rqt_max);
					if ( $pc_ordre_max != null ){
						$newrang =  intval($pc_ordre_max[0]->max)+1;
						$return = $wpdb->update("planning_config", array('ordre' => $newrang), array('id' => $wpdb->insert_id) );
					}
				}
			}
			// sinon ancien => UPDATE
			else if ($idDay > 0){
				// si update du classement
				if (isset($_REQUEST['newRang']) //&& !empty($_REQUEST['newRang']) => attention 0 s'est empty
				&& isset($_REQUEST['oldRang']) ){//&& !empty($_REQUEST['oldRang']) ) {
					$newrang = intval(esc_sql($_REQUEST['newRang']));
					$oldrang = intval(esc_sql($_REQUEST['oldRang']));
					// on recherche celui qui à l'rang en vigueur pour lui mettre +/-1 avant l'udpate
					$rqt_curr_ordre = "SELECT id
										FROM planning_config
										WHERE ordre = $newrang
										and event_id = $idEvent
										and event_periode_id = $idPeriode
										ORDER BY ordre";
					$pc_id = $wpdb->get_results($rqt_curr_ordre);
					if ( $pc_id != null ){
						$return = $wpdb->update( "planning_config", array('ordre' => $oldrang), array('id' => $pc_id[0]->id) );
					}
					$return = $wpdb->update( "planning_config", array('ordre' => $newrang), array('id' => $idDay) );
				}
				// sinon update de tout
				else{
					$return = $wpdb->update( "planning_config", array( 'label_jour' => $name
					, 'color_day' => $colorDay
					, 'dateDay' => $dateDay 
					, 'is_visible' => $isVisible 
					), array( 'id' => $idDay  ) );
				}
			}
			// si négatif => DELETE
			else if ($idDay < 0){
				// ANTIHACK :on controle s'il n'y a pas de planning sur ce jour ... au cas ou ...
				$rqt = 'SELECT count(*) as nb FROM planning WHERE jour='.$idDay*-1;
				$nbPlanning = $wpdb->get_results($rqt);
				if (empty($nbPlanning) || $nbPlanning->nb ==0 ){
					$return = $wpdb->delete('planning_config', array('id'=>$idDay*-1));
				}
				else{
					$return = -1; // error
				}
			}
			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die();
}





add_action('wp_ajax_BDD_R_getQueryConfig','ajax_BDD_R_getQueryConfig');
function ajax_BDD_R_getQueryConfig() {
	global $wpdb;
	global $current_user;
	$return = ''; //-1; // error
	$idEvent = null;
	$idPeriode = null;

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	if ( !empty($idEvent)
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)) ){
		// cas ou pas id periode
		if (empty($idPeriode) || $idPeriode < 0 ){
			$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
		}

		// on prend les questions non supprimées
		$rqt 			 = "SELECT  id, label, label_sumup, comment, type, list_value, statut, rang, requis
								, (select Min(rang) FROM query WHERE statut > -1 AND event_id = $idEvent) min_rang
								, (select Max(rang) FROM query WHERE statut > -1 AND event_id = $idEvent) max_rang
							FROM query
							WHERE statut > -1
							AND event_id = $idEvent
							AND event_periode_id = $idPeriode
							ORDER BY rang";
		//$rqt 			 = $wpdb->prepare($rqt);
		$queries = $wpdb->get_results($rqt);
		if ( $queries != null){
			$return = '';
			foreach ($queries as $currQ) {
				$upRang   = intval($currQ->rang)-1;
				$downRang = intval($currQ->rang)+1;
				$return .= "<li class='btn list-group-item list-group-item-action d-flex justify-content-between align-items-center '
								data-id='$currQ->id'
								data-label='".esc_html($currQ->label)."' 
								data-label-sumup='".esc_html($currQ->label_sumup)."' 
								data-comment='".nl2br_textare($currQ->comment)."' 
								data-type='$currQ->type' 
								data-list-value='".esc_html($currQ->list_value)."' 
								data-statut='$currQ->statut' 
								data-rang='$currQ->rang' 
								data-requis='$currQ->requis' 
							>
							<div style='cursor:pointer;' class='col-md-10 text-start text-wrap '>
								<span class=''>"
									.($currQ->statut == 0 				
										? "<i class='fa-solid fa-eye'  onclick='editAddQuestion(this, $currQ->id)'></i>&nbsp;" 
										: "<i class='fa-solid fa-eye-slash'  onclick='editAddQuestion(this, $currQ->id)'></i>&nbsp;" )
									.($currQ->rang == $currQ->min_rang 				
										? "&nbsp;&nbsp;&nbsp;&nbsp;" 
										: "<i class='fa-solid fa-arrow-up'   onclick='moveList(2, $currQ->id, $currQ->rang, $upRang)'></i>&nbsp;")
									.($currQ->rang == $currQ->max_rang 	
										? "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;" 
										: "<i class='fa-solid fa-arrow-down' onclick='moveList(2, $currQ->id, $currQ->rang, $downRang)'></i>&nbsp;").
									"</span>&nbsp;&nbsp;
									<i class='fa-solid fa-edit' onclick='editAddQuestion(this, $currQ->id)'></i>
									<b onclick='editAddQuestion(this, $currQ->id)'>"./*( count_chars($currQ->label) > 15 ? substr((string) $currQ->label, 0, 15)."..." :*/( $currQ->label)."</b>
							</div>
							<div class=' col-md-2 text-start' >
								<div class='float-end'>"
									.($currQ->requis == 1 ? "<span class='badge text-bg-primary'>Requis</span>&nbsp;&nbsp;" : "")
									."<i class='fas fa-trash-alt ' style='cursor:pointer;' onclick='deleteQuery($currQ->id)'></i>&nbsp;&nbsp;&nbsp;
								</div>
							</div>
							</li>";
			}
		}
	}
	else{
		$return = -1; // error
	}
	echo $return;
	wp_die();
}

add_action('wp_ajax_BDD_CUD_Query','ajax_BDD_CUD_Query');
function ajax_BDD_CUD_Query() {
	global $wpdb;
	global $current_user;
	$return		= -1; // error
	$currDate 	= new datetime('NOW');
	$currDate 	= $currDate->format('Y-m-d H:i:s');
	$id 		= null;
	$idEvent 	= null;
	$idPeriode 	= null;
	$label 		= "";
	$label_sumup="";
	$comment	="";
	$type 		= null;
	$listValue  = null;
	$isActif 	= null;


	if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ) {
		$id = intval(esc_sql($_REQUEST['id']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)){
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			// cas ou pas id periode
			if (empty($idPeriode) || $idPeriode < 0 ){
				$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
			}

			// si nouveau => CREATE
			if (empty($id) || $id == 0 ){
				if (isset($_REQUEST['label']) && !empty($_REQUEST['label']) ) {
					$label = esc_sql(stripslashes(htmlentities((string) $_REQUEST['label'])));
					//$label = ft_str_suppr_car_spec($label, '');
				}
				if (isset($_REQUEST['label_sumup']) ) {
					$label_sumup = esc_sql($_REQUEST['label_sumup']);
					$label_sumup = ft_str_suppr_car_spec($label_sumup, '');
				}
				if (isset($_REQUEST['comment'])  ) {
					$comment = esc_sql(stripslashes(htmlentities((string) $_REQUEST['comment'])));
					//$comment = ft_str_suppr_car_spec($comment, '');
				}
				if (isset($_REQUEST['type']) && !empty($_REQUEST['type']) ) {
					$type = intval(esc_sql($_REQUEST['type']));
				}
				if (isset($_REQUEST['listValue']) && !empty($_REQUEST['listValue']) ) {
					$listValue = esc_sql(stripslashes(htmlentities((string) $_REQUEST['listValue'])));
					//$listValue = ft_str_suppr_car_spec_multiligne($listValue);
				}
				if (isset($_REQUEST['statut']) ) {
					$statut = intval(esc_sql($_REQUEST['statut']));
				}
				if (isset($_REQUEST['requis']) ) {
					$requis = intval(esc_sql($_REQUEST['requis']));
				}
				$return = $wpdb->insert("query", array( 'label' 	=> $label
												, "event_id"		=> $idEvent
												, "event_periode_id"=> $idPeriode
												, 'label_sumup' 	=> $label_sumup
												, 'comment' 		=> $comment
												, 'type' 			=> $type
												, 'list_value' 		=> $listValue
												, 'requis' 			=> $requis
												, 'date_create' 	=> $currDate ) );
				
				if ($return){
					//gestion du rang du nouveau => on prende le max +1
					$rqt = "SELECT  max(rang) max
							FROM query
							WHERE statut > -1
							AND event_id = $idEvent
							AND event_periode_id = $idPeriode
							";
					$queries = $wpdb->get_results($rqt);
					if ( $queries != null ){
						$newrang =  intval($queries[0]->max)+1;
						$return = $wpdb->update("query", array('rang' => $newrang), array('id' => $wpdb->insert_id) );
					}
				}
			}
			// sinon ancien => UPDATE
			else if ($id > 0 && !empty($idEvent) ){
				if (isset($_REQUEST['label']) && !empty($_REQUEST['label']) ) {
					$label = esc_sql(stripslashes(htmlentities((string) $_REQUEST['label'])));
					//$label = ft_str_suppr_car_spec($label, '');
					$return = $wpdb->update( "query",   array('label' => $label, 'date_modify' =>  $currDate),    array('id' => $id) );
				}
				if (isset($_REQUEST['label_sumup']) ) {
					$label_sumup = esc_sql($_REQUEST['label_sumup']);
					$label_sumup = ft_str_suppr_car_spec($label_sumup, '');
					$return = $wpdb->update( "query",   array('label_sumup' => $label_sumup, 'date_modify' =>  $currDate),    array('id' => $id) );
				}
				if (isset($_REQUEST['comment']) ) {
					$comment = esc_sql(stripslashes(htmlentities((string) $_REQUEST['comment'])));
					//$comment = ft_str_suppr_car_spec($comment, '');
					$return = $wpdb->update( "query",   array('comment' => $comment, 'date_modify' =>  $currDate),    array('id' => $id) );
				}
				if (isset($_REQUEST['type']) && !empty($_REQUEST['type']) ) {
					$type = intval(esc_sql($_REQUEST['type']));
					$return = $wpdb->update( "query",   array('type' => $type, 'date_modify' => $currDate),    array('id' => $id) );
				}
				if (isset($_REQUEST['listValue']) && !empty($_REQUEST['listValue']) ) {
					$listValue = esc_sql(stripslashes(htmlentities((string) $_REQUEST['listValue'])));
					//$listValue = ft_str_suppr_car_spec_multiligne($listValue);
					$return = $wpdb->update( "query",   array('list_value' => $listValue, 'date_modify' => $currDate),    array('id' => $id) );
				}
				if (isset($_REQUEST['statut'])  ) {
					$statut = intval(esc_sql($_REQUEST['statut']));
					$return = $wpdb->update( "query",   array('statut' => $statut, 'date_modify' =>  $currDate),    array('id' => $id) );
				}
				if (isset($_REQUEST['requis']) ) {
					$requis = intval(esc_sql($_REQUEST['requis']));
					$return = $wpdb->update( "query",   array('requis' => $requis, 'date_modify' => $currDate),    array('id' => $id) );
				}
				if (isset($_REQUEST['newRang']) //&& !empty($_REQUEST['newRang']) => attention 0 s'est empty
				&& isset($_REQUEST['oldRang']) ){//&& !empty($_REQUEST['oldRang']) ) {
					$newrang = intval(esc_sql($_REQUEST['newRang']));
					$oldrang = intval(esc_sql($_REQUEST['oldRang']));
					// on recherche celui qui à l'rang en vigueur pour lui mettre +/-1 avant l'udpate
					$rqt = "SELECT id
							FROM query
							WHERE rang = $newrang
							and event_id = $idEvent
							AND event_periode_id = $idPeriode
							ORDER BY rang";
					$queries = $wpdb->get_results($rqt);
					if ( $queries != null ){
						$return = $wpdb->update( "query",   array('rang' => $oldrang, 'date_modify' =>  $currDate),    array('id' => $queries[0]->id) );
					}
					$return = $wpdb->update( "query",   array('rang' => $newrang, 'date_modify' =>  $currDate),    array('id' => $id) );
				}
			}
			// si négatif => DELETE
			else if ($id < 0  && !empty($idEvent)){
				$id = $id*-1;
				// mise à jours des classements en mettant -1 a tous apres
				$rqt = "SELECT id, rang
						FROM query
						WHERE statut > -1 AND rang > (select rang FROM query WHERE id = $id)
						AND event_id = $idEvent
						AND event_periode_id = $idPeriode
						ORDER BY rang";
				$queries = $wpdb->get_results($rqt);
				foreach ($queries as $nextQuery) {
					$return = $wpdb->update( "query", array('rang' => $nextQuery->rang-1, 'date_modify' => $currDate), array( 'id' => $nextQuery->id  ) );
				}
				// on ne supprime pas les questions pour capitaliser sur la DATA
				// statut : 0 => actif, -1=> supprimer, 1 => inactif
				$return = $wpdb->update( "query", array( 'statut' => -1, 'rang' => null, 'date_modify' => $currDate), array( 'id' => $id  ) );
				
			}
			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}

	echo $return;
	wp_die();
}



add_action('wp_ajax_BDD_R_getDocConfig','ajax_BDD_R_getDocConfig');
function ajax_BDD_R_getDocConfig() {
	global $wpdb;
	global $current_user;
	$return = ''; //-1; // error
	$idEvent = null;
	$idPeriode = null;
	$get_picture = 0;
	$icon_type = array("application/pdf" => '<i class="fa-regular fa-file-pdf"></i>'
					, "application/vnd.openxmlformats-officedocument.wordprocessingml.document" => '<i class="fa-regular fa-file-word"></i>'// docx
					, "application/msword" => '<i class="fa-regular fa-file-word"></i>'// doc
					, "application/vnd.oasis.opendocument.text" => '<i class="fa-regular fa-file-word"></i>'// writer
					, "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" => '<i class="fa-regular fa-file-excel"></i>'
					, "application/vnd.ms-excel" => '<i class="fa-regular fa-file-excel"></i>'
					, "application/vnd.oasis.opendocument.spreadsheet" => '<i class="fa-regular fa-file-excel"></i>' // ods
					, "image/jpeg" => '<i class="fa-solid fa-image"></i>' // image
					, "image/jpg"  => '<i class="fa-solid fa-image"></i>' // image
					, "image/png"  => '<i class="fa-solid fa-image"></i>' // image
					);

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['get_picture']) && !empty($_REQUEST['get_picture']) ) {
		$get_picture = intval(esc_sql($_REQUEST['get_picture']));
	}


	if ( !empty($idEvent)
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)) ){
		// cas ou pas id periode
		if (empty($idPeriode) || $idPeriode < 0 ){
			$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
		}

		// on prend l'image d'acceuil
		if ($get_picture == 1){
			$rqt = "SELECT  *
					FROM doc_periode
					WHERE event_id = $idEvent
					AND event_periode_id = $idPeriode
					AND picture_display = 1
					ORDER BY rang";
			//$rqt 			 = $wpdb->prepare($rqt);
			$home_pic = $wpdb->get_row($rqt);
			if (empty($home_pic) && empty($home_pic->id)){
				// wp_send_json_error('Acune image en accueil.');
   				wp_send_json_success(['message' => $return, 'statu' => 1]);
			}
			$return = $home_pic->doc_url;

		}
		// on prend les doc non supprimées
		else {
			$rqt = "SELECT  *
					, (select Min(rang) FROM doc_periode WHERE event_id = $idEvent) min_rang
					, (select Max(rang) FROM doc_periode WHERE event_id = $idEvent) max_rang
				FROM doc_periode
				WHERE event_id = $idEvent
				AND event_periode_id = $idPeriode
				AND picture_display = 0
				ORDER BY rang";
			//$rqt 			 = $wpdb->prepare($rqt);
			$doc = $wpdb->get_results($rqt);
			if ( $doc != null){
				$return = '';
				$currType = '<i class="fa-regular fa-file"></i>';
				foreach ($doc as $currQ) {
					$upRang   = intval($currQ->rang)-1;
					$downRang = intval($currQ->rang)+1;
					if (array_key_exists($currQ->type, $icon_type)){
						$currType = $icon_type[$currQ->type];
					}
					$return .= "<li class='btn list-group-item list-group-item-action d-flex justify-content-between align-items-center '
									data-id='$currQ->id'
									data-label='".esc_html($currQ->label)."' 
									data-rang='$currQ->rang' 
									data-requis='$currQ->requis' 
								>
								<div style='cursor:pointer;' class='col-md-10 text-start text-truncate '>
									<a href='$currQ->doc_url' target='blank'>
										$currType
										<b>$currQ->label</b>
									</a>
								</div>
								<div class=' col-md-2 text-start' >
									<div class='float-end'>"
										.($currQ->requis == 1 ? "<span class='badge text-bg-primary'>Requis</span>&nbsp;&nbsp;" : "")
										."<i class='fas fa-trash-alt ' style='cursor:pointer;' onclick='uploadFile(".($currQ->id*-1).")'></i>&nbsp;&nbsp;&nbsp;
									</div>
								</div>
								</li>";
				}
			}
		}
	}
	else{
		$return = -1; // error
	}

   	wp_send_json_success(['message' => $return, 'statu' => 1]);
	wp_die();
}



add_action('wp_ajax_BDD_CUD_Document','ajax_BDD_CUD_Document');
function ajax_BDD_CUD_Document() {
	global $wpdb;
	global $current_user;
	$return		= -1; // error
	$currDate 	= new datetime('NOW');
	$currDate 	= $currDate->format('Y-m-d H:i:s');
	$id 		= null;
	$idEvent 	= null;
	$idPeriode 	= null;
	$is_picture = 0;

	if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ) {
		$id = intval(esc_sql($_REQUEST['id']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	$is_picture = isset($_REQUEST['picture_display'])? intval(esc_sql($_REQUEST['picture_display'])) : 0;


	if (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)
	){
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			// si Nouveau
			if (empty($id)){
				// import de l'image
				$doc_url = "";
				$nameInput = 'docperiode';


				// Vérification des permissions (optionnel)
				// if (!current_user_can('edit_posts')) {
				// 	wp_send_json_error('Non autorisé.');
				// }

				// Vérification de la présence du fichier
				if (!isset($_FILES[$nameInput])) {
					wp_send_json_error('Aucun fichier envoyé.');
				}

				$file = $_FILES[$nameInput];

				$doc_url  = add_or_update_file_event_periode($idEvent, $idPeriode, $nameInput, $is_picture);
				if (empty($doc_url)){
					wp_send_json_error('La taille de l\'image ne doit pas dépasser 5 Mo.');
				}
				$currName = $file['name'];
				$type 	  = $file['type'];


				// on met un verrous ou uniquement qun'une photo n'est afficher
				$chek_already_pic =  $wpdb->get_row($wpdb->prepare("SELECT id FROM  doc_periode 
													WHERE event_id = %d AND event_periode_id = %d AND picture_display = 1;"
													, $idEvent, $idPeriode));
				if (!empty($chek_already_pic) && !empty($chek_already_pic->id)){
					// si présent ==> suppression
					$return = $wpdb->delete( "doc_periode"
										, array( 'id' 			=> $chek_already_pic->id
											,'event_id' 	 	=> $idEvent
											,'event_periode_id' => $idPeriode)
										);
				}

				$return = $wpdb->insert( "doc_periode"
										, array(
											 'event_id' 	 	=> $idEvent
											, 'event_periode_id' => $idPeriode
											, 'doc_url' 	 	=> $doc_url
											, 'type' 			=> $type
											, 'label'			=> $currName
											, 'picture_display'	=> $is_picture
										) 
										);
			}
			else if ($id < 0 && $is_picture == 1){
				// on supprimer l'image d'accueil
				$return = $wpdb->delete( "doc_periode"
									, array( 'event_id' 	 => $idEvent
										, 'event_periode_id' => $idPeriode
										, 'picture_display'	 => $is_picture)
									);
			}
			// si negatif ==> suppression
			else if ($id < 0 && $is_picture == 0){
				$return = $wpdb->delete( "doc_periode"
										, array( 'id' 			=> $id*-1
											,'event_id' 	 	=> $idEvent
											,'event_periode_id' => $idPeriode)
										);
										
				/*$return = $wpdb->query( $wpdb->prepare("DELETE * FROM doc_periode 
										WHERE id = ".($id*-1)." 
										AND event_id = $idEvent 
										AND event_periode_id =  $idPeriode") );*/
			}
			/*
			// sinon mise a jour
			else{
				$return = $wpdb->update( "doc_periode"
										, array(
											 'doc_url' 	 => $doc_url
											, 'label'	 => $currName
										) 
										, array( 'id' 			=> $id
											,'event_id' 	 	=> $idEvent
											,'event_periode_id' => $idPeriode)
										);
			}*/
			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}

    wp_send_json_success(['message' => $return, 'statu' => 1]);
	wp_die();
}



add_action('wp_ajax_BDD_saveConfigBaremePoint','ajax_BDD_saveConfigBaremePoint');
function ajax_BDD_saveConfigBaremePoint() {
	check_ajax_referer('planif_event_security', 'security_nonce');
	global $wpdb;
	global $current_user;
	$return		= -1; // error
	$currDate 	= new datetime('NOW');
	$currDate 	= $currDate->format('Y-m-d H:i:s');
	$table 		= 'game_periode_difficulty_points';
	$id 		= null;
	$idEvent 	= null;
	$idPeriode 	= null;
	$baremePoint = null;

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) 
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['baremePoint']) && !empty($_REQUEST['baremePoint'])
	&& is_array($_REQUEST['baremePoint']) ) {

		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		$baremePoint = esc_sql($_REQUEST['baremePoint']);

		if (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent)
		){
			// Start Transaction
			try{
				foreach ($baremePoint as $row) {
					$difficulty_id = intval($row['difficulty_id']);
					$points = intval($row['points']);

					// Récupérer les bornes min/max globales
					$global = $wpdb->get_row($wpdb->prepare("
						SELECT points_min, points_max 
						FROM game_mission_difficulty 
						WHERE id = %d
					", $difficulty_id));

					// Sécuriser : on force dans les bornes
					$points = max($global->points_min, min($global->points_max, $points));

					// Upsert
					$wpdb->query($wpdb->prepare("
						INSERT INTO {$table} (event_periode_id, difficulty_id, custom_points)
						VALUES (%d, %d, %d)
						ON DUPLICATE KEY UPDATE custom_points = VALUES(custom_points)
					", $idPeriode, $difficulty_id, $points));
				}

				$wpdb->query( "COMMIT" );
				wp_send_json_success(['message' => 'Points mis à jour avec succès ✅'
									,'statu'	=> 1	
				]);
				
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
				wp_send_json_error([
					'message' => "Erreur lors des points $idPeriode.",
					'sql_error' => $wpdb->last_error
					, 'statu' => 0
				]);
			}
		}
	}

	wp_die();
}



/**
 * ===========================================================================
 * Requete AJAX pour admin_ficheCalendar
 * ===========================================================================
 */

 
add_action('wp_ajax_getHTMLSecteurByCalendar','ajax_getHTMLSecteurByCalendar');
/**
 * ajax_getHTMLSecteurByCalendar
 *
 * @return void
 */
function ajax_getHTMLSecteurByCalendar() {
	global $wpdb;
	$return = '';
	$tabNameColonneSQL = [];

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])
	) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$idPeriodeLast = intval(esc_sql($_REQUEST['idPeriode']));
		//$idPeriodeLast = intval(getLastPeriodeOfEvent($idEvent)->id);
		$rqt = "SELECT  id, label_jour, color_day
				FROM planning_config pc
				where pc.event_id = $idEvent
				AND pc.event_periode_id = $idPeriodeLast
				AND pc.is_visible = 1
				ORDER BY ordre";
		//$rqt 			 = $wpdb->prepare($rqt);
		$planning_config = $wpdb->get_results($rqt);
		if ( $planning_config != null){
			$rqt = 'SELECT  TIME_FORMAT(p.horaire, "%Hh%i") horaire ';
			$return .= "<thead><tr><th style='width:45px;'></th>";
			foreach ($planning_config as $currDayConfig) {
				$rqt .= ', group_concat(CASE WHEN p.jour = '.$currDayConfig->id.' THEN concat(s.name, "##", (SELECT count(*) FROM agenda a WHERE  a.planningId = p.id), "##", p.quota_min, "##", p.quota_max )ELSE null END, "" SEPARATOR "###") jour'.$currDayConfig->id;
				/*$return .=(intval($currDayConfig->jour_event) == 1
									? "<th class='text-truncate' >$currDayConfig->label_jour</th>" 
									: "<th class='text-truncate'>$currDayConfig->label_jour</th>");
				*/
				$return .= "<th class='text-truncate'  style='color:".$currDayConfig->color_day ."' >$currDayConfig->label_jour</th>";
				array_push($tabNameColonneSQL, 'jour'.$currDayConfig->id);
			}
			$return .= '</tr></thead><tbody>';
			$rqt .= " FROM `planning_config` pc
					LEFT JOIN planning p on p.jour = pc.id
					LEFT JOIN secteurs s on s.id = p.secteur
					WHERE pc.event_id = $idEvent
					AND pc.event_periode_id = $idPeriodeLast
					AND (s.is_visible = 1 AND s.date_delete IS NULL)
					GROUP BY  p.horaire
					ORDER BY p.horaire, s.name";
			$calendarSecteur = $wpdb->get_results($rqt);
			if ( $calendarSecteur != null){
				foreach ($calendarSecteur as $value) {
					foreach ($value as $key => $val) {
						if ($key == 'horaire'){
							$return .= "<tr><th style='width:45px;'>".$val."</th>";
						}
						else{
							$return .= "<td>";
							if ( !empty($val) ){
								$lSecteurNb = explode('###', $val);
								$return .= "<ul>";
								foreach ($lSecteurNb as $secteurNB) {
									$tabSecteurNb = explode('##', $secteurNB);
									$return .= '<li class="btn list-group-item-action align-items-center text-start text-truncate" title="'.$tabSecteurNb[0].'">
													'.$tabSecteurNb[0] /*substr((string) $tabSecteurNb[0], 0, 7).'...*/ .'
													<div class="float-end">';
									// affichage des quotas
									if(!empty($tabSecteurNb[2]) && intval($tabSecteurNb[2]) > 0){
											$return .= '['.$tabSecteurNb[2].'..'.$tabSecteurNb[3].']';
									}
									// gestion des inscrits avec quota MAX
									if (intval($tabSecteurNb[3]) > 0 ){
										if(intval($tabSecteurNb[1]) >= intval($tabSecteurNb[3])){
												$return .= '<span class="badge text-bg-success">'.$tabSecteurNb[1].' inscrit(s)</span>';
										}
										// on controle que le min soi atteind
										elseif(intval($tabSecteurNb[1]) < intval($tabSecteurNb[2])){
												$return .= '<span class="badge text-bg-danger">'.$tabSecteurNb[1].' inscrit(s)</span>';
										}
										else{
												$return .= '<span class="badge text-bg-warning">'.$tabSecteurNb[1].' inscrit(s)</span>';
										}
									}
									// gestion des inscrits avec quota MIN
									// si on est inf min
									else if (intval($tabSecteurNb[2]) > 0 ){
										if(intval($tabSecteurNb[1]) >= intval($tabSecteurNb[2])){
											$return .= '<span class="badge text-bg-info">'.$tabSecteurNb[1].' inscrit(s)</span>';
										}
										else{
												$return .= '<span class="badge text-bg-danger">'.$tabSecteurNb[1].' inscrit(s)</span>';
										}
									}
									elseif (intval($tabSecteurNb[1]) <= 0 ){
										$return .= '<span class="badge text-bg-danger">'.$tabSecteurNb[1].' inscrit(s)</span>';
									}
									else{
										$return .= '<span class="badge text-bg-secondary">'.$tabSecteurNb[1].' inscrit(s)</span>';
									}
										$return .= '</div>
												</li>';
								}
								$return .= "</ul>";
							}
							$return .= "</td>";
						}
					}
					$return .= '</tr>';
				}
			}
			$return .= '</tbody>';
		}
	}
	echo $return;
	wp_die();
}

/**
 * ===========================================================================
 * Requete AJAX ou pas
 * Envoi demails
 * ===========================================================================
 */


/**
 * Envoie un email pour une benvevole avec en PJ sa fiche PDF
 * possibiltié d'envpuer avec en CC ce meme mail
 */
function sendEmailOnChange() {
	global $wpdb;
	global $current_user;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	unset($headers);
	$headers = []; 
	$idbenevole = null;
	$user_info = null;
	$firstname = "";
	$lastname = "";
	$email = [];
	$cc = [];
	$subject = "Modification de votre email";
	$message = "\nVotre changement d'email a bien été prise en compte.";
	$verifEmail = true;
	$return = '';

	if ( !empty($current_user) ) {
		$idbenevole = $current_user->ID;
		$user_info = get_userdata( $idbenevole );
		$firstname = ucwords((string) $user_info->first_name);
		$lastname = strtoupper((string) $user_info->last_name);
		$email = [$user_info->user_email];
	
		$messageHTML = '<html >
		<body>
			<table>
			<tr>
				<td style="vertical-align: top;">
				<!--img alt="Logo Planif Event" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAJQAAACACAYAAADte0BZAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAABrnSURBVHhe7Z0JeBVFtsdPEbawB5CQIBACKPuuCIqK8oEw6sxzhXEUQWZ0ZBBG9I0LzptxHXUAQcWnb0AHRVH0DS4jCCIiyC4EF1DCImFLWEIgIQmE5Mw51dXpvn2775Z7Q8it3/cVqequbu7yv6dOnVoaNBqNRqOJD4T6G/cMHToUPvvss/aU/ZVxJCALhRA7VV6jsWAhIWJ7SpMp/ZtSKHxLietzYhFqND5iWk4pUj6lpEUV79jEFKpVCsRxSrMoaWHFI0HFVFaCmLsO8efZiNv/jmU7ZiAeWIhYdEBV8ITvF9eiijun3OZ8z6Q0Qh40KckD3PUSQNZcEKePqoMWiAJEs4EAHf8I0HywOurHK+Sw36vycUdcCcompg8o9ZQHTQ4vB9xyD4hTR9SBwGDqTSC6TwOoWV8dKecEpT7x2guMG0HZxPQJpU7yoMmBDwA330sfxhl1wAATGgDUTQEoOwVQvA8ElqkzBtikN4j+/yJRNVRHyllN6Y54FFXcCOrAgQOQkpIymbJ/N44o8jYCrrkORNlpdYCEknwNiPQJAEkX0ydUwzhGTaDY/z5g5lQQJVZziC2GgbjobVXy4QES1FSVjxvOGUHZLEwogUeT8gCkq6DKSgBXXgaiYIcsokgA0Y1Ot7lDll05dRhw4ygQeZvVAaLnLIDzb1WFcj6ldF+8Nn1VFluPLJzAownXl8FHlXyv3zcf8ZOmVtr5ojoRhNO5WPZ5z/Lrypb1USf8YAFrqgo2Ma2SX0/kZFDyE2PZ6ustUXx5GR0pNU6EwsGPyq+V6YjrS4w7QRkOQhXE1sS9TulSeTByuEfnGyJgRztvvSpQ2992NP0bxseRPAKw9nmqQM3l0a9ULr6pkoJ68sknWUxXUXYTpUHyoJ3c1YDfPwi46mrAZV0o9SDH+heAP/4VIP9HVSkIhXt9HHFoSg54OJC/BUkXqQJxUrtKTJUTFFumRx99lC0T9cehkTxoUvCTFA5wr2zPHBDHM0AU51DaDyJ3LYidMwFXXAa4aRzA6cPqIg9KT6qMolaSyoRB7SYqQ5Q47henVDlBkWXiP+x7+Irp0GfUI7taCicQQiCIg/+iuleStdqmjrrgjB25RMaDcipXZYhafrGouCQmYYNIu/jDhg3bqa7LoNRAHmWOrSfL9CsQSH4Pwd17SKFyKt2+fgc6cAbgxPeA+94BccTyZbBOCxCXfWEEJ51gCeCiNnRP1ex1eQKgXRgjJhxyWNbVGqK54CGAjg8aeYu4jEVFjSh08c1rLUqLsOyL3lZv7PMuiMc2qpMuHPgXli1KteqvvVmd8Kds3U1WvS/60f91Wp0JgX3vll8rEw8m+6N7eZFis0pzKXHw0LdXFRyu/yKla2XJZM8bIAr3yCzWrG8MdTTpK8uusOXq/Q85kMuII8sAjn4t805E69tUjvKFuwB3+AbRPTmVA7j1z6pAr6t+RyOqromOoGxi4hH8gfKgycl1gIdmAGZNJHGMBdz7B8BsagUKVtGX7jt2RgynRM6PBWbNUzn60jvcTw3hBaoUgGS6TeovVcH3Hj60vA6wUQ9VILbT69rxAmXQKLtB4sZ1N1BTZzn9otOjKucDR8oXGtn4oUI+lE1IbNr552450iyknJkgSgzr4gbWSgHRYjyJxEdDFuyfLDUEJIdFhpCTXbuZLAfl6EqAtYYLh3Vbgbj6W5n3I/8HwK+HgigtVgeoflJ/EO0nADSn15WQaBw8SRZs/7sAu18Bccbq0WHqjWQRX1MlH/RYXjg4rJJP84ZHZgMcoaaKelyhgE3oF59M1sdJ3jcA9GUzWC8dxOANMh8SpYUAi1vLrJzHNGI/2eM6suzHoSWAG0dbDrpCOv+1kwDOFJPgCtRRC2x2OYiL3iHR1VVHyonbcbyIm7w33niD/7AJ8PWVjs4FcfT1cjFhjbqAjX9Bvs1fAFqT9lKfIAH9F31Z1jwikff/1CyyLh1wNNskoZ7KhAj/v6Yfxa+FemWetCALNeBjwMQ0dcBAYKmcH+UUE98X244DcTFZLH8x8XyouB0Ujm4cqngrWaf/UwX64Ot2B9HubRAtH6bGcAhAvT4ADQeTNZpMTcp8sjr9VU368o69R83KGlVS1G6uMkTRPrqh73ykgBRl2URNlqmmFYVwJakfiCvJee/8Vz9hmWCN2oDJ14K4bCmIbs/Sp1dbnYFFlDqQiJjGlOI2bB5Rk2dr7hZQ6i0PMuRwQyGHkOjDr9MZRBvqtJGl8IScctz3APWwNhrFOmkg0t6SeQmdL/ssHWqYUe0BHwE0DXFYb/f/Amw1nGXpEw3kVigMCjKlfwWncw3hJLah3iX9ILyFyZaJvf+pWlBh4jq36HQWfYm/llnps6TPJQvTTpYDUnIIcNet9EJUk9RmFn15Vs8LM+4BsZ91y8IYSE3Th/SqgxjWMycAVwwAUZxtlDs/DpBOzn/lwMIicworKMWduKInKPKDIGeazGK9viBaz5D5UMADfwGR/7lRaDaWeleUTI5voV7YkPLpt9iOBNblScp5vHTyu3DD7Ub8icBaSeTMk3Nfq7Es+1HwEznlSwGPkcNfuJt+GEfoHn7hDBv0//I8co6+N+xiLFo4j5pz/2nATNw551HzofD0XpWjjzzRd/5/MERid5Wj+5SQpbPTmO7V5i5VoLrUlOGGUdQckRCc5H4NuJIcbCUmCVsnNzGR1cNVg8mOkCC2/Q+I7E9AnPjBGGzm6b6eiZz0wj3GYPSeOQCbxgF+3gnwuz+S3+YXIuEOy0zE+FlaFT2nvMyK40CC30qQwPBiAJNSW89OIbo8Dtj8ClWiMluUry6lZm0Q4KY7Ab+5HfALcuXWXA+i4HtVS1mz1kYz7AQPfgTiuEdsKkw4hiWy5gIuHwCQ+Rzd3MfCxZWootbk4eFX6FdrRKSx6UgQ55GDHiq5bwIcflVmsdEIECmPyLwPJDT84UEQez2i3jYQaoHoRD3L9hPVERfImuDyS2TsCevTd80LExqRpazTkgROTrhXCI17jiXkJp3cDZi7mprLZSDKitRJA+nrXfRPsoxN1REJ9wQnVPfmL3o+FPtA5AsxWIt6a+kkkhBvj1njQRRtMfItJoJIulnmXTm6Sq484b8CHMuauDfW8joQHemlNbhQHQ1AFr3GetR7s1m/sDmTD7DndcCdL4AoOa4O0mtpSL3cS6gD4RvZr/bR8+gJqvQ44I5f0g2VuU99QsacglK4CWDvfTIre4ft36VfdqosB4T8GeCVJ6dy6F0kkDBaAzTqZTjMZwMeMN58Nwge8lGUNbkYanCv1IpXVXsnPXo+VAI5vo2toDlmP09fOvWaAlFykHp4JDyThpcFFxMPj5TkkYjopSf1JYtE/2fyMNnjKj8XKCoeK+okg7iYHP3UG9QB+nDz1pM1fVaVJPwBhTNH7JwjIgtlC2z+m5LVtpzJBdxNXfYyw/RjjfogWpD1acyTCGza5RBAwQrAnOnk0BqzHnmIRqSx39FKlsspPghw8EPy0ZbLEALwUIiKgHuBLLY61K1v0ov+f+rSt7ye7mubrhtLkMS89kbZ45RFqAni8q9I8OUfU7W2UhEJinFt9pjCDMB9k8l3tXprWLM5NUnUC6tJ/sQZsiBFGeRvqKAjgSQ20eop8nt81yPgt5OoOXzHakYjpCyBxNrmTvKtHiBhRTB3PFyKDwB+OaB8DJCtluhtDUkR1XZDjegLiin6lpqyKSDIYgUDExqBaPkYiYm63E4y6dbbn1EFQ3iQSE0iBxG9ouVYSlaM/CuOFzm6alinOYieLxuByFhje+0oagFc/S2IOi1kmdhKguqq8tWKijZ5/6DkPpmp9AR1q+eCyPuETITL1A8e42s4HETzMSQQn+61BUe9v7yUnO1OIFr/hnpjZMFCjXGx0847qux9y8dRltawK33RaePUkRhRQs3/0q4yLCHhJe5t6b0aaEGZhCQmO/yBksWCU7tIZCQsnoZSOw0wsScZGTV5LRA8MBxuoNQJCYqbT1H4sywivW3R4wUAFmkMwfU3gzj8hZHnqcl9Zss8oQXFhCSmou+UgHZT68POeYAeF1J3v2YTagraAtTtQX4WdftjRclxwI13gMhdJYscsxIDF1GHIYb/Zyb1dLf/TWY5eCquLF+prAVlE5OxVYkdbtKOvQ947ENyRIMssAwAJpDD3PgXIJqOMsIQ0aa0CHDNtXKBKIMNqUkaRL1HjmPFgv3vAWT8XmaROwbX7Jd5otoKysOz9SWgmPI/B9x5K8CRf1RITIwoPUYW5C0o23kLQN5H6mgUSUgE0fd1+nKN2Z+C5zsd4M3sYoRtjNI+Z504v7qO7QW1UIHEhDnT5PRdO9LZrn8JiLqdqTlLpv+BejhecMzmzBHA4m0AJ9eCKPNdzo2NhhqzPQPdIxLsTVGjXmSlbLMTokkONakbbX7aiEP0XsqtYbUc2wsoKJuY2Fx0kQcVePBJECcWqxKVufvfbDQ1WdeT3QvB2XbC88dPLAI8Oscn3ID1B4I4/zlVihKnqQf2eTcrVsbzpeq5T/utEIEFxVS7sb2ATZ5tIYKPmODoP33FRM60nLqbRE1fJGJieN53E+oJ0X2wgbW0T5xcLdf1RZXaTQGa26YSeywE1YSPp4XybOqKtwNmjaNft5pByRaEo9zRbJbo3pj9FIlWbpxhDBq3oW5+vQArhsMEqckT3PRxPv0eEJ3pPThZcx0gzymPlNICELy4wiSeLZTNOvlyaKYlJl5UkPp4dMXEiBrSd0I1k5PH7lyXWVUAkXi+yhHF9EW7gAWZIAp+jDzZxRQneAoqJUXuWOI7rFK8VY7DMXLNWzI5zIFWtVQEUZNE9YgxbMHFU+S7OpdZVQRrSokMJ2iig2uT59XcYc5U6tXxPmCUJz9HtIqys+wCZj8D4jhPaiB4fhXPs4oG9hhR8nAQ/WzLt0x2v0K90ChuJMaD075UuybPVVCIclB1FiXjE1fgzpupB3bQKLR6GqDB5UY+lnDkPUt98TwdpqPhV1WYUAQV55DYA0YB3AgkqB8oWb27snyATJ7XxOfJx7mAusT0BccectAzh4IwF0G0m0+9NOX/8BwpXgYVAXh8s9zIXubPjqD4GSC2pdFVj9gKinp3vB0Pg7Vagkg3voxKgf9f/v+Z86cD1Dc2S8UtfwCx7x2ZrwhnQVA8pGBtIVxFiURQIQ29SMoKVYaoUbn7SXLQtBz764gNFRs/Co0qL6ZICd1CFW4G2DtBZrHuBSDazpH5ygD33Q/ipBqpT32SnHM10WHv24DHrL3GI0U07gbQNsbzo85BYtvkVUVBaWJKbJs8jSYEIrNQfFmkY3aRgMXl0XltoSqPSrNQPPlfkHNcackUkybqFBVFd5RAN3lBWLt2LXTo0MEvvf46P9OoanDq1Cl488035TNy5s+fr466w3WfffZZuOSSS6Bx48ZQr149tkTy7+bNtmcARkjoTR5Phis9pgpnC9I/Tw0OcTCaP6Dx48dDnTp1oHbt2uUpIcEa8U9NTZXjlvx32LBh0KJF+VInJp8E1XDAAP8lXnPmzIExY8pXsZw1tm/fDoMGDYJDh6wB7i5dusCGDRukSOysXr0abrvtNvj5Z2OxhpONGzdC377WjI5ImjxXWFCUfqB0TrNp0yb+ZYScSGj44IMP4tGjR9UdENesWeNalwSlapxdHnjgAdfXN3XqVFXDoLS0FDt37uxa10wkKFXbgI6FTaAmj7f0iyvoQ4fnn38efvOb2C6viiYlJe6rigoLfQPAL730EmzbFuBhSlHCVVBs+gkeBefh8UDpZUoWvDf4yV0VS3wPC16DXkqpUr3yRYsW8SPWVKlqc/vtt/s04UyjRo3g1lt9n4G8dOlSlfOFhbZnzx7ZRNqbu0iJuI185JFH4KmnnuLNCKzHPznnUEdCvzfl0zIZZxteo0YNtiJ8zJ48F/6xD9WnTx9Vsrj22muhY8eO0LRpU3jhhReAmjh1xqJXr17yenbKq7IPxezYsQNmz54Nu3btkh2Gu+++G9q0aaPOGvTu3RsyMoy5bCb8GbAP5kUkPlTYF5hUhqCIC+k9eb5j1cx7tvVegnrsscfg8ccfl3n+ZV58sf+Df+rWrSu71OEIav369fDNN9/AwYMHITvb2Aykbdu2Mg0fPhyaNfN/rMjbb/s/or9Vq1ZwxRVXwN69e+Gtt96CzMxMSE5Ohh49esCoUaNULQOu8/HHH6uSxciRI+UPxuz1ka8F+/eXrwuU8Ov629+M1T8MX2MnEkFFDAuKvtBB0nszyf7U95FfkaRsn6eiBXxSEJ3n5ImXU06CUjUM6FftWo+agpCccvphIXXBXeuZKTExEalbr64wOH36tGvde++9F5csWSI7Cc5z1EtTVxssWLDArw4nvp78KNdzbqlhw4bqjhZ0PGx0HIrIynLsPExwqMHZbHjBDvDx49Z2iG6wtZsyZYq0bMFgK8ezZrmT4GTevHkwbZqxfXdVJC4FRZYBCgoKpDN6//33y7ITt2bQC/sXzw4ydc/hootsD7i2waLi4GIg1q1bp3Lu2JupqkZcCoojxWTiIS0tDaZPn66O+nLPPfeoXHBOnDgB/fr1g/fffx/OnDkDW7dulf4U+zdJSb4bnLF/9d1336mSN9zL5Mi3G4cPHw5qEU3Gjh0rE79fJ82bNy8/f/PNATbKDQPd5LlAPgz8+tfu+5u78fLLL0vn/sYbb4QtW7bAa6+9BhMmTJDxLDe/9qefAk9bvvTSS6WYWFSTJ/Oebv7s2xd8iRb5bbL3x8kL83ygOuGgBeWAHGwpkHB5+umn5fANhxu4287xnRUrVkBurv9C0UBddWbIEGuHvfT0dJXzJT8/X+WqFnEvKHa8r7rqKtn07dy5U/Zew+Waa66R1oSbs1BwRrGd2KPftWq5j1t6RcjPNnEpqD/96U/yF87ONDvmy5Ytg0mTJnlag0A899xzvIZRlQwuvPBC2QSycNjpdxJMDKGIJcJefcyJS0HxjIMGDRrIyHtFcfOH2Fqxk84+zNdf+2/E4dartFNVrU8oaB+qgnAPzwk71Ny1Z6fcLQQQDQtVVak0QWHN+oAd/gjYerTc37K60KlTJ5WzYKf74YcflkFIN9wClnbszVlZ2bk1WzXmgkKee95+IoirMkBcOAVEj2kgrtwA2GYMoPB4Svk5xB133KFy/vD4W0XjO8Gax6pGzATFm5Ri+ngpJOj0Z+qu2PYiTzwfRPe/y8fmY9uxJKxz12LxiD0P4LZs2VIdMeCB3MWLF0s/qiKca4KK+mwD/GYsQNoYEO0nAVhPDmA+pJRDifceHMoHyuFHWeycAbBnLoi+s6M226Ay4Qg5T2DjgCNHx3nONuO1CMAUmtt5Hr7hjoOJW51whXrypPsuMvXre+9PcfZnGxRmIRYdUAXJPkorVerO41j093LbsRxKFnxt4R5VkFRotoGmYqiPOSyi2+QltuaHO7PHyasZOET8Bol8kErfce+H/n7FZTrHaaGqZwxM8YOh+XH2mnOWWPhQHC7mJy/yihmfh8XZ4cldxH9T4no3UQo8BK85J4imoF6kxEK6hdI2skI5lDwHnHgOEp0/npKSwn7VWko8kZ2v1zt/xSM8tZaa2RSjtcV7KfVQpyLmvvvu43v2V/djAj41kc5rHyqGqI85LCrPi48B6j17vnGeU/773/vs6hgQnsfNc6U0BtSCnNP6CBsWlPwpeRDuQs9JkyapK6sf2dnZ+OKLL6pSaNBnEjYxj5Rrzh48C4JnnnLEngOvPOkv1mhBVVMeeughOU/r1Vdf9dn3INbEpaD4F+uWqhMRtlgVpto75cEWejrhFSn8WBIe+rDPl2LB8S/e5Pvvv5eLQHmqiX1GAM8rd47r8UxQXt7OK3uPHDkiz/N8qVtu4QiLL7wzCu+S4sSc475q1Sr49NNPZdilW7ducnUOzzg14fnsPFSzcOFC+PLLL9VRC14pbTJx4kSVc0c75Q5CXehpJz8/3/Ua+tJUDQPyR1zr7d+/X9VAmR8+fLhrPU4kUvzggw9UbYNZs2a51s3IyMApU6a4npsxY4a6GpFE71rHmXr27Kmu8IbqxRf8no237o6XoLp27YojR470S5mZmfK6Tp06+V2TmJgoz5kMGTLEr05aWpo6i7ht2zZMSUnxq+OW5s2bp67yFtRdd93letxM27dvl9drQVUAfs/GW3cn3LCBKahp06a5nuel6SZJSUl+5+17Mg0dOtTvPAts4MCBfsd5GXheXp68zktQwdJvf/tbef3ZFpTu5blAX47K+WJO52Xf7Ngx/938xo0z9jrn7vqSJUtk3oR9sh9//FHOMXf6b7xgYsGCBarkznnnnQfPPPOM54pkXlTKdO/eXU7649XLbvA5TuzDaRzwj8j4LbkTqYVievTo4Xd+8uTJ8tzcuXP9ztEXLc8xo0aN8js/ePBgdRZx/fr1fud/97vfyXNeFmr69OnyPJOenu53nhx0ddaAg7TOOpzCgeqHjbZQHowePVrlLEwLxT08J7za2MRtD8vly5dzr0kmt30TzO1/vOB9M01at26tchZVZeFnXAqKwwb8A3Qm3qzLhCyGyllwmIAhyyf/2uGd5EwiCSTm5PCkC2/soQi3xZ/OlTK8e4wT+yzQWKEtlAe8bs9pSXia78qVK/3iOyNGjPDZlrBdu3YqFzpuPpkdFnwgQhEUb6IWa+JSULyql/cecEt2eAtmJ++9954Ulp0777xT5QzcHGLyofwsoj0F20DDjtu6PedrcptzzmsIeT9z5lxbnlUpqC/Dk3Cdck523IKcbrvdOeHd7Zx1ON1www04fvx4XLx4MZIwcebMmbL7bt/ZLlBg02TAgAF+58miqrMG8+fP96tjJt5emmNtwaC68QW/Z+Otu1NRQTGDBg1yrWcmDoi6MWbMGNf6bsnegwtFUH369PE7T02cOmtAHQi/OvbUq1cvVdMbqhc22ocKgluzZ8fujNvhLYHs2/JEE7e1es4mj/0/foqEF7Hyp7SgghBIUOz4skPuBvswvDc4+yyBdnXp37+/32ByMNwE5ba8nX1CXhLvRjQ2CnGjWs82qEqwBeHtoXnGQZMmTeRiUF7547bQMtjCzmCLR53wPuy7d++W20rzs2x45kQoWxdFMttAC0rjSSSC0k2eJqpoQWmiihaUJqpoQWk0Go1Go9FoNBqNRqPRaDQajUaj0Wg0Go1Go9FoNBqNRqPRxBaA/wBWsn5XozUcKQAAAABJRU5ErkJggg=="/-->
				<img alt="Planif Event"  src="cid:logo" />
				</td>
				<td>
					<H2 style="">Modification de votre email</H2>
					<H1 style="color: #FFB412;">Bonjour '.$firstname.' '.$lastname.',</H1>
					<span style=";font-size:18px !important;">'
					.$message
					.'
					<br><br><b><a href="https://planifevent.fr/wp-login.php/">Se connecter à mon compte</a></b>
					<br>À bientôt,
					<br>
					<span style="color: #FFB412;font-size:24px !important;"><b>Planif Event</b></span>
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

		//  controle des emails
		foreach ($email as $e) {
			$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
			$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
		}
		if ($verifEmail){
			//php mailer variables
			$headers[]= "MIME-Version: 1.0" . "\n";
			$headers[]= "Content-type: text/html; charset=UTF-8" . "\n";
			$headers[]= "X-Priority: 1 (Higuest)\n";
			$headers[]= "X-MSMail-Priority: High\n";
			$headers[]= "Importance: High\n";

			$headers[] = "From: $from";
			//$headers[] = "Reply-To: $email[0]";
			for($i=1; $i<sizeof($email) ;$i++){
				$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($email[$i]), ""));
			}

			//Here put your Validation and send mail
			$sent = wp_mail($email[0], ($subject), $messageHTML, $headers);
			$return = $sent ? 0: 1 ;
			if ( !$sent  ){
				update_user_meta($current_user->ID, 'email_error', new Datetime());
			}
			else{
				delete_user_meta($current_user->ID, 'email_error');
			}
		}
	}
	return $return;
	//echo $return;
	//exit;
	//die();
}




/**
 * Envoie un email pour un benvevole avec en PJ sa fiche PDF
 * possibiltié d'envoyer avec en CC ce meme mail
 */
add_action('wp_ajax_sendEmail','ajax_sendEmail');
function ajax_sendEmail($modeAjax=true) {
	global $wpdb;
	global $current_user;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	unset($headers);
	$headers = []; 
	$__event = null;
	$idbenevole = null;
	$user_info = null;
	$firstname = "";
	$lastname = "";
	$idEvent = null;
	$idPeriode = null;
	$email = [];
	$cc = [];
	$subject = "";
	$message = "\nVeuillez trouver en PJ votre planning pour votre participation.";
	$attachments =  null;
	$verifEmail = true;
	$sent = false;
	$pj = 1; // par defaut on envoie
	$return ='';

	if (isset($_REQUEST['idb']) && !empty($_REQUEST['idb']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['idb']));
		$user_info = get_userdata( $idbenevole );
		$firstname = ucwords((string) $user_info->first_name);
		$lastname = strtoupper((string) $user_info->last_name);
	}
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
		$__event = getEvent($idEvent);
	}
	if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
	}
	if (isset($_REQUEST['a']) && !empty($_REQUEST['a']) ) {
		$email = explode(',', esc_sql($_REQUEST['a']));
	}
	if (isset($_REQUEST['cc']) && !empty($_REQUEST['cc']) ) {
		$cc = explode(',', esc_sql($_REQUEST['cc']));
	}
	if (isset($_REQUEST['subject']) && !empty($_REQUEST['subject'])  ) {
		if (!empty($__event)) {
			// 1. Nettoyer les entrées sans casser les accents
			$subject = html_entity_decode((string) $__event->name, ENT_QUOTES | ENT_HTML5, 'UTF-8').': ';
		}
		$subject .= sanitize_text_field($_REQUEST['subject']);
	}
	if (isset($_REQUEST['message']) && !empty($_REQUEST['message']) ) {
		$message = nl2br_html(esc_html(esc_sql($_REQUEST['message'])));
		$message = stripslashes($message);
		$message = html_entity_decode($message);
		//$message = iconv('UTF-8','cp1252',$message);
	}
	if (isset($_REQUEST['pj']) ) {
		$pj = intval(esc_sql($_REQUEST['pj']));
	}
	
	$messageHTML = '<html >
	<body>
		<table>
		<tr>
			<td style="vertical-align: top;">
			<!--img alt="Logo Planif Event" src="data:image/png;base64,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"/-->
			<img alt="Planif Event"  src="cid:logo" />
			</td>
			<td>
				<H2 style="">'.$__event->name.'</H2>
				<H3 style="color: #FFB412;">Bonjour '.$firstname.' '.$lastname.',</H3>
				<span style=";font-size:18px !important;">'
				.$message
				.'
				<br><br><b><a href="https://planifevent.fr/wp-login.php/">Se connecter à mon compte</a></b>
				<br>À bientôt,
				<br>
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

	$messageHTML = '
<html>
<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
  <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color:#f7f7f7;padding:20px 0;">
    <tr>
      <td align="center">
        <table width="80%" border="0" cellspacing="0" cellpadding="0" style="border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
          	<tr style="background-color:rgba(113, 116, 68, 0.1); ">
                <td style="text-align: center; padding: 30px; border-bottom: 1px solid #eee;" width="20%">
					<img alt="Planif Event" src="cid:logo" style="width:140px;height:auto;display:block;">
				</td>
				<td style="text-align: left;">
					<H1 style="text-align: left; color: #FFB412;">Bonjour '.$firstname.' '.$lastname.'</H1>
				</td>
			</tr>

          <tr>
            <td colspan=2 style="padding:30px 40px;">
              <h2 style="color:#333333;margin-top:0;">'.$__event->name.'</h2>
              <p style="color:#555555;font-size:16px;line-height:1.6;margin-top:20px;">'
                .$message.
              '</p>
              <div style="margin:30px 0;text-align:center;">
                <a href="https://planifevent.fr/wp-login.php/" style="background-color:#FFB412;color:#ffffff;padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:bold;display:inline-block;">Se connecter à mon compte</a>
              </div>
              <p style="color:#777777;font-size:16px;line-height:1.6;">
                À bientôt,<br>
                <span style="color:#FFB412;font-weight:bold;">L’équipe Planif Event</span><br>
                <em>Planifier les agendas des bénévoles et intervenants de votre événement, sans frais.</em><br>
                <strong>Site web :</strong> <a href="https://planifevent.fr/" style="color:#FFB412;text-decoration:none;">planifevent.fr</a>
              </p>
            </td>
          </tr>
          <tr>
            <td colspan=2 style="background-color:#f1f1f1;padding:15px;text-align:center;color:#999999;font-size:12px;">
              &copy; '.date("Y").' Planif Event – Tous droits réservés
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';


	// le benevole est bien inscrit
	// ou mode ajax == false alors pas de user courant 
	if ( $modeAjax == false || !empty(getEventCurentUser($idEvent)) ){
		// sinon ==> le user courant a t-il les droits ?
		if ( $modeAjax == false || ($idbenevole == $current_user->ID 
									// ou s'il est manager
									|| isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
									|| isAdminEvent( $current_user->ID, $idEvent) 
									|| isCreatorEvent($current_user->ID, $idEvent))
		){
			// cas du bene sans email
			if (!empty($email)){
				//  controle des emails
				foreach ($email as $e) {
					$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
					$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
				}
				foreach ($cc as $e) {
					$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
					$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
				}
				if ($verifEmail){
					//php mailer variables
					$headers[]= "MIME-Version: 1.0" . "\n";
					$headers[]= "Content-type: text/html; charset=UTF-8" . "\n";
					$headers[]= "X-Priority: 1 (Higuest)\n";
					$headers[]= "X-MSMail-Priority: High\n";
					$headers[]= "Importance: High\n";

					$headers[] = "From: $from";
					//$headers[] = "Reply-To: $email[0]";
					for($i=1; $i<sizeof($email) ;$i++){
						$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($email[$i]), ""));
					}
					foreach($cc as $copy_to){
						$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($copy_to), ""));
					}
					/*
					foreach($bcc_to as $email){
						$headers[] = 'Bcc: '.$email;
					}*/
					/*
					$random_hash = md5(date('r', time())); 
					//$headers .= "\r\nMIME-Version: 1.0"; 
					$headers .= "\r\nContent-Type: multipart/mixed; boundary=\"".$random_hash."\"";
					//$headers .= "\r\nContent-Type: multipart/mixed; boundary=\"PHP-mixed-".$random_hash."\"";       
					*/
					//$headers[] = "Content-Type: multipart/mixed;";    
					//$headers[] = "Content-Transfer-Encoding: base64\n";
					// generation du PDF
					$attachments = null;
					if ( $pj == 1 ){
						try {
							$filename = pdf_benevole($idbenevole, $idEvent, $idPeriode, true);
							$filelogo = get_stylesheet_directory() . '/../../uploads/2022/09/cropped-logo.png'; //phpmailer will load this file  
							$attachments = array($filename);
						} catch (\Throwable $th) {
							$attachments = array();
						}
					}
					//Here put your Validation and send mail
					$sent = wp_mail($email[0], ($subject), $messageHTML, $headers, $attachments);
					unlink($filename); // Deleation of the created file.
				}
			}
			$return = $sent ? 0: 1 ;
			if ( !empty($idbenevole)  ){
				if ( !$sent ){
					update_user_meta($idbenevole, 'email_error', new Datetime());
				}
				else{
					delete_user_meta($idbenevole, 'email_error');
				}
			}
		}
	}
	if ($modeAjax == true){
		echo $return;
		exit;
		die();
	}
	else{
		return $return;
	}
}





/**
 * Envoie un email pour un responsable avec en PJ la fiche PDF du secteur
 * possibiltié d'envpuer avec en CC ce meme mail
 */
add_action('wp_ajax_sendEmailResponsable','ajax_sendEmailResponsable');
function ajax_sendEmailResponsable($modeAjax=true) {
	global $wpdb;
	global $current_user;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	unset($headers);
	$headers = []; 
	$__event = null;
	$user_info = null;
	$firstname = "";
	$lastname = "";
	$idEvent = null;
	$idPeriode = null;
	$email = [];
	$cc = [];
	$subject = "";
	$message = "\nVeuillez trouver en PJ votre planning pour votre participation.";
	$verifEmail = true;
	$sent = false;
	$pj = 1; // par defaut on envoie
	$return ='';
	$messageHTML = '';

	if (isset($_REQUEST['ids']) && !empty($_REQUEST['ids']) ) {
		$idSecteur = intval(esc_sql($_REQUEST['ids']));
	}
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
		$__event = getEvent($idEvent);
	}
	if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
	}
	if (isset($_REQUEST['a']) && !empty($_REQUEST['a']) ) {
		$email = explode(',', esc_sql($_REQUEST['a']));
	}
	if (isset($_REQUEST['cc']) && !empty($_REQUEST['cc']) ) {
		$cc = explode(',', esc_sql($_REQUEST['cc']));
	}
	if (isset($_REQUEST['subject']) && !empty($_REQUEST['subject']) ) {
		// $subject = html_entity_decode($__event->name." [chef d'équipe]: ".esc_sql($_REQUEST['subject']), 'UTF-8');
		// $subject = iconv('UTF-8','cp1252',$subject);
		// $subject = \PlanifEvent\Support\Encoding::utf8Encode($subject);

		// 1. Nettoyer les entrées sans casser les accents
		$event_name = html_entity_decode((string) $__event->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$user_subject = sanitize_text_field($_REQUEST['subject']); // Remplace esc_sql()

		// 2. Construire le sujet en UTF-8 (sans conversion)
		$subject = sprintf('%s [chef d\'équipe]: %s', $event_name, $user_subject);

		// 3. Vérifier l'encodage final (optionnel, pour débogage)
		if (mb_detect_encoding($subject, 'UTF-8', true) !== 'UTF-8') {
			error_log("Attention : le sujet n'est pas en UTF-8 ! Contenu : " . $subject);
		}
	}
	if (isset($_REQUEST['message']) && !empty($_REQUEST['message']) ) {
		$message = nl2br_html(esc_html(esc_sql($_REQUEST['message'])));
		$message = stripslashes($message);
		$message = html_entity_decode($message);
		//$message = iconv('UTF-8','cp1252',$message);
	}
	if (isset($_REQUEST['pj']) ) {
		$pj = intval(esc_sql($_REQUEST['pj']));
	}
	

	// le benevole est bien inscrit
	// ou mode ajax == false alors pas de user courant 
	if ( $modeAjax == false || !empty(getEventCurentUser($idEvent)) ){
		// sinon ==> le user courant a t-il les droits ?
		if ( $modeAjax == false || (// ou s'il est manager
									isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
									|| isAdminEvent( $current_user->ID, $idEvent) 
									|| isCreatorEvent($current_user->ID, $idEvent))
		){
			
			// generation du PDF
			$attachments = null;
			if ( $pj == 1 ){
				try {
					$filename = pdf_secteur($idSecteur, $idEvent, $idPeriode, true);
					$filelogo = get_stylesheet_directory() . '/../../uploads/2022/09/cropped-logo.png'; //phpmailer will load this file  
					$attachments = array($filename);
				} catch (\Throwable $th) {
					$attachments = array();
				}
			}
			// un envoie pour les responsables
			$rqtUserIDResp  ="SELECT user_id 
								FROM responsables_secteurs 
								WHERE event_id = $idEvent
								AND event_periode_id = $idPeriode
								AND secteur_id = $idSecteur
								AND date_unaffect IS NULL
								AND date_delete IS NULL";
			$listUserIDResp = $wpdb->get_results($rqtUserIDResp);
			if (!empty($listUserIDResp)){
				foreach ($listUserIDResp as $key => $userIdResp) {
					unset($headers);
					$headers = []; 
					//php mailer variables
					$headers[]= "MIME-Version: 1.0" . "\n";
					$headers[]= "Content-type: text/html; charset=UTF-8" . "\n";
					$headers[]= "X-Priority: 1 (Higuest)\n";
					$headers[]= "X-MSMail-Priority: High\n";
					$headers[]= "Importance: High\n";
					$headers[] = "From: $from";
					
					$user_info = get_userdata( $userIdResp->user_id );
					$firstname = ucwords((string) $user_info->first_name);
					$lastname = strtoupper((string) $user_info->last_name);
					$user_email = $user_info->user_email;

					$user_email = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($user_email), ""));
					$verifEmail = is_string(filter_var($user_email, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
					if ($verifEmail){
						$messageHTML = '<html >
									<body>
										<table>
										<tr>
											<td>
											<!--img alt="Logo Planif Event" src="data:image/png;base64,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"/-->
											<img alt="Planif Event"  src="cid:logo" />
											</td>
											<td>
											<H1 style="color: #FFB412;">Bonjour '.$firstname.' '.$lastname.',</H1>
											</td>
										</tr>
										</table>
										<span style=";font-size:18px !important;">'
										.$message
										.' <br><br>À bientôt,
										<br>
										<span style="color: #FFB412;font-size:24px !important;"><b>Planif Event</b></span>
										<br>
										</i>Planifier les agendas des bénévoles et des intervenants de votre évènement, sans frais.</i>
										<br>
										<b>Site web : <a href="https://planifevent.fr/">planifevent.fr</a></b>
										</span>
									</body>
									</html>';
						// ici on prends le 0 car le 1er c'est les resp
						
						// cas du bene sans email
						if (!empty($email)){
							//  controle des emails
							foreach ($email as $e) {
								$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
								$verifEmail = is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
								if ( $verifEmail ){
									$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
								}
							}
						}
						if (!empty($cc)){
							foreach ($cc as $e) {
								$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
								$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
								if ( $verifEmail ){
									$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
								}
							}
						}
						//Here put your Validation and send mail
						$sent &= wp_mail($user_email, ($subject), ($messageHTML), $headers, $attachments);
					}
				}
			}
			// cas des sans responsables
			else{
				$user_email = null;
				// cas du bene sans email
				if (!empty($email)){
					$user_email = $email[0];
					//  controle des emails
					foreach ($email as $e) {
						$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
						$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
					}
				}
				if (!empty($cc)){
					if ($user_email == null){
						$user_email = $cc[0];
					}
					foreach ($cc as $e) {
						$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
						$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
					}
				}
				if ($verifEmail && (!empty($email) || !empty($cc)) ){
					//php mailer variables
					unset($headers);
					$headers = []; 
					$headers[]= "MIME-Version: 1.0" . "\n";
					$headers[]= "Content-type: text/html; charset=UTF-8" . "\n";
					$headers[]= "X-Priority: 1 (Higuest)\n";
					$headers[]= "X-MSMail-Priority: High\n";
					$headers[]= "Importance: High\n";

					// un envoie par CC,
					$headers[] = "From: $from";
					//$headers[] = "Reply-To: $email[0]";
					for($i=1; $i<sizeof($email) ;$i++){
						$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($email[$i]), ""));
					}
					foreach($cc as $copy_to){
						$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($copy_to), ""));
					}

					$messageHTML = '<html >
								<body>
									<table>
									<tr>
										<td>
										<!--img alt="Logo Planif Event" src="data:image/png;base64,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"/-->
										<img alt="Planif Event"  src="cid:logo" />
										</td>
										<td>
										<H1 style="color: #FFB412;">Bonjour,</H1>
										</td>
									</tr>
									</table>
									<span style=";font-size:18px !important;">'
									.$message
									.' <br><br>À bientôt,
									<br>
									<span style="color: #FFB412;font-size:24px !important;"><b>Planif Event</b></span>
									<br>
									</i>Planifier les agendas des bénévoles et des intervenants de votre évènement, sans frais.</i>
									<br>
									<b>Site web : <a href="https://planifevent.fr/">planifevent.fr</a></b>
									</span>
								</body>
								</html>';
					//Here put your Validation and send mail
					$sent = wp_mail($user_email, ($subject), $messageHTML, $headers, $attachments);
				}
			}
			unlink($filename); // Deleation of the created file.
			$return = $sent ? 0: 1 ;
		}
	}
	if ($modeAjax == true){
		echo $return;
		exit;
		die();
	}
	else{
		return $return;
	}
}



/**
 * Envoie un email pour une benvevole avec en PJ sa fiche PDF
 * possibiltié d'envpuer avec en CC ce meme mail
 */
add_action('wp_ajax_sendEmailBySecteur','ajax_sendEmailBySecteur');
function ajax_sendEmailBySecteur() {
	global $wpdb;
	global $current_user;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	$subject = "Planif Event :";
	$__event = null;
	$message = "Bonjour, \nVeuillez trouver en PJ votre planning pour votre participation.\nCordialement,\nPlanif Event";
	unset($headers);
	$headers = []; 
	$verifEmail = true;
	$pj = 1; // par defaut on envoie
	$return = '';

	if (isset($_REQUEST['ids']) && !empty($_REQUEST['ids']) ) {
		$idSecteur = intval(esc_sql($_REQUEST['ids'])); // ou idSecteur si la liste des destinataires est nul
	}
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
		$__event = getEvent($idEvent);
	}
	if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
	}
	if (isset($_REQUEST['cc']) && !empty($_REQUEST['cc']) ) {
		$cc = explode(',', esc_sql($_REQUEST['cc']));
	}
	if (isset($_REQUEST['subject']) && !empty($_REQUEST['subject']) ) {
		//$subject = $__event->name.": ".esc_sql($_REQUEST['subject']);

		// $subject = html_entity_decode($__event->name." [bénévole]: ".esc_sql($_REQUEST['subject']));
		// $subject = iconv('UTF-8','cp1252',$subject);
		// $subject = \PlanifEvent\Support\Encoding::utf8Encode($subject);

		// 1. Nettoyer les entrées sans casser les accents
		$event_name = html_entity_decode((string) $__event->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$user_subject = sanitize_text_field($_REQUEST['subject']); // Remplace esc_sql()

		// 2. Construire le sujet en UTF-8 (sans conversion)
		$subject = sprintf('%s [bénévole]: %s', $event_name, $user_subject);

		// 3. Vérifier l'encodage final (optionnel, pour débogage)
		if (mb_detect_encoding($subject, 'UTF-8', true) !== 'UTF-8') {
			error_log("Attention : le sujet n'est pas en UTF-8 ! Contenu : " . $subject);
		}

	}
	if (isset($_REQUEST['message']) && !empty($_REQUEST['message']) ) {
		$message = nl2br_html(esc_html(esc_sql($_REQUEST['message'])));
		$message = stripslashes($message);
		$message = html_entity_decode($message);
	}

	if (isset($_REQUEST['pj']) ) {
		$pj = intval(esc_sql($_REQUEST['pj']));
	}

	// le benevole est bien inscrit
	if ( !empty(getEventCurentUser($idEvent)) ){
		// le user courant
		if ( isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
			|| isAdminEvent( $current_user->ID, $idEvent) 
			|| isCreatorEvent($current_user->ID, $idEvent)  ){

			//  controle des emails
			foreach ($cc as $e) {
				$e = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($e), ""));
				$verifEmail &= is_string(filter_var($e, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
			}
			// on envoie un mail sur la liste des secteurs des benevoles
			if ($verifEmail){
				$rqt = "SELECT DISTINCT a.userId
						FROM planning p, agenda a
						WHERE p.secteur = $idSecteur
						AND a.planningId = p.id
						AND a.event_id = $idEvent
						AND a.event_periode_id = $idPeriode";
				$listUserIdBySecteur = $wpdb->get_results($rqt);
				foreach ($listUserIdBySecteur as $key => $currUserID) {
					$idbenevole = $currUserID->userId;
					$user_info = get_userdata( $idbenevole );
					$firstname = ucwords((string) $user_info->first_name);
					$lastname = strtoupper((string) $user_info->last_name);
					/*
					$user_email = $user_info->user_email;
					if ( metadata_exists( 'user', $idbenevole, 'email_import' ) ) {
						$emailImport = get_user_meta($idbenevole, 'email_import',true);
					}
					if ( metadata_exists( 'user', $idbenevole, 'active' ) ) {
						$activeAcount = intval(get_user_meta($idbenevole, 'active',true));
						if( $activeAcount <= 0 ){
							$user_email = $emailImport;
						}
					}*/
					$user_email = getEmailBenevoleImportOrNot( $idbenevole);

					$user_email = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($user_email), ""));
					$verifEmail = is_string(filter_var($user_email, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);
					if ($verifEmail){
						$messageHtml = '<html >
									<body>
										<table>
										<tr>
											<td>
											<img alt="Planif Event"  src="cid:logo" />
											</td>
											<td>
											<H1 style="color: #FFB412;">Bonjour '.$firstname.' '.$lastname.',</H1>
											</td>
										</tr>
										</table>
										<span style=";font-size:18px !important;">'
										.$message
										.' <br><br>À bientôt,
										<br>
										<span style="color: #FFB412;font-size:24px !important;"><b>Planif Event</b></span>
										<br>
										</i>Planifier les agendas des bénévoles et des intervenants de votre évènement, sans frais.</i>
										<br>
										<b>Site web : <a href="https://planifevent.fr/">planifevent.fr</a></b>
										</span>
									</body>
									</html>';
						unset($headers);
						$headers = []; 
						//php mailer variables
						$headers[]= "MIME-Version: 1.0" . "\n";
						$headers[]= "Content-type: text/html; charset=UTF-8" . "\n";
						$headers[]= "X-Priority: 1 (Higuest)\n";
						$headers[]= "X-MSMail-Priority: High\n";
						$headers[]= "Importance: High\n";
						$headers[] = "From: $from";

						foreach($cc as $copy_to){
							$headers[] = "Cc: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($copy_to), ""));
						}
						// generation du PDF
						$attachments = null;
						if ( $pj == 1 ){
							try {
								$filename = pdf_benevole($idbenevole, $idEvent, $idPeriode, true);
								$filelogo = get_stylesheet_directory() . '/../../uploads/2022/09/cropped-logo.png'; //phpmailer will load this file  
								$attachments = array($filename);
							} catch (\Throwable $th) {
								$attachments = array();
							}
						}
						else{
							$attachments = null;
						}
						//Here put your Validation and send mail
						$sent = wp_mail($user_email, ($subject), ($messageHtml), $headers, $attachments);
						unlink($filename); // Deleation of the created file.
						$return = $sent ? 0: 1 ;
					}
				}
			}
		}
	}
	echo $return;
	wp_die();
}




/**
 * ===========================================================================
 * Requete AJAX
 * Export des données en PDF, CSv, XLS
 * ===========================================================================
 */



/**
 * Export des données en PDF du secteur
 */
add_action('wp_ajax_pdf_secteur','ajax_pdf_secteur');
function ajax_pdf_secteur() {
	// Si sortie PDF directe :
    header('Content-Type: application/pdf; charset=UTF-8');
	global $wpdb;
	global $current_user;
	$isManager = false;
	
	if (isset($_REQUEST['ids']) && !empty($_REQUEST['ids']) ) {
		$idSecteur = intval(esc_sql($_REQUEST['ids']));
	}
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
	}
	if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
	}

	// le benevole est bien inscrit
	if ( !empty(getEventCurentUser($idEvent)) ){
		// le user courant
		if ( isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
		|| isAdminEvent( $current_user->ID, $idEvent) 
		|| isCreatorEvent($current_user->ID, $idEvent)  ){
			pdf_secteur($idSecteur, $idEvent, $idPeriode);
		}
	}
	wp_die();
}



function pdf_secteur($idSecteur, $idEvent, $idPeriode, $onEmail=false) {
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idSecteur !== null && $idSecteur !== '') { $idSecteur = (int) $idSecteur; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$data = null;
	$filename = "";

	if ( !empty($idSecteur) && !empty($idEvent) && !empty($idPeriode) ){
		// recuperer les données custom
		/*$rqt = "SELECT s.id
				, s.name
				, IFNULL(s.descriptif, '') descriptif
				, IFNULL(s.localisation, '') localisation
				, sp.is_valide
				, s.is_visible
				, GROUP_CONCAT(rs.user_id) as list_resp_id
				, GROUP_CONCAT(up.phoneFixe) as list_resp_phone_fixe
				, GROUP_CONCAT(up.phoneMobile) as list_resp_phone_mobile
				FROM secteurs s 
				LEFT JOIN secteurs_periodes sp ON sp.secteur_id = s.id 
				LEFT JOIN responsables_secteurs rs ON rs.secteur_id = s.id 
				LEFT JOIN user_plus up ON up.userIdWP = rs.user_id
				WHERE s.id = $idSecteur
				AND s.date_delete IS NULL
				and sp.event_periode_id = $idPeriode
				and rs.event_periode_id = $idPeriode
				AND rs.date_unaffect IS NULL";*/
		$rqt = "SELECT 
				s.id,
				s.name,
				COALESCE(s.descriptif, '') AS descriptif,
				COALESCE(s.localisation, '') AS localisation,
				sp.is_valide,
				s.is_visible,
				GROUP_CONCAT(DISTINCT rs.user_id) AS list_resp_id,
				GROUP_CONCAT(DISTINCT up.phoneFixe) AS list_resp_phone_fixe,
				GROUP_CONCAT(DISTINCT up.phoneMobile) AS list_resp_phone_mobile

			FROM secteurs s

			LEFT JOIN secteurs_periodes sp 
				ON sp.secteur_id = s.id 
				AND sp.event_periode_id = %d

			LEFT JOIN responsables_secteurs rs 
				ON rs.secteur_id = s.id 
				AND rs.event_periode_id = %d 
				AND rs.date_unaffect IS NULL

			LEFT JOIN user_plus up 
				ON up.userIdWP = rs.user_id

			WHERE 
				s.id = %d
				AND s.date_delete IS NULL

			GROUP BY 
				s.id, s.name, s.descriptif, s.localisation, sp.is_valide, s.is_visible
			";
		$rqt = $wpdb->prepare($rqt, $idPeriode, $idPeriode, $idSecteur);
		$dataSecteur = $wpdb->get_row($rqt);


		// recuperer le planning
		/*$rqt = '
			SELECT  pc.label_jour jour
			, pc.color_day
			, group_concat( TIME_FORMAT(p.horaire, "%H:%i") ORDER BY p.horaire ) heures
			, group_concat( TIME_FORMAT(p.horaire_fin, "%H:%i") ORDER BY p.horaire ) heures_fin
			, group_concat( p.quota_min						ORDER BY p.horaire ) matin_quota_min
			, group_concat( p.quota_max						ORDER BY p.horaire ) matin_quota_max
			, group_concat( p.id  						  	ORDER BY p.horaire ) list_planning_id
			FROM planning_config pc
			LEFT JOIN planning p ON pc.id = p.jour and p.secteur =  "'.esc_sql($idSecteur).'"
			WHERE pc.is_visible = 1
			AND pc.event_id = '.$idEvent.' 
			AND pc.event_periode_id = '.$idPeriode .'
			Group by pc.label_jour
			ORDER BY pc.ordre';*/
		$rqt = $wpdb->prepare("
						SELECT  
							pc.label_jour AS jour,
							pc.color_day,
							GROUP_CONCAT(TIME_FORMAT(p.horaire, '%%H:%%i') ORDER BY p.horaire) AS heures,
							GROUP_CONCAT(TIME_FORMAT(p.horaire_fin, '%%H:%%i') ORDER BY p.horaire) AS heures_fin,
							GROUP_CONCAT(p.quota_min ORDER BY p.horaire) AS matin_quota_min,
							GROUP_CONCAT(p.quota_max ORDER BY p.horaire) AS matin_quota_max,
							GROUP_CONCAT(p.id ORDER BY p.horaire) AS list_planning_id
						FROM planning_config pc
						LEFT JOIN planning p 
							ON p.jour = pc.id 
							AND p.secteur = %d
						WHERE 
							pc.is_visible = 1
							AND pc.event_id = %d
							AND pc.event_periode_id = %d
						GROUP BY pc.label_jour, pc.color_day
						ORDER BY pc.ordre
						", $idSecteur, $idEvent, $idPeriode);

		$calendarSecteur = $wpdb->get_results($rqt);

		// generation du PDF
		if ($onEmail == false){
			ob_start(); // pour le generation en flux
		}
		require_once PE_THEME_DIR . '/views/pdf/pdf_secteur.php';
		$pdf = new PDFSecteur();
		$pdf->AddPage();
		$pdf->SetAuthor('PlanifEvent.fr');
		if ( !empty($dataSecteur) ){
			// Titre    
			$pdf->addTitre($dataSecteur, getEvent($idEvent), getEventPeriode($idEvent, $idPeriode));
		}
		$pdf->Ln();		// saut de ligne*s
		if (  !empty($calendarSecteur) ){
			$pdf->ImprovedTable($calendarSecteur,  $idEvent, $idPeriode);
		}
		if ($onEmail == false){
			if ( !empty($dataSecteur) ){
				$pdf->Output('', remove_accents_pure(decode_html_entities($dataSecteur->name)) .'__'.(new Datetime())->format("Y-m-d--h-m-s"));
			}
			else{
				$pdf->Output('', 'Incomplet__'.(new Datetime())->format("Y-m-d--h-m-s"));
			}
			ob_end_flush();
		}
		else{
			$filename = get_stylesheet_directory() ."/PDF_generated/".remove_accents_pure(decode_html_entities($dataSecteur->name)).'__'.(new Datetime())->format("Y-m-d_h-m-s").".pdf";
			$pdf->Output($filename, "F"); // "F" is for saving the file on the server
		}
	}
	return $filename;
}




/**
 * Export l'attestation en PDF AUTOMATIQUE de planifevent
 */
 add_action('wp_ajax_pdf_attestation_urssaf','ajax_pdf_attestation_urssaf');
 function ajax_pdf_attestation_urssaf() {
	 global $wpdb;
	 global $current_user;
	 $return 	= -1; // tout est nok
	 
	 if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		 $idEvent = intval(esc_sql($_REQUEST['ide']));
	 }
	 if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		 $idPeriode = intval(esc_sql($_REQUEST['idp']));
	 }
 
	 // le benevole est bien inscrit
	 if ( !empty($idEvent) && !empty($idPeriode) && !empty(getEventCurentUser($idEvent)) ){
		 // le user courant est admin ou creator
		 if (  isAdminEvent( $current_user->ID, $idEvent) 
		 || isCreatorEvent($current_user->ID, $idEvent)  )
		 {

			// generation du PDF
			ob_start();

			// Export PDF si demandé
			require_once PE_THEME_DIR . '/views/pdf/pdf_urssaf.php';
			$pdf = new PDFUrssaf($idEvent, $idPeriode);
			$pdf->generateContent();

			$pdf->Output('', 'Recap_Temps_Travail_Periode-'.(new Datetime())->format("Y-m-d--h-m-s"));
			ob_end_flush();
		 }
	 }
 
	 echo $return;
	 wp_die(); // Important pour terminer l'exécution du script AJAX
 }






/**
 * Export l'attestation en PDF AUTOMATIQUE de planifevent
 */
 add_action('wp_ajax_pdf_attestation','ajax_pdf_attestation');
 function ajax_pdf_attestation() {
	 global $wpdb;
	 global $current_user;
	 $return 	= -1; // tout est nok
	 $isManager = false;
	 $dataAskCertif	= null;
	 $dataVolumHoraire	= null;
	 $president	= null;
	 $idEvent 	= null;
	 $idPeriode = null;
	 $idbenevole = null;
	 
	 if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		 $idEvent = intval(esc_sql($_REQUEST['ide']));
	 }
	 if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		 $idPeriode = intval(esc_sql($_REQUEST['idp']));
	 }
	 if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ) {
		 $idbenevole = intval(esc_sql($_REQUEST['id']));
	 }
 
	 // le benevole est bien inscrit
	 if ( !empty($idEvent) && !empty($idPeriode) && !empty(getEventCurentUser($idEvent)) ){
		 // le user courant
		 if ( $idbenevole == $current_user->ID 
		 // ou s'il est manager
		 || isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
		 || isAdminEvent( $current_user->ID, $idEvent) 
		 || isCreatorEvent($current_user->ID, $idEvent)  )
		 {
			// recuperer prenom et nom
			$user_info   = get_userdata( $idbenevole );
			$firstname   = ucwords((string) $user_info->first_name);
			$lastname    = strtoupper((string) $user_info->last_name);
			// recuperer les données event & periode
			$dataEvent   = getEvent($idEvent);
			$dataPeriode = getEventPeriode($idEvent, $idPeriode);
			$dataEI 	 = getDataEventInscrit($idEvent, $idPeriode, $idbenevole);
			if (empty($dataEI->code_authentification)){
				// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
				if (!is_object($dataEI)) { $dataEI = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
				$dataEI->code_authentification = setCodeAttestationEventInscrit($idEvent, $idPeriode, $idbenevole);
			}
			// remonté automatique
			$dataVolumHoraire = getVolumeHoraire($idbenevole, $idEvent, $idPeriode);

			// suite demande de précision
			$president = $wpdb->get_row("SELECT *
									FROM certification_responsable
									WHERE event_periode_id = $idPeriode
									ORDER BY date_declare DESC
									LIMIT 1
								");
				// generation du PDF
			ob_start();
			require_once PE_THEME_DIR . '/views/pdf/pdf_attestation.php';
			$pdf = new PDFAttestation();
			$pdf->AddPage();
			$pdf->SetAuthor('PlanifEvent.fr');
			// Titre    
			$pdf->addTitre($user_info, $dataEvent, $dataPeriode
							,$dataEI->code_authentification);
			if ( !empty($dataVolumHoraire) ){
				$pdf->addAttestation($lastname, $firstname, $dataEI, $dataVolumHoraire, $dataEvent, $dataPeriode);
			}
			$pdf->Output('', 'Attestation_certifiante_'.remove_accents_pure(decode_html_entities($firstname.'_'.$lastname)).'--'.(new Datetime())->format("Y-m-d--h-m-s"));
			ob_end_flush();
		 }
	 }
 
	 echo $return;
	 wp_die(); // Important pour terminer l'exécution du script AJAX
 }







/**
 * Export l'attestation en PDF Personnalisé
 */
add_action('wp_ajax_pdf_attestation_perso','ajax_pdf_attestation_perso');
function ajax_pdf_attestation_perso() {
	global $wpdb;
	global $current_user;
	$return 	= -1; // tout est nok
	$isManager = false;
	$dataAskCertif	= null;
	$dataVolumHoraire	= null;
	$president	= null;
	$idEvent 	= null;
	$idPeriode = null;
	$idbenevole = null;
	
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
	}
	if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
	}
	if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['id']));
	}

	// le benevole est bien inscrit
	if ( !empty($idEvent) && !empty($idPeriode) && !empty(getEventCurentUser($idEvent)) ){
		// le user courant
		if ( $idbenevole == $current_user->ID 
		// ou s'il est manager
		|| isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
		|| isAdminEvent( $current_user->ID, $idEvent) 
		|| isCreatorEvent($current_user->ID, $idEvent)  )
		{
		   // recuperer prenom et nom
		   $user_info   = get_userdata( $idbenevole );
		   $firstname   = ucwords((string) $user_info->first_name);
		   $lastname    = strtoupper((string) $user_info->last_name);
		   // recuperer les données event & periode
		   $dataEvent   = getEvent($idEvent);
		   $dataPeriode = getEventPeriode($idEvent, $idPeriode);
		   $dataEI 	 = getDataEventInscrit($idEvent, $idPeriode, $idbenevole);
		   
		   // remonté automatique
		   $dataVolumHoraire = getVolumeHoraire($idbenevole, $idEvent, $idPeriode);

		   // suite demande de précision
		   $dataAskCertif = $wpdb->get_row("SELECT *
								   FROM certification
								   WHERE user_id = $idbenevole
								   AND event_periode_id = $idPeriode
							   "); 
	   
		   $president = $wpdb->get_row("SELECT *
								   FROM certification_responsable
								   WHERE event_periode_id = $idPeriode
								   ORDER BY date_declare DESC
								   LIMIT 1
							   ");
			if ( !empty($dataVolumHoraire) ){
				// generation du PDF
			   ob_start();
			   require_once PE_THEME_DIR . '/views/pdf/pdf_attestation_perso.php';
			   $pdf = new PDFAttestation();
			   $pdf->AddPage();
			   $pdf->SetAuthor('PlanifEvent.fr');
			   // Titre    
			   $pdf->addTitre($user_info, $dataEvent, $dataPeriode
							   ,$dataAskCertif->code_authentification);
			   $pdf->addAttestation($lastname, $firstname, $president, $dataVolumHoraire, $dataAskCertif, $dataEvent, $dataPeriode);
			   
			   $pdf->Output('', 'Attestation_certifiante_'.remove_accents_pure(decode_html_entities($firstname.'_'.$lastname)).'--'.(new Datetime())->format("Y-m-d--h-m-s"));
			   ob_end_flush();

		   }
		}
	}

	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}






/**
 * Export la fiche inscription en PDF
 * @deprecated : attention pas fini donc des bug
 */
add_action('wp_ajax_pdf_fiche_inscription','ajax_pdf_fiche_inscription');
function ajax_pdf_fiche_inscription() {
	global $wpdb;
	global $current_user;
	$isManager = false;
	$idEvent = null;
	$idPeriode = null;
	
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) 
	&& isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
		// le benevole est bien inscrit
		if ( !empty(getEventCurentUser($idEvent)) ){
			// le user courant
			if ( isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
			|| isAdminEvent( $current_user->ID, $idEvent) 
			|| isCreatorEvent($current_user->ID, $idEvent)  ){
				pdf_fiche_inscription($idEvent, $idPeriode);
			}
		}
	}
	wp_die(); // Important pour terminer l'exécution du script AJAX
}

/**
 * Export la fiche inscription en PDF
 * @deprecated : attention pas fini donc des bug
 */
function pdf_fiche_inscription($idEvent, $idPeriode) {
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$data = null;

	if (  !empty($idEvent) && !empty($idPeriode) ){
		// recuperer prenom et nom
		//$user_info = get_userdata( $idSecteur );
		// recuperer les données custom
		$rqt = "SELECT s.id id_secteur, s.name
				, GROUP_CONCAT(rs.user_id) as list_resp_id
				, GROUP_CONCAT(up.phoneFixe) as list_resp_phone_fixe
				, GROUP_CONCAT(up.phoneMobile) as list_resp_phone_mobile
				FROM secteurs s 
				LEFT JOIN responsables_secteurs rs ON rs.secteur_id = s.id 
				LEFT JOIN user_plus up ON up.userIdWP = rs.user_id
				WHERE s.date_delete IS NULL
				AND rs.date_unaffect IS NULL
				AND s.id_event = $idEvent
				AND s.event_periode_id = $idPeriode ";
		$dataSecteur = $wpdb->get_row($rqt);

		// recuperer le planning
		$rqt = '
			SELECT  pc.label_jour jour
			, pc.color_day
			, group_concat( TIME_FORMAT(p.horaire, "%H:%i") ORDER BY p.horaire ) heures
			, group_concat( p.quota_min						ORDER BY p.horaire ) matin_quota_min
			, group_concat( p.quota_max						ORDER BY p.horaire ) matin_quota_max
			, group_concat( p.id  						  	ORDER BY p.horaire ) list_planning_id
			FROM planning_config pc
			LEFT JOIN planning p ON pc.id = p.jour and p.secteur =  "'.esc_sql($dataSecteur->id_secteur).'"
			WHERE pc.is_visible = 1
			AND pc.event_id = '.$idEvent.' 
			Group by pc.label_jour
			ORDER BY pc.ordre';
		$calendarSecteur = $wpdb->get_results($rqt);

        if ( !empty($dataSecteur) && !empty($calendarSecteur) ){
			// generation du PDF
			ob_start();
			require_once PE_THEME_DIR . '/views/pdf/pdf_fiche_inscription.php';
			$pdf = new PDF();
			$pdf->AddPage();
			$pdf->SetAuthor('PlanifEvent.fr');
			// Titre    
			$pdf->addTitre($dataSecteur, getEvent($idEvent), getEventPeriode($idEvent, $idPeriode));
			$pdf->Ln();		// saut de ligne
			$pdf->ImprovedTable(array(30, 80, 80), $calendarSecteur, $idPeriode);
			
			$pdf->Output('', \PlanifEvent\Support\Encoding::utf8Decode($dataSecteur->name).'--'.(new Datetime())->format("Y-m-d--h-m-s"));
			ob_end_flush();

		}
	}
}


/**
 * Export des données en PDF du benevoles
 */
add_action('wp_ajax_pdf_benevole','ajax_pdf_benevole');
function ajax_pdf_benevole() {
	global $wpdb;
	global $current_user;
	$isManager = false;
	
	if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['id']));
	}
	if (isset($_REQUEST['idP']) && !empty($_REQUEST['idP']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idP']));
	}
	$idEvent = getURLEventID();

	// le benevole est bien inscrit
	if ( !empty(getEventCurentUser($idEvent)) ){
		// le user courant
		if ( $idbenevole == $current_user->ID 
		// ou s'il est manager
		|| isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
		|| isAdminEvent( $current_user->ID, $idEvent) 
		|| isCreatorEvent($current_user->ID, $idEvent)  ){
			pdf_benevole($idbenevole, $idEvent, $idPeriode);
		}
	}
	wp_die(); // Important pour terminer l'exécution du script AJAX
}




function pdf_benevole($idUser, $idEvent, $idPeriode, $onEmail=false) {
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idUser !== null && $idUser !== '') { $idUser = (int) $idUser; }
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
	global $wpdb;
	$data = null;
	$doc = null;
	$filename = "";

	if ( !empty($idUser) && !empty($idEvent) && !empty($idPeriode) && $idUser > 2){		// on ne prend pas l'id du admin WP et du Gestionnaire
		// recuperer prenom et nom
		$user_info = get_userdata( $idUser );
		// recuperer les données custom
		if ( !isDeleteOrDesinscrit($idUser, $idEvent) ){
			$rqt = 'SELECT 
					coalesce(concat(substring(phoneFixe,1,2)
									," ",substring(phoneFixe,3,2)
									," ",substring(phoneFixe,5,2)
									," ",substring(phoneFixe,7,2)
									," ",substring(phoneFixe,9,2)),"") phoneFixe
					, coalesce(concat(substring(phoneMobile,1,2)
									," ",substring(phoneMobile,3,2)
									," ",substring(phoneMobile,5,2)
									," ",substring(phoneMobile,7,2)
									," ",substring(phoneMobile,9,2)),"") phoneMobile
					, IFNULL(`Adresse`, "") Adresse
					, IFNULL( IF(LENGTH(`CodePostal`)<5, CONCAT("0", `CodePostal`),`CodePostal`) , "") CodePostal
					, UPPER(IFNULL(`Ville`, "")) Ville
					FROM user_plus u WHERE u.userIdWP='.$idUser;
			$data = $wpdb->get_row($rqt);
		}

		// recuperer lex voeux
		$rqt = 'SELECT distinct pc.label_jour as jour, 
				group_concat( CASE WHEN a.periode_dispo = 1 THEN s.name END ORDER BY s.name SEPARATOR "\n") AS matin,
				group_concat( CASE WHEN a.periode_dispo = 2 THEN s.name END ORDER BY s.name SEPARATOR "\n") AS aprem,
				group_concat( CASE WHEN a.periode_dispo = 3 THEN s.name END ORDER BY s.name SEPARATOR "\n") AS soir
				FROM agenda_voeux a , planning_config pc, secteurs s
				WHERE a.user_id =  "'.$idUser.'" 
				AND a.planning_config_id = pc.id
				AND pc.event_id = '.$idEvent.'
				AND s.id = a.secteur_id
				AND pc.is_visible = 1
				AND pc.event_periode_id = '.$idPeriode.' 
				AND s.is_visible = 1
				AND s.date_delete IS NULL
				Group by pc.id, pc.label_jour
				ORDER BY pc.ordre';
		$voeuxUser = $wpdb->get_results($rqt);

		
		// recuperer le planning
		$rqt = 'SELECT distinct pc.label_jour as jour, 
					group_concat(Concat(TIME_FORMAT( pmatin.horaire, "%H:%i"), IFNULL(TIME_FORMAT( pmatin.horaire_fin, " à %H:%i"),""), " ", s.name)  ORDER BY pmatin.horaire , "" SEPARATOR "\n") AS matin,
					group_concat(Concat(TIME_FORMAT( paprem.horaire, "%H:%i"), IFNULL(TIME_FORMAT( paprem.horaire_fin, " à %H:%i"),""), " ", s.name)  ORDER BY paprem.horaire , "" SEPARATOR "\n") AS aprem,
					group_concat(Concat(TIME_FORMAT( psoir.horaire, "%H:%i"),  IFNULL(TIME_FORMAT( psoir.horaire_fin, " à %H:%i"),""), " ", s.name)   ORDER BY psoir.horaire , "" SEPARATOR "\n") AS soir
				FROM agenda a 
				INNER JOIN planning p ON a.planningId = p.id 
				INNER JOIN planning_config pc ON pc.id = p.jour 
				LEFT JOIN planning pmatin ON a.planningId = pmatin.id and pmatin.horaire BETWEEN "00:00" AND "11:59"
				LEFT JOIN planning paprem ON a.planningId = paprem.id and paprem.horaire BETWEEN "12:00" AND "18:59"
				LEFT JOIN planning psoir  ON a.planningId = psoir.id  and psoir.horaire  BETWEEN "19:00" AND "24:00"
				, secteurs s
				WHERE a.userid =  "'.$idUser.'" 
				AND a.event_periode_id =  "'.$idPeriode.'"
				AND p.secteur = s.id 
				AND pc.event_id = '.$idEvent.'
				AND pc.event_periode_id = '.$idPeriode.' 
				AND pc.is_visible = 1
				AND s.is_visible = 1
				AND s.date_delete IS NULL
				Group by p.jour
				ORDER BY pc.ordre';
		$calendarUser = $wpdb->get_results($rqt);
        
		/*
		foreach ($calendarUser as $currDayUser) {
			$currDayUserMatin = $currDayUser->matin;
			$currDayUserAprem = $currDayUser->aprem;
			if ($currDayUser->jour == "Dimanche"){
				$return .= sprintf($rowTrDayRaceHTML, $currDayUser->jour, $currDayUserMatin, $currDayUserAprem);
			}else{
				$return .= sprintf($rowTrDayHTML, $currDayUser->jour, $currDayUserMatin, $currDayUserAprem);
			}
		}*/


		// question personnalisées
		// ----------------------------------------------
		$rqt = "SELECT  q.id, q.label, q.label_sumup, q.type, q.list_value, a.query_value
				FROM query q LEFT JOIN answer a ON a.query_id = q.id AND a.user_id = $idUser
				WHERE q.statut = 0
				AND q.event_id = $idEvent
				AND q.event_periode_id = $idPeriode
				ORDER BY rang";
		$tabCustomQuery = $wpdb->get_results($rqt);

		
		// liste des secteurs
		// ----------------------------------------------
		// l'agenda est défini
		if (!empty($calendarUser)){
			$rqt = "SELECT distinct s.id, s.name
						, IFNULL(s.localisation, '') localisation
						, IFNULL(s.descriptif, '') descriptif
						, GROUP_CONCAT( distinct rs.user_id) list_resp_id
						, GROUP_CONCAT(distinct up.phoneFixe) as list_resp_phone_fixe
						, GROUP_CONCAT(distinct up.phoneMobile) as list_resp_phone_mobile
					FROM agenda a, planning p, secteurs s
					LEFT JOIN responsables_secteurs rs 
							ON s.id = rs.secteur_id 
							AND rs.event_id = $idEvent 
							AND rs.event_periode_id = $idPeriode
							AND rs.date_delete IS NULL
							AND rs.date_unaffect IS NULL
					LEFT JOIN user_plus up ON up.userIdWP = rs.user_id
					WHERE a.userid =  $idUser
					AND a.event_id = $idEvent
					AND a.event_periode_id =  $idPeriode
					AND a.planningId = p.id 
					AND p.secteur = s.id 
					AND s.is_visible = 1
					AND s.date_delete IS NULL
					Group by s.name, localisation, descriptif
					ORDER BY s.name";
			$secteurQRCode = $wpdb->get_results($rqt);
		}
		// sinon il faut les secteurs des voeux
		else{
			$rqt = "SELECT distinct s.id, s.name
						, IFNULL(s.localisation, '') localisation
						, IFNULL(s.descriptif, '') descriptif
						, GROUP_CONCAT( distinct rs.user_id) list_resp_id
						, GROUP_CONCAT(distinct up.phoneFixe) as list_resp_phone_fixe
						, GROUP_CONCAT(distinct up.phoneMobile) as list_resp_phone_mobile
					FROM agenda_voeux a , planning_config pc, secteurs s
					LEFT JOIN responsables_secteurs rs 
							ON s.id = rs.secteur_id 
							AND rs.event_id = $idEvent 
							AND rs.event_periode_id = $idPeriode
							AND rs.date_delete IS NULL
							AND rs.date_unaffect IS NULL
					LEFT JOIN user_plus up ON up.userIdWP = rs.user_id
					WHERE a.user_id =  $idUser 
					AND a.planning_config_id = pc.id
					AND pc.event_id = $idEvent
					AND s.id = a.secteur_id
					AND pc.is_visible = 1
					AND pc.event_periode_id = $idPeriode
					AND s.is_visible = 1
					AND s.date_delete IS NULL
					Group by s.name, s.localisation, s.descriptif
					ORDER BY s.name";
			$secteurQRCode = $wpdb->get_results($rqt);

		}
		
		if ($user_info != null){
			// generation du PDF
			if ($onEmail == false){
				ob_start(); // pour le generation en flux
			}
			require_once PE_THEME_DIR . '/views/pdf/pdf_benevole.php';
			$pdf = new PDFBenevole();
			$pdf->AddPage();
			$pdf->SetAuthor('PlanifEvent.fr');
			// Titre    
			$pdf->addTitre($user_info, getEvent($idEvent), getEventPeriode($idEvent, $idPeriode));
			
			// gestion du email et traceur "Import"
			// -----------------------------------
			/*
			$email = $user_info->user_email;
			if ( metadata_exists( 'user', $idUser, 'email_import' ) ) {
				$emailImport = get_user_meta($idUser, 'email_import',true);
			}
			if ( metadata_exists( 'user', $idUser, 'active' ) ) {
				$activeAcount = intval(get_user_meta($idUser, 'active',true));
				if( $activeAcount <= 0 ){
					$email = $emailImport;
				}
			}*/
			$email = getEmailBenevoleImportOrNot( $idUser);
			$pdf->addContact($data, $email);
			$pdf->addCustomQuery( $tabCustomQuery);
			$pdf->Ln();		// saut de ligne
			//$pdf->ImprovedTable2(array(30, 80, 80),array("Jour", "Matin", "Aprem") , $calendarUser);
			$pdf->addVoeux(array(30, 80, 80), $voeuxUser);
			$pdf->addAgenda(array(30, 80, 80), $calendarUser);
			$pdf->addPagDescSecteur($secteurQRCode, $idEvent, $idPeriode);
		
            $firstname = ucwords(ft_str_suppr_acc_car_spec($user_info->first_name));
            $lastname = strtoupper(ft_str_suppr_acc_car_spec($user_info->last_name));
            if ( isDeleteOrDesinscrit($user_info->ID, $idEvent, $idPeriode) ){
                $firstname = substr($firstname, 0, 2)."...";
                $lastname = substr($lastname, 0, 2)."...";
            }
			if ($onEmail == false){
				$doc = $pdf->Output('', remove_accents_pure(decode_html_entities($firstname."_".$lastname)).'_'.(new Datetime())->format("Y-m-d_h-m-s"));
				ob_end_flush();  // pour le generation en flux
			}
			else{
				$filename = get_stylesheet_directory() ."/PDF_generated/".remove_accents_pure(decode_html_entities($firstname."_".$lastname)).'_'.(new Datetime())->format("Y-m-d_h-m-s").".pdf";
				$pdf->Output($filename, "F"); // "F" is for saving the file on the server
			}
		}
	}
	return $filename;
}





/**
 * Export des données en Excel avec l'aide Spreadsheet_Excel_Writer
 */
add_action('wp_ajax_xls_planning','ajax_xls_planning');
function ajax_xls_planning() {

	// [V2] PHPExcel n'est plus maintenue et plante en PHP 8 ; les colonnes passent par SheetCompat (base 0 comme avant)
	pe_require_composer_library(\PhpOffice\PhpSpreadsheet\IOFactory::class); // [V2] PhpSpreadsheet (Composer) remplace PHPExcel

    global $wpdb;

    if (
        isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) &&
        isset($_REQUEST['idp']) && !empty($_REQUEST['idp'])
    ) {

        $idEvent   = intval($_REQUEST['ide']);
        $idPeriode = intval($_REQUEST['idp']);

        // ================== JOURS ==================
        $sql_list_day = "SELECT * 
                         FROM planning_config p
                         WHERE p.event_id = $idEvent
                         AND p.event_periode_id = $idPeriode
                         AND p.is_visible = 1
                         ORDER BY p.ordre";

        $days = $wpdb->get_results($sql_list_day);

        if (empty($days)) return;

        $descEventPeriode = getEventPeriode($idEvent, $idPeriode);

        // ================== EXCEL ==================
        // [V2] les modèles resources/excel/ ont été convertis en .xlsx : la zone d'impression des .xls
        // [V2] (écrite entre parenthèses) faisait planter le lecteur xls avec "Invalid cell coordinate"
        $fileType = 'Xlsx'; // [V2] format moderne : le lecteur .xls de PhpSpreadsheet ne relit pas les modèles
        $fileName = PE_THEME_DIR . '/resources/excel/Template-Planning-Benevole.xlsx';

        $objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($fileType);
        $objPHPExcel = $objReader->load($fileName);
        $sheet = $objPHPExcel->setActiveSheetIndex(0);

        // Headers
        $sheet->setCellValue('C1', "Version-".date("Y-m-d_H\hi"));
        $sheet->setCellValue(
            'F2',
            'Bénévoles '.html_entity_decode($descEventPeriode->name.' - '.$descEventPeriode->name_periode)
        );

        // ================== COLONNES JOURS ==================
        $startCol = 5;
        foreach ($days as $i => $day) {
            \PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $startCol + $i, 3, $day->label_jour);
        }
		// 🎨 Style entête (ligne 3 en vert)
		$lastColumn = $sheet->getHighestColumn(); // dernière colonne utilisée
		$sheet->getStyle('C3:' . $lastColumn . '3')->applyFromArray([
			'fill' => [
				'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
				'color' => ['rgb' => 'CCFFCC'] // vert clair
			],
			'font' => [
				'bold' => true
			],
			'alignment' => [
				'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
			],
			'borders' => [
				'allBorders' => [
					'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
				]
			]
		]);

		
        // ================== SQL DYNAMIQUE ==================
        $sql_start = "SELECT 
                        UCASE(b1.meta_value) AS Nom,
                        CONCAT(UCASE(LEFT(b2.meta_value,1)), SUBSTRING(b2.meta_value,2)) AS Prenom";

        $sql_days = "";
        $i = 0;

        foreach ($days as $day) {
            $sql_days .= ",
                GROUP_CONCAT(
                    CASE WHEN p.jour = {$day->id}
                    THEN CONCAT(IFNULL(TIME_FORMAT(p.horaire,'%H:%i'),''),' ', s.name)
                    END
                    ORDER BY p.horaire SEPARATOR '\n'
                ) AS `{$day->label_jour}`";
            $i++;
        }

        $sql = $sql_start . $sql_days . "
            FROM {$wpdb->prefix}users u
            JOIN events_inscrit ei ON ei.user_id = u.ID
                AND ei.event_id = $idEvent
                AND ei.event_periode_id = $idPeriode
                AND ei.date_delete IS NULL
                AND ei.date_unaffect IS NULL

            JOIN {$wpdb->prefix}usermeta b1 ON b1.user_id = u.ID AND b1.meta_key = 'last_name'
            JOIN {$wpdb->prefix}usermeta b2 ON b2.user_id = u.ID AND b2.meta_key = 'first_name'

            LEFT JOIN agenda a ON a.userId = u.ID
            LEFT JOIN planning p ON p.id = a.planningId
            LEFT JOIN secteurs s ON s.id = p.secteur

            GROUP BY u.ID
            ORDER BY Nom
        ";

        $results = $wpdb->get_results($sql, ARRAY_A);

        if (!empty($results)) {

            $startRow = 4;
            $excelData = [];

            foreach ($results as $row) {

                $cleanRow = [];

                foreach ($row as $value) {

                    // nettoyage plus rapide
                    $lines = explode("\n", $value);
                    $lines = array_filter(array_map('trim', $lines));
                    $cleanValue = html_entity_decode(implode("\n", $lines));

                    $cleanRow[] = $cleanValue;
                }

                $excelData[] = $cleanRow;
            }

            // ✅ écriture massive
            $sheet->fromArray($excelData, NULL, 'D'.$startRow);

            // ✅ numérotation
            foreach ($excelData as $i => $v) {
                \PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 2, $startRow + $i, $i + 1);
            }

			// 📏 Ajustement automatique des colonnes
			foreach (range('G', $sheet->getHighestColumn()) as $col) {
				$sheet->getColumnDimension($col)->setAutoSize(true);
			}
			// 🎨 Zébrage uniquement sur les lignes de données
			$startRow = 4;
			$dataCount = count($excelData);
			$lastRow = $startRow + $dataCount - 1;
			$lastColumn = $sheet->getHighestColumn();

			for ($row = $startRow; $row <= $lastRow; $row++) {
				if ($row % 2 == 0) {
					$sheet->getStyle('A'.$row.':' . $lastColumn . $row)
						->applyFromArray([
							'fill' => [
								'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
								'color' => ['rgb' => 'F2F2F2']
							]
						]);
				}
			}
			// 🖨️ Zone d'impression limitée aux données
			$sheet->getPageSetup()->setPrintArea(
				'A1:' . $lastColumn . $lastRow
			);
            // ✅ styles UNE FOIS
            $lastRow = $startRow + count($excelData);

            $sheet->getStyle('A1:Z'.$lastRow)
                ->getAlignment()
                ->setWrapText(true);

            $sheet->getStyle('F2')
                ->getAlignment()
                ->setWrapText(false);
        }

        // ================== EXPORT ==================
        $objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel, $fileType);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename=' .
            html_entity_decode($descEventPeriode->name.'-'.$descEventPeriode->name_periode)
            .'_Planning-'.date("Y-m-d_H\hi").'.xlsx'
        );

        header('Cache-Control: max-age=0');

        $objWriter->save('php://output');
    }

    wp_die();
}
// [V2] ajax_xls_planning_old() supprimée : code mort (jamais branché) qui injectait
// les paramètres ide/idp sans contrôle dans ses requêtes SQL.


/**
 * Export des données en Excel des infos perso des benevoles par secteurs ou tous les benevoles
 */
add_action('wp_ajax_xls_liste_benevole_par_secteur','ajax_xls_liste_benevole_par_secteur');
function ajax_xls_liste_benevole_par_secteur() {
	// [V2] PHPExcel n'est plus maintenue et plante en PHP 8 ; les colonnes passent par SheetCompat (base 0 comme avant)
	pe_require_composer_library(\PhpOffice\PhpSpreadsheet\IOFactory::class); // [V2] PhpSpreadsheet (Composer) remplace PHPExcel
	global $wpdb;
	global $current_user;
	$secteurName = "";
	$secteurNameShort = "";
	$sqlSelectFrom = "";
	$sqlWhere = "";
	$sql = "";
	$idSecteur = null;
	// [V2] les modèles resources/excel/ ont été convertis en .xlsx : la zone d'impression des .xls
	// [V2] (écrite entre parenthèses) faisait planter le lecteur xls avec "Invalid cell coordinate"
	$fileType = 'Xlsx'; // [V2] format moderne : le lecteur .xls de PhpSpreadsheet ne relit pas les modèles
	// fichier présent sur : wp-content\themes\wp-bootstrap-4-child
	$fileName =  PE_THEME_DIR . '/resources/excel/Template-Liste-benevole.xlsx';
	
	/*
	 SQL pour separteur des numé tel => ajoteu une 1 sec sur le traitement
	  		, coalesce(concat(substring(phoneFixe,1,2)
						,"-",substring(phoneFixe,3,2)
						,"-",substring(phoneFixe,5,2)
						,"-",substring(phoneFixe,7,2)
						,"-",substring(phoneFixe,9,2)),"") Fixe
		, coalesce(concat(substring(phoneMobile,1,2)
						,"-",substring(phoneMobile,3,2)
						,"-",substring(phoneMobile,5,2)
						,"-",substring(phoneMobile,7,2)
						,"-",substring(phoneMobile,9,2)),"") Mobile
	 */
	
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide'])
	&& isset($_REQUEST['idp']) && !empty($_REQUEST['idp'])
	) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
		$descEventPeriode = getEventPeriode($idEvent, $idPeriode);
		// [V2] colonne "Affectation" (O) : elle n'était jamais remplie. On liste les créneaux
		// du bénévole (jour + horaires) ; filtrés sur le secteur demandé, sinon préfixés du secteur.
		$idSecteurAff = isset($_REQUEST['ids']) ? intval($_REQUEST['ids']) : 0;
		// CONVERT(... USING utf8mb4) : ces colonnes sont en latin1 ; MySQL refuse de les concaténer
		// avec des textes accentués ("dés", "à") -> "Illegal mix of collations".
		$sqlAffectation = '(SELECT GROUP_CONCAT(CONCAT('
						. ($idSecteurAff > 0 ? '' : 'CONVERT(s_a.name USING utf8mb4), " : ", ')
						. 'CONVERT(pc_a.label_jour USING utf8mb4)
							, IF(p_a.horaire_fin IS NULL, CONCAT(" dés ", DATE_FORMAT(p_a.horaire, "%Hh%i"))
														, CONCAT(" de ", DATE_FORMAT(p_a.horaire, "%Hh%i"), " à ", DATE_FORMAT(p_a.horaire_fin, "%Hh%i"))))
							ORDER BY ' . ($idSecteurAff > 0 ? '' : 's_a.name, ') . 'pc_a.id, p_a.horaire SEPARATOR "\n")
						FROM agenda a_a
						JOIN planning p_a 		 ON p_a.id = a_a.planningId
						JOIN planning_config pc_a ON pc_a.id = p_a.jour
						JOIN secteurs s_a 		 ON s_a.id = p_a.secteur
						WHERE a_a.userId = u.ID
						AND a_a.event_id = '.$idEvent.'
						AND a_a.event_periode_id = '.$idPeriode.'
						AND pc_a.is_visible = 1
						AND s_a.date_delete IS NULL'
						. ($idSecteurAff > 0 ? ' AND p_a.secteur = '.$idSecteurAff : '') . '
						)';
		$sqlSelectFrom = 'SELECT distinct UCASE(b1.meta_value) AS Nom
						, CONCAT(UCASE(LEFT(b2.meta_value, 1)), SUBSTRING(b2.meta_value, 2)) as "Prénom"
						, DATE_FORMAT(ei.date_validate, "%d-%m-%Y") as valid
						, (SELECT GROUP_CONCAT(ifnull(s_int.name, "") SEPARATOR "\n")
							FROM responsables_secteurs rs
							JOIN secteurs s_int on  rs.secteur_id = s_int.id
							WHERE rs.user_id = u.ID
							AND rs.date_delete IS NULL
							AND rs.date_unaffect IS NULL
							AND s_int.is_visible = 1
							AND s_int.date_delete IS NULL 
							AND rs.event_id = '.$idEvent.' 
							AND rs.event_periode_id= '.$idPeriode.'
							) as isResp
						, IF (IFNULL(fco.phoneFixe, "") = "", up.phoneFixe, CONCAT(IF (IFNULL(up.phoneFixe, "") != "", CONCAT(up.phoneFixe, "\n"), ""), "0", fco.phoneFixe)) Fixe
						, IF (IFNULL(fco.phoneMobile, "") = "", up.phoneMobile, CONCAT(IF (IFNULL(up.phoneMobile, "") != "", CONCAT(up.phoneMobile, "\n"), ""), "0", fco.phoneMobile)) Mobile
						, IF (IFNULL(fco.user_email, "") = "", u.user_email, CONCAT(IF (IFNULL(u.user_email, "") != "", CONCAT(u.user_email, "\n"), ""), fco.user_email)) AS Email

						, IF (IFNULL(fco.Adresse, "") = ""	, up.Adresse	
																, CONCAT(IF (IFNULL(up.Adresse, "") != ""
																			, CONCAT(up.Adresse, "\n")
																			, ""),  fco.Adresse)
							) Adresse
						, IF (IFNULL(fco.CodePostal, "") = ""	, up.CodePostal	
																, CONCAT(IF (IFNULL(up.CodePostal, "") != ""
																			, CONCAT(up.CodePostal, "\n")
																			, ""),  fco.CodePostal)
							) CodePostal
						, UPPER(IF (IFNULL(fco.Ville, "") = ""	, up.Ville	
																, CONCAT(IF (IFNULL(up.Ville, "") != ""
																			, CONCAT(up.Ville, "\n")
																			, ""),  fco.Ville)
							)) Ville
						, IF(dis.id IS NULL, "non", "oui") droit_image  
						, '.$sqlAffectation.' AS affectation
						, u.id user_id
						FROM '.$wpdb->prefix.'users u 
						JOIN events_inscrit ei 			  ON ei.user_id = u.id 
															AND ei.event_id = '.$idEvent 
														   	.' AND ei.event_periode_id = '.$idPeriode
															.' AND ei.date_delete IS NULL 
															AND ei.date_unaffect IS NULL
						JOIN '.$wpdb->prefix.'usermeta b1 ON b1.user_id = u.ID AND b1.meta_key = "last_name" 
						JOIN '.$wpdb->prefix.'usermeta b2 ON b2.user_id = u.ID AND b2.meta_key = "first_name"
						JOIN user_plus up 				  ON up.userIdWP = u.id
						LEFT JOIN fiche_contact_orga fco  ON fco.user_id = u.id
						LEFT JOIN droit_image_sign dis ON  dis.user_id = u.ID AND dis.event_periode_id = '.$idPeriode.'
						';
		
		/*$sqlWhere = " WHERE ei.date_delete IS NULL 
					AND ei.date_unaffect IS NULL
					-- AND ei.event_id = $idEvent -- fait buger
					-- AND ei.event_periode_id = $idPeriode
					";*/
		$sqlWhere = "";
		
		// le user courant est manager
		if (  isResponsableSecteur($current_user->ID , $idEvent, $idPeriode)
		|| isAdminEvent( $current_user->ID , $idEvent) 
		|| isCreatorEvent($current_user->ID , $idEvent)  ){
			if (isset($_REQUEST['ids']) && !empty($_REQUEST['ids']) ) {
				$idSecteur = intval(esc_sql($_REQUEST['ids']));
				// 1 agenda / 2 voeux
				$mode = 1;
				if (isset($_REQUEST['mode']) && !empty($_REQUEST['mode']) ) {
					$mode = intval(esc_sql($_REQUEST['mode']));
				}
				if ($mode == 1){
					$sqlSelectFrom .= "
					-- les agendas
					JOIN (Select distinct a.userId 
						FROM agenda a
						JOIN planning p 		ON a.planningId = p.id
						JOIN planning_config pc ON pc.id = p.jour
						JOIN secteurs s 		ON p.secteur = s.id
						WHERE pc.event_id = $idEvent 
						AND pc.event_periode_id = $idPeriode 
						AND p.secteur = $idSecteur
						AND s.date_delete IS NULL 
						AND s.id_event = $idEvent 
						AND s.id = $idSecteur
						) aUser ON aUser.userId = u.id ";
				}
				else{
					$sqlSelectFrom .= "
					-- les voeux
					JOIN (Select distinct aw.user_id 
						FROM agenda_voeux aw
						JOIN planning_config pc_wish 
						JOIN secteurs s 		ON aw.secteur_id = s.id
						WHERE pc_wish.id = aw.planning_config_id 
						AND pc_wish.event_id = $idEvent 
						AND pc_wish.event_periode_id = $idPeriode 
						AND s.date_delete IS NULL 
						AND s.id_event = $idEvent 
						AND s.id = $idSecteur
						) awish ON awish.user_id = u.id
					";

				}
				/*
				$sqlSelectFrom .= "
								LEFT JOIN agenda a 			ON a.userId = u.id
								JOIN planning p 		ON a.planningId= p.id
								JOIN planning_config pc ON pc.id = p.jour AND pc.event_id = $idEvent AND pc.event_periode_id = $idPeriode
								JOIN secteurs s 		ON p.secteur = s.id  AND s.id = $idSecteur 
								";
				$sqlWhere .= " AND  s.date_delete IS NULL 
							AND s.id_event = $idEvent 
							AND s.id = $idSecteur 
							  ";
				*/
							 

				$sqlSecteurName = "SELECT s.name FROM secteurs s 
									WHERE s.id = $idSecteur
									AND s.id_event = $idEvent
									AND s.date_delete IS NULL ";
				$res_secteur = $wpdb->get_row($sqlSecteurName);
				$secteurName = ft_str_suppr_acc_car_spec($res_secteur->name);
				$secteurNameShort = substr($secteurName, 0, 10 ).(strlen($secteurName) > 10 ? '...' : '');
			}
			else{
				$sqlWhere .= " AND ei.event_id = $idEvent
							AND ei.event_periode_id = $idPeriode
							";
			}
			

			$sql = "$sqlSelectFrom $sqlWhere ORDER BY Nom";

			$results = $wpdb->get_results($sql,ARRAY_A);
			

			// ============== Ouverture d'un fichier deja existant sur le serveur ===========
			// Read the file
			$objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($fileType);
			$objPHPExcel = $objReader->load($fileName);
			$objPHPExcel->setActiveSheetIndex(0);
			$sheet = $objPHPExcel->getActiveSheet();
			
			if ( !empty($results)) {
					
				// pointeur d'écriture
				$startColonne = 3;		// X
				$startLigne = 4;		// Y
				// contenu
				// l'entete avec les questions personnalisées
				//-------------------------------------------------------
				$sqlQ = "SELECT  IF(q.label_sumup = '' OR q.label_sumup = NULL, q.label, q.label_sumup) as label_sumup
						FROM query q  
						WHERE q.statut = 0
						AND q.event_id = $idEvent
						AND q.event_periode_id = $idPeriode
						ORDER BY q.rang
						";
				$resultsQ = $wpdb->get_results($sqlQ);
				if (!empty($resultsQ)) {
					// entete des questions : après la colonne "Affectation" (O = index 14)
					$col = 15; // [V2] nb colonne excel avant les questions (pas colonne rqt sql)
					foreach ($resultsQ as $key => $rowQ) {
						\PlanifEvent\Export\SheetCompat::insertNewColumnBeforeByIndex($sheet, $col, 1);
						\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col, 3, $rowQ->label_sumup);
						\PlanifEvent\Export\SheetCompat::getColumnDimensionByColumn($sheet, $col)->setAutoSize(true);
						$col++;
					}
				}
				//les données
				//-------------------------------------------------------
				$ligne = 4;
				foreach ($results as $row) {
					$array_values = array_values($row);
					$nbcol = count($array_values);
					// on met a jour la date et hdeure du fichier dans le celulle C1
					$sheet->setCellValue('C1', "Version-".date("Y-m-d_H\hi",time()));
					// on met a jour le titre dans le celulle F2
					//$sheet->setCellValue('F2', 'Bénévoles '.html_entity_decode($descEventPeriode->name.' - '.$descEventPeriode->name_periode.' - '. substr($secteurName, 0, 35).(strlen($secteurName) > 35 ? '...' : '')));
					$sheet->setCellValue('F2', 'Bénévoles '.html_entity_decode($descEventPeriode->name.' - '.$descEventPeriode->name_periode.' - '. $secteurName));

					// a la colonne 2, on met son ID benevole
					// === setCellValueByColumnAndRow : Les colonnes débutent à 0 et les lignes débutent à 1 
					// pour pouvoir supprimer un ligne et reprendre le calcul d'ID
					if ($ligne == 4){
						\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 2, $ligne, $ligne-$startLigne+1);
					}
					else{
						\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 2, $ligne, "=C".($ligne-1)."+1");
					}
					// -1 car c'est le user id
					$col=0;
					for ($col=0; $col<$nbcol-1; $col++) {					// pour les noms, prenom, ...
						// Col 3 des responsabels deel rqt SQL
						// -----------------------------------
						if ($col == 3 ){
							\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, html_entity_decode((string) $array_values[$col]));
						}
						// Col 6 celle du email 
						// -----------------------------------
						else if ($col == 6 ){
							$email = $array_values[$col];
							$idbenevole = $row["user_id"];
							// gestion du email et traceur "Import"
							$email = getEmailBenevoleImportOrNot( $idbenevole);
							\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, $email);
						}else{
							\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, html_entity_decode((string) $array_values[$col]));
						}
					}
					
					// contenu des questions personnalisées
					$sqlQ = "SELECT q.list_value, q.type, IFNULL(a.query_value, \"\") query_value
							FROM answer a 
							JOIN query q ON q.id = a.query_id  
							WHERE a.user_id = ".$row["user_id"] ." 
							AND q.statut = 0
							AND q.event_id = $idEvent
							AND q.event_periode_id = $idPeriode
							GROUP BY q.id";

					$resultsQ = $wpdb->get_results($sqlQ);
					if (!empty($resultsQ)) {
						foreach ($resultsQ as $key => $rowQ) {
							$repUser = "";
							$list_value = explode("\\n", (string) $rowQ->list_value);
							$list_value_Select_by_user = explode(",", (string) $rowQ->query_value);
							/*
							1=>Zone libre une ligne
							2=>Zone libre multi-lignes
							3=>Liste déroulante
							4=>Case à option
							5=>Case à cocher
							6=>Date
							7=>Nombre
							*/
							if ($rowQ->type >= 3 && $rowQ->type <= 5){
								foreach ($list_value_Select_by_user as  $keyQVU => $rowQValueUser) {
									if ($keyQVU > 0){
										$repUser .=  "\n";
									}
									$repUser .=  html_entity_decode($list_value[intval($rowQValueUser)]);
								}
							}
							else{
								$repUser = $rowQ->query_value;
							}
							\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, $repUser);
							$col++;
						}
					}
					
					// ligne / user suivant
					$sheet->insertNewRowBefore($ligne + 1, 1);
					// pour l'alignement en hauteur sur tout la feuille
					// 1) on seletion toutes les cellules de travail, pour les mettre à WRAPE (teste coupé)
					$sheet->getStyle($sheet->calculateWorksheetDimension())
					->getAlignment()
					->setWrapText(true);
					// 2) on précise mais inutiule de rafraichir les hauteurs
					$sheet->getRowDimension($ligne)->setRowHeight(-1);
					// 3)  la feuille garde een mémoire une "pré-sélectionnée" 
					$sheet->setSelectedCell('A1');        // sélectionne la cellule
					$sheet->setCellValue('A1', $sheet->getCell('A1')->getValue()); // petit hack pour rafraîchir le focus
					//4) on desactiv pour le titre des feuilles F2
					$sheet->getStyle('F2')->getAlignment()->setWrapText(false);

					$ligne++;
				}
			}
				
			// $sheet->setTitle($secteurNameShort); // ATTENTION fait bugger EXCEL
			// Répéter les entêtes de colonne sur plusieurs les page suivante au moment de l'impression. 
			$premierlignearepeter = 1;
			$dernierelignearepeter = 3;
			$objPHPExcel->getActiveSheet()->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($premierlignearepeter, $dernierelignearepeter);
			$objPHPExcel->getActiveSheet()->getPageSetup()->setFitToWidth(1); // mise en page ajustement 1 page en largeur
			$objPHPExcel->getActiveSheet()->getPageSetup()->setFitToHeight(10);// pour 10 pages en hauteur
			

			// Write the file
			$objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel, $fileType);
			// Redirect output to a client's web browser (Excel5)
			header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
			header('Content-Disposition: attachment;filename='.html_entity_decode($descEventPeriode->name.' - '.$descEventPeriode->name_periode).'_Liste-benevole-'
							//.str_replace(" ", "", get_bloginfo('description' )) 	// on enleve tout les espaces
							.'-'.ft_str_suppr_acc_car_spec($secteurNameShort).'-'.date("Y-m-d_H\hi",time()).'.xlsx');
			header('Cache-Control: max-age=0');
			$objWriter->save('php://output');

		}
	}
	
	wp_die(); // Important pour terminer l'exécution du script AJAX
}






/**
 * Export des données en Excel des infos perso des benevoles par secteurs ou tous les benevoles
 */
add_action('wp_ajax_xls_liste_benevole_all_edit','ajax_xls_liste_benevole_all_edit');
add_action('wp_ajax_xls_liste_benevole_all_edit','ajax_xls_liste_benevole_all_edit');

function ajax_xls_liste_benevole_all_edit() {

	// [V2] PHPExcel n'est plus maintenue et plante en PHP 8 ; les colonnes passent par SheetCompat (base 0 comme avant)
	pe_require_composer_library(\PhpOffice\PhpSpreadsheet\IOFactory::class); // [V2] PhpSpreadsheet (Composer) remplace PHPExcel

    global $wpdb, $current_user;

    // [V2] les modèles resources/excel/ ont été convertis en .xlsx : la zone d'impression des .xls
    // [V2] (écrite entre parenthèses) faisait planter le lecteur xls avec "Invalid cell coordinate"
    $fileType = 'Xlsx'; // [V2] format moderne : le lecteur .xls de PhpSpreadsheet ne relit pas les modèles
    $fileName = PE_THEME_DIR . '/resources/excel/Template-Liste-benevole-all-edit.xlsx';

    if (
        isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) &&
        isset($_REQUEST['idp']) && !empty($_REQUEST['idp'])
    ) {

        $idEvent   = intval($_REQUEST['ide']);
        $idPeriode = intval($_REQUEST['idp']);
        $descEventPeriode = getEventPeriode($idEvent, $idPeriode);

        // ✅ SQL optimisée (pré-agrégation)
        $sql = "
            SELECT  
                u.ID, 
                um_active.meta_value AS compte_actif,
                um_first.meta_value AS prenom,
                um_last.meta_value AS nom,

                ei.nb_participation,
                ei.list_edition,

                u.user_login, 
                u.user_email, 
                u.user_registered AS date_inscription,

                up.phoneFixe, 
                up.phoneMobile, 
                up.Adresse, 
                up.CodePostal, 
                up.Ville, 
                up.commentaire

            FROM mod17_users u

            JOIN (
                SELECT 
                    ei.user_id,
                    COUNT(DISTINCT ei.event_periode_id) AS nb_participation,
                    GROUP_CONCAT(DISTINCT ep.name_periode) AS list_edition
                FROM events_inscrit ei
                JOIN event_periode ep ON ep.id = ei.event_periode_id
                WHERE ei.event_id = {$idEvent}
                GROUP BY ei.user_id
            ) ei ON ei.user_id = u.ID

            JOIN user_plus up ON up.userIdWP = u.ID

            LEFT JOIN mod17_usermeta um_active 
                ON um_active.user_id = u.ID AND um_active.meta_key = 'active'

            LEFT JOIN mod17_usermeta um_first 
                ON um_first.user_id = u.ID AND um_first.meta_key = 'first_name'

            LEFT JOIN mod17_usermeta um_last 
                ON um_last.user_id = u.ID AND um_last.meta_key = 'last_name'

            ORDER BY nom, compte_actif
        ";

        if (
            isResponsableSecteur($current_user->ID , $idEvent, $idPeriode)
            || isAdminEvent($current_user->ID , $idEvent) 
            || isCreatorEvent($current_user->ID , $idEvent)
        ) {

            $results = $wpdb->get_results($sql, ARRAY_A);

            // ================= Excel =================
            $objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($fileType);
            $objPHPExcel = $objReader->load($fileName);
            $sheet = $objPHPExcel->setActiveSheetIndex(0);

            // ✅ Headers UNE SEULE FOIS
            $sheet->setCellValue('C1', "Version-".date("Y-m-d_H\hi"));
            $sheet->setCellValue(
                'F2',
                'Bénévoles '.html_entity_decode($descEventPeriode->name.' - Toutes les éditions - ')
            );

            if (!empty($results)) {

                $startRow = 4;
                $startCol = 3; // colonne D

                $excelData = [];
                $i = 0;

                foreach ($results as $row) {

                    // ⚠️ éviter N+1 si possible (idéalement bulk à part)
                    $email = getEmailBenevoleImportOrNot($row['ID']);

                    $line = [
                        $row['ID'],
                        $row['compte_actif'],
                        $row['prenom'],
                        $row['nom'],
                        $row['nb_participation'],
                        $row['list_edition'],
                        $row['user_login'],
                        $email,
                        $row['date_inscription'],
                        $row['phoneFixe'],
                        $row['phoneMobile'],
                        $row['Adresse'],
                        $row['CodePostal'],
                        $row['Ville'],
                        $row['commentaire']
                    ];

                    $excelData[] = array_map('html_entity_decode', $line);
                    $i++;
                }

                // ✅ Écriture en bloc (TRÈS rapide)
                $sheet->fromArray($excelData, NULL, 'C'.$startRow);
				/*
                // ✅ Numérotation (colonne C)
                for ($i = 0; $i < count($excelData); $i++) {
                    \PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 2, $startRow + $i, $i + 1);
                }*/

                // ✅ Styles UNE FOIS
                $lastRow = $startRow + count($excelData);
                $sheet->getStyle('A1:Z'.$lastRow)
                    ->getAlignment()
                    ->setWrapText(true);

                $sheet->getStyle('F2')->getAlignment()->setWrapText(false);
            }

            // Mise en page
            $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 3);
            $sheet->getPageSetup()->setFitToWidth(1);
            $sheet->getPageSetup()->setFitToHeight(10);

            // Export
            $objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel, $fileType);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename=' .
                html_entity_decode('Liste-benevole-toutes-editions-' . date("Y-m-d_H\hi") . '.xlsx')
            );
            header('Cache-Control: max-age=0');

            $objWriter->save('php://output');
        }
    }

    wp_die();
}




/**
 * Export des données en Excel des infos perso des benevoles par secteurs
 */
add_action('wp_ajax_xls_liste_benevole_secteur_complet','ajax_xls_liste_benevole_secteur_complet');
function ajax_xls_liste_benevole_secteur_complet() {
	// [V2] PHPExcel n'est plus maintenue et plante en PHP 8 ; les colonnes passent par SheetCompat (base 0 comme avant)
	pe_require_composer_library(\PhpOffice\PhpSpreadsheet\IOFactory::class); // [V2] PhpSpreadsheet (Composer) remplace PHPExcel
	global $wpdb;
	global $current_user;
	$tabNameOnglet = [];
	$idEvent = null;
	$idPeriode = null;
	$descEventPeriode = null;
	// [V2] les modèles resources/excel/ ont été convertis en .xlsx : la zone d'impression des .xls
	// [V2] (écrite entre parenthèses) faisait planter le lecteur xls avec "Invalid cell coordinate"
	$fileType = 'Xlsx'; // [V2] format moderne : le lecteur .xls de PhpSpreadsheet ne relit pas les modèles
	// fichier présent sur : wp-content\themes\wp-bootstrap-4-child
	$fileName =  PE_THEME_DIR . '/resources/excel/Template-Liste-benevole-complet.xlsx';
	$CONST_NUMERO_COLONNE_XLS_QUERY = 16; // nb colonne excel avant les questions (pas colonne rqt sql)

			
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide'])
	&& isset($_REQUEST['idp']) && !empty($_REQUEST['idp'])
	) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
		$descEventPeriode = getEventPeriode($idEvent, $idPeriode);

		// le user courant est manager
		if (  isResponsableSecteur($current_user->ID , $idEvent, $idPeriode)
		|| isAdminEvent( $current_user->ID , $idEvent) 
		|| isCreatorEvent($current_user->ID , $idEvent)  ){

			
			$sql = "SELECT * 
					FROM secteurs s
					WHERE s.id_event = $idEvent
					AND s.date_delete IS NULL";
			$listeSecteur = $wpdb->get_results($sql,ARRAY_A);
			if (empty($listeSecteur)) {
				return;
			}
			
			// ============== Ouverture d'un fichier deja existant sur le serveur ===========

			// Read the file
			$objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($fileType, 'Xlsx');
			ob_end_clean();
			ob_start();
			$objPHPExcel = $objReader->load($fileName);
			
			$cptSheet = 1;
			foreach ($listeSecteur as $key => $secteur) {
				$idSecteur = $secteur["id"];

				$objPHPExcel->setActiveSheetIndex(0);
				$sheet = $objPHPExcel->getActiveSheet();
				$tempSheet = $objPHPExcel->getSheet(0)->copy();
				$currNamOnglet = substr(ft_str_suppr_acc_car_spec($secteur["name"]), 0, 16 );

				$tempSheet->setTitle($cptSheet."-".$currNamOnglet);
				$objPHPExcel->addSheet($tempSheet);
				$sheet = $objPHPExcel->getSheet($cptSheet++);

				// on met a jour la date et hdeure du fichier dans le celulle C1
				$sheet->setCellValue('C1', "Version-".date("Y-m-d_H\hi",time()));
				// on met a jour l'année dans le celulle F2
				$sheet->setCellValue('F2', 'Bénévoles '.html_entity_decode($descEventPeriode->name.' - '.$descEventPeriode->name_periode.' - '. $secteur["name"]));

				
				$sql = 'SELECT distinct UCASE(b1.meta_value) AS Nom
					, CONCAT(UCASE(LEFT(b2.meta_value, 1)), SUBSTRING(b2.meta_value, 2)) as "Prénom"
					, DATE_FORMAT(ei.date_validate, "%d-%m-%Y") as valid
					, (SELECT GROUP_CONCAT(ifnull(s_int.name, "") SEPARATOR "\n")
						FROM responsables_secteurs rs
						JOIN secteurs s_int on  rs.secteur_id = s_int.id
						WHERE rs.user_id = u.ID
						AND rs.date_delete IS NULL
						AND rs.date_unaffect IS NULL
						AND s_int.is_visible = 1
						AND s_int.date_delete IS NULL 
						AND rs.event_id = '.$idEvent.' 
						AND rs.event_periode_id = '.$idPeriode.'
						) as isResp
					, IF (IFNULL(fco.phoneFixe, "") = ""	, up.phoneFixe	
															, CONCAT(IF (IFNULL(up.phoneFixe, "") != ""
																		, CONCAT(up.phoneFixe, "\n")
																		, ""), "0", fco.phoneFixe)
						) Fixe
					, IF (IFNULL(fco.phoneMobile, "") = ""	, up.phoneMobile, CONCAT(IF (IFNULL(up.phoneMobile, "") != ""	, CONCAT(up.phoneMobile, "\n"), ""), "0", fco.phoneMobile)) Mobile
					, IF (IFNULL(fco.user_email, "") = ""	, u.user_email	, CONCAT(IF (IFNULL(u.user_email, "") != ""		, CONCAT(u.user_email, "\n"), ""), fco.user_email)) AS Email
					

					, IF (IFNULL(fco.Adresse, "") = ""	, up.Adresse	
															, CONCAT(IF (IFNULL(up.Adresse, "") != ""
																		, CONCAT(up.Adresse, "\n")
																		, ""),  fco.Adresse)
						) Adresse
					, IF (IFNULL(fco.CodePostal, "") = ""	, up.CodePostal	
															, CONCAT(IF (IFNULL(up.CodePostal, "") != ""
																		, CONCAT(up.CodePostal, "\n")
																		, ""),  fco.CodePostal)
						) CodePostal
					, UPPER(IF (IFNULL(fco.Ville, "") = ""	, up.Ville	
															, CONCAT(IF (IFNULL(up.Ville, "") != ""
																		, CONCAT(up.Ville, "\n")
																		, ""),  fco.Ville)
						)) Ville
					, IF(dis.id IS NULL, "non", "oui") droit_image  
					, (SELECT GROUP_CONCAT( DISTINCT ifnull(s_int.name, "") SEPARATOR "\n")
						FROM agenda_voeux aw 
						JOIN secteurs s_int ON aw.secteur_id = s_int.id
						WHERE aw.user_id = u.ID
						) as voeux
					, GROUP_CONCAT(IF(p.horaire_fin IS NULL , CONCAT(pc.label_jour, " dés ", DATE_FORMAT(p.horaire, "%Hh%i"))
															, CONCAT(pc.label_jour, " de ", DATE_FORMAT(p.horaire, "%Hh%i"), " à ", DATE_FORMAT(p.horaire_fin, "%Hh%i"))
									)
					SEPARATOR "\n") horaires
					, u.id user_id

				FROM secteurs s
				JOIN secteurs_periodes sp on sp.secteur_id = s.id
				JOIN planning p on p.secteur = s.id
				join agenda a ON p.id = a.planningId AND a.event_id = '.$idEvent.' AND a.event_periode_id = '.$idPeriode.'
				JOIN planning_config pc on pc.id = p.jour AND p.id = a.planningId
				JOIN mod17_users u ON a.userId = u.ID 
				JOIN mod17_usermeta b1 ON b1.user_id = u.ID AND b1.meta_key = "last_name" 
				JOIN mod17_usermeta b2 ON b2.user_id = u.ID AND b2.meta_key = "first_name"
				JOIN events_inscrit ei ON ei.user_id = u.ID AND ei.event_id = '.$idEvent.' AND ei.event_periode_id = '.$idPeriode.'
				LEFT JOIN user_plus up ON up.userIdWP = u.ID 
				LEFT JOIN fiche_contact_orga fco  ON fco.user_id = u.ID 
				LEFT JOIN droit_image_sign dis ON  dis.user_id = u.ID AND dis.event_periode_id = '.$idPeriode.'
				WHERE s.id = '.$idSecteur.'
				 AND s.date_delete IS NULL 
				 AND a.event_id = '.$idEvent.' AND a.event_periode_id = '.$idPeriode.'
				 AND sp.event_periode_id = '.$idPeriode.' 
				AND pc.is_visible = 1
				AND ei.event_id = '.$idEvent.' AND ei.event_periode_id = '.$idPeriode.'
				AND ei.date_delete IS NULL 
				AND ei.date_unaffect IS NULL
				GROUP BY user_id
				ORDER by Nom';

				$results = $wpdb->get_results($sql,ARRAY_A);
				
				if (!empty($results)) {
					// pointeur d'écriture
					$startColonne = 3;		// X
					$startLigne = 4;		// Y
					// contenu
					// l'entete avec les questions personnalisées
					//-------------------------------------------------------
					$sqlQ = "SELECT q.label_sumup 
							FROM query q  
							WHERE q.statut = 0
							AND q.event_id = $idEvent
							AND q.event_periode_id = $idPeriode
							";
					$resultsQ = $wpdb->get_results($sqlQ);
					if (!empty($resultsQ)) {
						// entete des questions
						$col = $CONST_NUMERO_COLONNE_XLS_QUERY; // nb colonne excel avant les questions (pas colonne rqt sql)
						foreach ($resultsQ as $key => $rowQ) {
							\PlanifEvent\Export\SheetCompat::insertNewColumnBeforeByIndex($sheet, $col, 1);
							\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col, 3, $rowQ->label_sumup);
							\PlanifEvent\Export\SheetCompat::getColumnDimensionByColumn($sheet, $col)->setAutoSize(true);
							$col++;
						}
					}
					//les données
					//-------------------------------------------------------
					$ligne = 4;
					foreach ($results as $row) {
						$array_values = array_values($row);
						$nbcol = count($array_values);
						// a la colonne 2, on met son ID benevole
						// === setCellValueByColumnAndRow : Les colonnes débutent à 0 et les lignes débutent à 1 
						// pour pouvoir supprimer un ligne et reprendre le calcul d'ID
						if ($ligne == 4 ){
							\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 2, $ligne, $ligne-$startLigne+1);
						}
						else{
							\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 2, $ligne, "=C".($ligne-1)."+1");
						}
						for ($col=0; $col<$nbcol-1; $col++) {					// pour les noms, prenom, ...
							// Col 3 des responsabels de la rqt SQL
							// -----------------------------------
							// 3 : est responsable
							// 11 : Voeux
							if ($col == 3 || $col == 11){
								\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, html_entity_decode((string) $array_values[$col]));
							}
							// Col 6 celle du email 
							// -----------------------------------
							else if ($col == 6 ){
								$email = $array_values[$col];
								$idbenevole = $row["user_id"];
								// gestion du email et traceur "Import"
								$email = getEmailBenevoleImportOrNot( $idbenevole);
								\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, $email);
							}else{
								\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, $array_values[$col]);
							}
						}

						// contenu des questions personnalisées
						$sqlQ = "SELECT q.list_value, q.type, IFNULL(a.query_value, \"\") query_value
						FROM answer a 
						JOIN query q ON q.id = a.query_id  
						WHERE a.user_id = ".$row["user_id"] ." 
						AND q.statut = 0
						AND q.event_id = $idEvent
						AND q.event_periode_id = $idPeriode
						GROUP BY q.id";

						$resultsQ = $wpdb->get_results($sqlQ);
						if (!empty($resultsQ)) {
							foreach ($resultsQ as $key => $rowQ) {
								$repUser = "";
								$list_value = explode("\\n", (string) $rowQ->list_value);
								$list_value_Select_by_user = explode(",", (string) $rowQ->query_value);
								/*
								1=>Zone libre une ligne
								2=>Zone libre multi-lignes
								3=>Liste déroulante
								4=>Case à option
								5=>Case à cocher
								6=>Date
								7=>Nombre
								*/
								if ($rowQ->type >= 3 && $rowQ->type <= 5){
									foreach ($list_value_Select_by_user as  $keyQVU => $rowQValueUser) {
										if ($keyQVU > 0){
											$repUser .=  "\n";
										}
										$repUser .=  html_entity_decode($list_value[intval($rowQValueUser)]);
									}
								}
								else{
									$repUser = $rowQ->query_value;
								}
								\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, $repUser);
								$col++;
							}
						}

						// ligne / user suivant
						$sheet->insertNewRowBefore($ligne + 1, 1);
						// pour l'alignement en hauteur sur tout la feuille
						// 1) on seletion toutes les cellules de travail, pour les mettre à WRAPE (teste coupé)
						$sheet->getStyle($sheet->calculateWorksheetDimension())
						->getAlignment()
						->setWrapText(true);
						// 2) on précise mais inutiule de rafraichir les hauteurs
						$sheet->getRowDimension($ligne)->setRowHeight(-1);
						// 3)  la feuille garde een mémoire une "pré-sélectionnée" 
						$sheet->setSelectedCell('A1');        // sélectionne la cellule
						$sheet->setCellValue('A1', $sheet->getCell('A1')->getValue()); // petit hack pour rafraîchir le focus
						//4) on desactiv pour le titre des feuilles F2
						$sheet->getStyle('F2')->getAlignment()->setWrapText(false);
						
						$ligne++;
					}
				
					// Répéter les entêtes de colonne sur plusieurs les page suivante au moment de l'impression. 
					$premierlignearepeter = 1;
					$dernierelignearepeter = 3;
					$sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($premierlignearepeter, $dernierelignearepeter);
					$sheet->getPageSetup()->setFitToWidth(1); // mise en page ajustement 1 page en largeur
					$sheet->getPageSetup()->setFitToHeight(10);// pour 10 pages en hauteur
				}
			}
			// suppression de la 1er feuille
			$objPHPExcel->setActiveSheetIndex(0);
			$sheetIndex = $objPHPExcel->getActiveSheetIndex();
			$objPHPExcel->removeSheetByIndex($sheetIndex);

			// Write the file
			$objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel, $fileType);
			// Redirect output to a client's web browser (Excel5)
			header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
			// [V2] parenthèses corrigées : l'ancien substr() à 1 argument est fatal en PHP 8.
			header('Content-Disposition: attachment;filename="'
							. mb_substr(html_entity_decode((string) $descEventPeriode->name), 0, 15).' - '. mb_substr(html_entity_decode((string) $descEventPeriode->name_periode), 0, 15).'_Liste-benevole-secteur-complet'
							//.str_replace(" ", "", get_bloginfo('description' )) 	// on enleve tout les espaces
							.'_Export-'.date("Y-m-d_H-i",time()).'.xlsx"');
			header('Cache-Control: max-age=0');
			$objWriter->save('php://output');
			$objPHPExcel->disconnectWorksheets();// Good to disconnect
			$objPHPExcel->garbageCollect(); // Add this too
			unset($objWriter, $objPHPExcel);
		}
	}
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * ===================================================================
 * PLUS UTILISER
 * ===================================================================
 * Export des données en Excel des benevoles par secteur
 *
add_action('wp_ajax_xls_planning_secteur','ajax_xls_planning_secteur');
function ajax_xls_planning_secteur() {
	// [V2] PHPExcel n'est plus maintenue et plante en PHP 8 ; les colonnes passent par SheetCompat (base 0 comme avant)
	pe_require_composer_library(\PhpOffice\PhpSpreadsheet\IOFactory::class); // [V2] PhpSpreadsheet (Composer) remplace PHPExcel
	
	global $wpdb;
	// on prend en 1er les derniers de chaque feuille excel, pour garder la reference d'insertion
	// ==> ORDER BY num_feuille ASC, classement DESC
	$RqtConfigExportExteur = 'SELECT * FROM export_secteurs 
                              WHERE num_feuille > 0 
                              AND ligne_cell >0
                              ORDER BY num_feuille ASC, ligne_cell DESC';
		
	$resultsConfigExport = $wpdb->get_results($RqtConfigExportExteur, ARRAY_A);
	if (empty($resultsConfigExport)) {
		return;
	}
	// ============== Ouverture d'un fichier deja existant sur le serveur ===========
	// [V2] les modèles resources/excel/ ont été convertis en .xlsx : la zone d'impression des .xls
	// [V2] (écrite entre parenthèses) faisait planter le lecteur xls avec "Invalid cell coordinate"
	$fileType = 'Xlsx'; // [V2] format moderne : le lecteur .xls de PhpSpreadsheet ne relit pas les modèles
	// fichier présent sur : wp-content\themes\wp-bootstrap-4-child
	$fileName =  PE_THEME_DIR . '/resources/excel/Template-Liste-equipes.xlsx';
	
	// Read the file
	$objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($fileType);
	$objPHPExcel = $objReader->load($fileName);
	
	// charte graphique
	$sharedStyle1 = new \PhpOffice\PhpSpreadsheet\Style\Style();
	$sharedStyle1->applyFromArray(
		array('borders' => array(
								'top'	=> array('borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THICK),
								'bottom'		=> array('borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THICK)
							)
		 )
    );
	// on cherche quelle année c'est du Marvejols Mende
	$curentMonth = date("m",time());
	$yearMM = date("Y",time());
	if ($curentMonth > 8)	$yearMM = date("Y",time())+1;
	// on met a jour l'année dans le celulle F2
	//$sheet->setCellValue('F2', 'LISTE DES BÉNÉVOLES AU MARVEJOLS - MENDE '.$yearMM);
			
	foreach ($resultsConfigExport as $rowConfig) {
		$array_values_Config = array_values($rowConfig);
		// sprinf de marche pas car on a des LIKE "Lundi J-6%"  
		$RqtSecteur = '
		SELECT 
		distinct b1.meta_value AS Nom
		, CONCAT(UCASE(LEFT(b2.meta_value, 1)), SUBSTRING(b2.meta_value, 2)) as "Prénom"
		, group_concat(CASE WHEN plundi.jour = 1 AND  plundi.horaire < "12:00"  THEN 1 ELSE null END, "\n") "lundi matin"
		, group_concat(CASE WHEN plundi.jour = 1 AND  plundi.horaire > "12:00"  THEN 1 ELSE null END, "\n") "lundi aprem"
		, group_concat(CASE WHEN pmardi.jour = 2 AND  pmardi.horaire < "12:00"  THEN 1 ELSE null END, "\n") "mardi matin"
		, group_concat(CASE WHEN pmardi.jour = 2 AND  pmardi.horaire > "12:00"  THEN 1 ELSE null END, "\n") "mardi aprem"
		, group_concat(CASE WHEN pmercredi.jour = 3 AND  pmercredi.horaire < "12:00"  THEN 1 ELSE null END, "\n") "mercredi matin"
		, group_concat(CASE WHEN pmercredi.jour = 3 AND  pmercredi.horaire > "12:00"  THEN 1 ELSE null END, "\n") "mercredi aprem"
		, group_concat(CASE WHEN pjeudi.jour = 4 AND  pjeudi.horaire < "12:00"  THEN 1 ELSE null END, "\n") "jeudi matin"
		, group_concat(CASE WHEN pjeudi.jour = 4 AND  pjeudi.horaire > "12:00"  THEN 1 ELSE null END, "\n") "jeudi aprem"
		, group_concat(CASE WHEN pvendredi.jour = 5 AND  pvendredi.horaire < "12:00"  THEN 1 ELSE null END, "\n") "Vendredi matin"
		, group_concat(CASE WHEN pvendredi.jour = 5 AND  pvendredi.horaire > "12:00"  THEN 1 ELSE null END, "\n") "Vendredi aprem"
		, group_concat(CASE WHEN psamedi.jour = 6 AND  psamedi.horaire < "12:00"  THEN 1 ELSE null END, "\n") "samedi matin"
		, group_concat(CASE WHEN psamedi.jour = 6 AND  psamedi.horaire > "12:00"  THEN 1 ELSE null END, "\n") "samedi aprem"
		, group_concat(CASE WHEN pdimanche.jour = 7 AND  pdimanche.horaire < "12:00"  THEN 1 ELSE null END, "\n") "dimanche matin"
		, group_concat(CASE WHEN pdimanche.jour = 7 AND  pdimanche.horaire > "12:00"  THEN 1 ELSE null END, "\n") "dimanche aprem"
		, group_concat(CASE WHEN plundi2.jour = 8 AND  plundi2.horaire < "12:00"  THEN 1 ELSE null END, "\n") "Lundi +1 matin"
		, group_concat(CASE WHEN plundi2.jour = 8 AND  plundi2.horaire > "12:00"  THEN 1 ELSE null END, "\n") "Lundi +1 aprem"
		, up.tshirt
		FROM '.$wpdb->prefix.'users u join agenda a ON u.id = a.userId
			INNER JOIN '.$wpdb->prefix.'usermeta b1 ON b1.user_id = u.ID AND b1.meta_key = "last_name" 
			INNER JOIN '.$wpdb->prefix.'usermeta b2 ON b2.user_id = u.ID AND b2.meta_key = "first_name"
			INNER JOIN user_plus up ON up.userIdWP = u.ID
		 join planning p on a.planningId= p.id
		 join secteurs s on p.secteur = s.id
			LEFT JOIN planning plundi ON a.planningId = plundi.id and plundi.jour = 1
			LEFT JOIN planning pmardi ON a.planningId = pmardi.id and pmardi.jour = 2
			LEFT JOIN planning pmercredi ON a.planningId = pmercredi.id and pmercredi.jour = 3
			LEFT JOIN planning pjeudi ON a.planningId = pjeudi.id and pjeudi.jour = 4
			LEFT JOIN planning pvendredi ON a.planningId = pvendredi.id and pvendredi.jour = 5
			LEFT JOIN planning psamedi ON a.planningId = psamedi.id and psamedi.jour = 6
			LEFT JOIN planning pdimanche ON a.planningId = pdimanche.id and pdimanche.jour = 7
			LEFT JOIN planning plundi2 ON a.planningId = plundi2.id and plundi2.jour = 8
		WHERE s.id = '.$array_values_Config[1].'
		group by u.display_name
		order by Nom';
		
        if (  !empty($array_values_Config[2])){
            $numSheet = intval($array_values_Config[2])-1;
            $objPHPExcel->setActiveSheetIndex(  $numSheet ); // commence à 0
            $sheet = $objPHPExcel->getActiveSheet();
            
            $results = $wpdb->get_results($RqtSecteur, ARRAY_A);
            if (!empty($results)) {
                // pointeur d'écriture
                $startColonne = 2;		                        // X
                $numCell = intval($array_values_Config[3]);
                if (  $numCell >= 0){
                    $ligne = $numCell;		                    // Y : ligne_cell 
                    // contenu
                    // ------------------------------------------------
                    $oldNameBenevole = "";	// pour la gestion de la medaille par famille

					// gestion d'insertion des noms des responsables
					// ---------------------------------------------------
                    $strFullNameResp 	= "";
                    $strFullTelMobile 	= "";
                    $strFullTelFix 		= "";
					$rqt 				= 'SELECT user_id FROM responsables_secteurs WHERE secteur_id = '.$array_values_Config[1];
					$listRespId 		= $wpdb->get_results($rqt);
					if ( $listRespId != null){
						foreach ($listRespId as $currRespId) {
							if ($currRespId->user_id > 2){		// on ne prend pas l'id du admin WP et du Gestionnaire
								$user_info = get_userdata( $currRespId->user_id );
								$strFullNameResp .= strtoupper((string) $user_info->last_name)." ".ucwords((string) $user_info->first_name)." \n";

								// gestion d'affichage des telephones des responsables
								// ---------------------------------------------------
								$rqt = 'SELECT phoneFixe, phoneMobile FROM user_plus WHERE userIdWP = '.$currRespId->user_id;
								$telResp = $wpdb->get_results($rqt);
								if ( $telResp != null){
									foreach ($telResp as $currtelResp) {
										$strFullTelMobile .= $currtelResp->phoneMobile." \n";
										$strFullTelFix .= $currtelResp->phoneFixe." \n";
									}
								}
							}
						}
						\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 4-1, $ligne-3, $strFullNameResp);   	// le nom + le prennom
						\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 10-1, $ligne-3, $strFullTelMobile);  // le num mobile
						\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 16-1, $ligne-3, $strFullTelFix);   	// le num fix
					}
					

                    foreach ($results as $row) {
                        $array_values = array_values($row);
                        $nbcol = count($array_values);
                        // a la colonne 2, on met son ID benevole
                        // === setCellValueByColumnAndRow : Les colonnes débutent à 0 et les lignes débutent à 1 
                        //\PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, 2, $ligne, $ligne+1);
                        
                        // === ATTENTION ===  insert befor fait ecraser les valeurs selon son appel
                        for ($col=0; $col<$nbcol; $col++) {					// pour les noms, prenom, ...
                            \PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $col+$startColonne, $ligne, $array_values[$col]);
                        }
                        // MAJ de la colonne medaille par famille
                        if ($oldNameBenevole != $array_values[0]){
                            \PlanifEvent\Export\SheetCompat::setCellValueByColumnAndRow($sheet, $nbcol+$startColonne, $ligne, 1);
                            $oldNameBenevole = $array_values[0];
                        }
                        
                        $sheet->insertNewRowBefore($ligne + 1, 1);
                        $ligne++;
                    }
                    //Setting the print area:
                    $sheet->getPageSetup()->setPrintArea('A1:AF'.$ligne);
                }
            }
        }
	}

	// Write the file
	$objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($objPHPExcel, $fileType);
	// Redirect output to a client's web browser (Excel5)
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename=Planning-Benevole-Secteur'.$yearMM.'_Export-du-'.date("Y-m-d_Hi",time()).'.xlsx');
	header('Cache-Control: max-age=0');
	$objWriter->save('php://output');
	
	wp_die();

}
*/












/**
 * Export des données en CSV du planning
 */
add_action('wp_ajax_csv_pull','ajax_csv_pull_planning');
function ajax_csv_pull_planning() {
  global $wpdb;
  //$file = $_GET['day'];
  $file = 'Liste';
  $results = $wpdb->get_results('
  SELECT distinct u.display_name as "Prénom Nom"
, group_concat(CASE WHEN plundi.jour LIKE "Lundi J-6%" THEN concat(IFNULL(TIME_FORMAT( plundi.horaire, "%H:%i"), ""), " ", s.name) 
	ELSE null END, "\n") lundi
, group_concat(CASE WHEN pmardi.jour LIKE "mardi%" THEN concat(IFNULL(TIME_FORMAT( pmardi.horaire, "%H:%i"), ""), " ", s.name) 
ELSE null END, "\n") mardi
, group_concat(CASE WHEN pmercredi.jour LIKE "mercredi%" THEN concat(IFNULL(TIME_FORMAT( pmercredi.horaire, "%H:%i"), ""), " ", s.name) 
ELSE null END, "\n") mercredi
, group_concat(CASE WHEN pjeudi.jour LIKE "jeudi%" THEN concat(IFNULL(TIME_FORMAT( pjeudi.horaire, "%H:%i"), ""), " ", s.name) 
ELSE null END, "\n") jeudi
, group_concat(CASE WHEN pvendredi.jour LIKE "Vendredi%" THEN concat(IFNULL(TIME_FORMAT( pvendredi.horaire, "%H:%i"), ""), " ", s.name) 
ELSE null END, "\n") Vendredi
, group_concat(CASE WHEN psamedi.jour LIKE "samedi%" THEN concat(IFNULL(TIME_FORMAT( psamedi.horaire, "%H:%i"), ""), " ", s.name) 
ELSE null END, "\n") samedi
, group_concat(CASE WHEN pdimanche.jour LIKE "dimanche%" THEN concat(IFNULL(TIME_FORMAT( pdimanche.horaire, "%H:%i"), ""), " ", s.name) 
ELSE null END, "\n") dimanche
, group_concat(CASE WHEN plundi2.jour LIKE "Lundi J+1%" THEN concat(IFNULL(TIME_FORMAT( plundi2.horaire, "%H:%i"), ""), " ", s.name) 
ELSE null END, "\n") "Lundi +1"
FROM '.$wpdb->prefix.'users u join agenda a ON u.id = a.userId
 join planning p on a.planningId= p.id
 join secteurs s on p.secteur = s.id
	LEFT JOIN planning plundi ON a.planningId = plundi.id and plundi.jour LIKE "Lundi J-6%"
	LEFT JOIN planning pmardi ON a.planningId = pmardi.id and pmardi.jour LIKE "mardi%"
	LEFT JOIN planning pmercredi ON a.planningId = pmercredi.id and pmercredi.jour LIKE "mercredi%"
	LEFT JOIN planning pjeudi ON a.planningId = pjeudi.id and pjeudi.jour LIKE "jeudi%"
	LEFT JOIN planning pvendredi ON a.planningId = pvendredi.id and pvendredi.jour LIKE "vendredi%"
	LEFT JOIN planning psamedi ON a.planningId = psamedi.id and psamedi.jour LIKE "samedi%"
	LEFT JOIN planning pdimanche ON a.planningId = pdimanche.id and pdimanche.jour LIKE "dimanche%"
	LEFT JOIN planning plundi2 ON a.planningId = plundi2.id and plundi2.jour LIKE "Lundi J+1%"
WHERE s.id NOT IN (1)
group by u.display_name
order by u.display_name, plundi.horaire DESC,  pmardi.horaire DESC,  pmercredi.horaire DESC
  ',ARRAY_A);
  
  if (empty($results)) {
    return;
  }
  $csv_output = '"'.implode('";"',array_keys($results[0])).'";'."\n";;
  
  foreach ($results as $row) {
    $csv_output .= '"'.implode('";"',$row).'";'."\n";
  }
  $csv_output .= "\n";
  $csv_output = iconv("UTF-8", "WINDOWS-1252", $csv_output); // pour les accents
  
  $filename = $file."_".date("Y-m-d_H-i",time());
  header("Content-type: application/vnd.ms-excel");
  header("Content-disposition: csv" . date("Y-m-d") . ".csv");
  header( "Content-disposition: filename=".$filename.".csv");
  print $csv_output;
  wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * Export des données en CSV des benevoles
 *
add_action('wp_ajax_csv_benevole','ajax_csv_benevole');
function ajax_csv_benevole() {
  global $wpdb;
  //$file = $_GET['day'];
  $file = 'Liste-benevole';
  $results = $wpdb->get_results('
	SELECT display_name as "Prénom Nom"
	, IFNULL(`tshirt`, "") "Taille du tshirt"
	, coalesce(concat(substring(phoneFixe,1,2)
					,"-",substring(phoneFixe,3,2)
					,"-",substring(phoneFixe,5,2)
					,"-",substring(phoneFixe,7,2)
					,"-",substring(phoneFixe,9,2)),"") "Téléphone fixe"
	, coalesce(concat(substring(phoneMobile,1,2)
					,"-",substring(phoneMobile,3,2)
					,"-",substring(phoneMobile,5,2)
					,"-",substring(phoneMobile,7,2)
					,"-",substring(phoneMobile,9,2)),"") "Téléphone mobile"
	, CASE WHEN RunWalkOrNothing = 1 THEN "Oui" ELSE "Non" END "Marcheur ou coureur"
	, IFNULL(`Adresse`, "") Adresse
	, IFNULL(`CodePostal`, "") "Code postal"
	, IFNULL(`Ville`, "") Ville
	FROM '.$wpdb->prefix.'users u, user_plus up
	WHERE u.id = up.userIdWP
	order by u.display_name
  ',ARRAY_A);
  
  if (empty($results)) {
    return;
  }
  $csv_output = '"'.implode('";"',array_keys($results[0])).'";'."\n";;
  
  foreach ($results as $row) {
    $csv_output .= '"'.implode('";"',$row).'";'."\n";
  }
  $csv_output .= "\n";
  $csv_output = iconv("UTF-8", "WINDOWS-1252", $csv_output); // pour les accents
  
  $filename = $file."_".date("Y-m-d_H-i",time());
  header("Content-type: application/vnd.ms-excel");
  header("Content-disposition: csv" . date("Y-m-d") . ".csv");
  header( "Content-disposition: filename=".$filename.".csv");
  print $csv_output;
  exit;
  die();
}
*/

/**
    =============================================================================
            AJAX composant Selecteur-benevole
            fichier : selecteur-benevole.php
    =============================================================================
 */


/**
 * fonction appeler par  admin_ficheBenevoler.php et  admin_fichesecteur.php via le selecteur de benevole
 */
add_action('wp_ajax_getListSelecteurBenevole','ajax_getListSelecteurBenevole');
function ajax_getListSelecteurBenevole() {
    global $wpdb;
	global $current_user;
	$rowListHTML = "";
	$return = '<li class="list-group-item vide">Aucun(e) bénévole</li>';
	$user_info 	 = null;
	$fullname = "";
	$nbAffectation 	 = 0;
	$isValidate  = 0;
	$iconOk  	 = "";
	$listRespId  = array();
	$listPeriode = [];
	$nbPeriode = 0;
	$listBadgeNbInscrit = '';
	$idEvent = null;
	$idPeriode = null;
	$isAllPeriode = false;
	$isMutliSelect = 0; // selection simple sinon multiple
	$listBenevoleId = [];
	$idSecteur = null;
	$tempo = null;
	$idPlanning = null;
	$filtreChamps = null;
	$filtreOperateur = null;
	$filtreValeur = null;
	$tableSecteurIsPresent = 0;
	$tableDroitImageIsPresent = 0;
	$tableResponsableIsPresent = 0;
	$tableQueryIsPresent = 0;
	$tabOperateur = array(
		"eq" => "=",
		"inf" => "<",
		"sup" => ">",
		"infeq" => "<=",
		"supeq" => ">=",
		"neq" => "!=",
	);
	$tabOrAnd = array(
		"et" => "and",
		"ou" => "or",
	);
	/// les badges de la période
	// --------------------------------------
	$listBadgePeriodes = "";
	$badgeIsResp = "";
	$listBadgeVoeux = "";
	$listNbAffect = [];
	$listNbVoeux = [];
	$listNbIsOK = [];
	$nbAffectation = 0;
	$nbSecteurAffectation = 0;
	$nbElt = 0;
	$badgeDroitImage = '<div><span class="badge text-bg-success" title="Attestation d\'autorisation d\'exploitation de droit à l\'image"><i class="fa-solid fa-camera-retro"></i></span></div>&nbsp;';

	
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		$isAllPeriode = false;
	}
	else{
		// SI pas de periode ==> on recupere les données (dates, ..) de la derniere periode de l'event
		// on met à jour par le dernier pour les appels des fonctions lors du clic du <li> en mono selection:
		$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
		$isAllPeriode = true;
	}
	
	
	if (isset($_REQUEST['isMutliSelect']) && !empty($_REQUEST['isMutliSelect']) ) {
		$isMutliSelect = intval(esc_sql($_REQUEST['isMutliSelect']));
	}

	if (isset($_REQUEST['listBenevoleId']) && !empty($_REQUEST['listBenevoleId']) ) {
		// [V2] sécurité : liste d'identifiants -> entiers uniquement
		$listBenevoleId = array_map('strval', array_map('intval', (array) $_REQUEST['listBenevoleId']));
	}
	
	if (isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur']) ) {
		$idSecteur = intval(esc_sql($_REQUEST['idSecteur']));
	}
	if (isset($_REQUEST['idPlanning']) && !empty($_REQUEST['idPlanning']) ) {
		$idPlanning = intval(esc_sql($_REQUEST['idPlanning']));
	}

	if (isset($_REQUEST['tempo']) && !empty($_REQUEST['tempo']) ) {
		$tempo = intval(esc_sql($_REQUEST['tempo']));
	}

	if (isset($_REQUEST['filtreChamps']) && !empty($_REQUEST['filtreChamps']) ) {
		// [V2] sécurité : un champ de filtre est soit un mot-clé connu, soit l'id (entier) d'une question
		$filtreChamps = array_map(static function ($c) {
			$c = (string) $c;
			return in_array($c, ['secteur', 'droitImage', 'responsable'], true) ? $c : (string) intval($c);
		}, (array) $_REQUEST['filtreChamps']);
	}
	if (isset($_REQUEST['filtreOperateur']) && !empty($_REQUEST['filtreOperateur']) ) {
		$filtreOperateur = esc_sql(array_map('strval', (array) $_REQUEST['filtreOperateur']));
	}
	if (isset($_REQUEST['filtreValeur']) && !empty($_REQUEST['filtreValeur']) ) {
		$filtreValeur = esc_sql(array_map('strval', (array) wp_unslash($_REQUEST['filtreValeur'])));
	}
	if (isset($_REQUEST['filtreOrAND']) && !empty($_REQUEST['filtreOrAND']) ) {
		$filtreOrAND = esc_sql(array_map('strval', (array) $_REQUEST['filtreOrAND']));
	}
	
	if ( !empty($idEvent) && !empty($idPeriode)
		// curante user est manager
		&&( 
			isResponsableSecteur($current_user->ID , $idEvent, $idPeriode)
			|| isAdminEvent( $current_user->ID , $idEvent) 
			|| isCreatorEvent($current_user->ID , $idEvent)  
		)
	 ){	
		/*
		// WP_User_Query arguments
		$args = array (
			'role'       	=> 'benevole',
			'meta_key' 		=> 'last_name',
			'orderby' 		=> 'meta_value',
			'order'     	=> 'asc'
		);
		// Create the WP_User_Query object
		$wp_user_query = new WP_User_Query( $args );
		// Get the results
		$listUser = $wp_user_query->get_results();
		*/

		$listPeriode = getListPeriodeOfEvent($idEvent);
		$nbPeriode = count($listPeriode);

		$rqt = "SELECT  ei.user_id as ID
				, group_concat(ep.name_periode SEPARATOR '\\n') list_name_periode
				, count(DISTINCT ei.event_periode_id) nbPeriode
				-- , Concat('[', GROUP_CONCAT(DISTINCT ei.event_periode_id SEPARATOR ','), ']') list_event_periode_id
				FROM mod17_events e, event_periode ep, events_inscrit ei ";

			// gestion des filtes sur le FROM
			if (!empty($filtreChamps)){
				foreach ( $filtreChamps as $key => $filtre ) {
					if ($filtre == "secteur" && intval($filtreValeur[$key]) > 0){ // le "--tout--" vaut -1 dc on lexclut
						if (empty($tableSecteurIsPresent)){
							$rqt .= ", agenda a, planning p, planning_config pc";
						}
						elseif ($tabOrAnd[$filtreOrAND[$key]] == "and"){
							$rqt .= ", agenda a$tableSecteurIsPresent, planning p$tableSecteurIsPresent";
						}
						$tableSecteurIsPresent ++;
					}
					elseif ($filtre == "droitImage" ){
						if (empty($tableDroitImageIsPresent)){
							$rqt .= ", droit_image di";
						}
						$tableDroitImageIsPresent ++;
					}
					elseif ($filtre == "responsable" ){
						if (empty($tableResponsableIsPresent)){
							$rqt .= ", responsables_secteurs rs";
						}
						$tableResponsableIsPresent ++;
					}
					elseif (is_numeric($filtre)){
						if (empty($tableQueryIsPresent)){
							$rqt .= ", answer ans";
						}
						$tableQueryIsPresent ++;
					}
				}
			}
			$rqt .= "
			    WHERE e.ide = ei.event_id
				AND e.ide = ep.event_id
				AND ep.id = ei.event_periode_id";
			if (!empty($filtreChamps)){
				$tableSecteurIsPresent = 0;
				$tableDroitImageIsPresent = 0;
				$tableResponsableIsPresent = 0;
				$tableQueryIsPresent = 0;
				$rqtConditionSecteur = "";
				$rqtConditionDroitImage = "";
				$rqtConditionResponsable = "";
				$rqtConditionQuery = "";

				foreach ( $filtreChamps as $key => $filtre ) {
					if ($filtre == "secteur" && intval($filtreValeur[$key]) > 0){ // le "--tout--" vaut -1 dc on lexclut
						if (empty($tableSecteurIsPresent)){
							$rqt .= " AND p.jour = pc.id 
									AND pc.event_id = e.ide
									AND a.event_id = e.ide
									AND a.planningId = p.id
									AND a.userID = ei.user_id
									";
							if (!$isAllPeriode){
								$rqt .= " AND pc.event_periode_id = ep.id
										AND a.event_periode_id = ep.id";
							}
							if ($key >0) $rqtConditionSecteur .= " ".$tabOrAnd[$filtreOrAND[$key]];
							$rqtConditionSecteur .= " p.secteur ".$tabOperateur[$filtreOperateur[$key]]." ".intval($filtreValeur[$key]); // [V2] entier, jamais de texte brut
						}
						else{
							$rqtConditionSecteur .= " ".$tabOrAnd[$filtreOrAND[$key]];
							if ( $tabOrAnd[$filtreOrAND[$key]] == "and"){
								$rqt .= " AND a$tableSecteurIsPresent.event_id = e.ide
										AND a$tableSecteurIsPresent.planningId = p$tableSecteurIsPresent.id
										AND a$tableSecteurIsPresent.userID = ei.user_id
										";
								if (!$isAllPeriode){
									$rqt .= " AND a$tableSecteurIsPresent.event_periode_id = ep.id";
								}
								$rqtConditionSecteur .= " p$tableSecteurIsPresent";
							}
							else{
								$rqtConditionSecteur .= " p";
							}
							$rqtConditionSecteur .= ".secteur ".$tabOperateur[$filtreOperateur[$key]]." ".intval($filtreValeur[$key]); // [V2]
						}
						$tableSecteurIsPresent ++;
					}
					elseif ($filtre == "droitImage"){
						if (empty($tableDroitImageIsPresent)){
							if (!$isAllPeriode){
								$rqt .= " AND di.event_periode_id = ep.id";
							}
							if ($key >0) $rqtConditionDroitImage .= " ".$tabOrAnd[$filtreOrAND[$key]];
							$rqtConditionDroitImage .= " di.user_id ".$tabOperateur[$filtreOperateur[$key]]." ei.user_id";
						}
						else{
							$rqtConditionDroitImage .= " ".$tabOrAnd[$filtreOrAND[$key]]." di.user_id ".$tabOperateur[$filtreOperateur[$key]]." ei.user_id";
						}
						$tableDroitImageIsPresent ++;
					}
					elseif ($filtre == "responsable"){
						if (empty($tableResponsableIsPresent)){
							$rqt .= " AND rs.event_id = ei.event_id";
							if (!$isAllPeriode){
								$rqt .= " AND rs.event_periode_id = ep.id";
							}
							if ($key >0) $rqtConditionResponsable .= " ".$tabOrAnd[$filtreOrAND[$key]];
							$rqtConditionResponsable .= " rs.user_id ".$tabOperateur[$filtreOperateur[$key]]." ei.user_id";
						}
						else{
							$rqtConditionResponsable .= " ".$tabOrAnd[$filtreOrAND[$key]]." rs.user_id ".$tabOperateur[$filtreOperateur[$key]]." ei.user_id";
						}
						$tableResponsableIsPresent++;
					}
					elseif (is_numeric($filtre)){ // une question
						// il faut recupere le type de la question
						/*
						case 1: Zone libre 1 ligne
						case 2: Zone libre multi ligne
						case 3: select*
						case 4: radio
						case 5: case à cocher
						case 6: Date
						case 7: number
						*/
						// [V2] requête préparée (l'ancien prepare() sans paramètre ne protégeait rien)
						$sql_qery_type = $wpdb->prepare("SELECT q.type FROM query q WHERE q.id = %d", intval($filtreChamps[$key]));
						$res_sql_qery_type = $wpdb->get_row($sql_qery_type);
						$qery_type = 1;
						if (is_object($res_sql_qery_type)){
							$qery_type = intval($res_sql_qery_type->type);
						}

						if (empty($tableQueryIsPresent)){
							$rqt .= " AND ans.user_id = ei.user_id";
							if ($key >0) $rqtConditionQuery .= " ".$tabOrAnd[$filtreOrAND[$key]];
							$rqtConditionQuery .= " ( ans.query_id = ".intval($filtreChamps[$key])." 
													  AND ans.query_value ";
						}
						else{
							$rqtConditionQuery .= " ".$tabOrAnd[$filtreOrAND[$key]]." (ans.query_id = ".intval($filtreChamps[$key])." 
													AND ans.query_value ";
						}
						$tableQueryIsPresent++;
						if ($filtreOperateur[$key] == "contient"){
							$rqtConditionQuery .= " LIKE '%$filtreValeur[$key]%'";
						}
						elseif ($filtreOperateur[$key] == "commence"){
							$rqtConditionQuery .= " LIKE '$filtreValeur[$key]%'";
						}
						elseif ($filtreOperateur[$key] == "fini"){
							$rqtConditionQuery .= " LIKE '%$filtreValeur[$key]'";
						}
						// pour eviter de remonter la type de query
						elseif ( $qery_type == 8 && strtotime($filtreValeur[$key]) !== false ){
							$rqtConditionQuery .= $tabOperateur[$filtreOperateur[$key]]." '".$filtreValeur[$key]."'";
						}
						// pour eviter de remonter la type de query
						elseif ( $qery_type == 7 ){
							$rqtConditionQuery .= $tabOperateur[$filtreOperateur[$key]]." ".floatval($filtreValeur[$key]); // [V2] nombre, jamais de texte brut
						}
						else{
							//$rqtConditionQuery .= $tabOperateur[$filtreOperateur[$key]]." '".$filtreValeur[$key]."'";
							if ($tabOperateur[$filtreOperateur[$key]] == "="){
								$rqtConditionQuery .= " LIKE '%$filtreValeur[$key]%'";
							}
							else{
								$rqtConditionQuery .= " NOT LIKE '%$filtreValeur[$key]%'";
							}
						}
						$rqtConditionQuery .=")";
					}
				}// fin boucle filtre
				
				if (!empty($rqtConditionSecteur) || !empty($rqtConditionDroitImage) 
				|| !empty($rqtConditionResponsable) || !empty($rqtConditionQuery) ){
					$rqt .=  " AND ( ";//(sizeof($filtreChamps) ? "" : " AND ( ");
				}
				foreach ( $filtreChamps as $key => $filtre ) {
					if ($filtre == "secteur" && intval($filtreValeur[$key]) > 0){ // le "--tout--" vaut -1 dc on lexclut
						if (!empty($rqtConditionSecteur) ){
							$rqt .=  " $rqtConditionSecteur ";
							$rqtConditionSecteur = null;
						}
					}
					elseif ($filtre == "droitImage"){
						if (!empty($rqtConditionDroitImage) ){
							$rqt .= " $rqtConditionDroitImage ";
							$rqtConditionDroitImage = null;
						}
					}
					elseif ($filtre == "responsable"){
						if (!empty($rqtConditionResponsable) ){
							$rqt .=  " $rqtConditionResponsable ";
							$rqtConditionResponsable = null;
						}
					}
					elseif (is_numeric($filtre)){
						if (!empty($rqtConditionQuery) ){
							$rqt .= " $rqtConditionQuery ";
							$rqtConditionQuery = null;
						}
					}
				}
				
				if (!empty($filtreChamps) ){
					$rqt .=  " ) ";
				}
			}
			$rqt .= " AND e.date_delete IS NULL
					AND ep.date_delete IS NULL
					AND ei.date_unaffect IS NULL
					AND e.ide = $idEvent";
			if (!$isAllPeriode){
				$rqt .= " AND ep.id = $idPeriode";
			}
			$rqt .= " GROUP BY ei.user_id
					Order by date_inscrit DESC";
		// [V2] prepare() sans paramètre retiré : il prenait le %s de LIKE '%samedi%' pour un paramètre et renvoyait une requête vide
		// les valeurs sont déjà protégées plus haut (esc_sql entre guillemets, ou int)
		$listUser = $wpdb->get_results($rqt);
		// Check for results
		if ( ! empty( $listUser ) ) {
			$return = '';
			// loop through each user
			foreach ( $listUser as $currUser ) {
				try {
					// get all the user's data
					$user_info = get_userdata( $currUser->ID );
					$fullname =  strtoupper((string) $user_info->last_name)." ".ucwords((string) $user_info->first_name);
					$isDeleted = isDeleteOrDesinscrit($currUser->ID, $idEvent
					, ($isAllPeriode = true ? null : $idPeriode));//!empty(get_user_meta($currUser->ID,'user_email_delete',true));
					if($isDeleted){
						$fullname = substr(strtoupper((string) $user_info->last_name), 0, 2)."...".substr(strtoupper((string) $user_info->first_name), 0, 2)."...";
					}
					$nbAffectation = 0;
					$tabResponsable = 0; // tableau des secteurs dont le benevoles est reponsable
					unset($emailImport);
					unset($activeAcount);
					if ( metadata_exists( 'user', $currUser->ID, 'email_import' ) ) {
						$emailImport = get_user_meta($currUser->ID, 'email_import',true);
					}
					if ( metadata_exists( 'user', $currUser->ID, 'active' ) ) {
						$activeAcount = intval(get_user_meta($currUser->ID, 'active',true));
					}
					
					if ($isAllPeriode){
						$listBadgeNbInscrit = '
							<div class="bagdeNbEvent" >
								<span class="badge text-bg-primary" title="'.$fullname.' s\'est inscrit sur '.$currUser->nbPeriode.' édition : &#13;'.$currUser->list_name_periode.'">'
									.$currUser->nbPeriode.' édition(s) <i class="fa-solid fa-circle-info"></i>
								</span>&nbsp;
							</div>';
						$nbElt = $currUser->nbPeriode;
					}
					else{
						/// les badges de la période
						// --------------------------------------
						$listBadgePeriodes = "";
						$badgeIsResp = "";
						$listBadgeVoeux = "";
						$listNbAffect = [];
						$listNbVoeux = [];
						$listNbIsOK = [];
						$nbAffectation = 0;
						$nbSecteurAffectation = 0;
						// recuperation des voeux si ya
						//------------------------------------
						$dataVoeux = 0;
						if (!empty($currUser->ID) && !empty($idSecteur)  ){
							// cas du responsable
							if (empty($tempo)){
								$rqtVoeux = "SELECT count(*) nb_voeux
											FROM agenda_voeux av
											WHERE av.user_id = $currUser->ID
											AND av.secteur_id = $idSecteur
											AND av.planning_config_id IN (SELECT pc.id
															 FROM planning_config pc
															 WHERE pc.event_id = $idEvent
															 AND pc.event_periode_id = $idPeriode)
								";
							}
							else{
								$rqtVoeux = "SELECT count(*) nb_voeux
											FROM agenda_voeux av
											WHERE av.user_id = $currUser->ID
											AND av.secteur_id = $idSecteur
											AND av.periode_dispo = $tempo
											AND av.planning_config_id = (SELECT pc.id
																		 FROM planning p, planning_config pc
																		 WHERE p.id = $idPlanning
																		 AND pc.id = p.jour
																		 AND pc.event_id = $idEvent
																		 AND pc.event_periode_id = $idPeriode
																		 LIMIT 1)
											";
							}
						}
						else{
							$rqtVoeux = "SELECT count(*) nb_voeux
										FROM agenda_voeux av
										WHERE av.user_id = $currUser->ID
										AND av.planning_config_id IN (SELECT pc.id
																	 FROM planning p, planning_config pc
																	 WHERE pc.id = p.jour
																	 AND pc.event_id = $idEvent
																	 AND pc.event_periode_id = $idPeriode)
										";
						}
						$dataVoeux = $wpdb->get_row($rqtVoeux);
						if (is_object($dataVoeux) && intval($dataVoeux->nb_voeux) > 0){
							$dataVoeux = intval($dataVoeux->nb_voeux);
						}
						else{
							$dataVoeux = 0;
						}

						if (!empty($dataVoeux)){
							$msgBageVoeux = "";
							switch (intval($tempo)){
								// cas du responsable
								case 0 : $msgBageVoeux = "$dataVoeux Voeux"; break;
								case 1 : $msgBageVoeux = "Voeux Matin"; break;
								case 2 : $msgBageVoeux = "Voeux Après-midi"; break;
								case 3 : $msgBageVoeux = "Voeux soir"; break;
							}
							$listBadgeVoeux .= '
								<div class="bagdeP'.$idPeriode.'" >
									<span class="badge text-bg-primary" title="voeux">
											'.$msgBageVoeux.'
									</span>&nbsp;
								</div>
								';
						}
						
						$listNbVoeux[] = $dataVoeux;



						// Calcul des validations par periode
						//-------------------------------------------
						$dataPeriode = getDatesLastPeriodeOfUserAndEvent($idEvent, intval($idPeriode), intval($currUser->ID));

						//$rqt = "SELECT date_validate FROM events_inscrit WHERE user_id=$currUser->ID AND event_id=$idEvent"; 
						//$wpdb->get_row($rqt);
						if ( !empty($dataPeriode) ){
							$dateValidate =  $dataPeriode->date_validate;
							if ( !empty($dateValidate) /*is_object($dataPeriode) && get_class($dateValidate) == 'DateTime' */){
								$dateValidate = new DateTime($dateValidate);
								$dateValidate = $dateValidate->format("d-m-Y");
								$iconOk = get_stylesheet_directory_uri()."/assets/images/ok_icon.png";
							}
							else{
								$iconOk = get_stylesheet_directory_uri()."/assets/images/nok_icon.png";
								$dateValidate = 0;
							}
						}
						else{
							$iconOk = get_stylesheet_directory_uri()."/assets/images/nok_icon.png";
							$dateValidate = 0;
						}
						$listNbIsOK[] = $dateValidate;

						// Calcul des affectations par periode
						//-------------------------------------------
						$nbAffectation = $wpdb->get_row( "SELECT count(*) as nb 
															FROM agenda 
															WHERE userId = $currUser->ID 
															AND event_periode_id = $idPeriode
															AND event_id = $idEvent
															AND planningId > 0 " );
						if (is_object($nbAffectation)){
							$nbAffectation = $nbAffectation->nb;
						}
						else{
							$nbAffectation = 0;
						}
						//$listNbAffect[] = $nbAffectation;
						$nbElt = $nbAffectation;
						
						// Calcul des affectations par periode par secteur
						//-------------------------------------------
						$sql_nbSecteurAffectation = "SELECT Count(DISTINCT s.name) nb
								FROM agenda a
								JOIN planning p ON p.id = a.planningId
								JOIN secteurs s ON s.id = p.secteur
								JOIN secteurs_periodes sp ON sp.secteur_id = s.id
								JOIN planning_config pc ON pc.id = p.jour
								WHERE s.date_delete IS NULL
								AND sp.date_delete IS NULL
								AND pc.is_visible = 1
								AND a.event_id = $idEvent
								AND a.event_periode_id = $idPeriode
								AND sp.event_periode_id = $idPeriode
								AND a.userId = $currUser->ID 
								GROUP BY a.userId
								";
						$nbSecteurAffectation = $wpdb->get_row( $sql_nbSecteurAffectation );
						if (is_object($nbSecteurAffectation)){
							$nbSecteurAffectation = $nbSecteurAffectation->nb;
						}
						else{
							$nbSecteurAffectation = 0;
						}

						// Calcul des responsables par periode
						//-------------------------------------------
						// tableau secteur si responsable
						$rqt_Resp = "SELECT rs.event_periode_id, GROUP_CONCAT(s.name SEPARATOR '\n') as secteur, count(*) nb
									FROM responsables_secteurs rs 
									Left join secteurs s on rs.secteur_id = s.id AND s.id_event = $idEvent
									WHERE user_id = $currUser->ID
									AND s.is_visible = 1
									AND s.date_delete IS NULL
									AND rs.date_unaffect IS NULL
									AND rs.event_id = $idEvent
									AND rs.event_periode_id = $idPeriode
									group by event_periode_id
									" ;
						$tabResponsable = $wpdb->get_results( $rqt_Resp);
						foreach ( $tabResponsable as $currResp ) {
							$badgeIsResp .= '
								<div class="bagdeP'.$idPeriode.' " >
									'.( $currResp->nb >0 ? '<span class="badge text-bg-secondary" title="'.$currResp->secteur.'">'.$currResp->nb.' <i class="fa-solid fa-people-roof"></i></span>' : '' )
								.'&nbsp;
								</div>';
						}


						$listBadgePeriodes .= '
							<div class="bagdeP'.$idPeriode.' " >
								<span class="badge text-bg-primary" title="'.$fullname.' est affecté sur '.$nbAffectation.' créneaux de l\'évènement">'
									.$nbAffectation.' affect. sur '.$nbSecteurAffectation.' '.substr(getSecteurName($idEvent), 0, 3).'.
								</span>&nbsp;
							</div>
							<div class="bagdeP'.$idPeriode.' " >
								<img class="" id="imgValidate-'.$currUser->ID.'" src="'.$iconOk.'" style="max-width:24px"  title="L\'agenda du bénévole est validé ou non"/>
							</div>
							';
					} // du else if ($isAllPeriode)

				} catch (Exception $ex) {
					//var_dump($ex->getMessage());
				}
				
				// gestion du Lu / non Lu => mettrene gras pour les non lu
				$isRead = isRead($currUser->ID, $idEvent, $idPeriode, $current_user->ID);

				if ( $isMutliSelect == 0 ) {
					$return .= '<li class="btn list-group-item list-group-item-action align-items-center '.($isRead ? '' : 'fw-bold').'"
									data-id='.$currUser->ID
									//.'  data-lidp="'.$currUser->list_event_periode_id"
									.' data-name="'.$fullname
									.'" data-lname="'.strtoupper((string) $user_info->last_name)
									.'" data-fname="'.ucwords((string) $user_info->first_name)
									.'" data-is-ok="['.implode(",",$listNbIsOK).']"'
									.' data-has-voeux="['.implode(",",$listNbVoeux).']"'
									//.' data-nb-sect="['.implode(",",$listNbAffect).']"'
									//.' data-nb-periode='.$currUser->nbPeriode.''
									.' data-nb-elt="'.$nbElt.'"'
									//.' data-agenda-date="'.$agandaDate
									.'
									onclick="activeElementOnlySelect(this); 
											updateToolbarAgenda('.$currUser->ID.', '.$idEvent.');
											changePeriodeOnBenevole(\'#selectPeriode\', '.$currUser->ID.')">'
									/*'
									onclick=" updateToolbarAgenda('.$currUser->ID.', '.$idEvent.');
											activeElementOnlySelect(this);
											updateToolbarAgendaParPeriode('.$currUser->ID.', '.$idEvent.', '.$idPeriode.');
											findDataById(\'editCalendarByUser\', '.$currUser->ID.', '.$idEvent.', '.$idPeriode.');
											getFicheBenevoleForManager('.$currUser->ID.', '.$idEvent.', '.$idPeriode.');
											"
									>'*/
									.'

									<div class="d-flex" style="cursor:pointer;">
										<div class="flex-grow-1 text-start text-wrap '.($isDeleted ? 'text-warning' : '').'" 
											title="'.$fullname.'">'
											.custom_user_avatar($currUser->ID, 16)
											.' '
											.( isset($emailImport) ? '<i class="fa-solid fa-file-arrow-up" title="Compte importé"></i> ' : '' )
											.( isset($emailImport) && isset($activeAcount) && $activeAcount <= 0 ? '<i class="fa fa-lock" title="Compte non actif"></i> ' : '' )
											.$fullname
										.'</div>'
										.$badgeIsResp.$listBadgeVoeux.
										(hasDroitImageSign($idPeriode, $currUser->ID ) ? $badgeDroitImage : '')
										.$listBadgePeriodes.$listBadgeNbInscrit
									.'</div>
								</li>';
				}
				else{
					$return .= '<li class="btn list-group-item list-group-item-action align-items-center '
											.(in_array(strval($currUser->ID), $listBenevoleId) ? 'list-group-item-primary ' : '')
											.' '.($isRead ? '' : 'fw-bold').'"
									data-id='.$currUser->ID
									//.' data-lidp="'.$currUser->list_event_periode_id"
									.' data-name="'.$fullname
									.'" data-is-ok="['.implode(",",$listNbIsOK).']"'
									.' data-has-voeux="['.implode(",",$listNbVoeux).']"'
									//.' data-nb-sect="['.implode(",",$listNbAffect).']"'
									//.' data-nb-periode='.$currUser->nbPeriode.''
									.' data-nb-elt="'.$nbElt.'"'
									.' data-is-select='.(in_array(strval($currUser->ID), $listBenevoleId) ? 1 : 0).'
									onclick="activeToggleElement(this)">

									<div class="d-flex">
										<div style="cursor:pointer;" class="flex-grow-1 text-start text-truncate '.($isDeleted ? 'text-warning' : '').'" title="'.$fullname.'">'
										.custom_user_avatar($currUser->ID, 16)
										.' '
										.( isset($emailImport) ? '<i class="fa-solid fa-file-arrow-up"></i> ' : '' )
										.( isset($emailImport) && isset($activeAcount) && $activeAcount <= 0 ? '<i class="fa fa-lock"></i> ' : '' )
										.$fullname
										.'</div>'
										.$badgeIsResp.$listBadgeVoeux.$listBadgePeriodes.$listBadgeNbInscrit
									.'</div>
								</li>';
				}
			}
		}
		else {
			//$return = "".$rqt;
		}
	}
	else {
		$return = "";
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}




add_action('wp_ajax_getFiltreSelecteurBenevole','ajax_getFiltreSelecteurBenevole');
function ajax_getFiltreSelecteurBenevole() {
	$event_periode_id = 0;
	$idEvent = 0;
	if ( isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) 
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])
	&& isset($_REQUEST['namelisteOfSelect']) && !empty($_REQUEST['namelisteOfSelect']) ){
		$idEvent 				= intval(esc_sql($_REQUEST['idEvent']));
		$event_periode_id 		= intval(esc_sql($_REQUEST['idPeriode']));
		// [V2] sécurité : ces deux noms sont réécrits dans des id HTML et du JavaScript (onclick) :
		// on n'accepte que des identifiants (lettres, chiffres, _), sinon faille XSS.
		$listeOfSelect 			= preg_replace('/[^A-Za-z0-9_]/', '', (string) $_REQUEST['namelisteOfSelect']);
		$nameFctCallBackFiltre 	= preg_replace('/[^A-Za-z0-9_.]/', '', (string) ($_REQUEST['namFctCallBack'] ?? ''));
		include PE_THEME_DIR . '/views/components/selecteur_data_filtre_benevole.php';
	}
	wp_die(); // Important pour terminer l'exécution du script AJAX
}




/**
    =============================================================================
            AJAX Gestion des benevoles
            fichier : admin_ficheBenevoler.php
    =============================================================================
 */


/**
 * afficle la liste de secteur par jour et heure
 */
add_action('wp_ajax_getListSecteur','ajax_getListSecteur');
function ajax_getListSecteur() {
	global $wpdb;
	$return = '';

	if (isset($_REQUEST['agendaId']) && !empty($_REQUEST['agendaId'])
	&& isset($_REQUEST['beforOrAfterTime']) && !empty($_REQUEST['beforOrAfterTime']) ) {
		// [V2] sécurité : id entier et opérateur limité à une liste fermée (injection SQL sinon)
		$agendaId 	= intval($_REQUEST['agendaId']);
		$beforOrAfterTime = in_array((string) $_REQUEST['beforOrAfterTime'], ['<', '>', '<=', '>='], true) ? (string) $_REQUEST['beforOrAfterTime'] : '<';
		$isSelected = "selected";
		$resultHTML = "<option value='%s' %s>%s</option>";
		$rqt 		= 	'SELECT p.id, Concat(IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), ""), " ", s.name) "value" 
						FROM planning p, secteurs s, agenda a, planning pRef
						WHERE p.secteur = s.id
						and a.id = '.$agendaId.'
						and a.planningId= pRef.id
						And p.jour = pRef.jour
						AND p.horaire '. $beforOrAfterTime.' "12:00"
						and s.id not in (1)';

		$result = $wpdb->get_results($rqt );
		if ( $result != null){
			$return = "";
		}
		// supression des valeurs null
		foreach ($result as $row) {
			$return .= sprintf($resultHTML, $row->id, "", $row->value);
		}
	}

	// Output "no suggestion" if no hint was found or output correct values
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}





/**
 * recupere la liste des bénévoles disponibles
 */
/* [V2] ajax_getUserFreeByDay supprimée : code mort (ancien glisser-déposer admin_managerPlanning, plus appelé) et dangereux (injection SQL, aucun contrôle de droits). */




/**
 * recupere les secteurs des jours
 */
/* [V2] ajax_getSecteurByDay supprimée : code mort (ancien glisser-déposer admin_managerPlanning, plus appelé) et dangereux (injection SQL, aucun contrôle de droits). */


/**
 * recupere les secteurs des jours
 */
/* [V2] ajax_getUserAffectedOnSecteurByDay supprimée : code mort (ancien glisser-déposer admin_managerPlanning, plus appelé) et dangereux (injection SQL, aucun contrôle de droits). */




/**
 * @déprécated utiliser sur le drag and drop admin_managerPlanning.php ===============================
 * met a jour les affectations
 * 
 */
/* [V2] ajax_updateUserAffectedOnSecteurByDay supprimée : code mort (ancien glisser-déposer admin_managerPlanning, plus appelé) et dangereux (injection SQL, aucun contrôle de droits). */




/**
 * appeler dans admin_profile_benevole.php et admin_ficheBenevole.php
 */
add_action('wp_ajax_DISPLAY__ToolbarAgendaBenevole','ajax_DISPLAY__ToolbarAgendaBenevole');
function ajax_DISPLAY__ToolbarAgendaBenevole($idUserParam = null, $idEventParam=null/*, $idEventPeriodeParam=null*/) {
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idUserParam !== null && $idUserParam !== '') { $idUserParam = (int) $idUserParam; }
	if ($idEventParam !== null && $idEventParam !== '') { $idEventParam = (int) $idEventParam; }
	$idEventPeriodeParam = null; // [V2] paramètre commenté dans la fonction : la période est lue plus bas
    global $wpdb;
	global $current_user;
	$return = false;
	$idbenevole = null;
	$idEvent = null;
	$strSoumission = "";
	$strValidation = "";
	$selecteurPeriode = "";
	$subTitle = null;

	if (empty($idUserParam)) {
		if (isset($_REQUEST['idbenevole']) && !empty($_REQUEST['idbenevole'])) {
			$idbenevole = intval(esc_sql($_REQUEST['idbenevole']));
			//$_SESSION['idbenevole'] = $idUser;
		}
	}
	else{
		$idbenevole = $idUserParam;
		$subTitle = "<h4>Ma contribution certifiée</h4>";
	}
	
	if (empty($idEventParam)) {
		if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
			$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		}
	}
	else{
		$idEvent = $idEventParam;
	}
	/*
	if (empty($idEventPeriodeParam)) {
		if (isset($_REQUEST['idEventPeriode']) && !empty($_REQUEST['idEventPeriode'])) {
			$idEventPeriode = intval(esc_sql($_REQUEST['idEventPeriode']));
		}
	}
	else{
		$idEventPeriode = $idEventPeriodeParam;
	}*/

	if (isset($idbenevole) && !empty($idbenevole) 
		// le user courant
	&& ( $idbenevole == $current_user->ID 
		// ou s'il est manager
		|| isResponsableSecteur($current_user->ID, $idEvent)
		|| isAdminEvent( $current_user->ID, $idEvent) 
		|| isCreatorEvent($current_user->ID, $idEvent) 
		)
	) {
		// ==> on recupere le nom prénom
		// --------------------------------------------------
		$user_info = get_userdata( $idbenevole );
		$fname = strtoupper((string) $user_info->last_name);
		$lname = ucwords((string) $user_info->first_name);
		$isDeleted = isDeleteOrDesinscrit($idbenevole, $idEvent);//!empty(get_user_meta($idbenevole,'user_email_delete',true));
		if ( $isDeleted ){
			$fname = substr($fname, 0, 2)."...";
			$lname = substr($lname, 0, 2)."...";
		}
		// si pas de $subTitle alors on est pas gestionnaire
		if (empty($subTitle)){
			$subTitle = "<h4>Agenda de <b>$lname $fname</b>".($isDeleted ? " à supprimer son compte" : "")."</h4>";
		}
		
		$return = "<div class=\"col-md-10 text-start form-inline\">
						$subTitle &nbsp;&nbsp;
					</div>
					";
	}
	echo $return;
	// si pas de $subTitle alors on est pas gestionnaire
	if ( empty($idUserParam) ) {
		wp_die(); // Important pour terminer l'exécution du script AJAX
	}
}



/**
 * appeler dans admin_profile_benevole.php et admin_ficheBenevole.php
 */
add_action('wp_ajax_DISPLAY__ToolbarAgendaBenevoleParPeriode','ajax_DISPLAY__ToolbarAgendaBenevoleParPeriode');
function ajax_DISPLAY__ToolbarAgendaBenevoleParPeriode() {
    global $wpdb;
	global $current_user;
	$return 				= false;
	$idbenevole 			= null;
	$idEvent 				= null;
	$idPeriode 				= null;
	$dataPeriode 			= null;
	$isAdminEvent 			= false;
	$isCreatorEvent 		= false;
	$isResponsableSecteur 	= false;
	$isAllow 				= false;
	$modeDisplay 			= 0;
	$dateValidate 			= null;
	$strSoumission 			= "";
	$strClosed 				= "";
	$strValidation 			= "";
	$strRejete				= "";
	$htmlBtnValider 		= "";//'<div class="col-sm-1"></div>';
	$htmlBtnNonLu			= "";
	$htmlBtnIsBeneUrssaf	= "";
	$htmlLinkPDF 			= "";
	$htmlLinkEmail 			= "";
	$htmlBtnSave 			= "";
	$modalBadgeSkill 		= "";
	$selecteurPeriode 		= "";
	$isManager 				= false;
	$modaleDroitImage 		= "";
	$modaleOrLinkCertification 	= "";


	if (isset($_REQUEST['idbenevole']) && !empty($_REQUEST['idbenevole'])) {
		$idbenevole = intval(esc_sql($_REQUEST['idbenevole']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idEventPeriode']) && !empty($_REQUEST['idEventPeriode'])) {
		$idPeriode  = intval(esc_sql($_REQUEST['idEventPeriode']));
	}
	if (isset($_REQUEST['mode']) && !empty($_REQUEST['mode'])) {
		// 0 : sans email et validation
		// 1 : avec email et validation
		$modeDisplay = intval(esc_sql($_REQUEST['mode']));
	}
	
	$isAdminEvent 			= isAdminEvent( $current_user->ID , $idEvent);
	$isCreatorEvent 		= isCreatorEvent($current_user->ID , $idEvent) ;
	$isResponsableSecteur 	= isResponsableSecteur($current_user->ID , $idEvent, $idPeriode);

	if (isset($idbenevole) && !empty($idbenevole)
	&& isset($idEvent) && !empty($idEvent)
	&& isset($idPeriode) && !empty($idPeriode) 
	// le user courant
	&& ( $idbenevole == $current_user->ID 
		// ou s'il est manager
		|| $isResponsableSecteur
		|| $isAdminEvent
		|| $isCreatorEvent
		)
	) {
		$isManager 	 = isResponsableSecteur($current_user->ID, $idEvent, $idPeriode) || isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent);
		$isDeleted	 = isDeleteOrDesinscrit($idbenevole, $idEvent);//!empty(get_user_meta($idbenevole,'user_email_delete',true));
		$isClosed	 = isPeriodeOfEventClose($idEvent, $idPeriode);
		$idSignDImg  = hasDroitImageSign($idPeriode, $idbenevole);
		$dataPeriode = getDataEventPeriode($idEvent, $idPeriode);

		
		// gestion de la lecture de la fichie Lu/nonLu
		//---------------------------------------------
		readInscription($idbenevole, $idEvent, $idPeriode, $current_user->ID);
		
		
		if ($isAdminEvent || $isCreatorEvent) {
			$isAllow = true;
		}else if ($isResponsableSecteur && $dataPeriode->allow_update_responsable > 0){
			$isAllow = true;
		}else if ( $dataPeriode->allow_update_benevole > 0){
			$isAllow = true;
		}
		// pas de email pour les user importés
		$user_info = get_userdata( $idbenevole );

		
		// ==> on recupere si la periode est clos
		// --------------------------------------------------
		if($isClosed){
			$strClosed = '<span class="badge text-bg-dark m-2">Edition cloturée</span>';
		}
		// uniquement pour le curent user
		if ( $idbenevole == $current_user->ID ){
			$modaleOrLinkCertification = '<a href="#" class="btn btn-sm btn-info me-2" onclick="showModalCertification('.$idEvent.', '.$idPeriode.'); ">
											<i class="fa-solid fa-graduation-cap"></i> Certification
										</a>';
			if (!empty($idSignDImg)){
				$modaleDroitImage = '<a href="'.admin_url('admin-ajax.php?action=pdf_droitImage&id='.$idbenevole.'&ide='.$idEvent.'&idp='.$idPeriode).'"
										 target="_blank" class="text-success me-2">
										<i class="fas fa-file-pdf"></i> Droit à l\'image
									</a>';
			}
			else{
				$modaleDroitImage = '<button class="btn btn-sm btn-info me-2" type="button" onclick="showModalDroitImage('.$idEvent.', '.$idPeriode.'); ">
										<i class="fa-solid fa-camera-retro"></i> Doit à l\'image
									</button>';
				if ( $dataPeriode->droit_image_popup ==1 ){
					$displayDIByUser  = intval(displayDIByUser($idEvent, $idPeriode, $idbenevole));
					if ($displayDIByUser == 0){
						$modaleDroitImage .= '<script type="text/javascript" >
												jQuery(document).ready(function($) {
													showModalDroitImage('.$idEvent.', '.$idPeriode.'); 
													jQuery("#customSwitchNoDisplayDIByUser").prop("checked", false); 
												});
											</script>';
					}
					else{
						$modaleDroitImage .= '<script type="text/javascript" >
												jQuery(document).ready(function($) {
													jQuery("#customSwitchNoDisplayDIByUser").attr("checked", ""); 
												});
											</script>';}
				}
			}
		}
		else{
			if (!empty($idSignDImg)){
				$modaleDroitImage = '<a href="'.admin_url('admin-ajax.php?action=pdf_droitImage&id='.$idbenevole).'&ide='.$idEvent.'&idp='.$idPeriode.'"
										 target="_blank" class="text-success me-2">
										<i class="fas fa-file-pdf"></i> Droit à l\'image
									</a>';
			}
			else{
				$modaleDroitImage = '<span class="text-warning me-2"  title="aucune attestation de droit à l\'image "><i class="fa-solid fa-camera-retro"></i> Pas droit à l\'image </span>';
			}
			// on met juste le pdf certif par defaut
			/*$modaleOrLinkCertification = '
				<a data-idb='.$idbenevole.' href="'.admin_url('admin-ajax.php?action=pdf_attestation&id='.$idbenevole).'&ide='.$idEvent.'&idp='.$idPeriode.'" target="_blank">
					<i class="fas fa-file-pdf"></i> Attestations
				</a>
				';
				*/
			$modaleOrLinkCertification = '<a href="#" class="btn btn-sm btn-info me-2" onclick="showModalCertification('.$idEvent.', '.$idPeriode.', '.$idbenevole.'); ">
											<i class="fa-solid fa-graduation-cap"></i> Certification
										</a>';
			// on met que la fiche d'inscription est LU
			isRead($idbenevole, $idEvent, $idPeriode, $current_user->ID);
		}

		// ==> on recupere si son agenda est validé
		// --------------------------------------------------
		$rqt = "SELECT id, date_inscrit, date_update, date_validate, date_unaffect, date_delete
				FROM events_inscrit 
				WHERE user_id		= $idbenevole 
				AND event_id		= $idEvent
				AND event_periode_id= ".$idPeriode;
		$dataEventInscrit =  $wpdb->get_row($rqt );
		if ( is_object($dataEventInscrit) ){
			// attenetiohn 2 date, le date_udpate est null si droit image signé ou ajtouer par un admin
			if ($dataEventInscrit->date_update != null){
				$agandaDate = new DateTime($dataEventInscrit->date_update);
			}
			else{
				$agandaDate = new DateTime($dataEventInscrit->date_inscrit);
			}
			// cas ou le benevole s'est désinscrit
			if ($dataEventInscrit->date_unaffect){
				$agandaDate = ""; // la meta donne n'existe pas 
				$strSoumission = "<span class='col text-warning '>Aucune inscription envoyée</span>";
			}
			else{
				$agandaDate = $agandaDate->format("d-m-Y");
				$strSoumission = "<span class='col text-secondary '>Inscrit le <b>".$agandaDate."</b></span>";
			}
		} 
		else {
			$agandaDate = ""; // la meta donne n'existe pas 
			$strSoumission = "<span class='col text-warning '>Aucune inscription envoyée</span>";
		}
		
		// ==> on recupere si son agenda est validé
		// --------------------------------------------------
		if ( is_object($dataEventInscrit) && $dataEventInscrit->date_validate != null /*&& get_class($dateValidate) == 'DateTime' */){
			$dateValidate = new DateTime($dataEventInscrit->date_validate);
			$dateValidate = $dateValidate->format("d-m-Y");
			$strValidation = " <span class='text-success me-2'>Validé le <b>".$dateValidate."</b></span>";
		} 
		else {
			$isValidate = ""; // la meta donne n'existe pas 
			$strValidation = " <span class='text-warning fw-bold me-2'>En attente de validation</span>";
			$dateValidate = null;
		}

		if (!$isClosed && $isManager && $isAllow && !$isDeleted ){
			// bouton valider / invlaide
			$htmlBtnValider = '
					<div class="form-check form-switch me-2">
						<input type="checkbox" role="switch" class="form-check-input" 
							id="customSwitchIsMultiTime" '.($dateValidate ? "checked" : "").'
							onclick="updateIsValidate( '.$idbenevole.', '.$idEvent.', '.$idPeriode.', Number(jQuery(this).is(\':checked\')) )" >
						<label class="form-check-label col-form-label-sm p-0" for="customSwitchIsMultiTime">
							Valider'//($dateValidate ? "Invalider" : "Valider")
						.'</label>
					</div>
				';
			// bouton Lu / No Lu
			if ( is_object($dataEventInscrit) ){
				/*$rqt = "SELECT IFNULL(date_read, 0) isRead
						FROM inscription_lue 
						WHERE user_id		= $current_user->ID 
						AND event_inscrit	= $dataEventInscrit->id
						";
				$dataLu =  $wpdb->get_row($rqt);
				$isRead = !is_object($dataLu) || $dataLu->isRead == 0 ? false : true;*/
				$isRead = isRead($idbenevole, $idEvent, $idPeriode, $current_user->ID);
				$isBenevole = isBenevole($idbenevole, $idEvent, $idPeriode);
				$htmlBtnNonLu = '
				<div class="form-check form-switch me-2">
					<input type="checkbox" role="switch" class="form-check-input" 
						id="customSwitchIsNonLu" '.($isRead ? "" : "checked").'
						onclick="updateFicheInscIsLu( '.$idbenevole.', '.$idEvent.', '.$idPeriode.', Number(jQuery(this).is(\':checked\')) )" >
					<label class="form-check-label col-form-label-sm p-0" for="customSwitchIsNonLu">
						Marquer Non lu
					</label>
				</div>';
				$htmlBtnIsBeneUrssaf = '
				<div class="form-check form-switch me-2">
					<input type="checkbox" role="switch" class="form-check-input" 
						id="csIsBeneUrssaf" '.($isBenevole ? "checked" : "").'
						onclick="updateFicheInsIsBeneUrssaf( '.$idbenevole.', '.$idEvent.', '.$idPeriode.', Number(jQuery(this).is(\':checked\')) )" >
					<label class="form-check-label col-form-label-sm p-0" for="csIsBeneUrssaf">
						Est un bénévole (décompte URSSAF)
					</label>
				</div>';
			}
			// bouton badge
			if ($modeDisplay == 1){
				$modalBadgeSkill = "<button class='btn btn-info btn-sm me-2' onclick='displayModalBadgeBenevole($idbenevole, $idPeriode)'>
										Gérer les badges
									</button>";
			}
		}

		$htmlLinkEmail = '
					<a href="#" class="btn btn-sm btn-info me-2" onClick="showModalSenEmail(\''.ucwords((string) $user_info->first_name).'\', \''
																					.strtoupper((string) $user_info->last_name).'\', \''
																					.getEmailBenevoleImportOrNot($idbenevole).'\', '
																					.$idbenevole.', '.$idEvent.', '.$idPeriode.');">
						<i class="fa-solid fa-envelope"></i> Email
					</a>
				';

		if ( !$isDeleted ){
			$htmlLinkPDF = '
				<a id="linkPDFbenevole" data-idb='.$idbenevole.' class="me-2" target="_blank"
					href="'.admin_url('admin-ajax.php?action=pdf_benevole&id='.$idbenevole).'&idEvent='.$idEvent.'&idP='.$idPeriode.'" >
					<i class="fas fa-file-pdf"></i> Planning
				</a>
			';
			// pour les admin / creator peut valider les certif, si demande il ya
			/*
			$dataCertif = getDataCertification($idbenevole, $idPeriode); 
			if ( ($isAdminEvent || $isCreatorEvent) 
				&& !empty($dataCertif) && $idbenevole != $current_user->ID 
			){
				$modaleOrLinkCertification = '<a href="#" class="btn btn-sm btn-info" onclick="showModalCertification('.$idEvent.', '.$idPeriode.', '.$idbenevole.'); ">
												<i class="fa-solid fa-graduation-cap"></i> Certification
											</a>';
			}*/

		}
		else{
			$strRejete = "<div class='alert alert-primary text-wrap text-center  me-2'>
							Inscription mise en défaut par l'organisateur. Renvoyer la selon leurs attentes.
						</div>";
		}
		//if ( !$isDeleted && !$isClosed && $isAllow){
		if ( !$isClosed && $isAllow){
			$htmlBtnSave = "
				<button class=\"btn btn-sm btn-small btn-primary\" type=\"button\" onclick=\"updatePlanningBenevole($idbenevole, $idEvent, $idPeriode); \">
					<i class=\"fa fa-save\"></i> Enregistrer
				</button>
			";
		}

		// ==> on créer le HTML ToolBar
		// --------------------------------------------------
		// if (!empty($idSignDImg) || $idbenevole != $current_user->ID ){
		if ( $idbenevole != $current_user->ID ){
			$return = '<nav class="navbar navbar-expand-lg">
							<button class="navbar-toggler  bg-dark" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTogglerDemo02" aria-controls="navbarTogglerDemo02" aria-expanded="false" aria-label="Toggle navigation">
								<span class="navbar-toggler-icon"></span>
							</button>

							<div class="collapse navbar-collapse shadow mb-4 p-1 rounded" id="navbarTogglerDemo02">'."
								<div class=\"container\">
									<div class=\"row\">
										<div class=\"d-flex justify-content-start\">
											$htmlLinkEmail	$modaleOrLinkCertification $modalBadgeSkill	$modaleDroitImage $htmlLinkPDF $strSoumission 
										</div>
									</div>
									<div class=\"row\">
										<div class=\"d-flex justify-content-start mt-1\">
											$strClosed	$strRejete
											$strValidation $htmlBtnValider 
											
										</div>
									</div>
									<div class=\"row\">
										<div class=\"d-flex justify-content-start\">
											$htmlBtnNonLu $htmlBtnIsBeneUrssaf 
										</div>
									</div>
								</div>
							</div>
						</nav>
						<div class=\"row\">
							<div class=\"col\">
								<div class=\"d-flex justify-content-end\">
								$htmlBtnSave
								</div>
							</div>
						</div>";
		}
		else{
			$return = '<nav class="navbar navbar-expand-lg">
							<button class="navbar-toggler  bg-dark" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTogglerDemo02" aria-controls="navbarTogglerDemo02" aria-expanded="false" aria-label="Toggle navigation">
								<span class="navbar-toggler-icon"></span>
							</button>

							<div class="collapse navbar-collapse me-sm-2 border-top-0 shadow p-1 mb-4 rounded" id="navbarTogglerDemo02">'."
							<div class=\"row\">
								<div class=\"col\">
										$strClosed
										$htmlLinkEmail
										$modaleOrLinkCertification
										$modaleDroitImage
										$modalBadgeSkill
									<div class=\"d-flex flex-row bd-highlight mt-2\">
									$strRejete
									$strSoumission
									$strValidation
									$htmlLinkPDF
									</div>
								</div>
							</div>
							</div>
						</nav>
						<div class=\"row\">
							<div class=\"col\">
								<div class=\"d-flex flex-row bd-highlight mt-2\">
								$htmlBtnSave
								</div>
							</div>
						</div>";
		}
	}
	echo $return;
	if (empty($idUserParam)) 
		wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * appeler dans admin_ficheSecteur.php
 */
add_action('wp_ajax_DISPLAY__ToolbarAgendaSecteurParPeriode','ajax_DISPLAY__ToolbarAgendaSecteurParPeriode');
function ajax_DISPLAY__ToolbarAgendaSecteurParPeriode() {
    global $wpdb;
	global $current_user;
	$return = false;
	$idSecteur = null;
	$idEvent = null;
	$idPeriode = null;
	$secteurName = null;
	$modeDisplay = 0;
	$dateValidate = null;
	$strClosed = "";
	$strValidation = "";
	$htmlBtnValider = "";
	$htmlBtnEditPlanning = "";
	$htmlSecteurPoint = "";
	$htmlLinkPDF = "";
	$htmlLinkXLS = "";
	$htmlBtnSave = "";
	$selecteurPeriode = "";
	$isAllow = false;
	$__periode = null;
	$__secteur = null;


	if (isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur'])) {
		$idSecteur = intval(esc_sql($_REQUEST['idSecteur']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idEventPeriode']) && !empty($_REQUEST['idEventPeriode'])) {
		$idPeriode = intval(esc_sql($_REQUEST['idEventPeriode']));
	}
	if (isset($_REQUEST['secteurName']) && !empty($_REQUEST['secteurName'])) {
		$secteurName = esc_html(esc_sql($_REQUEST['secteurName']));
	}
	if (isset($_REQUEST['mode']) && !empty($_REQUEST['mode'])) {
		// 0 : sans email et validation
		// 1 : avec email et validation
		$modeDisplay = intval(esc_sql($_REQUEST['mode']));
	}
	
	$isAdminEvent 			= isAdminEvent( $current_user->ID , $idEvent);
	$isCreatorEvent 		= isCreatorEvent($current_user->ID , $idEvent) ;
	$isResponsableSecteur 	= isResponsableSecteur($current_user->ID , $idEvent, $idPeriode, $idSecteur);

	if (isset($idSecteur) && !empty($idSecteur)
	&& isset($idEvent) && !empty($idEvent)
	&& isset($idPeriode) && !empty($idPeriode) 
	// le user courant
	&& ( //  s'il est manager
		$isResponsableSecteur
		|| $isAdminEvent
		|| $isCreatorEvent
		)
	) {
		//$isAllow = isResponsableSecteur($current_user->ID, $idEvent) || isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent);
		$__periode = getDataEventPeriode($idEvent, $idPeriode);
		$__secteur = getDataSecteur($idEvent, $idPeriode, $idSecteur);
		
		// affichage des points gagné
		$htmlSecteurPoint = "<span id='htmlSecteurPoint_{$__secteur[0]->id}' style='color:{$__secteur[0]->color}; border:2px solid {$__secteur[0]->color}
									' class='float-end rounded-pill p-1' ><i class=' fa-solid {$__secteur[0]->icon}'></i> "
										.(40*(1+floatval($__secteur[0]->ratio)))." Points</span>";
		
		if ($isAdminEvent || $isCreatorEvent) {
			$isAllow = true;
		}else if ($isResponsableSecteur && $__periode->allow_update_responsable > 0){
			$isAllow = true;
		}
		
		$isClosed = isPeriodeOfEventClose($idEvent, $idPeriode);

		// ==> on recupere si la periode est clos
		// --------------------------------------------------
		if($isClosed){
			$strClosed = '<span class="badge text-bg-dark">Edition cloturée</span>';
		}


		// ==> on recupere si secteur est validé
		// --------------------------------------------------
		if ( is_array($__secteur) && is_object($__secteur[0]) && $__secteur[0]->date_validate != null /*&& get_class($dateValidate) == 'DateTime' */){
			$dateValidate = new DateTime($__secteur[0]->date_validate);
			$dateValidate = $dateValidate->format("d-m-Y");
			$strValidation = " <span id='txt_valid_sect_".$idSecteur."' class='text-success'>Validé le <b>".$dateValidate."</b></span>";
		} 
		else {
			$strValidation = " <span id='txt_valid_sect_".$idSecteur."' class='text-warning fw-bold'>En attente de validation</span>";
			$dateValidate = null;
		}

		if ($isAllow && $modeDisplay == 1){
			if (!$isClosed ) {
				$htmlBtnEditPlanning = "
					<button class=\"btn btn-sm btn-info me-3\" type=\"button\"
						onclick=\"showModalUpdatePlanningSecteur(); \">
						<i class=\"fa fa-edit\"></i> Editer les créneaux horaires
					</button>
					";
				$htmlBtnValider = '
					<div class="col form-check form-switch">
						<input type="checkbox" role="switch" class="form-check-input" 
							id="cbSecteurIsValid" '.($dateValidate ? "checked" : "").'
							onclick="updateSecteurIsValidate('.$idSecteur.", ".$idPeriode.', Number(jQuery(this).is(\':checked\')) )" >
						<label class="form-check-label col-form-label-sm p-0" for="cbSecteurIsValid">
							Valider'//($dateValidate ? "Invalider" : "Valider")
						.'</label>
					</div>';
			}
			$htmlEmail = '
					<a class="btn btn-sm btn-info pe-1" href="#"  onClick="showModalSenEmail(\'\', \'\', \'\', null, '.$idEvent.', '.$idPeriode.', '.$idSecteur.', \''.$secteurName.'\');">
						<i class="fa-solid fa-envelope"></i> Bénévoles
					</a>
					<a  class="btn btn-sm btn-info pe-1" href="#" onClick="showModalSenEmailResp('.$idEvent.', '.$idPeriode.', '.$idSecteur.', \''.$secteurName.'\');">
						<i class="fa-solid fa-envelope"></i> Responsables
					</a>
				';
		}
		
		$htmlLinkPDF = '
			<a id=""  data-idp="'.$idPeriode.'" data-ids="'.$idSecteur.'"
				href="'.admin_url('admin-ajax.php?action=pdf_secteur&ide='.$idEvent.'&idp='.$idPeriode.'&ids='.$idSecteur).'" target="_blank">
				<i class="fas fa-file-pdf"></i> PDF
			</a>';
		$htmlLinkXLS = '
			<a id=""  data-ide="'.$idEvent.'" data-idp="'.$idPeriode.'" data-ids="'.$idSecteur.'" 
				href="'.admin_url('admin-ajax.php?action=xls_liste_benevole_par_secteur&ide='.$idEvent.'&idp='.$idPeriode.'&ids='.$idSecteur).'&mode=1" target="_blank">
				<i class="far fa-file-excel"></i> Equipe sur agenda
			</a>
			|<a id=""  data-ide="'.$idEvent.'" data-idp="'.$idPeriode.'" data-ids="'.$idSecteur.'" 
				href="'.admin_url('admin-ajax.php?action=xls_liste_benevole_par_secteur&ide='.$idEvent.'&idp='.$idPeriode.'&ids='.$idSecteur).'&mode=2" target="_blank">
				<i class="far fa-file-excel"></i> Equipe sur voeux
			</a>';
		if ( $isAllow && !$isClosed ){
			$htmlBtnSave = "
				<button class=\"btn btn-primary btn-sm ms-4\" type=\"button\"
				 data-ide=$idEvent data-idp=$idPeriode data-ids=$idSecteur
				 onclick=\"updateAffecationBenevoleOnSecteur(this); \">
					<i class=\"fa fa-save\"></i> Enregistrer
				</button>
			";
		}

		// ==> on créer le HTML ToolBar
		// --------------------------------------------------
		$return = '<nav class="navbar navbar-expand-lg">
						<button class="navbar-toggler  bg-dark" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTogglerSecteur" aria-controls="navbarTogglerDemo02" aria-expanded="false" aria-label="Toggle navigation">
							<span class="navbar-toggler-icon"></span>
						</button>

						<div class="collapse navbar-collapse me-sm-2 border-top-0 shadow p-1 mb-4 rounded" id="navbarTogglerSecteur">'."
							<div class=\"container-fluid\">
								<div class=\"row\">
									<div class=\"col\">
										$strClosed $htmlBtnEditPlanning 
										Email aux: $htmlEmail  $htmlSecteurPoint
										<div class='d-flex flex-row bd-highlight mt-2'>
											$strValidation $htmlBtnValider 
											<div>
											Export: $htmlLinkPDF|$htmlLinkXLS
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</nav>
					<div class=\"row\">
						<div class=\"col\">
							<div class=\"d-flex justify-content-end\">
							<div>
							$htmlBtnSave
							</div>
							</div>
						</div>
					</div>";
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}





/**
 * met a jour les affectations d'un benevole
 */
/* [V2] ajax_BDD_updateAgenda -> migrée dans src/Ajax/Affectation/UpdateAgendaBenevoleAction.php */



/**
 * affiche l'agenda du user (id) avec le bouton dédition
 */
add_action('wp_ajax_editCalendarByUser','ajax_editCalendarByUser');
function ajax_editCalendarByUser($idUserParam=null, $idEventParam=null, $idPeriodeParam=null) {
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idUserParam !== null && $idUserParam !== '') { $idUserParam = (int) $idUserParam; }
	if ($idEventParam !== null && $idEventParam !== '') { $idEventParam = (int) $idEventParam; }
	if ($idPeriodeParam !== null && $idPeriodeParam !== '') { $idPeriodeParam = (int) $idPeriodeParam; }
	global $wpdb;
	global $current_user;
	$idUser = null;
	$idEvent = null;
	$idPeriode = null;
	$isAdminEvent = false;
	$isCreatorEvent = false;
	$isResponsableSecteur = false;
	$isAllow = false;
	$return = "";
	$divWish = '<img title=\"Voeux\"
			src=\"'. get_stylesheet_directory_uri(). '/assets/images/wish-green-ok.png\" 
			style=\"max-width:15px\" class=\"\">&nbsp;';

	if (empty($idUserParam)) {
		if (isset($_REQUEST['id']) && !empty($_REQUEST['id'])) {
			$idUser = intval(esc_sql($_REQUEST['id']));
			//$_SESSION['idbenevole'] = $idUser;
		}
	}
	else{
		$idUser = $idUserParam;
	}
	if (empty($idEventParam)) {
		if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
			$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		}
	}
	else{
		$idEvent = $idEventParam;
	}

	if (empty($idPeriodeParam)) {
		if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])) {
			$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		}
	}
	else{
		$idPeriode = $idPeriodeParam;
	}

	
	$isAdminEvent 			= isAdminEvent( $current_user->ID , $idEvent);
	$isCreatorEvent 		= isCreatorEvent($current_user->ID , $idEvent) ;
	$isResponsableSecteur 	= isResponsableSecteur($current_user->ID , $idEvent, $idPeriode);

	if (!empty($idUser) && !empty($idEvent) &&  !empty($idPeriode) && $idUser > 1
		// le user courant
	&& ( $idUser == $current_user->ID 
		// ou s'il est manager
		|| $isResponsableSecteur
		|| $isAdminEvent
		|| $isCreatorEvent
		)
	){		
		// on ne prend pas l'id du admin WP 
		$currDayUserMatin = null;
		$currDayUserAprem = null;
		//$return = true;
		
		$return = '<tr>
						<td class="align-middle" colspan="2">
							<div class="row justify-content-between">
								<div class="col-md-12  text-start  text-truncate">
									<h5 class="">
									Veuillez ajouter des jours à votre édition, pour afficher le calendrier.
									<br>
									Allez sur la page "Configuration de votre évènement".
									</h5>
								</div>
							</div>
						</td>
					</tr>';
		$isDeleted = isDeleteOrDesinscrit($idUser, $idEvent, $idPeriode);//!empty(get_user_meta($idUser,'user_email_delete',true));
		$isClosed  = isPeriodeOfEventClose($idEvent, $idPeriode);
		
		if ($isAdminEvent || $isCreatorEvent) {
			$isAllow = true;
		}else if ($isResponsableSecteur && getDataEventPeriode($idEvent, $idPeriode)->allow_update_responsable > 0){
			$isAllow = true;
		}else if (getDataEventPeriode($idEvent, $idPeriode)->allow_update_benevole > 0){
			$isAllow = true;
		}else if ( $idUser == $current_user->ID ){
			$isAllow = true;
		}

		// recherche du nombre de planning par jour (matin, aprem, soir)
		// de maniere global pas lié au user
		$rqt = 'SELECT pc.label_jour
					, pc.color_day
					, pc.id as jour_id
					, (SELECT COUNT(*) 
							FROM planning p 		
							JOIN secteurs s ON p.secteur = s.id 
							JOIN secteurs_periodes sp ON s.id = sp.secteur_id AND sp.event_periode_id = '.$idPeriode.' 
							WHERE p.horaire BETWEEN "00:00" AND "11:59"
							AND pc.id = p.jour
							AND s.is_visible = 1
							AND s.date_delete IS NULL ) nb_matin
							
					, (SELECT COUNT(*) 
							FROM planning p 		
							JOIN secteurs s ON p.secteur = s.id 
							JOIN secteurs_periodes sp ON s.id = sp.secteur_id AND sp.event_periode_id = '.$idPeriode.'  
							WHERE p.horaire BETWEEN  "12:00" AND "18:59"
							AND pc.id = p.jour
							AND s.is_visible = 1
							AND s.date_delete IS NULL ) nb_aprem
							
					, (SELECT COUNT(*) 
							FROM planning p 		
							JOIN secteurs s ON p.secteur = s.id 
							JOIN secteurs_periodes sp ON s.id = sp.secteur_id AND sp.event_periode_id = '.$idPeriode.'  
							WHERE p.horaire BETWEEN "19:00:00" AND "24:00:00"
							AND pc.id = p.jour
							AND s.is_visible = 1
							AND s.date_delete IS NULL ) nb_soir

					, group_concat(DISTINCT CASE WHEN pmatin.horaire IS NOT NULL THEN
						 Concat("<input type=\'hidden\' name=\'selectDispo[]\' data-pc=", pc.id," data-time-day=1 value=\'", pmatin.id, "\'>")
						 ELSE NULL END order by  pmatin.horaire SEPARATOR "" ) planningIdMatinHidden
					, group_concat(DISTINCT CASE WHEN pmatin.horaire IS NOT NULL THEN
									a.id 
						 ELSE NULL END order by pmatin.horaire SEPARATOR "" ) agendaIdMatin
					, group_concat(DISTINCT CASE WHEN pmatin.horaire IS NOT NULL THEN
									pmatin.secteur 
						 ELSE NULL END order by pmatin.horaire SEPARATOR "" ) secteurIdMatin
					, group_concat(DISTINCT CASE WHEN pmatin.horaire IS NOT NULL THEN
						 Concat("<div class=\'list-group-item text-start  text-break\' title=\'", s.name, "\'><div class=\'row\'><div class=\'col-12\'>"
						 		, TIME_FORMAT(pmatin.horaire, "%Hh%i"), IFNULL(TIME_FORMAT(pmatin.horaire_fin, " à %Hh%i"), "")
								, "</div></div><div class=\'row\'><div class=\'col-12\'>", s.name
								, "</div></div></div>") 
						 ELSE NULL END order by pmatin.horaire SEPARATOR "" ) matin


					, group_concat(DISTINCT CASE WHEN paprem.horaire IS NOT NULL THEN
						 Concat("<input type=\'hidden\' name=\'selectDispo[]\' data-pc=", pc.id," data-time-day=3 value=\'", paprem.id, "\'>")
						 ELSE NULL END order by  paprem.horaire SEPARATOR "" ) planningIdApremHidden
					, group_concat(DISTINCT CASE WHEN paprem.horaire IS NOT NULL THEN
									a.id 
						 ELSE NULL END order by paprem.horaire SEPARATOR "" ) agendaIdAprem
					, group_concat(DISTINCT CASE WHEN paprem.horaire IS NOT NULL THEN
									paprem.secteur 
						 ELSE NULL END order by paprem.horaire SEPARATOR "" ) secteurIdAprem
					, group_concat(DISTINCT CASE WHEN paprem.horaire IS NOT NULL THEN
						 Concat("<div class=\'list-group-item text-start  text-break\' title=\'", s.name, "\'><div class=\'row\'><div class=\'col-12\'>"
						 		, TIME_FORMAT(paprem.horaire, "%Hh%i"), IFNULL(TIME_FORMAT(paprem.horaire_fin, " à %Hh%i"), "")
								, "</div></div><div class=\'row\'><div class=\'col-12\'>", s.name
								, "</div></div></div>") 
						 ELSE NULL END order by paprem.horaire SEPARATOR "" ) aprem

				

					, group_concat(DISTINCT CASE WHEN psoir.horaire IS NOT NULL THEN
						 Concat("<input type=\'hidden\' name=\'selectDispo[]\' data-pc=", pc.id," data-time-day=3 value=\'", psoir.id, "\'>")
						 ELSE NULL END order by  psoir.horaire SEPARATOR "" ) planningIdSoirmHidden
					, group_concat(DISTINCT CASE WHEN psoir.horaire IS NOT NULL THEN
									a.id 
						 ELSE NULL END order by psoir.horaire SEPARATOR "" ) agendaIdSoir
					, group_concat(DISTINCT CASE WHEN psoir.horaire IS NOT NULL THEN
									psoir.secteur 
						 ELSE NULL END order by psoir.horaire SEPARATOR "" ) secteurIdSoir
					, group_concat(DISTINCT CASE WHEN psoir.horaire IS NOT NULL THEN
						 Concat("<div class=\'list-group-item text-start  text-break\' title=\'", s.name, "\'><div class=\'row\'><div class=\'col-12\'>"
						 		, TIME_FORMAT(psoir.horaire, "%Hh%i"), IFNULL(TIME_FORMAT(psoir.horaire_fin, " à %Hh%i"), "")
								, "</div></div><div class=\'row\'><div class=\'col-12\'>", s.name
								, "</div></div></div>") 
						 ELSE NULL END order by psoir.horaire SEPARATOR "" ) soir
				';
		$rqt .= " FROM planning_config pc 
				LEFT JOIN planning p ON pc.id = p.jour 
				LEFT JOIN agenda a ON (a.planningId = p.id AND a.event_id = $idEvent AND a.event_periode_id = $idPeriode  and a.userId = $idUser)  
				LEFT JOIN planning pmatin ON a.planningId = pmatin.id AND pmatin.horaire BETWEEN \"00:00\" AND \"11:59\"
				LEFT JOIN planning paprem ON a.planningId = paprem.id AND paprem.horaire BETWEEN \"12:00\" AND \"18:59\"
				LEFT JOIN planning psoir  ON a.planningId = psoir.id  AND psoir.horaire BETWEEN \"19:00:00\" AND \"24:00:00\"
				LEFT JOIN secteurs s ON p.secteur = s.id 
				JOIN secteurs_periodes sp ON s.id = sp.secteur_id AND sp.event_periode_id = $idPeriode AND sp.date_delete IS NULL
				WHERE pc.event_id = $idEvent
				AND pc.event_periode_id = $idPeriode 
				-- AND s.is_visible = 1
				AND s.date_delete IS NULL
				AND pc.is_visible = 1
				Group by pc.label_jour, pc.color_day, pc.id
                ORDER BY pc.ordre";

		$calendarUser = $wpdb->get_results($rqt);
		
		if ( $calendarUser != null){
			// supression des valeurs null
			$return = "";
			$cptTabIdfctJSaddMission = 0;
			foreach ($calendarUser as $currData) {

				// voeuw / wish
				$rqtVoeux = 'SELECT 
						group_concat( CASE WHEN a.periode_dispo = 1 THEN concat("'.$divWish.'", s.name) END ORDER BY s.name SEPARATOR "<br>") AS av_matin,
						group_concat( CASE WHEN a.periode_dispo = 2 THEN concat("'.$divWish.'", s.name) END ORDER BY s.name SEPARATOR "<br>") AS av_aprem,
						group_concat( CASE WHEN a.periode_dispo = 3 THEN concat("'.$divWish.'", s.name) END ORDER BY s.name SEPARATOR "<br>") AS av_soir
						FROM agenda_voeux a, planning_config pc,  secteurs s
						WHERE a.user_id =  "'.$idUser.'" 
						AND a.planning_config_id = '.$currData->jour_id
						.' AND a.planning_config_id = pc.id
						AND pc.event_id = '.$idEvent.'
						AND s.id = a.secteur_id
						AND pc.is_visible = 1
						AND pc.event_periode_id = '.$idPeriode.' 
						AND s.is_visible = 1
						AND s.date_delete IS NULL
						Group by pc.id, pc.label_jour
						ORDER BY pc.ordre';
				$userVoeux = $wpdb->get_row($rqtVoeux);

				$return .= '<tr>
								<td class="align-middle">
									<div class="row justify-content-between">
										<div class="col-12  text-start text-break"><b style="color:'.$currData->color_day .';" >'.$currData->label_jour.'</b>
											<div class="row">
												<div class="col-4 text-center">';
											if($userVoeux && !empty($userVoeux->av_matin) ){
												$return .= "<div class='text-start text-break'>$userVoeux->av_matin</div>";
											}
											$return	.= '<div data-jour-matin='.$currData->jour_id.'>';
										if(!$isClosed && $isAllow && intval($currData->nb_matin) > 0){
											$return .= '<button class="btn badge text-bg-info btn-info " type="button" onclick="addMission(this, '.$idEvent.', '.$idPeriode.', \''.$currData->label_jour.'\', '.$currData->jour_id.', 1)"><i class="fa fa-edit"></i> Se positionner</button>
														&nbsp&nbsp
														<button class="btn badge text-bg-warning btn-warning " type="button" onclick="eraseMission(this)"><i class="fa fa-eraser"></i> Effacer</button>
														';
										}
										$return .= '</div>';
										$return .= '<div class="list-group" >'.$currData->matin.' '.$currData->planningIdMatinHidden.'</div>
												</div>
												<div class="col-4 text-center">';
											if($userVoeux && !empty($userVoeux->av_aprem) ){
												$return .= "<div class='text-start text-break'>$userVoeux->av_aprem</div>";
											}
											$return	.= '
													<div data-jour-aprem='.$currData->jour_id.'>';
										if( !$isClosed && $isAllow && intval($currData->nb_aprem) > 0){
											$return .= '
														<button class="btn badge text-bg-info btn-info " type="button" onclick="addMission(this, '.$idEvent.', '.$idPeriode.',\''.$currData->label_jour.'\', '.$currData->jour_id.', 2)"><i class="fa fa-edit"></i> Se positionner</button>
														&nbsp&nbsp
														<button class="btn badge text-bg-warning btn-warning " type="button" onclick="eraseMission(this)"><i class="fa fa-eraser"></i> Effacer</button>
														';
										}
										$return .= '</div>';
										$return .= '
													<div class="list-group" >'.$currData->aprem.' '.$currData->planningIdApremHidden.'</div>
												</div>

												<div class="col-4 text-center">';
											if($userVoeux && !empty($userVoeux->av_soir) ){
												$return .= "<div class='text-start text-break'>$userVoeux->av_soir</div>";
											}
											$return	.= '
													<div data-jour-soir='.$currData->jour_id.'>';
										if( !$isClosed && $isAllow && intval($currData->nb_soir) > 0){
											$return .= '
														<button class="btn badge text-bg-info btn-info " type="button" onclick="addMission(this, '.$idEvent.', '.$idPeriode.',\''.$currData->label_jour.'\', '.$currData->jour_id.', 3)"><i class="fa fa-edit"></i> Se positionner</button>
														&nbsp&nbsp
														<button class="btn badge text-bg-warning btn-warning " type="button" onclick="eraseMission(this)"><i class="fa fa-eraser"></i> Effacer</button>
														';
										}
										$return .= '</div>';
										$return .= '
													<div class="list-group" >'.$currData->soir.' '.$currData->planningIdSoirHidden.'</div>
												</div>


											</div>
										</div>
									</div>
								</td>
							</tr>';
				
				$cptTabIdfctJSaddMission += 2;
			}
		}
	}

	// Output "no suggestion" if no hint was found or output correct values
	echo $return;
	if (empty($idUserParam)) 
		wp_die(); // Important pour terminer l'exécution du script AJAX
}




/**
 * met a jour la validation de la fiche benevole
 */
add_action('wp_ajax_BDD_updateBenevoleIsValidate','ajax_BDD_updateBenevoleIsValidate');
function ajax_BDD_updateBenevoleIsValidate() {
	global $wpdb;
	global $current_user;
	$return = ""; // tout est ok
	$idUser = 0;
	$idEvent = 0;
	$isValidate = 0;	// 1 : true
	if (isset($_REQUEST['idUser']) && !empty($_REQUEST['idUser']) ) {
		$idUser = intval(esc_sql($_REQUEST['idUser']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['isValidate']) ) {							// une variabe à 0 c'est empty !!
		$isValidate = intval(esc_sql($_REQUEST['isValidate']));
	}
	if ( $idUser > 2 && !empty($idEvent) && !empty($idPeriode)
		// curante user est manager
		&&( 
			isResponsableSecteur($current_user->ID , $idEvent, $idPeriode)
			|| isAdminEvent( $current_user->ID , $idEvent) 
			|| isCreatorEvent($current_user->ID , $idEvent)  
		)
	 ){		// on ne prend pas l'id du admin WP et du Gestionnaire
		// si vide alors c'est un nouveau planning pour une nouvelle periode
		$isInscritOfPeriode = isInscritOfPeriodeEvent( $idUser,  $idEvent,  $idPeriode);
		if ($isInscritOfPeriode == false){
			applyInscriptionByManagerOfPeriodeEvent($idUser, $idEvent, $idPeriode);
		}
		if ($isValidate == 1){
			$currDate = new datetime('NOW');
			$currDate = $currDate->format('Y-m-d H:i:s');
			$return = $wpdb->update(
				'events_inscrit',
				array('date_validate' => $currDate ),
				array('user_id' 	=> $idUser, 'event_id' 	=> $idEvent, 'event_periode_id'	=> $idPeriode	)
			);
		}
		else{
			$return = $wpdb->update(
				'events_inscrit',
				array('date_validate' => null),
				array('user_id' 	=> $idUser, 'event_id' 	=> $idEvent, 'event_periode_id'	=> $idPeriode	)
			);
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * met a jour la validation de la fiche benevole
 */
add_action('wp_ajax_BDD_updateFicheInscIsBenevoleURSSAF','ajax_BDD_updateFicheInscIsBenevoleURSSAF');
function ajax_BDD_updateFicheInscIsBenevoleURSSAF() {
	global $wpdb;
	global $current_user;
	$return = ""; // tout est ok
	$idUser = 0;
	$idEvent = 0;
	$is_benevole = 1;	// 1 : true

	if (isset($_REQUEST['idUser']) && !empty($_REQUEST['idUser']) ) {
		$idUser = intval(esc_sql($_REQUEST['idUser']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['isValidate']) ) {							// une variabe à 0 c'est empty !!
		$is_benevole = intval(esc_sql($_REQUEST['isValidate']));
	}
	if ( $idUser > 2 && !empty($idEvent) && !empty($idPeriode)
		// curante user est manager
		&&( 
			isResponsableSecteur($current_user->ID , $idEvent, $idPeriode)
			|| isAdminEvent( $current_user->ID , $idEvent) 
			|| isCreatorEvent($current_user->ID , $idEvent)  
		)
	 ){		// on ne prend pas l'id du admin WP et du Gestionnaire
		// si vide alors c'est un nouveau planning pour une nouvelle periode
		$isInscritOfPeriode = isInscritOfPeriodeEvent( $idUser,  $idEvent,  $idPeriode);
		if ($isInscritOfPeriode == false){
			applyInscriptionByManagerOfPeriodeEvent($idUser, $idEvent, $idPeriode);
		}
		$return = $wpdb->update(
			'events_inscrit',
			array('is_benevole' => $is_benevole),
			array('user_id' 	=> $idUser, 'event_id' 	=> $idEvent, 'event_periode_id'	=> $idPeriode	)
		);
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * met a jour la lecture d'une fiche insc
 */
add_action('wp_ajax_BDD_updateFicheInscIsLu','ajax_BDD_updateFicheInscIsLu');
function ajax_BDD_updateFicheInscIsLu() {
	global $wpdb;
	global $current_user;
	$return = ""; // tout est ok
	$idUser = 0;
	$idEvent = 0;
	$isValidate = 0;	// 1 : true
	if (isset($_REQUEST['idUser']) && !empty($_REQUEST['idUser']) ) {
		$idUser = intval(esc_sql($_REQUEST['idUser']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['isValidate']) ) {							// une variabe à 0 c'est empty !!
		$isValidate = intval(esc_sql($_REQUEST['isValidate']));
	}
	if ( $idUser > 2 && !empty($idEvent) && !empty($idPeriode)
		// curante user est manager
		&&( 
			isResponsableSecteur($current_user->ID , $idEvent, $idPeriode)
			|| isAdminEvent( $current_user->ID , $idEvent) 
			|| isCreatorEvent($current_user->ID , $idEvent)  
		)
	 ){	
		$rqt = "SELECT id
				FROM events_inscrit ei 
				WHERE ei.event_id 	= $idEvent
				AND event_periode_id = $idPeriode
				AND ei.user_id 		=  $idUser
				";
		$eventInscriId = $wpdb->get_row($rqt)->id;

		if ($isValidate == 0){
			$currDate = new datetime('NOW');
			$currDate = $currDate->format('Y-m-d H:i:s');
			if (!empty($eventInscriId)){
				$return = $wpdb->insert('inscription_lue'
										, array('date_read' 	=> $currDate
												,'user_id' 		=> $current_user->ID
												,'event_inscrit'=> $eventInscriId
												)
									);
			}
		}
		else{
			$return = $wpdb->delete(
				'inscription_lue',
				array('user_id' => $current_user->ID, 'event_inscrit' => $eventInscriId)
			);
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}

/**
 * met a jour la validation de la fiche benevole
 */
add_action('wp_ajax_BDD_updateSecteurIsValidate','ajax_BDD_updateSecteurIsValidate');
function ajax_BDD_updateSecteurIsValidate() {
	global $wpdb;
	global $current_user;
	// $today = new datetime('NOW');
	// $today = $today->format('Y-m-d H:i:s');
	$return = ""; // tout est ok
	$idSecteur = 0;
	$today = current_time('mysql'); // Utilise le fuseau horaire WordPress + bon format Y-m-d H:i:s

	if (isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur']) && isset($_REQUEST['isValidate']) ) {							// une variabe à 0 c'est empty !!
		$idSecteur	= intval(esc_sql($_REQUEST['idSecteur']));
		$idPeriode	= intval(esc_sql($_REQUEST['idPeriode']));
		$isValidate = intval(esc_sql($_REQUEST['isValidate'])); 	// 1 : true
		$return = $wpdb->insert('secteurs_periodes'
								, array('secteur_id' => $idSecteur
								, 'event_periode_id' => $idPeriode
								, 'is_valide' 	 	 => $isValidate
								, 'date_validate'  	 => ( $isValidate ? $today : null)
								, 'date_create' 	 => $today
								)
							);
		// si deja existant
		if ($return == false){
			$return = $wpdb->update('secteurs_periodes'
					, array('date_delete' => null)
					, array('secteur_id' => $idSecteur
					, 'event_periode_id' => $idPeriode
					)
			);
		}
		if ($return == false){ // déjà présent
			$wpdb->update( "secteurs_periodes"
							, array( 'is_valide' => $isValidate, 'date_validate' => ( $isValidate ? $today : null) )
							, array( 'secteur_id' => $idSecteur, 'event_periode_id' => $idPeriode ) );
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * supprime les datas du user (id)
 */
add_action('wp_ajax_BDD_deteleBenevole','ajax_BDD_deteleBenevole');
function ajax_BDD_deteleBenevole() {
	global $wpdb;
	global $current_user;
	$return 			= -1; // retour erreur
	$idbenevole 		= $current_user->ID;
	$today 				= new datetime('NOW');
	$currDate 			= $today->format('Y-m-d h:m:s');
	$strDate 			= $today->format('Y-m-d-h:m:s');
	$user_info 			= get_userdata($current_user->ID);
	$firstnameDelete 	= substr(strtoupper((string) $user_info->first_name), 0, 2)."...";
	$lastnameDelete 	= substr(strtoupper((string) $user_info->last_name), 0, 2)."...";
	$emailDelete 		= $user_info->user_email;
	// [V2] wordpress limite le login à 60 caractères : avec un email comme login on dépassait et la suppression était refusée
	$suffixDelete 		= "-DELETE"."-".$strDate."-".rand();
	$loginDelete 		= mb_substr((string) $user_info->user_login, 0, 60 - strlen($suffixDelete)).$suffixDelete;

	//if( wp_delete_user( $idbenevole ) ){ // return TRUE si bien delete
		/*
		$wpdb->delete( "user_plus"				, array( 'userIdWP' => $idbenevole ) );
		$wpdb->delete( "agenda"					, array( 'userId' 	=> $idbenevole ) );
		$wpdb->delete( "responsables_secteurs"	, array( 'user_id' 	=> $idbenevole ) );
		$wpdb->delete( "answer"					, array( 'user_id' 	=> $idbenevole ) );
		*/
		//$updated = update_user_meta($userid, 'agenda_date', new Datetime());
		//$updated = update_user_meta($userid, 'is_validate', null);

	if( !empty( $idbenevole ) ){ // return TRUE si bien delete
		try{
			// Start Transaction
			$wpdb->query( "START TRANSACTION" );
			
			// Update user user_login
			$user_data = $wpdb->update( $wpdb->users, 
							array( 'user_login' => $loginDelete), 
							array( 'ID' => $idbenevole ) 
						);
			$user_data = wp_update_user(array('ID' => $idbenevole
							, 'user_login'   => $loginDelete
							, 'user_email'   => null
							, 'first_name'   => $firstnameDelete
							, 'last_name'    => $lastnameDelete
							, 'display_name' => $firstnameDelete.' '. $lastnameDelete
							));
			if ( is_wp_error( $user_data ) ) {
				$return = -1;
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
			else{
				update_user_meta($idbenevole, 'user_email_delete', $emailDelete);
				// [V2] la page de profil public restait en ligne après la suppression
				delete_user_meta($idbenevole, 'pe_public_profile');
				delete_user_meta($idbenevole, 'pe_public_slug');
				$wpdb->delete( "user_plus", array( 'userIdWP' => $idbenevole ) );
				// on met a jour le reste
				$wpdb->update( "events_inscrit", array( 'date_delete' => $currDate )
							// where
							, array( 'user_id' => $idbenevole)
						 );
				$wpdb->update( "admin_event", array( 'date_delete' => $currDate )
							// where
							, array( 'user_id' => $idbenevole)
						 );
				$wpdb->update( "responsables_secteurs", array( 'date_delete' => $currDate )
							// where
							, array(  'user_id' => $idbenevole)
						 );
				// All ok, save the changes
				$wpdb->query( "COMMIT" );
				wp_logout();						// on deconnecte le user courant
				// [V2] pas de wp_redirect en ajax : on renvoie l'adresse d'accueil, le js redirige (-1 = erreur)
				$return = esc_url_raw(home_url('/'));
			}
			
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX

}


/**
 * supprime les inscriptions du user (id) sur l'event (idevent)
 */
add_action('wp_ajax_BDD_deteleBenevoleInscriptionByCurrentUser','ajax_BDD_deteleBenevoleInscriptionByCurrentUser');
function ajax_BDD_deteleBenevoleInscriptionByCurrentUser() {
	global $wpdb;
	global $current_user;
	$return 			= -1; // retour erreur
	$idbenevole 		= $current_user->ID;
	$idEvent			= null;
	$idPeriode 			= null;
	$currDate 			= new datetime('NOW');
	$currDate 			= $currDate->format('Y-m-d h:m:s');

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	if( !empty( $idEvent ) && !empty( $idbenevole) ){
		try{
			// Start Transaction
			$wpdb->query( "START TRANSACTION" );
			
			if (empty($idPeriode)){
				$wpdb->update( "events_inscrit", array( 'date_delete' => $currDate )
											   , array( 'event_id' => $idEvent,  'user_id' => $idbenevole) // where
						 );
				$wpdb->update( "admin_event", array( 'date_delete' => $currDate )
											, array( 'event_id' => $idEvent,  'user_id' => $idbenevole) // where
						 );
				$wpdb->update( "responsables_secteurs", array( 'date_delete' => $currDate )
													  , array( 'event_id' => $idEvent,  'user_id' => $idbenevole) // where
						 );
			}
			else{
				$wpdb->update( "events_inscrit", array( 'date_delete' => $currDate )
											, array( 'event_id' => $idEvent, 'event_periode_id' => $idPeriode, 'user_id' => $idbenevole) // where
						);
				$wpdb->update( "admin_event", array( 'date_delete' => $currDate )
											, array( 'event_id' => $idEvent, 'event_periode_id' => $idPeriode, 'user_id' => $idbenevole) // where
						);
				$wpdb->update( "responsables_secteurs", array( 'date_delete' => $currDate )
													, array( 'event_id' => $idEvent, 'event_periode_id' => $idPeriode, 'user_id' => $idbenevole) // where
						);
			}
			
			// All ok, save the changes
			$wpdb->query( "COMMIT" );
			$return =  esc_url(admin_url());
			
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX

}


/**
 * supprime les datas du user (id)
 */
add_action('wp_ajax_BDD_activeBenevole','ajax_BDD_activeBenevole');
function ajax_BDD_activeBenevole() {
	global $wpdb;
	global $current_user;
	$return 			= -1; // retour erreur
	$idbenevole 		= null;
	$currDate 			= new datetime('NOW');
	$currDate 			= $currDate->format('Y-m-d h:m:s');
	$messageErreur 		= "";

	if (isset($_REQUEST['idBenevole']) && !empty($_REQUEST['idBenevole']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['idBenevole']));


		// gestion du email et traceur "Import"
		// -----------------------------------
		if ( metadata_exists( 'user', $idbenevole, 'email_import' ) ) {
			$emailImport = get_user_meta($idbenevole, 'email_import',true);
		}
		if ( metadata_exists( 'user', $idbenevole, 'active' ) ) {
			$activeAcount = intval(get_user_meta($idbenevole, 'active',true));
		}



	}
}

/**
 * supprime les datas du user (id)
 */
add_action('wp_ajax_BDD_importBenevole','ajax_BDD_importBenevole');
function ajax_BDD_importBenevole() {
	global $wpdb;
	global $current_user;
	$return 			= -1; // retour erreur
	$idbenevole 		= null;
	$idEvent 			= null;
	$idPeriode		= null;
	$currDate 			= new datetime('NOW');
	$currDate 			= $currDate->format('Y-m-d h:m:s');
	$messageErreur 		= "";
	$activeAcount 		= -1; // -1 : pas demandé actif par orga, 0: demande envoyer, 1 demande acceptée

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['dataImport']) && !empty($_REQUEST['dataImport']) ) {
		$dataImport = esc_sql($_REQUEST['dataImport']);
	}
	if (isset($_REQUEST['listAttributs']) && !empty($_REQUEST['listAttributs']) ) {
		$listAttributs = esc_sql($_REQUEST['listAttributs']);
	}
	/*
	if (isset($_REQUEST['activeAccount']) ) {
		$activeAcount = intval(esc_sql($_REQUEST['activeAccount']));
	}*/
	if(  !empty( $idEvent ) && !empty( $idPeriode )  && !empty( $dataImport )  && !empty( $listAttributs ) ){
		if (in_array("firstname", $listAttributs) && in_array("lastname", $listAttributs) ){
			$wpdb->query( "START TRANSACTION;" );
			foreach ($dataImport as $key => $benevole) {
				// récuperation des valeurs
				$firstname 		= isset($benevole['firstname']) ? esc_sql($benevole['firstname']) 	: '';
				$firstname 		= strtolower(ft_str_suppr_car_spec($firstname, ''));
				$lastname 		= isset($benevole['lastname']) ? esc_sql($benevole['lastname']) 	: '';
				$lastname 		= strtolower(ft_str_suppr_car_spec($lastname, ''));
				$email 			= isset($benevole['email']) 	? strtolower(ft_str_suppr_acc_car_spec_email(esc_sql($benevole['email']), '')) 		: '';
				$phoneFixe 		= isset($benevole['phoneFixe']) ? ft_str_suppr_acc_car_spec(esc_sql($benevole['phoneFixe']), '') 	: '';
				$phoneMobile 	= isset($benevole['phoneMobile']) ? ft_str_suppr_acc_car_spec(esc_sql($benevole['phoneMobile']), '') : '';
				$adresse 		= isset($benevole['adresse']) 	? str_replace('\\', '', esc_sql($benevole['adresse'])) : '';
				$adresse 		= ft_str_suppr_car_spec($adresse, '');
				$CP 			= isset($benevole['cp']) 		? esc_sql($benevole['cp']) 			: '';
				$CP 			= ($CP == "" ? null : (int) $CP);
				$ville 			= isset($benevole['ville']) 	? esc_sql($benevole['ville']) 		: '';
				$ville 			= strtoupper(ft_str_suppr_car_spec($ville, ''));
				$userid 		= null;
				
				/*
				if ($activeAcount == 1 ){
					$login = ft_create_login_by_contact($email, $phoneMobile, $phoneFixe);
				}
				else{*/
					$login = ft_create_login_by_import($firstname, $lastname);
				//}

				if ( !empty($firstname) && !empty($lastname) && !empty($login) 
				//	pour les contacter
				&& ft_check_moyen_contact($phoneFixe, $phoneMobile, $email)
				){
					// le user existe déjà
					// --------------------------------
					/*
					if ($activeAcount == 1){
						if ( email_exists($email) ){
							$userid =  email_exists($email);
						}
						else if ( username_exists($login) ){
							$userid =  username_exists($login);
						}
					}*/

					if ( empty($userid) ){
						$userdata = array(
							'user_login' 	=>  $login,
							'user_pass' 	=>  $login, 	//	NULL, When creating a new user, `user_pass` is expected.
							'first_name'	=>  strtolower($firstname),
							'last_name' 	=>  strtolower($lastname),
							'display_name'  => ucwords($firstname).' '.strtoupper($lastname),
							//'user_email'    =>  ($activeAcount == 1 ? $email : ""),
							'role'    		=>  "benevole"
						);
						$userid = wp_insert_user( $userdata ) ;

						//var_dump( $wpdb->last_query );   	// affiche la derniere rqt sql de wordpress
						//On success
						if ( !$wpdb->last_error  && !is_wp_error( $userid ) ) {
							wp_set_password($login, $userid );
							// insertion de l'user_plus
							//-----------------------------------------------------
							$wpdb->insert(
								'user_plus',
								array(
									'userIdWP' 			=> $userid,
									'phoneFixe' 		=> $phoneFixe,
									'phoneMobile' 		=> $phoneMobile,
									'Adresse' 			=> $adresse,
									'CodePostal' 		=> $CP,
									'Ville' 			=> $ville
								)
							);
						}
						else{
							$messageErreur .= "<b>Erreur pour : ".$firstname." ".$lastname."</b> : erreur systeme, veuillez refaire ulterieurement";
						}
					}
				}
				else{
					$messageErreur .= "<b>Erreur pour : ".$firstname." ".$lastname."</b>"
										."<br>- le(s) numéro(s) de téléphone, il faut 10 chiffres.
										<br>- vérifier que son email soit bien saisie et que ce ne soit pas un email à usage unique.";
				}

				if ( empty($messageErreur) ){

					// gestion du email et traceur "Import"
					// -----------------------------------
					add_user_meta($userid, 'email_import', $email);
					add_user_meta($userid, 'active', $activeAcount);

					// teste si deja inscrit mais le bene c'est delete
					// ------------------------------------------------------------
					if(!empty($userid) ){
						$rqt = "SELECT count(*) nb
								FROM events_inscrit ei
								WHERE ei.event_id = $idEvent
								AND event_periode_id = $idPeriode
								AND ei.user_id =  $userid
								AND ei.date_unaffect IS NULL
								AND ei.date_delete IS NOT NULL
								";
						$nbInscrit = $wpdb->get_row($rqt );

						$alreadyInscritButAutoDelete = (!empty($nbInscrit) && $nbInscrit->nb > 0 ? true: false);
					}

					// insertion de la fiche : cas AUTO DELETE et activation (PAS FINI) 
					//-----------------------------------------------------
					//if( $alreadyInscritButAutoDelete && $activeAcount == 1 ){
					if( $alreadyInscritButAutoDelete ){
						$e = $wpdb->update('events_inscrit',
									array(
										'date_inscrit' 		=> (new Datetime())->format('Y-m-d H:i:s'),
										'date_update' 		=> (new Datetime())->format('Y-m-d H:i:s'),
										'date_validate' 	=> null,
										'date_delete' 		=> null,
										'date_import' 		=> (new Datetime())->format('Y-m-d H:i:s'),
									),
									array(
										'user_id' 			=> $userid,
										'event_id' 			=> $idEvent,
										'event_periode_id'	=> $idPeriode,
									)
								);
						$wpdb->delete( "responsables_secteurs"	, array( 'user_id' 	=> $userid ) );
						$wpdb->delete( "admin_event"			, array( 'user_id' 	=> $userid ) );
					}
					elseif ( !empty($userid) && !isInscritOfPeriodeEvent($userid, $idEvent, $idPeriode)){
						$e = $wpdb->insert(
							'events_inscrit',
							array(
								'user_id' 			=> $userid,
								'event_id' 			=> $idEvent,
								'event_periode_id'	=> $idPeriode,
								'date_inscrit' 		=> (new Datetime())->format('Y-m-d H:i:s'),
								'date_update' 		=> (new Datetime())->format('Y-m-d H:i:s'),
								'date_validate' 	=> null,
								'date_import' 		=> (new Datetime())->format('Y-m-d H:i:s'),
							)
						);
					}
				}
				if ( !empty($messageErreur) ){
					$messageErreur .= "<br>";
				}
			} // for
		}// if
		else{
			$messageErreur = "Il faut au minimun un nom et un prénom.";
		}
	}
	if ( !empty($messageErreur) ){
		$return = $messageErreur;
		// Error occured, don't save any changes
		$wpdb->query( "ROLLBACK;" );
	}
	else{
		$return = 0;
		$wpdb->query( "COMMIT;" );
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}




/**
 * supprime les datas du user (id)
 */
add_action('wp_ajax_BDD_updatePassword','ajax_BDD_updatePassword');
function ajax_BDD_updatePassword() {
	global $wpdb;
	global $current_user;
	$return = -1; // retour erreur
	if (isset($_REQUEST['passOld']) && !empty($_REQUEST['passOld']) ) {
		$passOld = esc_sql($_REQUEST['passOld']);
	}
	if (isset($_REQUEST['passNew1']) && !empty($_REQUEST['passNew1']) ) {
		$passNew1 = esc_sql($_REQUEST['passNew1']);
	}
	if (isset($_REQUEST['passNew2']) && !empty($_REQUEST['passNew2']) ) {
		$passNew2 = esc_sql($_REQUEST['passNew2']);
	}

	if( !empty( $current_user ) ){
		//$userdata = get_user_by('login', $current_user->ID);
		$user_info = get_userdata( $current_user->ID );
		$passOldisOk = wp_check_password($passOld, $user_info->user_pass, $current_user->ID);
		if ( $passOldisOk == false ){
			$return = -2;
		}
		else if ( $passNew1 == $passNew2 && !empty($passNew1) ){
			wp_set_password($passNew1, $current_user->ID);
			
			$creds = array(
				'user_login'    => $user_info->user_login,
				'user_password' => $passNew1,
				'remember'      => true
			);
			$user = wp_signon( $creds, false );
			$return = 0;
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * supprime les datas du user (id)
 */
add_action('wp_ajax_BDD_deteleBenevoleByOrga','ajax_BDD_deteleBenevoleByOrga');
function ajax_BDD_deteleBenevoleByOrga() {
	global $wpdb;
	global $current_user;
	$return 			= -1; // retour erreur
	$idbenevole 		= null;
	$idEvent 			= null;
	$idEventPeriode		= null;
	$currDate 			= new datetime('NOW');
	$currDate 			= $currDate->format('Y-m-d h:m:s');

	/*
	$wpdb->delete( "user_plus"				, array( 'userIdWP' => $idbenevole ) );
	$wpdb->delete( "agenda"					, array( 'userId' 	=> $idbenevole ) );
	$wpdb->delete( "responsables_secteurs"	, array( 'user_id' 	=> $idbenevole ) );
	$wpdb->delete( "answer"					, array( 'user_id' 	=> $idbenevole ) );
	*/
	if (isset($_REQUEST['idBenevole']) && !empty($_REQUEST['idBenevole']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['idBenevole']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idEventPeriode']) && !empty($_REQUEST['idEventPeriode']) ) {
		$idEventPeriode = intval(esc_sql($_REQUEST['idEventPeriode']));
	}

	if(  !empty( $idEvent ) && !empty( $idbenevole ) ){ // return TRUE si bien delete
		try{
			// Start Transaction
			$wpdb->query( "START TRANSACTION" );
				
				if(  empty( $idEventPeriode ) ){			// si vide alors tous les editions
					$return = $wpdb->update( "events_inscrit", array( 'date_unaffect' => $currDate )
								// where
								, array( 'event_id' => $idEvent,  'user_id' => $idbenevole)
							 );
				}
				else{
					$return = $wpdb->update( "events_inscrit", array( 'date_unaffect' => $currDate )
								// where
								, array( 'event_id' => $idEvent, 'event_periode_id' => $idEventPeriode, 'user_id' => $idbenevole)
							 );
				}
				$return = $wpdb->update( "admin_event", array( 'date_unaffect' => $currDate )
							// where
							, array( 'event_id' => $idEvent,  'user_id' => $idbenevole)
						 );
				$return = $wpdb->update( "responsables_secteurs", array( 'date_unaffect' => $currDate )
							// where
							, array( 'event_id' => $idEvent,  'user_id' => $idbenevole)
						 );
				// All ok, save the changes
				$wpdb->query( "COMMIT" );
				$return = 1;
				
			
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX

}




/**
 * affiche les datas du user (id)  Nom prenon, telephone, ...
 * code HTML retoruné Spécifique au fichier "admin_fichierBenevole.php"
 * la fonction JS updatePrintConfirmer est dans le fichier "admin_fichierBenevole.php" 
*/
add_action('wp_ajax_getHTMLFicheBenevoleForManager','ajax_getHTMLFicheBenevoleForManager');
function ajax_getHTMLFicheBenevoleForManager() {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$responsableHTML = "<b>Non</b>";
	$idbenevole = null;
	$isManagerCurrentUser = false;
	$isAdminCurrentUser = false;
	$isCreatorCurrentUser = false;
	$isManager = false;
	$isAdmin = false;
	$isCreator = false;
	$email = "";
	$activeAcount = null;
	$return = '<div class="alert alert-info" role="alert">Aucune info</div>';

	if (isset($_REQUEST['idBenevole']) && !empty($_REQUEST['idBenevole'])) {
		$idbenevole = intval(esc_sql($_REQUEST['idBenevole']));
	}
	else{
		$idbenevole = $current_user->ID;
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	$isManagerCurrentUser = isResponsableSecteur($current_user->ID, $idEvent, $idPeriode);
	$isAdminCurrentUser = isAdminEvent($current_user->ID, $idEvent);
	$isCreatorCurrentUser = isCreatorEvent($current_user->ID, $idEvent);
	
	if (empty($idbenevole) || empty($idEvent) ){
		$return = '<div class="row toast-body alert alert-warning">Erreur technique</div>';
	}
	// SI pas manager et idbene != current user
	else if ( $idbenevole != $current_user->ID && !$isManagerCurrentUser && !$isAdminCurrentUser && !$isCreatorCurrentUser 
	){
		$return = '<div class="row toast-body alert alert-warning">Accès interdit</div>';
	}
	// si pas inscrit
	else if( $idbenevole != $current_user->ID && !isInscritOfEvent($idbenevole, $idEvent) ){
		$return = '<div class="row toast-body alert alert-warning">Accès interdit</div>';
	}
	else{
		// gestion du email et traceur "Import"
		// -----------------------------------
		if ( metadata_exists( 'user', $idbenevole, 'email_import' ) ) {
			$email = get_user_meta($idbenevole, 'email_import',true);
		}
		else{
			$email = esc_html( get_userdata($idbenevole)->user_email );
		}
		if ( metadata_exists( 'user', $idbenevole, 'active' ) ) {
			$activeAcount = intval(get_user_meta($idbenevole, 'active',true));
		}

		$isManager 	= isResponsableSecteur($idbenevole, $idEvent, $idPeriode);
		$isAdmin 	= isAdminEvent($idbenevole, $idEvent);
		$isCreator 	= isCreatorEvent($idbenevole, $idEvent);
		$isDeleted 	= isDeleteOrDesinscrit($idbenevole, $idEvent);//!empty(get_user_meta($idbenevole,'user_email_delete',true));
		$isClosed 	= isPeriodeOfEventClose($idEvent, $idPeriode);
	
		// tableau secteur si responsable
		$tabResponsable = $wpdb->get_results( "SELECT s.name as secteur, s.id
												FROM responsables_secteurs rs 
												Left join secteurs s on rs.secteur_id = s.id 
												WHERE user_id = $idbenevole
												AND s.is_visible = 1
												AND s.date_delete IS NULL
												AND rs.date_unaffect IS NULL
												and event_id = $idEvent
												and rs.event_periode_id = $idPeriode" );
		if (!empty($tabResponsable)){
			$responsableHTML = "<ul>";
			foreach ($tabResponsable as $curr) {
				$responsableHTML .= '<li><a href="'.admin_url('admin.php?page=secteur_'.$idEvent.'&id='.$curr->id).'" >'.$curr->secteur.'</a></li>';
				//$responsableHTML .= '<br>';
			}
			$responsableHTML .= "</ul>";
		}


		$rqt = 'SELECT 
				coalesce(concat(substring(phoneFixe,1,2)
								," ",substring(phoneFixe,3,2)
								," ",substring(phoneFixe,5,2)
								," ",substring(phoneFixe,7,2)
								," ",substring(phoneFixe,9,2)),"") phoneFixe
				, coalesce(concat(substring(phoneMobile,1,2)
								," ",substring(phoneMobile,3,2)
								," ",substring(phoneMobile,5,2)
								," ",substring(phoneMobile,7,2)
								," ",substring(phoneMobile,9,2)),"") phoneMobile
				, IFNULL(`Adresse`, "") Adresse
				, IFNULL(`CodePostal`, "") CodePostal
				, UPPER(IFNULL(`Ville`, "")) Ville
				, IFNULL(`commentaire`, "") commentaire
				FROM user_plus u WHERE u.userIdWP='.$idbenevole;
		$data = $wpdb->get_row($rqt);



		$rqt = 'SELECT 
				IFNULL(`user_email`, "") user_email
				, coalesce(concat("0",substring(phoneFixe,1,1)
								," ",substring(phoneFixe,2,2)
								," ",substring(phoneFixe,4,2)
								," ",substring(phoneFixe,6,2)
								," ",substring(phoneFixe,8,2)),"") phoneFixe
				, coalesce(concat("0",substring(phoneMobile,1,1)
								," ",substring(phoneMobile,2,2)
								," ",substring(phoneMobile,4,2)
								," ",substring(phoneMobile,6,2)
								," ",substring(phoneMobile,8,2)),"") phoneMobile
				, IFNULL(`Adresse`, "") Adresse
				, IFNULL(`CodePostal`, "") CodePostal
				, UPPER(IFNULL(`Ville`, "")) Ville
				, IFNULL(`commentaire`, "") commentaire
				FROM fiche_contact_orga u WHERE u.user_id='.$idbenevole;
		$dataFicheOrg = $wpdb->get_row($rqt);
		

		// recherche la date de la derniere connexion
		// DATE_FORMAT(date, '%h:%m') time retourne en GMT
		// la fonction  CONVERT_TZ('2022-05-31 09:08:31', 'GMT', 'EET') retourn nul car sour Windows ca bug
		//  TIMESTAMPDIFF(DAY, date, CURRENT_TIMESTAMP()) indique 0 le lendemain, il compte sur 24h
		$rqtLastConnection = "SELECT date, DATEDIFF(CURRENT_TIMESTAMP(), date) diffDay
							FROM ".$wpdb->prefix."simple_history
							WHERE id = (SELECT MAX(history_id)
										FROM ".$wpdb->prefix."simple_history_contexts
										WHERE `key` = 'user_id' and `value` = $idbenevole)";
		$lastConnection = $wpdb->get_row($rqtLastConnection);
		if ($lastConnection == null){
			$strlastConnection = "Aucune connexion.";
			if ( isset($activeAcount) && $activeAcount <=0 ){
				$strlastConnection = "Compte importé, non actif.";
			}
		}
		else{
			$dateTime = new DateTime ($lastConnection->date,  new DateTimeZone("GMT"));
			$dateTime->setTimezone(new DateTimeZone('Europe/Paris'));
			$today = new DateTime ();
			$interval = $dateTime->diff($today);
			
			if ($lastConnection->diffDay == 0){
				$strlastConnection = "Aujourd'hui";
				if ( intval($interval->format('%h')) == 0 ){
					$strlastConnection .= "";
				}
				else if ( intval($interval->format('%h')) <= 3 ){
					$strlastConnection .=  $dateTime->diff($today)->format(', il y a %h heure(s), %i minute(s)');
				}
				else{
					$strlastConnection .= " à ". $dateTime->format('H:i');
				}

			}
			else if ($lastConnection->diffDay <= 7){
				$strlastConnection = ft_dateToFrench($lastConnection->date, "l d F Y") ." à ". $dateTime->format('H:i').", il y a $lastConnection->diffDay jour(s)";
			}
			else{
				$strlastConnection = ft_dateToFrench($lastConnection->date, "l d F Y").", il y a $lastConnection->diffDay jour(s)";
			}
		}
		/* --- plus utiliser dans le code
		-- ----------------------------------------
		// gestion des boutons de validation
		$rqt = "SELECT date_validate FROM events_inscrit WHERE user_id=$idbenevole AND event_id=$idEvent";
		$dateValidate =  $wpdb->get_row($rqt);
		if ( is_object($dateValidate) && $dateValidate->date_validate != null /*&& get_class($dateValidate) == 'DateTime' *){
			$dateValidate = new DateTime($dateValidate->date_validate);
			$dateValidate = $dateValidate->format("d-m-Y");
		}
		else{
			$dateValidate = null;
		}
		*/
		/*
		$return = '<div class="row toast-body">
						<div class="col-sm-3">
							<button class="btn btn-sm btn-warning" type="button"
							 onclick="archiveUserConfirmer('.($isManager == true ? '0' : '1')  .','. $idbenevole.','.$idEvent.')">
								<div><i class="fas fa-user-slash"></i> Archiver</div>
							</button>
						</div>';*/
		$return = '<div class="row toast-body">
						<div class="col-sm-12">';
		if ($isAdminCurrentUser || $isCreatorCurrentUser && !$isClosed){
			$return .=	'<button type="button" class="btn btn-warning btn-sm" onclick="deleteBenevole('.$idbenevole.','.$idEvent.')">
							<i class="fa-solid fa-trash-can"></i> Supprimer
						</button>';
			if ( isset($activeAcount) && $activeAcount <= 0 ){
				$return .=	'&nbsp;<button class="btn btn-sm  btn-info " type="button" onclick="displayModalUserDataToUpdate('.$idbenevole.','.$idEvent.', '.$idPeriode.', false)">
								<div><i class="fas fa-edit"></i> Modifier l\'import</div>
							</button>';
							/*'<button class="btn btn-sm  btn-info" type="button" onclick="">
								<div><i class="fa-regular fa-lock-open"></i> Activer</div>
							</button>';*/
			}
		}
		$return.= 		'</div>
					</div>';

						
		$return.= '<div class="alert '.(!$isDeleted || $isCreator ? "alert-info" :  "alert-warning").'" role="alert">
						<div class="row">
							<div class="col-sm-3" >
								'. custom_user_avatar($idbenevole, 128).'
							</div>';
		$return .= '
					<div class="col-sm-9 text-start text-break" >
						Dernière connexion : <b>'.$strlastConnection.'</b>'
						.($isAdmin ? '
							<hr>
							<div class="row">
								<div class="col-sm-12 text-start "fw-bold" >
									Administrateur de l\'évènement
								</div>
							</div>' : '' )
						.($isCreator ? '
							<hr>
							<div class="row">
								<div class="col-sm-12 text-start "fw-bold" >
									Créateur de l\'évènement
								</div>
							</div>' : '' )
						.'<hr>
						<div class="row">
							<div class="col-sm-12 text-start" >
								Responsable '.getSecteurName($idEvent).' :
							</div>
						</div>
						<div class="row">
							<div class="col-sm-12 text-start text-break" >'
								.$responsableHTML
							.'</div>
						</div>
					</div>'
					;
		$return .= '</div>
						<hr>
						<b>Renseignement complémentaire</b>';
			if ($isAdminCurrentUser || $isCreatorCurrentUser && !$isClosed){
				$return .= 	'&nbsp;<button class="btn btn-sm  btn-info float-end" type="button" onclick="displayModalQueryCustom('.$idbenevole.','.$idEvent.', '.$idPeriode.', true)">
								<div><i class="fas fa-edit"></i> Modifier</div>
							</button>';
			}
			$return .= '<div class="row">
							<div class="col-sm-12 text-start text-break" >'.
								// affichage des reponses aux questions custom
								ft_get_answerCustomQuestion($idbenevole, $idEvent, $idPeriode).'
							</div>
						</div>
					</div>';
			if (!$isDeleted){
				/*$return .= '
				<div class="col-sm-9 text-start text-break" >
					Dernière connexion : <b>'.$strlastConnection.'</b>
					<br>Email : <b>'.$email .'</b>'
					.( !empty($data) ? 
					'<br>Téléphone mobile : <b>'.$data->phoneMobile.'</b>
					<br>Téléphone fixe : <b>'.$data->phoneFixe.'</b>
					<br>Adresse : <b>'.$data->Adresse.' </b><br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
									<b>'."$data->CodePostal $data->Ville".'</b>'
					: '').
				'</div>
				';*/
				$return .= "
				<div class='col-sm-12 text-start text-break' >
					<table class='table table-striped table-sm'>
						<tbody>
						<tr>
							<th class='text-center'>Contact</th>
							<th class='text-center'>Saisi par la personne</th>
							<th class='text-center' title='Visible uniquement par les organsiateurs (administrateur, responsable). Le bénévole ne voit rien.'>
								<i class='far fa-eye-slash'></i> Saisi par les organisateurs";
				if ($isAdminCurrentUser || $isCreatorCurrentUser && !$isClosed){
					$return .= 	'&nbsp;<button class="btn btn-sm  btn-info  float-end" type="button" onclick="displayModalUserDataToUpdate('.$idbenevole.','.$idEvent.', '.$idPeriode.', true)">
									<div><i class="fas fa-edit"></i> Modifier</div>
								</button>';
				}
				$return .= 	"</th>
							</tr>
							<tr>
								<td>Email</td>
								<td><b> $email</b></td>
								<td><b> $dataFicheOrg->user_email</b></td>
							</tr>
							<tr>
								<td>Tél. mobile</td>
								<td><b> $data->phoneMobile</b></td>
								<td><b> $dataFicheOrg->phoneMobile</b></td>
							</tr>
							<tr>
								<td>Tél. fixe</td>
								<td><b>$data->phoneFixe</b></td>
								<td><b>$dataFicheOrg->phoneFixe</b></td>
							</tr>
							<tr>
								<td>Adresse</td>
								<td><b>$data->Adresse<br>$data->CodePostal $data->Ville</b></td>
								<td><b>$dataFicheOrg->Adresse<br>$dataFicheOrg->CodePostal $dataFicheOrg->Ville</b></td>
							</tr>
							<tr>
								<td>Note</td>
								<td>".nl2br_html($data->commentaire)."</td>
								<td>".nl2br_html($dataFicheOrg->commentaire)."</td>
							</tr>
							</tbody>
						</table>
					</div>
					";
			}
			else{
				$return .= '
				<div class="col-sm-9 text-start text-break" >
					<b>Le bénévole a supprimé son compte ou s\'est désinscrit à votre évènement</b>
					<p>Vous n\'avez plus accès à ses informations personnelles</p>
				</div>';
			}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * affiche les datas du user (id)  Nom prenon, telephone, ...
 * code HTML retoruné Spécifique au fichier "admin_fichierBenevole.php"
 * la fonction JS updatePrintConfirmer est dans le fichier "admin_fichierBenevole.php" 
 * @param $modeAjax : 1 => alors la fonction est appelé en directe (admin_profile_benevole)
 */
add_action('wp_ajax_getHTMLDataPersoBenevole','ajax_getHTMLDataPersoBenevole');
function ajax_getHTMLDataPersoBenevole($modeAjax=null) {
	global $wpdb;
	global $current_user;
	$user_info       = get_userdata($current_user->ID);
	$strFullNameResp = '<h1>'.ucfirst((string) $user_info->first_name)." ".strtoupper((string) $user_info->last_name)."</h1>";
	$dataEmpty = (object)["phoneMobile" => "", "phoneFixe" => "", "Adresse" => "", "CodePostal" => "", "Ville" => ""];

	$rowHtml = '<div class="alert alert-info" role="alert">Aucune info</div>';
	$idbenevole = $current_user->ID;
	if (!empty($idbenevole) ) {
		$rqt = 'SELECT 
				coalesce(concat(substring(phoneFixe,1,2)
								," ",substring(phoneFixe,3,2)
								," ",substring(phoneFixe,5,2)
								," ",substring(phoneFixe,7,2)
								," ",substring(phoneFixe,9,2)),"") phoneFixe
				, coalesce(concat(substring(phoneMobile,1,2)
								," ",substring(phoneMobile,3,2)
								," ",substring(phoneMobile,5,2)
								," ",substring(phoneMobile,7,2)
								," ",substring(phoneMobile,9,2)),"") phoneMobile
				, IFNULL(`Adresse`, "") Adresse
				, IFNULL(`CodePostal`, "") CodePostal
				, UPPER(IFNULL(`Ville`, "")) Ville
				FROM user_plus u WHERE u.userIdWP='.$idbenevole;
		$data = $wpdb->get_row($rqt);
		
		if ( empty($data) ){
			$data = $dataEmpty;
		}
		$rowHtml = '<div class="row">
						<div class="col-sm-12 text-break" >'
							.$strFullNameResp
						.'</div>
					</div>
					<div class="d-flex w-100 justify-content-between toast-body">
						<div class="col-sm-4">
							<button class="btn btn-sm btn-warning" type="button"
							onclick="deleteUserConfirmer()">
								<i class="fas fa-user-slash"></i> Supprimer
							</button>
						</div>
						<div class="col-sm-5">
							<button class="btn btn-sm  btn-info" type="button" onclick="displayModalUserPassToUpdate()">
								<i class="fas fa-edit"></i>&nbsp;Mot de passe&nbsp;
							</button>
						</div>
						<div class="col-sm-3">
							<button class="btn btn-sm  btn-info" type="button" onclick="displayModalUserDataToUpdate()">
								<i class="fas fa-edit"></i>&nbsp;Modifier&nbsp;
							</button>
						</div>
					</div>
					<div class="alert alert-info" role="alert">
						<div class="row">
							<div class="col-sm-3" >
								'. custom_user_avatar($idbenevole, 128).'
							</div>
							<div class="col-sm-9 text-start text-break" >
								<br>Email : <b>'.get_userdata($idbenevole)->user_email.'</b>
								<br>Téléphone mobile : <b>'.$data->phoneMobile.'</b>
								<br>Téléphone fixe : <b>'.$data->phoneFixe.'</b>
								<br>Adresse : <b>'.$data->Adresse.' </b><br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
												<b>'."$data->CodePostal $data->Ville".'</b>
							</div>
						</div>
					</div>';
	}
	echo $rowHtml;
	if ($modeAjax == 0 || empty($modeAjax)){
		wp_die(); // Important pour terminer l'exécution du script AJAX
	}
}



/**
 * affiche les datas du user (id) sépcifique à l'event (QueryCustom)
 * @param $modeAjax : 1 => alors la fonction est appelé en directe (admin_agenda_benevole)
 */
add_action('wp_ajax_getHTMLQueryCustom','ajax_getHTMLQueryCustom');
function ajax_getHTMLQueryCustom($modeAjax) {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$responsableHTML = "";
	$idbenevole = null;
	$isManager = false;
	$isAdmin = false;
	$isCreator = false;
	$return = '<div class="alert alert-info" role="alert">Aucune info</div>';

	if (isset($_REQUEST['id']) && !empty($_REQUEST['id'])) {
		$idbenevole = intval(esc_sql($_REQUEST['id']));
	}
	else{
		$idbenevole = $current_user->ID;
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	else{
		$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
	}
	$isManager 	= isResponsableSecteur($current_user->ID, $idEvent, $idPeriode);
	$isAdmin 	= isAdminEvent($current_user->ID, $idEvent);
	$isCreator 	= isCreatorEvent($current_user->ID, $idEvent);
	$isClosed 	= isPeriodeOfEventClose($idEvent, $idPeriode);


	if ( $isManager ){
		// tableau secteur si responsable
		$tabResponsable = $wpdb->get_results( "SELECT s.name as secteur, s.id
												FROM responsables_secteurs rs 
												Left join secteurs s on rs.secteur_id = s.id 
												WHERE user_id = $idbenevole
												AND s.is_visible = 1
												AND s.date_delete IS NULL
												and rs.event_id = $idEvent
												and rs.event_periode_id = $idPeriode" );
		foreach ($tabResponsable as $curr) {
			$responsableHTML .= '<a href="'.admin_url('admin.php?page=secteur_'.$idEvent.'&id='.$curr->id."idEvent=$idEvent").'" >'.$curr->secteur.'</a>';
			$responsableHTML .= '<br>';
		}
	}

	if (empty($idbenevole) || empty($idEvent) ){
		$return = '<div class="row toast-body">Erreur technique</div>';
	}
	// SI pas manager et idbene != current user
	else if ( $idbenevole != $current_user->ID && !$isManager && !$isAdmin && !$isCreator ){
		$return = '<div class="row toast-body">Accès interdit</div>';
	}
	// si pas inscrit
	else if( !getEventCurentUser($idEvent) ){
		$return = '<div class="row toast-body">Accès interdit</div>';
	}
	else{
		$return = '';
		// if (!$isClosed){
		// 	$return .= '<div class="row toast-body">
		// 					<div class="col-md-12">
		// 						<h3 class="subtitle">Mes informations complémentaires</h3>
		// 					</div>
		// 				</div>';
		// }
		$return .= '<div class="alert alert-info" role="alert">'
					.($isManager ? '
						<div class="row">
							<div class="col-sm-12 text-start" >
								Responsable '.getSecteurName($idEvent).' :
							</div>
						</div>
						<div class="row">
							<div class="col-sm-12 text-start" >'
								.$responsableHTML
							.'</div>
						</div><hr>' : '' )
					.($isAdmin ? '
						<div class="row">
							<div class="col-sm-12 text-start" >
								Vous êtes administrateur de l\'évènement
							</div>
						</div><hr>' : '' )
					.($isCreator ? '
						<div class="row">
							<div class="col-sm-12 text-start" >
							Vous êtes le créateur de l\'évènement
							</div>
						</div><hr>' : '' )
						.'
						<div class="row">
							<div class="col-sm-12 text-start" >
								<button class="btn btn-sm btn-info float-end" type="button" onclick="displayModalQueryCustom('.$idbenevole.', '.$idEvent.', '.$idPeriode.')">
									<div><i class="fas fa-edit"></i> Modifier</div>
								</button>'.
								// affichage des reponses aux questions custom
								ft_get_answerCustomQuestion($idbenevole, $idEvent, $idPeriode).'
							</div>
						</div>
					</div>';

	}
	echo $return;
	if ($modeAjax == 0 || empty($modeAjax)){
		wp_die(); // Important pour terminer l'exécution du script AJAX
	}
}



/**
 * admin_ficheBenevole.php et inscription.php
 * retourn le HTML des inputs des questions
 * @param tabCustomQuery le talveu SQL des données, si null appele de  ft_get_dataCustomQuestionActif()
 */
add_action('wp_ajax_getHTMLInputCustomQuestion','ajax_getHTMLInputCustomQuestion');
function ajax_getHTMLInputCustomQuestion(){
	global $wpdb;
	global $current_user;
	$return = '';
	$idBenevole = null;
	$idEvent = null;
	$idPeriode = null;

	if (isset($_REQUEST['idBenevole']) && !empty($_REQUEST['idBenevole']) ) {
		$idBenevole = intval(esc_sql($_REQUEST['idBenevole']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	
	if (!empty($idBenevole) && !empty($idEvent) && !empty($idPeriode) 
	&& isInscritOfEvent($idBenevole, $idEvent)
	&& ($idBenevole == $current_user->ID 
		|| isAdminEvent( $current_user->ID , $idEvent) 
		|| isCreatorEvent($current_user->ID , $idEvent)
		)
	){
		$queries = "";
		if ($idEvent>0){
			global $wpdb;
			// on prend les questions non supprimées(statut=-1) et visible (statut=0)
			$rqt = "SELECT  q.id, q.label, IF(q.label_sumup IS NULL or q.label_sumup = '', q.label, q.label_sumup) label_sumup, q.type, q.list_value, a.query_value
					FROM query q LEFT JOIN answer a ON a.query_id = q.id AND a.user_id = $idBenevole 
					WHERE q.statut = 0 
					AND q.event_id = $idEvent
					AND q.event_periode_id = $idPeriode
					ORDER BY rang";
			//$rqt 			 = $wpdb->prepare($rqt);
			$tabCustomQuery = $wpdb->get_results($rqt);
			$return = ft_get_inputCustomQuestion($idEvent, $idPeriode, $tabCustomQuery);
		}
	}

	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/***
 * spécifique au fichier "admin_fichierBenevole.php"  et "adlin_profile_benevole"
 * affiche les datas du benevole (id)  Nom , des responsables prenon, telephone, ... pour le benevole courants
 * affiche les contacts benevole de la fiche orga uniquement
 * @param idbenevole :
 * @return les donnes en tableau
 */
//add_action('wp_ajax_nopriv_getDataBenevole', 'ajax_getListBenevole' );
add_action('wp_ajax_getDataBenevole','ajax_getDataBenevole');
function ajax_getDataBenevole() {
	global $wpdb;
	global $current_user;
	$return = null;
	$idbenevole = null;
	$idEvent = null;
	$isFicheManager = null;
	$emailImport = "";
	$imported = false;
	$activeAcount = null;
	$rqt = "";
	$rqtSelect = 'SELECT 
					UCASE(lastN.meta_value) AS lastName
					, CONCAT(UCASE(LEFT(firstN.meta_value, 1)), SUBSTRING(firstN.meta_value, 2)) as "firstName"
					, IFNULL(uWP.user_email, "") AS email
					, coalesce(concat(substring(phoneFixe,1,2)
									," ",substring(phoneFixe,3,2)
									," ",substring(phoneFixe,5,2)
									," ",substring(phoneFixe,7,2)
									," ",substring(phoneFixe,9,2)),"") phoneFixe
					, coalesce(concat(substring(phoneMobile,1,2)
									," ",substring(phoneMobile,3,2)
									," ",substring(phoneMobile,5,2)
									," ",substring(phoneMobile,7,2)
									," ",substring(phoneMobile,9,2)),"") phoneMobile
					, IFNULL(`Adresse`, "") adresse
					, IFNULL(`CodePostal`, "") codePostal
					, UPPER(IFNULL(`Ville`, "")) ville
					, IFNULL(`commentaire`, "") commentaire
					';
	$rqtFROM = '';

	$idbenevole = $current_user->ID;
	
	if (isset($_REQUEST['idbenevole']) && !empty($_REQUEST['idbenevole']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['idbenevole']));
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['isFicheManager']) ) {
		$isFicheManager = boolval($_REQUEST['isFicheManager']);
	}
	
	if ( $idbenevole == $current_user->ID 
		|| isAdminEvent( $current_user->ID , $idEvent) 
		|| isCreatorEvent($current_user->ID , $idEvent)
	) {
		// gestion de la fiche contact orga
		// -------------------------------------------
		if ($isFicheManager == true ){
			$rqtSelect = 'SELECT IFNULL(user_email, "") AS email
							, coalesce(concat(substring(phoneFixe,1,2)
											," ",substring(phoneFixe,3,2)
											," ",substring(phoneFixe,5,2)
											," ",substring(phoneFixe,7,2)
											," ",substring(phoneFixe,9,2)),"") phoneFixe
							, coalesce(concat(substring(phoneMobile,1,2)
											," ",substring(phoneMobile,3,2)
											," ",substring(phoneMobile,5,2)
											," ",substring(phoneMobile,7,2)
											," ",substring(phoneMobile,9,2)),"") phoneMobile
							, IFNULL(`Adresse`, "") adresse
							, IFNULL( IF(LENGTH(`CodePostal`)<5, CONCAT("0", `CodePostal`),`CodePostal`) , "") codePostal
							, UPPER(IFNULL(`Ville`, "")) ville
							, IFNULL(`commentaire`, "") commentaire
							';
			$rqtFROM = "FROM fiche_contact_orga
						WHERE user_id = $idbenevole";
		}
		else{
			$rqtFROM = 'FROM '.$wpdb->prefix.'users uWP
						JOIN '.$wpdb->prefix.'usermeta firstN ON firstN.user_id = uWP.id and firstN.meta_key = "first_name"
						JOIN '.$wpdb->prefix.'usermeta lastN ON lastN.user_id = uWP.id and lastN.meta_key = "last_name"
						left JOIN user_plus u ON uWP.id = u.userIdWP
						WHERE uWP.id = '.$idbenevole;
		}

		$rqt = "$rqtSelect $rqtFROM";
		/*
		$rqt = 'SELECT 
				  firstN.meta_value AS firstName
                , lastN.meta_value AS lastName
                , IFNULL(uWP.user_email, "") AS email
				, coalesce(concat(substring(phoneFixe,1,2)
								," ",substring(phoneFixe,3,2)
								," ",substring(phoneFixe,5,2)
								," ",substring(phoneFixe,7,2)
								," ",substring(phoneFixe,9,2)),"") phoneFixe
				, coalesce(concat(substring(phoneMobile,1,2)
								," ",substring(phoneMobile,3,2)
								," ",substring(phoneMobile,5,2)
								," ",substring(phoneMobile,7,2)
								," ",substring(phoneMobile,9,2)),"") phoneMobile
				, IFNULL(`Adresse`, "") adresse
				, IFNULL(`CodePostal`, "") codePostal
				, UPPER(IFNULL(`Ville`, "")) ville
				FROM '.$wpdb->prefix.'users uWP
				JOIN '.$wpdb->prefix.'usermeta firstN ON firstN.user_id = uWP.id and firstN.meta_key = "first_name"
				JOIN '.$wpdb->prefix.'usermeta lastN ON lastN.user_id = uWP.id and lastN.meta_key = "last_name"
				left JOIN user_plus u ON uWP.id = u.userIdWP
				WHERE uWP.id = '.$idbenevole;
		*/
		$data = $wpdb->get_row($rqt);
		

		// gestion du email et traceur "Import"
		// -----------------------------------
		if ( metadata_exists( 'user', $idbenevole, 'email_import' ) ) {
			$emailImport = get_user_meta($idbenevole, 'email_import',true);
		}
		if ( metadata_exists( 'user', $idbenevole, 'active' ) ) {
			$activeAcount = intval(get_user_meta($idbenevole, 'active',true));
			if( $activeAcount <= 0 && !$isFicheManager ){
				// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
				if (!is_object($data)) { $data = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
				$data->email = $emailImport;
				$imported = true;
			}
		}

		/*
		// réponses des questions personnalisées
		$rqt = "SELECT  q.id, q.label, q.type, q.list_value, a.query_value
				FROM query q LEFT JOIN answer a ON a.query_id = q.id AND a.user_id = $idbenevole
				WHERE q.statut = 0
				ORDER BY rang";
		$tabCustomQuery = $wpdb->get_results($rqt);
		$data->customQuery = $tabCustomQuery;
		*/
		$data->{'imported'} = $imported;
		$data->{'activeted'} = $activeAcount;
		$data->commentaire = nl2br_textare($data->commentaire);
        $return = json_encode($data);
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/***
 * affiche les query custom du benevole (id) 
 * @param idBenevole
 * @param idEvent
 * @return les donnes en tableau
 */
add_action('wp_ajax_getQueryCustom','ajax_getQueryCustom');
function ajax_getQueryCustom() {
	global $wpdb;
	global $current_user;
	$return = "";
	$idBenevole = null;
	$idEvent = null;
	$idPeriode = null;

	if (isset($_REQUEST['idBenevole']) && !empty($_REQUEST['idBenevole']) ) {
		$idBenevole = intval(esc_sql($_REQUEST['idBenevole']));
	}
	else{
		$idBenevole = $current_user->ID;
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}

	
	if (!empty($idBenevole) && !empty($idEvent)
	// si bien inscrit
	&& getEventCurentUser($idEvent) && isInscritOfEvent($idBenevole, $idEvent) ) {
		// le user courant
		if ( $idBenevole == $current_user->ID 
		// ou s'il est manager
		|| isResponsableSecteur($current_user->ID , $idEvent)
		|| isAdminEvent( $current_user->ID , $idEvent) 
		|| isCreatorEvent($current_user->ID , $idEvent)  ){
			// cas ou pas id periode
			if (empty($idPeriode) || $idPeriode < 0 ){
				$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
			}
			// réponses des questions personnalisées
			$rqt = "SELECT  q.id, q.label, q.type, q.list_value, a.query_value
					FROM query q LEFT JOIN answer a ON a.query_id = q.id AND a.user_id = $idBenevole
					WHERE q.statut = 0 
					AND q.event_id = $idEvent
					AND q.event_periode_id = $idPeriode
					ORDER BY rang";
			$tabCustomQuery = $wpdb->get_results($rqt);
			$data = array();
			$data["customQuery"] = $tabCustomQuery;

			$return = json_encode($data);
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/***
 * spécifique au fichier "admin_fichierBenevole.php"
 * Creer/met à jour les datas du benevole non actif (id) 
 * @param idbenevole(-1 c'est un novueau benevole),  Nom , des responsables prenon, telephone, ...
 * @return -1 : erreur ou -2 : manque des requis
 */
add_action('wp_ajax_BDD_updateDataBenevoleNoActif','ajax_BDD_updateDataBenevoleNoActif');
function ajax_BDD_updateDataBenevoleNoActif() {
	global $wpdb;
	global $current_user;
	$return 			= -1; // retour erreur
	$idEvent 			= null;
	$idPeriode			= null;
	$currDate 			= new datetime('NOW');
	$currDate 			= $currDate->format('Y-m-d h:m:s');
	$messageErreur 		= "";
	$activeAcount 		= -1; // -1 : pas demandé actif par orga, 0: demande envoyer, 1 demande acceptée

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}


	// gestion des requis
	//-------------------------------------------------------
	if ( isset($_REQUEST['lastname']) && !empty($_REQUEST['lastname'])
	&& isset($_REQUEST['firstname']) && !empty($_REQUEST['firstname'])
	) {
		$return = 0;
	}
	else{
		$return = -2;
	}

	/*
	if (isset($_REQUEST['activeAccount']) ) {
		$activeAcount = intval(esc_sql($_REQUEST['activeAccount']));
	}*/

	if ($return >= 0 
		&& !empty( $idEvent ) && !empty($idPeriode)
		&& ( isAdminEvent( $current_user->ID , $idEvent) 
			|| isCreatorEvent($current_user->ID , $idEvent)
		)
	){
		$wpdb->query( "START TRANSACTION;" );
		// identification
		//-------------------------------------------------------
		$lastname 		= esc_sql($_REQUEST['lastname']);
		$lastname 		= strtolower(ft_str_suppr_car_spec($lastname, ''));
		$firstname 	= esc_sql($_REQUEST['firstname']);
		$firstname 	= strtolower(ft_str_suppr_car_spec($firstname, ''));
		//$login 		= ft_str_suppr_acc_car_spec(esc_sql($_REQUEST['login']));
		//$login 		= ft_create_unique_login($firstname, $lastname);
		// contact
		//-------------------------------------------------------
		$email 			= strtolower(ft_str_suppr_acc_car_spec_email(esc_sql($_REQUEST['email']), '')) ;
		$phoneFixe 		= ft_str_suppr_acc_car_spec(esc_sql($_REQUEST['phoneFixe']), '');
		$phoneFixe		= ($phoneFixe == "" ? null : $phoneFixe);
		$phoneMobile 	= ft_str_suppr_acc_car_spec(esc_sql($_REQUEST['phoneMobile']), '');
		$phoneMobile	= ($phoneMobile == "" ? null : $phoneMobile);
		//$adresse 		= str_replace('\\', '', esc_sql($_REQUEST['adresse']));
		$adresse 		= esc_sql($_REQUEST['adresse']);
		$adresse 		= ft_str_suppr_car_spec($adresse, '');
		$adresse 		= ($adresse == "" ? null : $adresse);
		$CP 			= esc_sql($_REQUEST['cp']);
		$CP 			= ($CP == "" ? null : (int) $CP);
		$ville 			= esc_sql($_REQUEST['ville']);
		$ville 			= strtoupper(ft_str_suppr_car_spec($ville, ''));
		$ville 			= ($ville == "" ? null : $ville);
		$comment 		= isset($_POST['commentUser']) ? esc_sql(stripslashes(htmlentities((string) $_REQUEST['commentUser']))) : '';
		$userid 		=  null;
			
				
		/*
		if ($activeAcount == 1 ){
			$login = ft_create_login_by_contact($email, $phoneMobile, $phoneFixe);
		}
		else{*/
			$login = ft_create_login_by_import($firstname, $lastname);
		//}

				if ( !empty($firstname) && !empty($lastname) && !empty($login) 
				//	pour les contacter
				&& ft_check_moyen_contact($phoneFixe, $phoneMobile, $email)
				){
					// le user existe déjà
					// --------------------------------
					/*
					if ($activeAcount == 1){
						if ( email_exists($email) ){
							$userid =  email_exists($email);
						}
						else if ( username_exists($login) ){
							$userid =  username_exists($login);
						}
					}*/

					if ( empty($userid) ){
						$userdata = array(
							'user_login' 	=>  $login,
							'user_pass' 	=>  $login, 	//	NULL, When creating a new user, `user_pass` is expected.
							'first_name'	=>  strtolower($firstname),
							'last_name' 	=>  strtolower($lastname),
							'display_name'  => ucwords($firstname).' '.strtoupper($lastname),
							//'user_email'    =>  ($activeAcount == 1 ? $email : ""),
							'role'    		=>  "benevole"
						);
						$userid = wp_insert_user( $userdata ) ;

						//var_dump( $wpdb->last_query );   	// affiche la derniere rqt sql de wordpress
						//On success
						if ( !$wpdb->last_error  && !is_wp_error( $userid ) ) {
							wp_set_password($login, $userid );
							// insertion de l'user_plus
							//-----------------------------------------------------
							$wpdb->insert(
								'user_plus',
								array(
									'userIdWP' 			=> $userid,
									'phoneFixe' 		=> $phoneFixe,
									'phoneMobile' 		=> $phoneMobile,
									'Adresse' 			=> $adresse,
									'CodePostal' 		=> $CP,
									'Ville' 			=> $ville
								)
							);
						}
						else{
							$messageErreur .= "<b>Erreur pour : ".$firstname." ".$lastname."</b> : erreur systeme, veuillez refaire ulterieurement";
						}
					}
				}
				else{
					$messageErreur .= "<b>Erreur pour : ".$firstname." ".$lastname."</b>"
										."<br>- le(s) numéro(s) de téléphone, il faut 10 chiffres.
										<br>- vérifier que son email soit bien saisie et que ce ne soit pas un email à usage unique.";
				}

				if ( empty($messageErreur) ){
					// gestion du email et traceur "Import"
					// -----------------------------------
					add_user_meta($userid, 'email_import', $email);
					add_user_meta($userid, 'active', $activeAcount);

					// insertion de la fiche : cas AUTO DELETE et activation (PAS FINI) 
					//-----------------------------------------------------
					$e = $wpdb->insert(
						'events_inscrit',
						array(
							'user_id' 			=> $userid,
							'event_id' 			=> $idEvent,
							'event_periode_id'	=> $idPeriode,
							'date_inscrit' 		=> (new Datetime())->format('Y-m-d H:i:s'),
							'date_update' 		=> (new Datetime())->format('Y-m-d H:i:s'),
							'date_validate' 	=> null,
							'date_import' 		=> (new Datetime())->format('Y-m-d H:i:s'),
						)
					);
				}
		else{
			$messageErreur = "Il faut au minimun un nom et un prénom.";
		}
	}
	if ( !empty($messageErreur) ){
		$return = $messageErreur;
		// Error occured, don't save any changes
		$wpdb->query( "ROLLBACK;" );
	}
	else{
		$return = 0;
		$wpdb->query( "COMMIT;" );
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/***
 * spécifique au fichier "admin_fichierBenevole.php"
 * met à jour les datas du benevole (id)  Nom , des responsables prenon, telephone, ...
 * met a jour aussi la fiche contact partie orga
 * @param idbenevole ou -1 : erruer ou -2 : manque des requis
 * @return les donnes en tableau
 */
add_action('wp_ajax_BDD_updateDataBenevole','ajax_BDD_updateDataBenevole');
function ajax_BDD_updateDataBenevole() {
	global $wpdb;
	global $current_user;
	$activeAcount = 1;
	$isFicheManager = null;
	$return = 0;
	$idbenevole = null;
	

	if (isset($_REQUEST['idBenevole']) && !empty($_REQUEST['idBenevole']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['idBenevole']));
	}
	else{
		$idbenevole = $current_user->ID;
	}
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	
	if (isset($_REQUEST['isFicheManager']) ) {
		$isFicheManager = boolval($_REQUEST['isFicheManager']);
	}


	// est-ce un import non actif
	// ---------------------------------
	if ( metadata_exists( 'user', $idbenevole, 'active' ) ) {
		$activeAcount = intval(get_user_meta($idbenevole, 'active',true)); // par defaut 1
	}

	// gestion des requis
	//-------------------------------------------------------
	if ( $isFicheManager == 0){
		if ( isset($_REQUEST['lastname']) && !empty($_REQUEST['lastname'])
		&& isset($_REQUEST['firstname']) && !empty($_REQUEST['firstname'])
		) {
			$return = 0;
		}
		else{
			$return = -2;
		}
	}


	if ($return >= 0 && $idbenevole > 2 // on ne prend pas l'id du admin WP et du Gestionnaire
		&& ( $idbenevole == $current_user->ID 
				|| isAdminEvent( $current_user->ID , $idEvent) 
				|| isCreatorEvent($current_user->ID , $idEvent)
			)
	){		
		// identification
		//-------------------------------------------------------
        $last_name 		= esc_sql($_REQUEST['lastname']);
		$last_name 		= strtolower(ft_str_suppr_car_spec($last_name, ''));
        $first_name 	= esc_sql($_REQUEST['firstname']);
		$first_name 	= strtolower(ft_str_suppr_car_spec($first_name, ''));
        //$login 		= ft_str_suppr_acc_car_spec(esc_sql($_REQUEST['login']));
		//$login 		= ft_create_unique_login($firstname, $lastname);
		// contact
		//-------------------------------------------------------
        $email 			= strtolower(ft_str_suppr_acc_car_spec_email(esc_sql($_REQUEST['email']), '')) ;
        $phoneFixe 		= ft_str_suppr_acc_car_spec(esc_sql($_REQUEST['phoneFixe']), '');
        $phoneFixe		= ($phoneFixe == "" ? null : $phoneFixe);
        $phoneMobile 	= ft_str_suppr_acc_car_spec(esc_sql($_REQUEST['phoneMobile']), '');
        $phoneMobile	= ($phoneMobile == "" ? null : $phoneMobile);
        //$adresse 		= str_replace('\\', '', esc_sql($_REQUEST['adresse']));
        $adresse 		= esc_sql($_REQUEST['adresse']);
		$adresse 		= ft_str_suppr_car_spec($adresse, '');
        $adresse 		= ($adresse == "" ? null : $adresse);
        $CP 			= esc_sql($_REQUEST['cp']);
        $CP 			= ($CP == "" ? null : (int) $CP);
        $ville 			= esc_sql($_REQUEST['ville']);
		$ville 			= strtoupper(ft_str_suppr_car_spec($ville, ''));
        $ville 			= ($ville == "" ? null : $ville);
		$comment 		= isset($_POST['commentUser']) ? esc_sql(stripslashes(htmlentities((string) $_REQUEST['commentUser']))) : '';
		
		// si pas egaul alors on modif la fiche orga
		//------------------------------------------
		if ( $isFicheManager){
			$wpdb->query( "START TRANSACTION" );
			try {
				// on teste si la fiche orga existe
				$rqt = "SELECT Count(*) nb FROM fiche_contact_orga WHERE user_id = $idbenevole AND event_id = $idEvent";
				$userPlusiIsOK = $wpdb->get_results($rqt);
				if ( empty($userPlusiIsOK) || $userPlusiIsOK[0]->nb == 0 ) {
					// si erreur on insert pas udpate
					$return =  $wpdb->insert(
						'fiche_contact_orga',
						array(
							'user_id' 			=> $idbenevole,
							'event_id'			=> $idEvent,
							'user_email' 		=> $email,
							'phoneFixe' 		=> $phoneFixe,
							'phoneMobile' 		=> $phoneMobile,
							'Adresse' 			=> $adresse,
							'CodePostal' 		=> $CP,
							'Ville' 			=> $ville,
							'commentaire' 		=> $comment,
						)
					);
				}
				else{
					$return =  $wpdb->update( 'fiche_contact_orga'
										, array(
											'user_email' 	=> $email,
											'phoneFixe' 	=> $phoneFixe,
											'phoneMobile' 	=> $phoneMobile,
											'Adresse' 		=> $adresse,
											'CodePostal' 	=> $CP,
											'Ville' 		=> $ville,
											'commentaire' 	=> $comment,
										)
										, array('user_id' => $idbenevole, 'event_id' => $idEvent) );
					/*
					$wpdb->update( 'fiche_contact_orga', array('phoneFixe' => $phoneFixe ),     array('user_id' => $idbenevole, 'event_id' => $idEvent) );
					$wpdb->update( 'fiche_contact_orga', array('phoneMobile' => $phoneMobile ), array('user_id' => $idbenevole, 'event_id' => $idEvent) );
					$wpdb->update( 'fiche_contact_orga', array('Adresse' => $adresse ),         array('user_id' => $idbenevole, 'event_id' => $idEvent) );
					$wpdb->update( 'fiche_contact_orga', array('CodePostal' => $CP ),           array('user_id' => $idbenevole, 'event_id' => $idEvent) );
					$wpdb->update( 'fiche_contact_orga', array('Ville' => $ville ),             array('user_id' => $idbenevole, 'event_id' => $idEvent) );
					*/
				}
				// All ok, save the changes
				$return =  $idbenevole;
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				$return = -1;
				$wpdb->query( "ROLLBACK" );
			}
		}
		// sinon c'est le user qui modif sa fiche
		//------------------------------------------
		else{


			$newData = array('ID' => $idbenevole
							//, 'user_login'   => $login
							//, 'user_login'   => strtolower($first_name.'.'.$last_name) // ne marche pas :(
							, 'first_name'   => $first_name
							, 'last_name'    => $last_name
							, 'display_name' => ucwords($first_name).' '.strtoupper($last_name)
							//, 'user_email'   => strtolower($email)
							);
			
			
			// gestion du changement d'email
			$user_info = get_userdata($idbenevole);
			$emailold = $user_info->data->user_email;
			$emailIsok = ($emailold == $email || email_exists($email) == false);

			if ( metadata_exists( 'user', $idbenevole, 'email_import' ) ) {
				$emailImport = get_user_meta($idbenevole, 'email_import',true);
			}
			if( $activeAcount <= 0 ){
				$emailold = $emailImport;
				$emailIsok = true;
			}
			else{
				$newData['user_email'] = $email;
			}
			
			$wpdb->query( "START TRANSACTION" );

			if( !empty($first_name) && !empty($last_name) 
			//	pour les contacter
			&& ft_check_moyen_contact($phoneFixe, $phoneMobile, $email)
			&& $emailIsok
			){
				// mise à jour des elements
				$user_data = wp_update_user($newData);
				// envoie d'email sans prise en compte dui retour erreur
				sendEmailOnChange();
				if ( is_wp_error( $user_data ) ) {
					$return = -1;
					$wpdb->query( "ROLLBACK" );
				}
				else {
					/**/
					//$wpdb->update($wpdb->users, array('user_login' => $login ), array('ID' => $idbenevole));
					//var_dump( $wpdb->last_query );

					if ( metadata_exists( 'user', $idbenevole, 'email_import' ) ) {
						update_user_meta($idbenevole, 'email_import', $email);
					}
					if ( !empty($_FILES['userpic']) ) {
						add_or_update_user_avatar($idbenevole, 'userpic');
					}
					
					// on teste car à la création defois le user_plus ne se fait pas
					$rqt = "SELECT Count(*) nb FROM user_plus WHERE userIdWP = $idbenevole";
					$userPlusiIsOK = $wpdb->get_results($rqt);
					if ( empty($userPlusiIsOK) || $userPlusiIsOK[0]->nb == 0 ) {
						// si erreur on insert pas udpate
						$wpdb->insert(
							'user_plus',
							array(
								'userIdWP' 			=> $idbenevole,
								'phoneFixe' 		=> $phoneFixe,
								'phoneMobile' 		=> $phoneMobile,
								'Adresse' 			=> $adresse,
								'CodePostal' 		=> $CP,
								'Ville' 			=> $ville,
								'commentaire' 		=> $comment,
							)
						);
					}
					else{
						$wpdb->update( 'user_plus'
									, array(
										'phoneFixe' => $phoneFixe,
										'phoneMobile' => $phoneMobile,
										'Adresse' => $adresse,
										'CodePostal' => $CP,
										'Ville' => $ville,
										'commentaire' 		=> $comment
									 )
									, array('userIdWP' => $idbenevole));
						/*$wpdb->update( 'user_plus', array('phoneMobile' => $phoneMobile ),          array('userIdWP' => $idbenevole));
						$wpdb->update( 'user_plus', array('Adresse' => $adresse ),                  array('userIdWP' => $idbenevole));
						$wpdb->update( 'user_plus', array('CodePostal' => $CP ),                    array('userIdWP' => $idbenevole));
						$wpdb->update( 'user_plus', array('Ville' => $ville ),                      array('userIdWP' => $idbenevole));*/
					}

					$return =  $idbenevole;
					// All ok, save the changes
					$wpdb->query( "COMMIT" );
				}
			}// FIN Si du update pour la fiche du benevole
			else{
				$return = -1;
				$wpdb->query( "ROLLBACK" );
			}


		}// FIN else du Sinon du user qui modif sa fiche
    }
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/***
 * spécifique au fichier "admin_fichierBenevole.php"
 * met à jour les datas du benevole (id)  Nom , des responsables prenon, telephone, ...
 * @param idbenevole ou -1 : erruer ou -2 : manque des requis
 * @return les donnes en tableau
 */
add_action('wp_ajax_updateQueryCustom','ajax_updateQueryCustom');
function ajax_updateQueryCustom() {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$idPeriode = null;
	$idBenevole = null;
	$return = 0;
	$formatBad = true;

	if (isset($_REQUEST['idBenevole']) && !empty($_REQUEST['idBenevole']) ) {
		$idBenevole = intval(esc_sql($_REQUEST['idBenevole']));
	}
	else{
		$idBenevole = $current_user->ID;
	}

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	// pour les questions personnalisées
	$__tabCustomQuery = ft_get_dataCustomQuestionActif($idEvent, $idPeriode);

	if ( !empty($idEvent) && $idBenevole > 1 // on ne prend pas l'id du admin WP
		// si bien inscrit
		&& getEventCurentUser($idEvent) 
		// si pas cloturé
		&& !isPeriodeOfEventClose($idEvent, $idPeriode)
		// gestion des requis
		&& ft_checkInputRequisInPostCustomQuestion($idEvent, $idPeriode, $__tabCustomQuery))
	{
		// le user courant
		if ( $idBenevole == $current_user->ID 
		|| isInscritOfEvent($idBenevole, $idEvent) && (
			// ou s'il est manager
			isResponsableSecteur($current_user->ID, $idEvent)
			|| isAdminEvent( $current_user->ID, $idEvent) 
			|| isCreatorEvent($current_user->ID, $idEvent)
		)  
		){
			// insertion des reponses aux questions personnalisées
			//-----------------------------------------------------
			foreach ($__tabCustomQuery as $keyQ => $currQ) {
				if (isset($_POST["q_$currQ->id"])){
					$query_value = esc_attr($_POST["q_$currQ->id"]);
					// pas bon format DATE et Number
					if ( ft_checkInputFormatOKInPostCustomQuestion($currQ->type, $query_value) ){
						$rqtEstPresent = "SELECT Count(*) nb FROM answer 
										  WHERE user_id = $idBenevole
										  AND query_id = $currQ->id ";
						$estPresent = $wpdb->get_row($rqtEstPresent);
						if ( empty($estPresent) || $estPresent->nb == 0 ) {
							$wpdb->insert(
								'answer',
								array(
									'user_id' 			=> $idBenevole,
									'query_id' 			=> $currQ->id,
									'query_value' 		=> $query_value
								)
							);
						}
						else{
							$wpdb->update('answer',
									array('query_value' =>  $query_value),
									array('user_id' 	=> $idBenevole, 'query_id' => $currQ->id)
									);
						}
					}
					else{
						$formatBad = false;
						break;
					}
				}
			}
			if ($formatBad){
				$return =  $idBenevole;
			}
		}
    }
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 =========================================================================
            AJAX Gestion des planning
            fichier : planning.php
 =========================================================================
 */



/**
 * recupere la liste des bénévoles
 */
add_action('wp_ajax_getListBenevoleByUserName','ajax_getListBenevoleByUserName');
add_action('wp_ajax_nopriv_getListBenevoleByUserName', 'ajax_getListBenevoleByUserName' );
function ajax_getListBenevoleByUserName() {
	global $wpdb;
	$return = '<li class="list-group-item">0 bénévole trouvé</li>';

	if (   isset($_POST['firstname']) && !empty($_POST['firstname']) 
		&& isset($_POST['lastname']) && !empty($_POST['lastname']) 
		&& isset($_POST['idEvent']) && !empty($_POST['idEvent']) 
		&& isset($_POST['idPeriode']) && !empty($_POST['idPeriode']) ) {

		$firstname = esc_sql($_POST['firstname']);
		$firstname = ft_str_suppr_car_spec($firstname, '');
		$lastname  = esc_sql($_POST['lastname']);
		$lastname  = ft_str_suppr_car_spec($lastname, ''); // [V2] corrigé : c'était $firstname deux fois
		$idEvent   = intval($_POST['idEvent']);   // [V2] entiers : réécrits dans un onclick (XSS sinon)
		$idPeriode = intval($_POST['idPeriode']);


		//if (strlen($valToSearch) >= 1){
			$rowListHTML = ' <li class="btn list-group-item list-group-item-action align-items-center "
								onclick="findDataById(\'getCalendarByUser\', %s, '.$idEvent.', '.$idPeriode.', \'#containerTableFindBenevole\')"
								>
								<div class="d-flex">
									<div class="">%s</div>
								</div>
							</li>';
			// Array with names
			/*$rqt = 'SELECT DISTINCT u.id, u.display_name
					FROM '.$wpdb->prefix.'users u, user_plus up
					WHERE u.id = up.userIdWP
					AND (u.display_name like "%'.esc_sql($valToSearch).'%" or u.user_email like "%'.esc_sql($valToSearch).'%" )
					ORDER BY u.display_name';
			*/
			//WP_User_Query arguments
			$args = array (
				//'role'       => 'benevole',
				'order'      => 'ASC',
				'orderby'    => 'last_name',
				//'search'     => '*' .  $valToSearch . '*',
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key'     => 'first_name',
						'value'   => $firstname,
						'compare' => '='
					),
					array(
						'key'     => 'last_name',
						'value'   => $lastname,
						'compare' => '='
					),
					/*array(
						'key'     => 'user_email',
						'value'   => $valToSearch ,
						'compare' => 'LIKE'
					)*/
				)
			);

			// Create the WP_User_Query object
			$wp_user_query = new WP_User_Query( $args );

			// Get the results
			$listUser = $wp_user_query->get_results();
			if ( $listUser != null){
				$return = "";
				foreach ($listUser as $currUser) {
					$isDeleted = isDeleteOrDesinscrit($currUser->ID, $idEvent, $idPeriode);//empty(get_user_meta($currUser->ID,'user_email_delete',true));
					if (!$isDeleted){
						$isInscritOfPeriode = isInscritOfPeriodeEvent( $currUser->ID,  $idEvent,  $idPeriode);
						if ($isInscritOfPeriode ){
							$user_info = get_userdata( $currUser->ID );
							$return .= sprintf($rowListHTML, $currUser->id, strtoupper((string) $user_info->last_name)." ".ucwords((string) $user_info->first_name));
						}
					}
				}
			}
		//}
	}

	// Output "no suggestion" if no hint was found or output correct values
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}






/**
 * recupere l'agenda du user
 */
/* [V2] ajax_getCalendarByUser -> migrée dans src/Ajax/Affectation/GetCalendarBenevoleAction.php (n'est plus publique) */




/**
    =============================================================================
            AJAX Gestion des inscriptions
            fichier : inscription.php
    =============================================================================
 */

 
/**
 * READ des points GPS pour un secteur. Ce point peut etre sur le planning ou le jour
 * il y a donc 2 tables
 */
add_action('wp_ajax_nopriv_getHTMLSecteurGPS','ajax_getHTMLSecteurGPS');
add_action('wp_ajax_getHTMLSecteurGPS','ajax_getHTMLSecteurGPS');
function ajax_getHTMLSecteurGPS() {
	global $wpdb;
	$return 	= -1; // tout est nok
	$idEvent 	= null;
	$idPeriode 	= null;
	$idSecteur 	= null;

	if ( isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ){
		$idEvent 		= intval(esc_sql($_REQUEST['idEvent']));
	}
	if ( isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ){
		$idPeriode 			= intval(esc_sql($_REQUEST['idPeriode']));
	}
	if ( isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur']) ){
		$idSecteur 		= intval(esc_sql($_REQUEST['idSecteur']));
	}
	if ( !empty($idEvent)  && !empty($idPeriode) && !empty($idSecteur) ) {
		try{
			$rqt = "SELECT pc.id, pc.label_jour
						, gps.localisation
						, gps.Adresse
						, IFNULL( IF(LENGTH(`CodePostal`)<5, CONCAT(\"0\", `CodePostal`),`CodePostal`) , \"\") CodePostal
						, gps.Ville
					FROM planning_config pc 
					LEFT JOIN secteur_gps_planning_config gps ON gps.planning_config_id = pc.id AND gps.secteur_id = $idSecteur
					WHERE pc.event_id = $idEvent
					AND pc.event_periode_id = $idPeriode
					AND pc.is_visible = 1
					ORDER BY pc.ordre
					";
			$ListSecteurGPS = $wpdb->get_results($rqt );
			if ($ListSecteurGPS!= null && sizeof($ListSecteurGPS) > 0){
				$return = "";
				foreach ($ListSecteurGPS as $row) {
					$tabGPS = json_decode($row->localisation);
					if (!empty($tabGPS) && is_array($tabGPS) && sizeof($tabGPS) == 2 ){
						$return .= "<b>$row->label_jour</b> <br>"
									. $row->Adresse." ".$row->CodePostal." ".$row->Ville//getAddressFromGPS($tabGPS[0], $tabGPS[1])
									."<br><a target='blank' href='".genere_url_gmap($row->localisation)."'>s'y rendre</a>";
					}
					// recherche des heures
					// -------------------------------------------------
					$rqt = "SELECT Concat(IFNULL(TIME_FORMAT( p.horaire, \"%H:%i\"), \"\"), IFNULL(TIME_FORMAT( p.horaire_fin, \" à %H:%i\"), \"\")) label
							, gps.localisation
							, gps.Adresse
							, IFNULL( IF(LENGTH(`CodePostal`)<5, CONCAT(\"0\", `CodePostal`),`CodePostal`) , \"\") CodePostal
							, gps.Ville
							FROM secteur_gps_planning gps
							JOIN planning p ON  gps.planning_id = p.id AND p.secteur = $idSecteur AND p.jour = $row->id
							WHERE gps.secteur_id = $idSecteur
							ORDER BY p.horaire
							";
					$ListSecteurGPS_p = $wpdb->get_results($rqt );
					if ($ListSecteurGPS_p!= null){
						foreach ($ListSecteurGPS_p as $row_p) {
							$tabGPS = json_decode($row_p->localisation);
							if (!empty($tabGPS) && is_array($tabGPS) && sizeof($tabGPS) == 2 ){
								$return .= "<br><b>$row->label_jour <br> $row_p->label </b><br>"
										. $row_p->Adresse." ".$row_p->CodePostal." ".$row_p->Ville//getAddressFromGPS($tabGPS[0], $tabGPS[1])
										."<br><a target='blank' href='".genere_url_gmap($row_p->localisation)."'>s'y rendre</a>";
							}
						}
					}
				}
				if (!empty($return)){
					$return = "<h5>Changement de lieu :</h5>$return";
				}
				else {
					$return = "<h5>Aucun changement de lieu.</h5>";
				}
			}
			else {
				$return = "<h5>Aucun changement de lieu.</h5>";
			}
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$return = -1;
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * retourne la liste des secteurs du jour et de la journée(timeDay: matin/aprem)
 * @param idEvent id de l'event
 * @param idDay id du jour celui dans planning_config
 * @param timeDay 1 => matin, 2 => aprem, 3 => soir 8h d'ecart
 * @param planningIdSelected array des planning id deja affectés
 * @param modeVoeux 0 : avec horaire, 1 : mode voeux sans heure juste les periodes matin, aprem, soir
 */
add_action('wp_ajax_nopriv_getListSecteurByDay','ajax_getListSecteurByDay');
add_action('wp_ajax_getListSecteurByDay','ajax_getListSecteurByDay');
function ajax_getListSecteurByDay() {
	global $wpdb;
	global $current_user;
	$return = '<div class="alert alert-info" role="alert">Aucune information de renseignée</div>';
	
	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['idDay']) && !empty($_REQUEST['idDay']) 
	&& isset($_REQUEST['timeDay']) && !empty($_REQUEST['timeDay']) ) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		$idDay = intval(esc_sql($_REQUEST['idDay']));
		$timeDay = intval(esc_sql($_REQUEST['timeDay']));
		$modeVoeux = intval(esc_sql($_REQUEST['modeVoeux']));
		$secteurId = -1;
		$eventData = getEvent($idEvent);

		if (isset($_REQUEST['secteurId']) && !empty($_REQUEST['secteurId']) ){
			$secteurId = intval(esc_sql($_REQUEST['secteurId']));
		}

        switch ($timeDay) {
            case 1:  $operateur = "p.horaire BETWEEN '00:00' AND '11:59'";  break;	// matin
            case 2:  $operateur = "p.horaire BETWEEN '12:00' AND '18:59'";  break; 	// aprem
            case 3:  $operateur = "p.horaire BETWEEN '19:00' AND '24:00'";  break;	// soir
            //case 3:  $operateur = "p.horaire BETWEEN '19:00' AND '24:00' OR p.horaire BETWEEN '00:00' AND '04:59'";  break;	// soir
		}
		// mode complet
		if ($modeVoeux == 0){
			$rqt = 'SELECT p.id, Concat(IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), ""), IFNULL(TIME_FORMAT( p.horaire_fin, " à %H:%i"), ""), " <b>", s.name, "</b>") label
					, IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), "") horaire
					, s.id secteur_id
					, s.name secteur_label
					, s.descriptif
					, s.localisation
					, s.zoom
					, p.quota_min
					, p.quota_max
					, p.auto_lock
					, p.locked
					, (SELECT Count(*) FROM  agenda a 
						INNER JOIN events_inscrit ei ON ei.user_id = a.userId
						WHERE ei.event_periode_id = '.$idPeriode
						.' AND ei.date_unaffect IS NULL
						AND ei.date_delete IS NULL
						AND a.event_periode_id = '.$idPeriode
						.' AND a.planningId = p.id) nb
					FROM secteurs s
					JOIN secteurs_periodes sp ON sp.secteur_id = s.id AND sp.event_periode_id = '.$idPeriode.'
					LEFT JOIN planning p ON  p.secteur = s.id  AND ('.$operateur.' OR p.horaire IS null)
					JOIN planning_config pc ON pc.id = p.jour
					WHERE s.id_event = '.$idEvent.'
					AND  s.is_visible = 1 
					AND s.date_delete IS NULL 
					AND sp.date_delete IS NULL 
					AND p.jour = '.$idDay
					.( $secteurId>=0 ? ' AND s.id='.$secteurId : '').
					' AND pc.event_id = '.$idEvent.
					' AND pc.event_periode_id = '.$idPeriode.
					' AND pc.is_visible = 1
					-- GROUP BY s.name, s.id
					GROUP BY p.id
					ORDER BY p.horaire, s.name ASC'; // réflechire à mettre le "non, aucune dispo en 1er"
			/*
			$rqt2 = 'SELECT p.id, Concat(IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), ""), IFNULL(TIME_FORMAT( p.horaire_fin, " à %H:%i"), ""), " <b>", s.name, "</b>") label
							, IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), "") horaire
							, s.id secteur_id
							, s.name secteur_label
							, s.descriptif
							, s.localisation
							, s.zoom
							, p.quota_min
							, p.quota_max
							, p.auto_lock
							, p.locked
							, (SELECT Count(*) FROM  agenda a, events_inscrit ei
								WHERE ei.event_periode_id = '.$idPeriode
								.' AND ei.user_id = a.userId
								AND ei.date_unaffect IS NULL
								AND ei.date_delete IS NULL
								AND a.event_periode_id = '.$idPeriode
								.' AND a.planningId = p.id) nb
					FROM planning p, secteurs s, planning_config pc
					WHERE s.is_visible = 1 
					AND s.date_delete IS NULL 
					AND p.secteur = s.id 
					AND pc.id = p.jour
					And p.jour = '.$idDay.' AND ('.$operateur.' OR p.horaire IS null)'
					.( $secteurId>=0 ? ' AND s.id='.$secteurId : '').
					' AND pc.event_id = '.$idEvent.
					' AND pc.event_periode_id = '.$idPeriode.
					' AND pc.is_visible = 1
					 ORDER BY p.horaire, s.name ASC'; // réflechire à mettre le "non, aucune dispo en 1er"*/
		}
		// mode voeux
		else{
			$rqt = 'SELECT p.id, Concat(IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), ""), IFNULL(TIME_FORMAT( p.horaire_fin, " à %H:%i"), ""), " <b>", s.name, "</b>") label
				, IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), "") horaire
				, s.id secteur_id
				, s.name secteur_label
				, s.descriptif
				, s.localisation
				, s.zoom
				, p.quota_min
				, p.quota_max
				, p.auto_lock
				, p.locked
				, (SELECT Count(*) FROM  agenda_voeux a, events_inscrit ei, planning_config pc
					WHERE ei.event_periode_id = '.$idPeriode
					.' AND ei.user_id = a.user_id
					AND ei.date_unaffect IS NULL
					AND ei.date_delete IS NULL
					AND a.planning_config_id = pc.id 
					AND pc.event_periode_id = '.$idPeriode
					.' ) nb
				FROM secteurs s
				JOIN secteurs_periodes sp ON sp.secteur_id = s.id AND sp.event_periode_id = '.$idPeriode.'
				LEFT JOIN planning p ON  p.secteur = s.id  AND ('.$operateur.' OR p.horaire IS null)
				JOIN planning_config pc ON pc.id = p.jour
				WHERE s.id_event = '.$idEvent.'
				AND  s.is_visible = 1 
				AND s.date_delete IS NULL 
				AND sp.date_delete IS NULL 
				AND p.jour = '.$idDay
				.( $secteurId>=0 ? ' AND s.id='.$secteurId : '').
				' AND pc.event_id = '.$idEvent.
				' AND pc.event_periode_id = '.$idPeriode.
				' AND pc.is_visible = 1
				-- GROUP BY s.name, s.id
				GROUP BY p.id
				ORDER BY p.horaire, s.name ASC'; // réflechire à mettre le "non, aucune dispo en 1er"
			/*
			$rqt = 'SELECT DISTINCT s.id, s.name label
							, s.name secteur_label
							, s.descriptif
							, s.localisation
							, s.zoom
							, pc.id planning_config
							, (SELECT Count(*) FROM  agenda_voeux a, events_inscrit ei
								WHERE ei.event_periode_id = '.$idPeriode
								.' AND ei.user_id = a.user_id
								AND ei.date_unaffect IS NULL
								AND ei.date_delete IS NULL
								AND a.planning_config_id = pc.id) nb
					FROM planning p, secteurs s, planning_config pc
					WHERE s.is_visible = 1 
					AND s.date_delete IS NULL 
					AND p.secteur = s.id 
					AND pc.id = p.jour
					And p.jour = '.$idDay.' AND ('.$operateur.' OR p.horaire IS null)'
					.( $secteurId>=0 ? ' AND s.id='.$secteurId : '').
					' AND pc.event_id = '.$idEvent.
					' AND pc.event_periode_id = '.$idPeriode.
					' AND pc.is_visible = 1
					ORDER BY s.name ASC'; // réflechire à mettre le "non, aucune dispo en 1er"*/
		}

        $ListSecteur = $wpdb->get_results($rqt );
		if ($ListSecteur!= null){
			$return = "";
			$planningIdSelected = array();
			if (isset($_REQUEST['planningIdSelected']) && !empty($_REQUEST['planningIdSelected']) ) {
				$planningIdSelected = array_values((array) $_REQUEST['planningIdSelected']); // [V2] (array) : PHP 8
			}
			foreach ($ListSecteur as $row) {
				$loc = (empty($row->localisation) ? "[]" : $row->localisation);
				$zoom = (empty($row->zoom) ? "13" : $row->zoom);

				$hasLocDiff = false;
				// recherche s'il y a une localisation spécifique sur le jour
				// -------------------------------------------------------------------------------------
				$rqtSecteurGPS_pc = "SELECT gps.localisation, gps.zoom
									FROM secteur_gps_planning_config gps
									WHERE gps.secteur_id = ".($modeVoeux == 0 ? $row->secteur_id : $row->id)
									." AND gps.planning_config_id = $idDay
									";
				$rowSecteurGPS_pc = $wpdb->get_row($rqtSecteurGPS_pc);
				if ($rowSecteurGPS_pc!= null){
					$loc = (empty($rowSecteurGPS_pc->localisation) ? "[]" : $rowSecteurGPS_pc->localisation);
					$zoom = (empty($rowSecteurGPS_pc->zoom) ? "13" : $rowSecteurGPS_pc->zoom);
					$hasLocDiff = true;
				}
				// Pour Agenda uniquement : recherche s'il y a une localisation spécifique sur le planning (heure)
				// -------------------------------------------------------------------------------------
				if ($modeVoeux == 0){
					$rqtSecteurGPS_p = "SELECT gps.localisation, gps.zoom
										FROM secteur_gps_planning gps
										WHERE gps.secteur_id = $row->secteur_id
										AND gps.planning_id = $row->id
										";
					$rowSecteurGPS_p = $wpdb->get_row($rqtSecteurGPS_p);
					if ($rowSecteurGPS_p!= null){
						$loc = (empty($rowSecteurGPS_p->localisation) ? "[]" : $rowSecteurGPS_p->localisation);
						$zoom = (empty($rowSecteurGPS_p->zoom) ? "13" : $rowSecteurGPS_p->zoom);
						$hasLocDiff = true;
					}
				}

				$map = '<span class="pointer" >
							<i class="fa-solid fa-map-location-dot '.($hasLocDiff ? 'text-warning' : '' )
								.'" onclick="showZoneDescMapOnSelecteurSecteur(this, 0, \''
											.Config_planif_event::__PREFIX_COMPOSANT_MODAL_ADD_MISSION.'\');"></i>
							&nbsp; 
							<i class="fa-solid fa-circle-info" onclick="showZoneDescMapOnSelecteurSecteur(this, 1, \''
												.Config_planif_event::__PREFIX_COMPOSANT_MODAL_ADD_MISSION.'\');"></i>
						</span>&nbsp; &nbsp; ';
				$start = '<li class="btn list-group-item list-group-item-action align-items-center " 
							 data-id='.$row->id.' 
							 data-desc="'.nl2br_html(esc_html($row->descriptif)).'"
							 data-loc-event="'.esc_html($eventData->localisation).'"
							 data-loc="'.$loc.'"
							 data-zoom="'.$zoom.'"
							 data-time="'.$row->horaire.'"
							 data-secteur="'.$row->secteur_label.'" >'.$map.'&nbsp; ';
				$end = '';
				// mode complet
				if ($modeVoeux == 0){
					// gestion du Verroux si pas admin dans le cas des updates
					if (intval($row->locked) > 0 ){
						$end = '<span class="badge text-bg-success float-end">Complet</span>';
					}
					if (intval($row->locked) > 0 
						&& !isAdminEvent($current_user->ID, $idEvent) 
						&& !isCreatorEvent($current_user->ID, $idEvent)
						&& !in_array($row->id, $planningIdSelected) 
						
					){
						$start = '<li class="btn list-group-item list-group-item-action align-items-center disabled" aria-disabled="true"
									data-id='.$row->id.' 
									data-desc="'.nl2br_html(esc_html($row->descriptif)).'"
							 		data-loc-event="'.esc_html($eventData->localisation).'"
									data-loc="'.$row->localisation.'"
									data-zoom="'.$zoom.'"
									data-time="'.$row->horaire.'"
									data-secteur="'.$row->secteur_label.'" >'.$map.' &nbsp;&nbsp;&nbsp;';
					}
					// on rajoute  le input pour le user qui a cocher (deja inscrit ds le secteur) et pour ladmin et responsable
					else{
						$start .= '<input type="checkbox"  id="cb'.$row->id.'" value="'.$row->id.'" ' 
									.(in_array($row->id, $planningIdSelected) ? 'checked' : '');
						$__event_periode = getDataEventPeriode($idEvent, $idPeriode);
						if (!empty($__event_periode) && $__event_periode->is_multi_time == 1){
							$start .= ' >';
						}
						else{
							$start .=' onchange="desableInSameTime(this)" >';
						}
					}
					// gestion des quotas
					$end .= "<br><span class='badge text-bg-info'>Inscrit: $row->nb</span>&nbsp;&nbsp;";
					if ($row->quota_max > 0){
						if ($row->auto_lock == 1){
							$end .= '<div class="float-end"><span class="badge text-bg-warning">Au plus: '.$row->quota_max.'</span>';
							$end .= '&nbsp;Dépassement avec verrou';
						}
						else{
							$end .= '<div class="float-end"><span class="badge text-bg-dark">Au plus: '.$row->quota_max.'</span>';
							$end .= '&nbsp;Dépassement autorisé';
						}
						$end .= '</div>';
					}
					if ($row->quota_min > 0){
						$end .= '<div class="float-end"><span class="badge text-bg-secondary">Au moins: '.$row->quota_min.'</span>&nbsp;&nbsp;</div>';
					}
				}
				else{
					$start .= '<input type="checkbox"  id="cb'.$row->id.'" value="'.$row->id.'" '
								.(in_array($row->id, $planningIdSelected) ? 'checked' : '').' >';
				}

				$return .= $start.'	  <span class="list-group-item-text"><i class="fa fa-fw"></i> '.$row->label
									.'</span>'
									.$end.
								'
							</li>';
			}
		}
    }
    echo '<ul id="listAffectation" class="list-group  list-group-flush text-start text-break">'.$return.'</ul>';
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
    =============================================================================
            AJAX Gestion du dorit à limage
            fichier : Certification.php admin_agenda_beneole admin_ficheBenevole
    =============================================================================
 */

 add_action('wp_ajax_getHTMLCertification','ajax_getHTMLCertification');
 function ajax_getHTMLCertification(){
	global $current_user;
	$idEvent = 0;
	$event_periode_id = 0;

	if ( isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) 
	&& isset($_REQUEST['idp']) && !empty($_REQUEST['idp'])
	){
		$idEvent 		  = intval(esc_sql($_REQUEST['ide']));
		$event_periode_id = intval(esc_sql($_REQUEST['idp']));
		$isAdminEvent 	  = isAdminEvent( $current_user->ID , $idEvent);
		$isCreatorEvent   = isCreatorEvent($current_user->ID , $idEvent) ;
		if ( isset($_REQUEST['idbenevole']) && !empty($_REQUEST['idbenevole']) 
			&& ($isAdminEvent || $isCreatorEvent)
		){
			$user_id = intval($_REQUEST['idbenevole']) ;
			include PE_THEME_DIR . '/views/components/certification_a_valider.php';
		}
		else{
			include PE_THEME_DIR . '/views/components/certification.php';
		}
	}
	wp_die(); // Important pour terminer l'exécution du script AJAX
 }
 




/**
 * mie a jour la table certification remplis par le benevoles
 */
 add_action('wp_ajax_BDD_Certification','ajax_BDD_Certification');
 function ajax_BDD_Certification() {
	 global $current_user;
	 global $wpdb;
	 $return 	= -1; // tout est nok
	 $idPeriode  = null;
	 $user_id   	= null;
	 $isUserConnected = null;
	 // champs pour l'attestation
	 $user_name = "";
	 $user_prenom = "";
	 $user_email = "";
	 $user_adresse = "";
	 $user_cp = "";
	 $user_ville = "";
	 $date_naiss = "";
	 $ville_naiss = "";
	 $nationalite = "";
	 $date_create = "";
	 $isOk = false;
	 $code_authentification = null;
 
	 // les champs pour authentifier le user
	 //----------------------------------------------------
	 $isUserConnected = !empty($current_user) || !empty($current_user->ID);
	 if( $isUserConnected ){
		 $user_id 	= $current_user->ID;
		 $user_info = get_userdata($current_user->ID);
		 $user_name = $user_info->last_name;
		 $user_prenom = $user_info->first_name;
	 }
	 // les autres champs pour l'attestation
	 //----------------------------------------------------
	 if ( $isUserConnected 
		 && isset($_REQUEST['ide']) && !empty($_REQUEST['ide'])
		 && isset($_REQUEST['idp']) && !empty($_REQUEST['idp'])
		 && isset($_REQUEST['user_adresse']) && !empty($_REQUEST['user_adresse'])
		 && isset($_REQUEST['user_cp']) && !empty($_REQUEST['user_cp'])
		 && isset($_REQUEST['user_ville']) && !empty($_REQUEST['user_ville']) 
		 && isset($_REQUEST['date_naiss']) && !empty($_REQUEST['date_naiss'])
		 && isset($_REQUEST['ville_naiss']) && !empty($_REQUEST['ville_naiss'])
		 && isset($_REQUEST['nationalite']) && !empty($_REQUEST['nationalite'])
		 && isset($_REQUEST['time_send']) && !empty($_REQUEST['time_send'])
	  ){
		 $idEvent 		= intval(esc_sql($_REQUEST['ide']));
		 $idPeriode 	= intval(esc_sql($_REQUEST['idp']));
		 $user_adresse 	= (esc_sql($_REQUEST['user_adresse']));
		 $user_cp 		= intval(esc_sql($_REQUEST['user_cp']));
		 $user_ville 	= (esc_sql($_REQUEST['user_ville']));
		 $ville_naiss 	= (esc_sql($_REQUEST['ville_naiss']));
		 $date_naiss 	= (esc_sql($_REQUEST['date_naiss']));
		 if (!empty($date_naiss)){ // sinon 1900
			 $date_naiss = strtotime($date_naiss);
			 $date_naiss = date('Y-m-d',($date_naiss));
		 }
 
		 $date_start = (esc_sql($_REQUEST['date_start']));
		 if (!empty($date_start)){ // sinon 1900
			 $date_start = strtotime($date_start);
			 $date_start = date('Y-m-d',($date_start));
		 }
		 $date_end 	= (esc_sql($_REQUEST['date_end']));
		 if (!empty($date_end)){ // sinon 1900
			 $date_end = strtotime($date_end);
			 $date_end = date('Y-m-d',($date_end));
		 }
		 $supplement = (esc_sql($_REQUEST['supplement']));
		 $qt_hebdo 	= str_is_time(esc_sql($_REQUEST['qt_hebdo']));
		 $qt_tt 	= str_is_time(esc_sql($_REQUEST['qt_tt']));
 
		 $nationalite = (esc_sql($_REQUEST['nationalite']));
		 // on prend le tmeps du user (décalage horaire)
		 $date_create = (esc_sql($_REQUEST['time_send']));
		 $date_create = strtotime($date_create);
		 $date_create = date('Y-m-d H:i:s',($date_create));
 
		 // Désactiver l'affichage des erreurs SQL
		 $wpdb->hide_errors();
		 if ($user_cp > 999 && !empty($date_naiss) &&  !empty($date_create)
		 && isInscritOfPeriodeEvent($user_id, $idEvent, $idPeriode)  ){
			 try{
				 $wpdb->query( "START TRANSACTION" );
				 //$currDate = new datetime('NOW');
				 //$currDate = $currDate->format('Y-m-d-H-i-s');
				 $code_authentification = generateUniquePassword(6);
				 $nbLignRet  = $wpdb->insert( "certification"
											 , array('user_id' 			=> $user_id, 
													 'event_periode_id' => $idPeriode, 
													 'date_create' 		=> $date_create, 
													 'code_authentification' => $code_authentification, 
													 'user_adresse' 	=> $user_adresse, 
													 'user_cp' 			=> $user_cp, 
													 'user_ville' 		=> $user_ville, 
													 'date_naiss' 		=> $date_naiss, 
													 'ville_naiss' 		=> $ville_naiss, 
													 'nationalite' 		=> $nationalite, 
													 'date_start'		=> $date_start, 
													 'date_end'			=> $date_end, 
													 'fonctions'		=> $supplement, 
													 'h_hebdo'			=> $qt_hebdo, 
													 'h_total'			=> $qt_tt
													 )
											 );
				 if ($nbLignRet != 1){
					 $wpdb->last_error = "";
					 // udpate alors 	 	  
					 $nbLignRet  = $wpdb->update( "certification"
										 , array('date_create' 		=> $date_create, 
										 		 'date_validate' => null, 
												 'user_adresse' 	=> $user_adresse, 
												 'user_cp' 			=> $user_cp, 
												 'user_ville' 		=> $user_ville, 
												 'date_naiss' 		=> $date_naiss, 
												 'ville_naiss' 		=> $ville_naiss, 
												 'nationalite' 		=> $nationalite, 
												 'date_start'		=> $date_start, 
												 'date_end'			=> $date_end, 
												 'fonctions'		=> $supplement, 
												 'h_hebdo'			=> $qt_hebdo, 
												 'h_total'			=> $qt_tt
												 )
										 , array('user_id' 			=> $user_id, 
												 'event_periode_id' => $idPeriode
												 )
									 );
					 if ($nbLignRet != 1){
						 $return = -1;
						 $wpdb->query( "ROLLBACK" );
					 }
					 else{
						$isOk = true;
						$wpdb->query( "COMMIT" );
					 }
				 }
				 else{
					$isOk = true;
					$wpdb->query( "COMMIT" );
				 }
			 } catch (Exception $ex) {
				 //var_dump($ex->getMessage());
				 // Error occured, don't save any changes
				 $wpdb->query( "ROLLBACK" );
			 }
		 }
	 }
	 if ($isOk){
		$return = $code_authentification ;
		// notification par emai
		$listAdminId = getListCreatorAdmin($idEvent);
		foreach ($listAdminId as $benevoleResp) {
			sendEmailNotifCertification($user_id, $benevoleResp->user_id, $idEvent, $idPeriode);
		}
		// notification dans la table
		
		try {
			$wpdb->insert( "certification_notif"
						, array('user_id' 		    => $user_id, 
								'event_periode_id' => $idPeriode, 
								'date_create' 	   => $date_create, 
								)
						);
		} catch (\Throwable $th) {
		}
	 }
	 echo $return;
	 // Réactiver l'affichage des erreurs SQL après l'opération
	 $wpdb->show_errors();
	 wp_die(); // Important pour terminer l'exécution du script AJAX
 }



/**
 * cette fonction fait Update:
 * - organisme : nom et statu
 * - personne en charge de la certif : nom
 * - la certif de la personne
 */
 add_action('wp_ajax_BDD_Certification_valider','ajax_BDD_Certification_valider');
 function ajax_BDD_Certification_valider() {
	 global $current_user;
	 global $wpdb;
	 $return 	= -1; // tout est nok
	 $idPeriode = null;
	 $user_id   = null;
	 $date_validate = "";
	 $certif_resp_id = 0;
	 $isOk = true;
 
	 // les champs nécessaire
	 //----------------------------------------------------
	 if ( isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
		 && isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])
		 && isset($_REQUEST['idu']) && !empty($_REQUEST['idu'])
	 ){
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
		$user_id   = intval(esc_sql($_REQUEST['idu']));

		// les champs pour le resp de la certif
		//----------------------------------------------------
		if ( isset($_REQUEST['certif_rep_is_update']) && !empty($_REQUEST['certif_rep_is_update']) ) {
			$certif_resp_id = ajax_BDD_saveConfigCertification( true);
		}
		// sinon on prend le dernier en date
		else{
			$certif_resp_id = getDataCertifResponsable($idPeriode);
			if (is_object($certif_resp_id) ){
				$certif_resp_id = $certif_resp_id ->id;
			}
		}

		
		// les champs pour l'organsime
		//----------------------------------------------------
		if ( isset($_REQUEST['orga_is_update']) && !empty($_REQUEST['orga_is_update']) ) {
			$name_orga = (esc_sql($_REQUEST['name_orga']));
			$stat_orga = (esc_sql($_REQUEST['stat_orga']));
			saveOrganisme($idEvent, $idPeriode, $current_user->ID, $name_orga, $stat_orga);
		}

		// les champs pour l'attestation
		//----------------------------------------------------
		if ( !empty($certif_resp_id)
			&& isset($_REQUEST['date_start']) && !empty($_REQUEST['date_start'])
			&& isset($_REQUEST['date_end']) 
			&& isset($_REQUEST['supplement']) 
			&& isset($_REQUEST['qt_hebdo'])
			&& isset($_REQUEST['qt_tt'])
			&& isset($_REQUEST['time_valid']) && !empty($_REQUEST['time_valid'])
		){
			$date_start = (esc_sql($_REQUEST['date_start']));
			if (!empty($date_start)){ // sinon 1900
				$date_start = strtotime($date_start);
				$date_start = date('Y-m-d',($date_start));
			}
			$date_end 	= (esc_sql($_REQUEST['date_end']));
			if (!empty($date_end)){ // sinon 1900
				$date_end = strtotime($date_end);
				$date_end = date('Y-m-d',($date_end));
			}
			$supplement= (esc_sql($_REQUEST['supplement']));
			$qt_hebdo 	= str_is_time(esc_sql($_REQUEST['qt_hebdo']));
			$qt_tt 	= str_is_time(esc_sql($_REQUEST['qt_tt']));

			// on prend le tmeps du user (décalage horaire)
			$date_validate = (esc_sql($_REQUEST['time_valid']));
			$date_validate = strtotime($date_validate);
			$date_validate = date('Y-m-d H:i:s',($date_validate));

			// Désactiver l'affichage des erreurs SQL
			$wpdb->hide_errors();
			if ( !empty($date_validate) 
				&& (isCreatorEvent($current_user->ID, $idEvent) 
					|| isAdminEvent( $current_user->ID, $idEvent)) 
			){
				try{
				$wpdb->query( "START TRANSACTION" );
				$wpdb->last_error = "";
				// udpate alors 	 	  
				$nbLignRet  = $wpdb->update( "certification"
									, array('date_validate' => $date_validate, 
											'date_start'	=> $date_start, 
											'date_end'		=> $date_end, 
											'fonctions'		=> $supplement, 
											'h_hebdo'		=> $qt_hebdo, 
											'h_total'		=> $qt_tt,
											'certif_resp_id'=> $certif_resp_id
											)
									, array('user_id' 			=> $user_id, 
											'event_periode_id' 	=> $idPeriode
											)
								);
				if ($nbLignRet != 1){
					$return = -1;
					$wpdb->query( "ROLLBACK" );
				}
				else{
					$return = $date_validate ;
					$isOk = true;
					$wpdb->query( "COMMIT" );
				}
				} catch (Exception $ex) {
					//var_dump($ex->getMessage());
					// Error occured, don't save any changes
					$wpdb->query( "ROLLBACK" );
				}
			}
		}
	 }

	 if ($isOk){
		// notification par emai du benevol concerné
		$listAdminId = getListCreatorAdmin($idEvent);
		sendEmailNotifCertificationValider($user_id, $idEvent, $idPeriode);

		// suppression notification dans la table
		
		try {
			$wpdb->delete( "certification_notif"
						, array('user_id' 		   => $user_id, 
								'event_periode_id' => $idPeriode
								)
						);
		} catch (\Throwable $th) {
		}
	 }
	 echo $return;
	 // Réactiver l'affichage des erreurs SQL après l'opération
	 $wpdb->show_errors();
	 wp_die(); // Important pour terminer l'exécution du script AJAX
 }
 
 
 




/**
    =============================================================================
            AJAX Gestion du dorit à limage
            fichier : droit_image.php
    =============================================================================
 */

add_action('wp_ajax_getHTMLDroitImage','ajax_getHTMLDroitImage');
function ajax_getHTMLDroitImage(){
	$event_periode_id = 0;
	$idEvent = 0;
	if ( isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ){
		$idEvent = intval(esc_sql($_REQUEST['ide']));
	}
	if ( isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ){
		$event_periode_id = intval(esc_sql($_REQUEST['idp']));
	}
	include PE_THEME_DIR . '/views/components/droit_image.php';
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * @return -1 : erreur BDD,
 * 		   -2 : erreur faux email, 
 * 		   0  : code envoyé
 */
//add_action('wp_ajax_nopriv_sendCodeSign','ajax_sendCodeSign');
add_action('wp_ajax_sendCodeSign','ajax_sendCodeSign');
function ajax_sendCodeSign() {
	global $current_user;
	global $wpdb;
	$return 	= -1; // tout est nok
	$idUser 	= null;
	$user_email = "";
	$idPeriode 	= null;
	$codeSign 	= null;
	//user posted variables
	$from = "contact@planifevent.fr"; //get_option('admin_email'); // [V2] on retire l'adresse perso avant la publication sur github
	unset($headers);
	$headers = []; 
	$user_info = null;
	$firstname = "";
	$lastname = "";
	$time_user = null;
	$time_user_for_mail = null;
	$cc = [];
	$subject = "Signature droit image";
	$message = "\nVoici le code pour certifier la signature du droit à l'image : ";
	$verifEmail = true;

	if ( !empty($current_user) && !empty($current_user->ID)){
		$idUser = $current_user->ID;
		$user_info = get_userdata( $idUser );
		$firstname = ucwords((string) $user_info->first_name);
		$lastname = strtoupper((string) $user_info->last_name);
	}
	if ( isset($_REQUEST['user_email']) && !empty($_REQUEST['user_email']) ){
		$user_email = esc_sql($_REQUEST['user_email']);
	}
	if ( isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ){
		$idPeriode 	= intval(esc_sql($_REQUEST['idp']));
	}
	if ( isset($_REQUEST['timeU']) && !empty($_REQUEST['timeU']) ){
		$date_str = (esc_sql($_REQUEST['timeU']));
		$date_str = strtotime($date_str);
		$time_user = date('Y-m-d H:i:s',($date_str));
		$time_user_for_mail = date('d-m-Y à H:i:s',($date_str));
	}
	else{
		$today 		= new datetime('NOW');
		$time_user 	= $today->format('Y-m-d H:i:s');
		$time_user_for_mail = $today->format('d-m-Y à H:i:s');
	}
	//  controle des emails=
	$user_email = strtolower(ft_str_suppr_acc_car_spec_email(esc_html($user_email), ""));
	$verifEmail &= is_string(filter_var($user_email, FILTER_VALIDATE_EMAIL)); //&& !ft_is_temp_mail($e);

	if ( $verifEmail && !empty($idPeriode) ){
		// Start Transaction
		try{
			//$wpdb->query( "SET auto_commit = 0" );
			$wpdb->query( "START TRANSACTION" );
			//$wpdb->query("BEGIN;");
			// gestion du code
			//---------------------------------
			// suppression des anciens codes
			$rqt = "DELETE FROM droit_image_sign
					WHERE event_periode_id = $idPeriode
					AND TIMESTAMPDIFF(MINUTE, code_sign_send_datetime, NOW()) >= 60
					AND code_sign_valide_datetime IS NULL";
			$return = $wpdb->get_row($rqt);
			if ($return >=0 || empty($return)){ // ou null
				$wpdb->query( "COMMIT" );
			}
			else{
				$wpdb->query( "ROLLBACK" );
				$return = -1; // tout est nok
			}
			// nouveau code
			$codeSignIsUnique = False;
			while($codeSignIsUnique == False){
				$codeSign = random_int(10000000, 99999999);
				$rqt = "SELECT id
						FROM droit_image_sign
						WHERE code_sign_send = $codeSign";
				
				$data = $wpdb->get_results($rqt);
				if ( $data == null){
					$codeSignIsUnique = True;
				}
			}
			$nbLignRet  = $wpdb->insert( "droit_image_sign"
										, array('user_id' 			=> $idUser, 
												'user_email' 		=> $user_email, 
												'event_periode_id' => $idPeriode, 
												'code_sign_send'	=> $codeSign, 
												'code_sign_send_datetime'=> $time_user)
										);
			//if ($nbLignRet > 0){  // exclue car si c'est le meme nom donc 0 changement, 0 ligne retournée
				//$wpdb->update( "export_secteurs", array( 'num_feuille' => $pageExcel, 'ligne_cell' => $cellExcel)
				//                                , array( 'secteur_id' => $idSecteur ));
			//}

			$messageHTML = '<html >
			<body>
				<table>
				<tr>
					<td style="vertical-align: top;">
					<!--img alt="Logo Planif Event" src="data:image/png;base64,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"/-->
					<img alt="Planif Event"  src="cid:logo" />
					</td>
					<td>
						<H2 style="">Code signature d’autorisation d’exploitation de droit à l’image</H2>
						<H3 style="color: #FFB412;">Bonjour '.$firstname.' '.$lastname.',</H3>
						<span style=";font-size:18px !important;">'
						.$message."<b>".$codeSign."</b>. 
						<br>Votre code est valable pour <b>5 min.</b> 
						<br>Votre demande date du : ".$time_user_for_mail
						.'
						<br><br><b><a href="https://planifevent.fr/wp-login.php/">Se connecter à mon compte</a></b>
						<br>À bientôt,
						<br>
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
			$headers[]= "MIME-Version: 1.0" . "\n";
			$headers[]= "Content-type: text/html; charset=UTF-8" . "\n";
			$headers[]= "X-Priority: 1 (Higuest)\n";
			$headers[]= "X-MSMail-Priority: High\n";
			$headers[]= "Importance: High\n";

			$headers[] = "From: $from";
			//$headers[] = "Reply-To: $email[0]";
			$headers[] = "Cci: ".strtolower(ft_str_suppr_acc_car_spec_email(esc_html($from), ""));

			//Here put your Validation and send mail
			$sent = wp_mail($user_email, ($subject), $messageHTML, $headers);
			if ($sent == False){
				// Bouchon =>  
				/*$return = 0; 
				$wpdb->query( "COMMIT" );*/
				$return = -2;
				$wpdb->query( "ROLLBACK" );
			}
			else{
				$return = 0 ;
				$wpdb->query( "COMMIT" );
			}
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
			$return = -1 ;
		}
	}
	else{
		$return 	= -2; // email invalide
	}

	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}

/**
 * @return 	-1 : erreur BDD,
 * 			-2 : code sign deja validé,
 * 			-3 : erreur saisie
 * 		   	-4 : code sign plus valide, 
 * 		   	 0 : code signe invalide
 * 		   	 1 : droit image signé
 */
//add_action('wp_ajax_nopriv_validerDroitImage','ajax_validerDroitImage');
add_action('wp_ajax_validerDroitImage','ajax_validerDroitImage');
function ajax_validerDroitImage() {
	global $current_user;
	global $wpdb;
	$return 	= -1; // tout est nok
	$code_sign  = null;
	$idPeriode  = null;
	$user_id   	= null;
	$user_email = null;
	$isUserConnected = null;
	// champs pour l'attestation
	$user_name = "";
	$user_prenom = "";
	$user_email = "";
	$user_adresse = "";
	$user_cp = "";
	$user_ville = "";
	$date_naiss = "";
	$ville_naiss = "";
	$nationalite = "";
	$ville_sign = "";
	$time_sign = "";

	// les champs pour authentifier le user
	//----------------------------------------------------
	$isUserConnected = !empty($current_user) || !empty($current_user->ID);
	if( $isUserConnected ){
		$user_id 	= $current_user->ID;
		$user_info 	= get_userdata($current_user->ID);
		$user_name 	= $user_info->last_name;
		$user_prenom = $user_info->first_name;
		$user_email = $user_info->user_email;
	}
	/*else{
		if ( isset($_REQUEST['user_email']) && !empty($_REQUEST['user_email']) ){
			// [V2] corrigé : l'ancien intval() transformait l'e-mail en 0 (signature hors connexion jamais retrouvée)
			$user_email 	= sanitize_email(wp_unslash((string) $_REQUEST['user_email']));
		}
		if ( isset($_REQUEST['user_name']) && !empty($_REQUEST['user_name']) ){
			$user_name 	= intval(esc_sql($_REQUEST['user_name']));
		}
		if ( isset($_REQUEST['user_prenom']) && !empty($_REQUEST['user_prenom']) ){
			$user_prenom 	= intval(esc_sql($_REQUEST['user_prenom']));
		}
	}*/

	// les autres champs pour l'attestation
	//----------------------------------------------------
	if ( $isUserConnected 
		&& isset($_REQUEST['ide']) && !empty($_REQUEST['ide'])
		&& isset($_REQUEST['idp']) && !empty($_REQUEST['idp'])
		&& isset($_REQUEST['code_sign']) && !empty($_REQUEST['code_sign'])
		&& isset($_REQUEST['user_adresse']) && !empty($_REQUEST['user_adresse'])
		&& isset($_REQUEST['user_cp']) && !empty($_REQUEST['user_cp'])
		&& isset($_REQUEST['user_ville']) && !empty($_REQUEST['user_ville']) 
		&& isset($_REQUEST['date_naiss']) && !empty($_REQUEST['date_naiss'])
		&& isset($_REQUEST['ville_naiss']) && !empty($_REQUEST['ville_naiss'])
		&& isset($_REQUEST['nationalite']) && !empty($_REQUEST['nationalite'])
		&& isset($_REQUEST['ville_sign']) && !empty($_REQUEST['ville_sign'])
		&& isset($_REQUEST['time_sign']) && !empty($_REQUEST['time_sign'])
	 ){
		$idEvent 		= intval(esc_sql($_REQUEST['ide']));
		$idPeriode 		= intval(esc_sql($_REQUEST['idp']));
		$code_sign 		= intval(esc_sql($_REQUEST['code_sign']));
		$user_adresse 	= (esc_sql($_REQUEST['user_adresse']));
		$user_cp 		= intval(esc_sql($_REQUEST['user_cp']));
		$user_ville 	= (esc_sql($_REQUEST['user_ville']));
		$date_naiss = (esc_sql($_REQUEST['date_naiss']));
		$date_naiss = strtotime($date_naiss);
		$date_naiss = date('Y-m-d',($date_naiss));

		$ville_naiss 	= (esc_sql($_REQUEST['ville_naiss']));
		$nationalite 	= (esc_sql($_REQUEST['nationalite']));
		$ville_sign 	= (esc_sql($_REQUEST['ville_sign']));
		// on prend le tmeps du user (décalage horaire)
		$time_sign = (esc_sql($_REQUEST['time_sign']));
		$time_sign = strtotime($time_sign);
		$time_sign = date('Y-m-d H:i:s',($time_sign));

		if ($user_cp > 999 && !empty($date_naiss) &&  !empty($time_sign) ){
			$rqt  = "SELECT (CASE
								WHEN code_sign_valide_datetime IS NOT NULL THEN -2
								WHEN TIMESTAMPDIFF(MINUTE, code_sign_send_datetime, %s) <= 7 THEN 1
								ELSE -4
							END) as etat
					FROM droit_image_sign
					WHERE code_sign_send = %d
					AND event_periode_id = %d";
			$args = [$time_sign, $code_sign, $idPeriode];
			// s'il est connecte on fait avec son id sinon avec son email
			// peut import s'il utulise un email diff de son compte
			if( $isUserConnected ){
				$rqt  .= " AND user_id = %d";
				$args[] = (int) $user_id;
			}
			else{
				$rqt  .= " AND user_email = %s";
				$args[] = (string) $user_email;
			}
			// [V2] requête préparée (date et e-mail venaient du formulaire)
			$data = $wpdb->get_row($wpdb->prepare($rqt, ...$args));
			$return = intval($data->etat);

			// si == 1 alors on signe
			//----------------------------------
			if ($return == 1){
				// Start Transaction
				try{
					//$wpdb->query( "SET auto_commit = 0" );
					$wpdb->query( "START TRANSACTION" );
					$nbLignRet  = -1;
					if( $isUserConnected ){
						$nbLignRet  = $wpdb->update( "droit_image_sign"
												, array('code_sign_valide_datetime'=> $time_sign)
												, array('user_id' 			=> $user_id, 
														'event_periode_id'  => $idPeriode, 
														'code_sign_send'	=> $code_sign)
												);
					}
					/*else{
						$nbLignRet  = $wpdb->update( "droit_image_sign"
												, array('code_sign_valide_datetime'=> $today)
												, array('user_email' 		=> $user_email, 
														'event_periode_id'  => $idPeriode, 
														'code_sign_send'	=> $code_sign)
												);
					}*/
					if ($nbLignRet != 1){
						$return = -1;
						$wpdb->query( "ROLLBACK" );
					}
					else{
						// on check s'il est inscrit
						// si vide alors c'est un nouveau planning pour une nouvelle periode
						$isInscritOfPeriode = isInscritOfPeriodeEvent($user_id,  $idEvent,  $idPeriode);
						if ($isInscritOfPeriode == false){
							applyInscriptionByManagerOfPeriodeEvent($user_id, $idEvent, $idPeriode);
						}
						
						// user_id 	event_periode_id 	user_name 	user_prenom 	
						$DIS_id = $wpdb->get_row("SELECT id
													FROM droit_image_sign
													WHERE user_id = $user_id
													AND event_periode_id = $idPeriode
													AND code_sign_send = $code_sign
													AND code_sign_valide_datetime IS NOT NULL
												")->id; 	 	 	 	 	 	  
						$nbLignRet  = $wpdb->insert( "droit_image"
													, array('user_id' 			=> $user_id, 
															'event_periode_id' 	=> $idPeriode, 
															'user_adresse' 		=> $user_adresse, 
															'user_cp' 			=> $user_cp, 
															'user_ville' 		=> $user_ville, 
															'date_naiss' 		=> $date_naiss, 
															'ville_naiss' 		=> $ville_naiss, 
															'nationalite' 		=> $nationalite, 
															'ville_sign'		=> $ville_sign, 
															'droit_image_sign_id'=> intval($DIS_id))
													);
						if ($nbLignRet != 1){
							// udpate alors 	 	  
							$nbLignRet  = $wpdb->update( "droit_image"
												, array('user_adresse' 		=> $user_adresse, 
														'user_cp' 			=> $user_cp, 
														'user_ville' 		=> $user_ville, 
														'date_naiss' 		=> $date_naiss, 
														'ville_naiss' 		=> $ville_naiss, 
														'nationalite' 		=> $nationalite, 
														'ville_sign'		=> $ville_sign)
												, array('user_id' 			=> $user_id, 
														'event_periode_id' 	=> $idPeriode, 
														'droit_image_sign_id'=> intval($DIS_id))
											);
							if ($nbLignRet != 1){
								$return = -1;
								$wpdb->query( "ROLLBACK" );
							}
							else{
								$return = 1 ;
								$wpdb->query( "COMMIT" );
							}
						}
						else{
							$return = 1 ;
							$wpdb->query( "COMMIT" );
						}
					}
				} catch (Exception $ex) {
					//var_dump($ex->getMessage());
					// Error occured, don't save any changes
					$wpdb->query( "ROLLBACK" );
					$return = -1;
				}
			}
		} // controle CP et Date
		else{
			$return 	= -3; // erreur saisie
		}
	}

	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


add_action('wp_ajax_pdf_droitImage','ajax_pdf_droitImage');
function ajax_pdf_droitImage() {
	global $wpdb;
	global $current_user;
	$return 	= -1; // tout est nok
	$isManager 	= false;
	$dataDI 	= null;
	$dataDI		= null;
	$idEvent 	= null;
	$idPeriode 	= null;
	$idbenevole = null;
	
	if (isset($_REQUEST['ide']) && !empty($_REQUEST['ide']) ) {
		$idEvent = intval(esc_sql($_REQUEST['ide']));
	}
	if (isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ) {
		$idPeriode = intval(esc_sql($_REQUEST['idp']));
	}
	if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ) {
		$idbenevole = intval(esc_sql($_REQUEST['id']));
	}

	// le benevole est bien inscrit
	if ( !empty($idEvent) && !empty($idPeriode) && !empty(getEventCurentUser($idEvent)) ){
		// le user courant
		if ( $idbenevole == $current_user->ID 
		// ou s'il est manager
		|| isResponsableSecteur($current_user->ID, $idEvent, $idPeriode)
		|| isAdminEvent( $current_user->ID, $idEvent) 
		|| isCreatorEvent($current_user->ID, $idEvent)  )
		{
			// recuperer prenom et nom
			$user_info   = get_userdata( $idbenevole );
			$firstname   = ucwords((string) $user_info->first_name);
			$lastname    = strtoupper((string) $user_info->last_name);
			// recuperer les données event & periode
			$dataEvent   = getEvent($idEvent);
			$dataPeriode = getEventPeriode($idEvent, $idPeriode);

			// recuperer la date de sign
			$dataDIS = $wpdb->get_row("SELECT id, code_sign_valide_datetime, code_sign_send
										FROM droit_image_sign
										WHERE user_id = $idbenevole
										AND event_periode_id = $idPeriode
										AND code_sign_valide_datetime IS NOT NULL
										ORDER BY code_sign_valide_datetime DESC
									"); 	 
			$dataDI = $wpdb->get_row("SELECT user_adresse, user_cp, user_ville
									, date_naiss, ville_naiss, nationalite, ville_sign
									FROM droit_image
									WHERE user_id = $idbenevole
									AND event_periode_id = $idPeriode
									AND droit_image_sign_id = $dataDIS->id
								"); 

			if ( !empty($dataDIS) && !empty($dataDI) ){
				// generation du PDF
				ob_start();
				require_once PE_THEME_DIR . '/views/pdf/pdf_droit_image.php';
				$pdf = new PDFDroitImage();
				$pdf->AddPage();
				$pdf->SetAuthor('PlanifEvent.fr');
				// Titre    
				$pdf->addTitre($user_info, getEvent($idEvent), getEventPeriode($idEvent, $idPeriode));
				$pdf->addAttestation($lastname, $firstname, $dataDI,$dataDIS, $dataEvent, $dataPeriode);
				
				$pdf->Output('', 'Droit_image_'.remove_accents_pure(decode_html_entities(($firstname).'_'.$lastname)).'--'.(new Datetime())->format("Y-m-d--h-m-s"));
				ob_end_flush();

			}

		}
	}

	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



add_action('wp_ajax_BDD_displayPopupDroitImage','ajax_BDD_displayPopupDroitImage');
function ajax_BDD_displayPopupDroitImage() {
	global $wpdb;
	global $current_user;
	$return 	= -1; // tout est nok
	$isManager 	= false;
	$idEvent 	= null;
	$idPeriode 	= null;
	$popup 		= null;

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['popup'])  
	&& !empty($wpdb) && !empty($current_user)
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));
		$popup 		= intval(esc_sql($_REQUEST['popup']));

		if (isCreatorEvent($current_user->ID, $idEvent) || isAdminEvent( $current_user->ID, $idEvent) ){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				$return = $wpdb->update('event_periode'
									, array('droit_image_popup' 	=> $popup)
									, array('id' => $idPeriode));
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}

	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}




add_action('wp_ajax_BDD_saveOrganisme','ajax_BDD_saveOrganisme');
function ajax_BDD_saveOrganisme() {
	global $current_user;
	$return 	= -1; // tout est nok
	$idEvent 	= null;
	$idPeriode 	= null;
	$name_orga 	= null;
	$stat_orga 	= null;

	if ( isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['name_orga']) && !empty($_REQUEST['name_orga']) 
	&& isset($_REQUEST['stat_orga']) && !empty($_REQUEST['stat_orga']) 
	&& isset($_REQUEST['orga_adrs']) && !empty($_REQUEST['orga_adrs']) 
	&& isset($_REQUEST['orga_cp']) && !empty($_REQUEST['orga_cp']) 
	&& isset($_REQUEST['orga_ville']) && !empty($_REQUEST['orga_ville']) 
	&& !empty($current_user)
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));
		// [V2] pas de esc_sql ici : update() protège déjà, les antislashs étaient enregistrés
		$name_orga 	= str_replace('\\', '', sanitize_text_field($_REQUEST['name_orga']));
		$stat_orga 	= str_replace('\\', '', sanitize_text_field($_REQUEST['stat_orga']));
		$orga_adrs 	= str_replace('\\', '', sanitize_text_field($_REQUEST['orga_adrs']));
		$orga_cp 	= str_replace('\\', '', sanitize_text_field($_REQUEST['orga_cp']));
		$orga_ville = str_replace('\\', '', sanitize_text_field($_REQUEST['orga_ville']));

		$return = saveOrganisme($idEvent, $idPeriode, $current_user->ID
										, $name_orga, $stat_orga, $orga_adrs, $orga_cp,  $orga_ville);

	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}

function saveOrganisme($idEvent, $idPeriode, $idUserAdmin, $name_orga, $stat_orga, $orga_adrs="", $orga_cp="",  $orga_ville=""){
	global $wpdb;
	$return = -1; // tout est nok
	if ( !empty($idEvent) && !empty($idPeriode) && !empty($idUserAdmin) && 
		!empty($name_orga) && !empty($stat_orga) && 
		(isCreatorEvent($idUserAdmin, $idEvent) 
			|| isAdminEvent( $idUserAdmin, $idEvent))
	 ){
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			$return = $wpdb->update('event_periode'
								, array('droit_image_name_orga' => $name_orga
									, 'droit_image_statu_orga' 	=> $stat_orga
									, 'orga_adresse' 			=> $orga_adrs
									, 'orga_cp' 				=> $orga_cp
									, 'orga_ville' 				=> $orga_ville
									)
								, array('id' => $idPeriode));
			// suppriession des Attesation deja existantes et encours -- AND code_sign_valide_datetime IS NOT NULL
			if ($return >=0){
				$wpdb->query( "COMMIT" );
			}
			else{
				$wpdb->query( "ROLLBACK" );
			}
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	return $return;
}



add_action('wp_ajax_BDD_saveConfigDroitImage','ajax_BDD_saveConfigDroitImage');
function ajax_BDD_saveConfigDroitImage() {
	global $wpdb;
	global $current_user;
	$return 	= -1; // tout est nok
	$isManager 	= false;
	$idEvent 	= null;
	$idPeriode 	= null;
	$name_orga 	= null;
	$stat_orga 	= null;
	$duree 		= null;
	$territoire = null;

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['duree']) && !empty($_REQUEST['duree']) 
	&& isset($_REQUEST['territoire'])  && !empty($_REQUEST['territoire']) 
	&& !empty($wpdb) && !empty($current_user)
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));
		$duree 		= intval(esc_sql($_REQUEST['duree']));
		$territoire = (esc_sql($_REQUEST['territoire']));

		if (isCreatorEvent($current_user->ID, $idEvent) || isAdminEvent( $current_user->ID, $idEvent) ){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				$return = $wpdb->update('event_periode'
									, array('droit_image_duree' 	=> $duree
										, 'droit_image_territoire' 	=> $territoire)
									, array('id' => $idPeriode));
				// suppriession des Attesation deja existantes et encours -- AND code_sign_valide_datetime IS NOT NULL
				if ($return >=0){
					$rqt = "DELETE FROM droit_image
							WHERE event_periode_id = $idPeriode
							AND droit_image_sign_id IN (SELECT id FROM droit_image_sign
														WHERE event_periode_id = $idPeriode)";
					$return = $wpdb->get_row($rqt);
					$rqt = "DELETE FROM droit_image_sign
							WHERE event_periode_id = $idPeriode";
					$return = $wpdb->get_row($rqt);
					if ($return >=0 || empty($return)){ // ou null
						$wpdb->query( "COMMIT" );
					}
					else{
						$wpdb->query( "ROLLBACK" );
						$return = -1; // tout est nok
					}
				}
				else{
					$wpdb->query( "ROLLBACK" );
				}
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



add_action('wp_ajax_BDD_saveConfigCertification','ajax_BDD_saveConfigCertification');
/**
 * spour saovir si l'appellee se fait en solo ou depuis la certification
 * @param mixed $returnLastID
 * @return void
 */
function ajax_BDD_saveConfigCertification($returnLastID = false) {
	global $wpdb;
	global $current_user;
	$return 	= -1; // tout est nok
	$isManager 	= false;
	$idEvent 	= null;
	$idPeriode 	= null;
	$civilite 	= null;
	$nom 		= null;
	$prenom 	= null;
	$statu	 	= null;
	$today 		= new datetime('NOW');
	$today 		= $today->format('Y-m-d H:i:s');

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['civilite']) && !empty($_REQUEST['civilite']) 
	&& isset($_REQUEST['nom']) && !empty($_REQUEST['nom']) 
	&& isset($_REQUEST['prenom'])  && !empty($_REQUEST['prenom']) 
	&& isset($_REQUEST['statu'])  && !empty($_REQUEST['statu']) 
	&& !empty($wpdb) && !empty($current_user)
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));
		$civilite 	= (esc_sql($_REQUEST['civilite']));
		$nom 		= (esc_sql($_REQUEST['nom']));
		$prenom		= (esc_sql($_REQUEST['prenom']));
		$statu		= (esc_sql($_REQUEST['statu']));

		if (isCreatorEvent($current_user->ID, $idEvent) 
		|| isAdminEvent( $current_user->ID, $idEvent) ){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				$return = $wpdb->insert('certification_responsable'
									, array('event_periode_id' 	  => $idPeriode
										, 'date_declare' 		  => $today
										, 'civilite' 			  => $civilite
										, 'nom' 				  => $nom
										, 'prenom' 			  	  => $prenom
										, 'statu' 			  	  => $statu
										)
									);
				if ($return != false){
					// Récupérer le dernier ID inséré
					$return = $wpdb->insert_id;
					$wpdb->query( "COMMIT" );
				}
				else{
					$return = -1;
					$return = $wpdb->last_error;//$wpdb->print_error();
					$wpdb->query( "ROLLBACK" );
				}
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
	}
	// mode AJAX
	if ($returnLastID){
		return $return;
	}
	else{
		echo $return;
	}
	wp_die(); // Important pour terminer l'exécution du script AJAX
}





add_action('wp_ajax_BDD_R_getNbAtt','ajax_BDD_R_getNbAtt');
function ajax_BDD_R_getNbAtt() {
	global $wpdb;
	global $current_user;
	$return 	= -1; // 
	$idEvent 	= null;
	$idPeriode 	= null;

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& !empty($wpdb) && !empty($current_user)
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));

		if (isCreatorEvent($current_user->ID, $idEvent) || isAdminEvent( $current_user->ID, $idEvent) ){
			$rqt = "SELECT count(*) nb
					FROM droit_image_sign
					WHERE event_periode_id = $idPeriode
					AND code_sign_valide_datetime IS NOT NULL";
			$data = $wpdb->get_row($rqt);
			if ( $data != null){
				$return = $data->nb;
			}
		}

	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



add_action('wp_ajax_noDisplayDIByUser','ajax_noDisplayDIByUser');
function ajax_noDisplayDIByUser(){
	global $wpdb;
	global $current_user;
	$return ='';
	$idEvent = null;
	$idPeriode = null;

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])
	&& isset($_REQUEST['stat'])  ) {
		$idEvent 	= (int)(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= (int)(esc_sql($_REQUEST['idPeriode']));
		$stat 		= (int)(esc_sql($_REQUEST['stat']));
		$idbenevole = $current_user->ID;
		
		// Start Transaction
		try{
			// on inscrit le benevole si pas inscrit
			if ( !isInscritOfPeriodeEvent($idbenevole, $idEvent, $idPeriode) ){
				applyInscriptionByManagerOfPeriodeEvent($idbenevole, $idEvent, $idPeriode);
			}
			$wpdb->query( "START TRANSACTION" );
			$return = $wpdb->update('events_inscrit'
								, array('display_droit_image' => $stat)
								, array('event_id' 			 => $idEvent
										, 'event_periode_id' => $idPeriode
										, 'user_id' 		 => $idbenevole)
								);
			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
    =============================================================================
            AJAX Gestion des secteurs
            fichier : admin_ficheSecteur.php
    =============================================================================
 */

/**
 * affiche les datas du secteur (id)  Nom , des responsables prenon, telephone, ...
 * code HTML retourné spécifique au fichier "admin_fichierSecteur.php"
 * @return retourne la chaine html formater ou les données en tableau
 */
add_action('wp_ajax_getHTMLFicheSecteur','ajax_getHTMLFicheSecteur');
function ajax_getHTMLFicheSecteur() {
	global $wpdb;
	global $current_user;
	$rowHtmlIsValid = '';
	$__secteur = '';
	$return = '<div class="alert alert-info" role="alert">Aucune info</div>';
	$strFullNameResp = "";

	if (isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur'])
	&& isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) 
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));
		$idSecteur 	= intval(esc_sql($_REQUEST['idSecteur']));
		$__secteur = getDataSecteur($idEvent , $idPeriode , $idSecteur );
		if ( $__secteur != null){
			$return = "";
		}
		$isClosed 	= isPeriodeOfEventClose($idEvent, $idPeriode);

		$__event = getEvent($idEvent);
		$adresse = $__event->adresse." ".$__event->CP." ".$__event->ville;
		if ( !isset($__event->localisation) || empty($__event->localisation) ){
			// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
			if (!is_object($__event)) { $__event = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
			$__event->localisation = '[45.7713547044504, 3.0844277264462]';
			$__event->zoom = 5;
		}

		$rowHtml = "";
		$rowHtmlBtnsDelete =  "<div class='col-sm-3 btn-sm'>
									<button class=\"btn btn-sm btn-warning\" type=\"button\" onclick=\"confirmeDeleteSecteur(".$idEvent.", ".$idSecteur.")\">"
									."<div><i class=\"fas fa-trash-alt\"></i> Supprimer</div>"
								."</button></div>";
		$rowHtmlBtnEditSecteur = "<div class='col-sm-3 btn-sm'><button class=\"btn btn-sm btn-info\" type=\"button\" onclick=\"editAddSecteur( ".$idEvent.", ".$idPeriode.", ".$idSecteur.', '.$__event->localisation.', '.$__event->zoom.', \''.Config_planif_event::__PREFIX_COMPOSANT_FORM_MAP_EDIT_ALL."\')\">"
										."<div><i class=\"fa fa-edit\"></i> Modifier</div>"
									."</button></div>";
		$rowHtmlBtnAddResp = "<div class='col-sm-3 btn-sm'><button class=\"btn btn-sm btn-info\" type=\"button\" onclick=\"showModalAddResponsableSecteur('Responsables du secteur', ".$idSecteur.", ".$idEvent.", %s)\">"
								."<div><i class=\"fas fa-user-plus\"></i> Responsable</div>"
							."</button></div>";
		$rowFichePublique = '<a href="'.(home_url( '/index.php/equipe?id='.$idEvent.'&pe='.$idPeriode.'&ids='.$idSecteur)).'" target="blank">
										<i class="fa-regular fa-file"></i> Page descriptif avec carte, ouverte à tous
									</a>';
		$rowHtmlData = "<div class='row'>
							<div class=\"col-sm-12\" >
								<div class=\"alert alert-info text-start text-break\" role=\"alert\">
									<b>".ucfirst(getSecteurName($idEvent)).": </b>%s
									<br>$rowFichePublique
									<br><b>Responsable(s): </b>%s</b>
									<br><b>Descriptif:</b>
									<br>%s
								</div>
							</div>
						</div>";
		$rowHtmlMap = '<div class="row">
							<div class="col-sm-12">
								<ul class="nav nav-tabs">
									<li class="nav-item">
										<a class="nav-link active" id="tabMap" data-bs-toggle="collapse" href="#containerMap" role="button" aria-expanded="false" aria-controls="containerMap"
										onclick="jQuery(\'#tabDesc\').removeClass(\'active\');jQuery(\'#tabMap\').addClass(\'active\');">
											Carte
										</a>
									</li>
									<li class="nav-item %s">
										<a class="nav-link" id="tabDesc" data-bs-toggle="collapse" href="#containerQRcode" role="button" aria-expanded="false" aria-controls="containerQRcode"
										onclick="jQuery(\'#tabMap\').removeClass(\'active\');jQuery(\'#tabDesc\').addClass(\'active\');">
											Se géolocaliser avec le téléphone 
										</a>
									</li>
								</ul>
							</div>
						</div>
						<div class="row">
							<div class="col-sm-12">
								<div class="accordion accordion-flush" id="accordSecteurEvent">
									<div class="" style="max-width: none;">
										<div id="containerMap" class="col-sm-12 collapse show" data-bs-parent="#accordSecteurEvent">
											<div id="map" style="height: 400px;">
											</div>
										</div>
										<div id="containerQRcode" class="col-sm-12 collapse" data-bs-parent="#accordSecteurEvent">
											Flasher pour s\'y rendre ou cliquez sur ce <a href="%s" target="blank">lien</a><br>
											<img src="%s" width="300" />
										</div>
									</div>
								</div>
							</div>
						</div>';
		// cas par defaut
		$rowHtml = '<div class="row toast-body"></div>';
		if( !$isClosed ){
			if( in_array('administrator', $current_user->roles)
				|| isAdminEvent($current_user->ID, $idEvent)
				|| isCreatorEvent($current_user->ID, $idEvent)
			) {
				$rowHtml = '<div class="row toast-body">'.$rowHtmlBtnsDelete . $rowHtmlBtnEditSecteur . $rowHtmlBtnAddResp . "</div>";
			}
			else if ( getDataEventPeriode($idEvent, $idPeriode)->allow_update_responsable > 0 
				&& isResponsableSecteur($current_user->ID, -1, $idPeriode, $idSecteur) ) {
				$rowHtml = '<div class="row toast-body">'.$rowHtmlBtnEditSecteur . $rowHtmlBtnAddResp . "</div>";
			}
		}
		$rowHtml .= $rowHtmlData.$rowHtmlMap;
		
        if (isset($_REQUEST['rowHtml']) && !empty($_REQUEST['rowHtml'])){
            foreach ($__secteur as $currData) {
				// gestion d'affichage des noms des responsables
				$listResp = explode(",", (string) $currData->listRespId);
				$strFullNameResp = "";
				foreach ($listResp as $currResp) {
					$user_info = get_userdata( $currResp );
					$firstname = ucwords((string) $user_info->first_name);
					$lastname = strtoupper((string) $user_info->last_name);
					$color = "";
					$tootip = $firstname." ".$lastname;
					if ( isDeleteOrDesinscrit($currResp, $idEvent, $idPeriode) ){
						$firstname = substr($firstname, 0, 2)."...";
						$lastname = substr($lastname, 0, 2)."...";
						$color = "text-warning";
						$tootip = "Le bénévole a supprimé son compte ou s'est désinscrit à votre évènement";
					}
					$strFullNameResp .= '<br><a title="'.$tootip.'" class="'.$color.'" href="'
												.admin_url('admin.php?page=benevole_'.$idEvent.'&id='.$currResp).'" >' 
												.$firstname." ".$lastname
											."</a>";
				}

				$urlQR = "";
				if (!empty($currData->localisation)){
					$urlQR = genere_qrcode(home_url( '/index.php/equipe?id='.$idEvent.'&pe='.$idPeriode.'&ids='.$idSecteur)
										,$idEvent, $idPeriode
										, true);
				}
				// on rajoute son statu de validation pour la cloture uniquement
				if ($currData->is_valide == "0" ){
					$rowHtmlIsValid .= '<span class="badge text-bg-warning">En cours de validation</span>&nbsp;';
				}
				else{
					$rowHtmlIsValid .= '<span class="badge text-bg-success">Validé</span>&nbsp;';
					/* TODO : a convertir is_valide secteur en date_validé
					$dateValidate = $dateValidate->format("d-m-Y");
					$rowHtml = " <span class='badge text-bg-success'>Validé le <b>".$dateValidate."</b></span>";*/
				}

				/* 
				 TODO : a etudier pour qu'oi se if et le rowHtml  : 1 car  cette fonctionne semble d'être appeler qu'une fois
				 car pour les responsable de secteurt mais pas tous les secteur
				*/
				if( !$isClosed 
				&& (isResponsableSecteur($current_user->ID, $idEvent, $idPeriode, $idSecteur) 
					|| isAdminEvent($current_user->ID, $idEvent)
					|| isCreatorEvent($current_user->ID, $idEvent)
					|| in_array('administrator', $current_user->roles) ) 
				){
				
					// remplacement des %s
					$return .= sprintf($rowHtml
									, "[".$currData->listRespId."]" // liste des id resp
									, $rowHtmlIsValid.stripslashes((string) $currData->name)
									, $strFullNameResp
									, ( !empty($currData->descriptif)  ? nl2br_html($currData->descriptif)   : "")
									// , ($currData->is_valide == "0" ? "active fw-bold" : "") 
									// , ($currData->is_valide == "1" ? "active fw-bold" : "") 
									, ( empty($currData->localisation) ? "hidden" : "")
									, (!empty($currData->localisation) ? genere_url_gmap($currData->localisation) : "#")
									, (!empty($currData->localisation) ? $urlQR : "")
									// , (!empty($currData->localisation) ? $currData->localisation : "[]")
									// , (!empty($currData->zoom) 		   ? $currData->zoom : "13")
									, $currData->name
									);
				}
				else{
				
					// remplacement des %s
					$return .= sprintf($rowHtml
									, $rowHtmlIsValid.stripslashes((string) $currData->name)
									, $strFullNameResp
									, ( !empty($currData->descriptif)   ? nl2br_html($currData->descriptif)   : "")
									, ( empty($currData->localisation) ? "hidden" : "")
									, (!empty($currData->localisation) ? genere_url_gmap($currData->localisation) : "#")
									, (!empty($currData->localisation) ? $urlQR : "")
									, (!empty($currData->localisation) ? $currData->localisation : "[]")
									, (!empty($currData->zoom) 		   ? $currData->zoom : "13")
									, $currData->name);
				}
            }
        }
        else{
            $return = json_encode($__secteur);
        }
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * Permet de faire le lien de Secteur vers Benevole
 * @param id l'id du benevoel à afficher sa fiche

add_action('wp_ajax_moveToFicheBenevole','ajax_moveToFicheBenevole');
function ajax_moveToFicheBenevole() {
	if (isset($_REQUEST['id']) && !empty($_REQUEST['id'])){
		$idUser = intval(esc_sql($_REQUEST['id']));
		//$_SESSION['idbenevole'] = $idUser;
	}
	wp_redirect( 'admin.php?page=benevole&mode=find&id' ); 
	exit;
} */


/**
 * affiche les datas du secteur (id)  Nom , des responsables prenon, telephone, ...
 * code HTML retourné spécifique au fichier "admin_fichierSecteur.php"
 @ retourne la chaine html formater ou les données en tableau
 */
add_action('wp_ajax_getHTMLFormPlanningOfSecteur','ajax_getHTMLFormPlanningOfSecteur');
function ajax_getHTMLFormPlanningOfSecteur() {
	global $wpdb;
	$return = "";

	if ( isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur']) 
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));
		$idSecteur 	= intval(esc_sql($_REQUEST['idSecteur']));
		
		// hasBenevole 1 : true, 0 : false
		// -- , GROUP_CONCAT( concat(p.id, \":\",(SELECT a2.id FROM agenda a2 where a2.planningId = p.id LIMIT 1)) ORDER BY p.horaire ) isEmptyBenevole
		$rqt = "SELECT  pc.id
				, pc.label_jour
				, pc.color_day
				, pc.dateDay
				, GROUP_CONCAT( TIME_FORMAT(p.horaire, \"%H:%i\") ORDER BY p.horaire) time
				, GROUP_CONCAT( TIME_FORMAT(p.horaire_fin, \"%H:%i\") ORDER BY p.horaire_fin) time_end
				, GROUP_CONCAT( p.id ORDER BY p.horaire) planning_id
				, GROUP_CONCAT( p.quota_min ORDER BY p.horaire) qMin
				, GROUP_CONCAT( p.quota_max ORDER BY p.horaire) qMax
				, GROUP_CONCAT( p.auto_lock ORDER BY p.horaire) autoLock
				, GROUP_CONCAT( p.locked ORDER BY p.horaire) locked
				, GROUP_CONCAT( (SELECT count(*) FROM agenda a2 where a2.planningId = p.id) ORDER BY p.horaire ) nb_benevole
				FROM `planning_config` pc 
				LEFT JOIN `planning` p ON p.jour = pc.id AND p.secteur = $idSecteur
				where pc.event_id = $idEvent
				AND pc.event_periode_id = $idPeriode
				AND pc.is_visible = 1 
				group by pc.id
				ORDER by pc.ordre";
		//$rqt = $wpdb->prepare($rqt);
		$planning_config = $wpdb->get_results($rqt);
		if ( $planning_config != null){
			$return = '<table class="table table-striped ">
						<!--thead>
						<tr>
							<th scope="col" colspan="2" class=" fw-bold"></th>
						</tr>
						</thead-->
						<tbody id="containerTableModal">';
			if ( $planning_config != null){	
				foreach ($planning_config as $currDayConfig) {
					$aHoraire    = explode(',', (string) $currDayConfig->time);
					$aHoraireFin = explode(',', (string) $currDayConfig->time_end);
					$aPlanningID = explode(',', (string) $currDayConfig->planning_id);
					$qMin        = explode(',', (string) $currDayConfig->qMin);
					$qMax        = explode(',', (string) $currDayConfig->qMax);
					$autoLock    = explode(',', (string) $currDayConfig->autoLock);
					$locked      = explode(',', (string) $currDayConfig->locked);
					$nbBenevole  = explode(',', (string) $currDayConfig->nb_benevole);
					$nbHoraire	 = count($aHoraire);
					$return .= "<tr>
								<th scope='row' colspan='2' style='color:".$currDayConfig->color_day."' >
									<div class='text-start text-truncate ' title='$currDayConfig->label_jour' >$currDayConfig->label_jour</div>
								</th>
								</tr>
								<tr>
								<td>
									<div class='row g-0'>
										<div class='col-md-8'>
											<select size='5' class='form-control timeRangeSelect' data-jour-id='$currDayConfig->id' id='lpHDebIdDay-$currDayConfig->id'>
											";
											if ($nbHoraire > 0 && strlen((string) $aHoraire[0])>0 ){
												for ($i = 0; $i < count($aHoraire); $i++) {
													$dataOpt = " data-id-day=".$currDayConfig->id
																." data-time='".$aHoraire[$i]."'"
																." data-time-end='".$aHoraireFin[$i]."'"
																." data-nb=".$nbBenevole[$i]
																." data-qmin=".$qMin[$i]
																." data-qmax=".$qMax[$i]
																." data-auto-lock=".$autoLock[$i]
																." data-locked=".$locked[$i]
																." ";
													$return .= "<option $dataOpt value='$aPlanningID[$i]' onclick='desableBtnDeletePlanningUI(this); '>$aHoraire[$i] - $nbBenevole[$i] inscrit(s)</option>";
												}

											}

					$return .= 				"</select>
										</div>
										<div class='col-4 ps-1'>
											<button type='button' class='btn btn-outline-info ' id='btnEditPlanningIdDay-$currDayConfig->id'
												onclick='updatePlanningUI($currDayConfig->id)' >
												Modifier
											</button>
											<button type='button' class='btn btn-outline-warning ' id='btnDeletePlanningIdDay-$currDayConfig->id'
												onclick=\"ft_hideOptionOnSelect('#lpHDebIdDay-$currDayConfig->id');\" >
												Retirer
											</button>
											<button type='button' class='btn btn-outline-info  text-wrap'
												onclick=\"addPlanningUI($currDayConfig->id)\" >
												Ajouter
											</button>
										</div>
									</div>
								</td>
								<td>
									<div class='row'>
										<div class='col-md-6'>
											<label>De :</label>
											<span class='timeRange' id='valHDebIdDay-$currDayConfig->id'>8:00</span>
										</div>
										<div class='col-md-6'>
											<label> à :</label>
											<span class='timeRange' id='valHFinIdDay-$currDayConfig->id'>12:00</span>
										</div>
									</div>
									<div class='row'>
										<div class='col-md-6'>
											<input type='range' class='form-control-range' id='p1HDebIdDay-$currDayConfig->id' 
												min='0' max='24' step='0.25' value='8'
											onInput=\"jQuery('#valHDebIdDay-$currDayConfig->id').html(ft_decimalToTime(jQuery(this).val()) );\">
										</div>
										<div class='col-md-6'>
											<input type='range' class='form-control-range' id='p1HFinIdDay-$currDayConfig->id' 
												min='0' max='24' step='0.25' value='8'
											onInput=\"jQuery('#valHFinIdDay-$currDayConfig->id').html(ft_decimalToTime(jQuery(this).val()) );\">
										</div>
									</div>
									<div class='row'>
										<div class='col-md-4'>
											<label> Quota :</label>
										</div>
										<div class='col-md-4'>
											<input type='number' class='form-control' id='qMin-$currDayConfig->id' data-format='dd' placeholder='Min'>
										</div>
										<div class='col-md-4'>
											<input type='number' class='form-control' id='qMax-$currDayConfig->id' data-format='dd' placeholder='Max'
											onInput=\" controleCheckboxAutoLock($currDayConfig->id, jQuery('#qMin-$currDayConfig->id').val(), this); \">
										</div>
									</div>
									<div class='row'>
									<div class='col-md-6'>
											<input type='checkbox' class='form-control' id='locked-$currDayConfig->id' data-format='dd'>
											<span>Verrouiller</span>
										</div>
										<div class='col-md-6'>
											<input type='checkbox' class='form-control' id='autoLock-$currDayConfig->id' data-format='dd' disabled=true >
											<span>Auto-verrou</span>
										</div>
									</div>
								</td>
							</tr>";
				}
			}
			$return .= '</tbody></table>';
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}
function ajax_getSecteurPlanning_old() {
	global $wpdb;
	$return = null;

	if ( isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) 
	&& isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur']) 
	) {
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= intval(esc_sql($_REQUEST['idPeriode']));
		$idSecteur 	= intval(esc_sql($_REQUEST['idSecteur']));
		
		// hasBenevole 1 : true, 0 : false
		$rqt = "SELECT   p.secteur
				, pc.label_jour
				, pc.color_day
				, pc.dateDay
				, pc.id jour_id
				, GROUP_CONCAT( TIME_FORMAT(p.horaire, \"%H:%i\") ORDER BY p.horaire) time
				, GROUP_CONCAT( p.id ORDER BY p.horaire) planning_id
				, GROUP_CONCAT( p.quota_min ORDER BY p.horaire) qMin
				, GROUP_CONCAT( p.quota_max ORDER BY p.horaire) qMax
				, GROUP_CONCAT( p.auto_lock ORDER BY p.horaire) autoLock
				, GROUP_CONCAT( p.locked ORDER BY p.horaire) locked
				, GROUP_CONCAT( concat(p.id, \":\",(SELECT a2.id FROM agenda a2 where a2.planningId = p.id LIMIT 1)) ORDER BY p.horaire ) isEmptyBenevole
				FROM `planning` p
				INNER JOIN planning_config pc ON p.jour = pc.id 
				where pc.event_id = $idEvent
				AND pc.event_periode_id = $idPeriode
				AND p.secteur = $idSecteur
				AND pc.is_visible = 1 
				group by pc.label_jour
				ORDER by pc.ordre";
		$rqt = $wpdb->prepare($rqt);
		$data = $wpdb->get_results($rqt);
		if ( $data != null){
			$return = "";
		}
        $return = json_encode($data);
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}




add_action('wp_ajax_getListSelecteurSecteur','ajax_getListSelecteurSecteur');
function ajax_getListSelecteurSecteur_ia() {
    global $wpdb;
    global $current_user;

    $idEvent = isset($_REQUEST['idEvent']) ? intval($_REQUEST['idEvent']) : null;
    $idPeriode = isset($_REQUEST['idPeriode']) ? intval($_REQUEST['idPeriode']) : null;
    $isAllPeriode = !$idPeriode;
    $userId = get_current_user_id();
    $return = '<li class="list-group-item vide">Aucun(e) information, veuillez en ajouter</li>';

    if ($idEvent) {
        $return = '<li class="list-group-item vide">Aucun(e) ' . getSecteurName($idEvent) . ', veuillez en ajouter</li>';
    }

    if ($isAllPeriode && $idEvent) {
        $lastPeriode = getLastPeriodeOfEvent($idEvent);
        $idPeriode = $lastPeriode->id;
    }

    $rqt = $wpdb->prepare("
        SELECT s.id, s.name, s.descriptif, s.localisation, s.zoom, s.groupe, s.alias, s.is_valide, s.is_visible,
               GROUP_CONCAT(DISTINCT ep.name_periode SEPARATOR '\n') AS list_name_periode,
               GROUP_CONCAT(DISTINCT ep.name_periode SEPARATOR '\n') AS list_name_periode,
               COUNT(DISTINCT ep.id) AS nbPeriode
        FROM secteurs s
        INNER JOIN secteurs_periodes sp ON sp.secteur_id = s.id AND sp.date_delete IS NULL
        INNER JOIN event_periode ep ON ep.id = sp.event_periode_id " .
        (!$isAllPeriode ? " AND ep.id = $idPeriode " : "") .
        " AND ep.date_delete IS NULL
        WHERE s.id_event = $idEvent
        AND s.date_delete IS NULL
        GROUP BY s.id, s.name, s.descriptif, s.localisation, s.zoom, s.groupe, s.alias, s.is_valide, s.is_visible
        ORDER BY s.name ASC
    ");

    $data = $wpdb->get_results($rqt);

    if ($data) {
        $__event = getEvent($idEvent);
        $adresse = $__event->adresse . " " . $__event->CP . " " . $__event->ville;
        $return = '';

        foreach ($data as $currData) {
            if (is_object($currData)) {
                $nameSecteur = esc_sql($currData->name);
                $optionSave = 0;
                $optionSaveGUI = 'primary';
                $listBadgePeriodes = "";
                $listBadgeVoeux = "";
                $nbElt = 0;

                if ($isAllPeriode) {
                    $listBadgeNbInscrit = '<div class="bagdeNbEvent"><span class="badge text-bg-primary" title="' . $nameSecteur . ' est présent sur ' . $currData->nbPeriode . ' édition: ' . $currData->list_name_periode . '">' . $currData->nbPeriode . ' édition(s) <i class="fa-solid fa-circle-info"></i></span>&nbsp;</div>';
                    $nbElt = $currData->nbPeriode;
                } else {
                    $isClosed = isPeriodeOfEventClose($idEvent, $idPeriode);
                    $optionSave = (isResponsableSecteur($userId, $idEvent, $idPeriode, $currData->id) || isAdminEvent($userId, $idEvent) || isCreatorEvent($userId, $idEvent) || in_array('administrator', $current_user->roles)) ? 1 : 0;
                    $optionSave += $isClosed ? 1 : 0;
                    $optionSaveGUI = $optionSave ? 'primary' : 'secondary';

                    $nbVoeux = getVoeuxCount($wpdb, $currData->id, $idEvent, $idPeriode);
                    if ($nbVoeux) {
                        $listBadgeVoeux .= '<div class="bagdeP' . $idPeriode . '"><span class="badge text-bg-primary" title="voeux">' . $nbVoeux . ' Voeux</span>&nbsp;</div>';
                    }

                    $nbCreneau = getCreneauCount($wpdb, $currData->id, $idEvent, $idPeriode);
                    $badgeNbCreneau = '<div class="bagdeP' . $idPeriode . '"><span class="badge badge-' . $optionSaveGUI . '" title="' . $nbCreneau . ' crénau(x) positionné(s)">' . $nbCreneau . ' crénau' . ($nbCreneau > 1 ? 'x' : '') . '</span>&nbsp;</div>';

                    $nbBenevole = getBenevoleCount($wpdb, $currData->id, $idEvent, $idPeriode);
                    $listBadgePeriodes .= '<div class="bagdeP' . $idPeriode . '"><span class="badge badge-' . $optionSaveGUI . '" title="' . $nbBenevole . ' bénévole(s) inscrit(s) pour la dernière édition">' . $nbBenevole . ' pers</span>&nbsp;</div>';
                    $nbElt = $nbBenevole;
                }

                $return .= generateListItem($currData, $adresse, $nameSecteur, $listBadgeNbInscrit, $listBadgePeriodes, $listBadgeVoeux, $badgeNbCreneau, $nbElt, $idEvent, $idPeriode);
            }
        }
    }

    echo $return;
    wp_die();
}

function getVoeuxCount($wpdb, $secteurId, $idEvent, $idPeriode) {
    $rqtVoeux = $wpdb->prepare("
        SELECT COUNT(DISTINCT av.user_id) AS nb_voeux
        FROM agenda_voeux av
        WHERE av.secteur_id = %d
        AND av.planning_config_id IN (
            SELECT pc.id
            FROM planning p, planning_config pc
            WHERE pc.id = p.jour
            AND pc.event_id = %d
            AND pc.event_periode_id = %d
        )
    ", $secteurId, $idEvent, $idPeriode);

    return $wpdb->get_var($rqtVoeux);
}

function getCreneauCount($wpdb, $secteurId, $idEvent, $idPeriode) {
    $rqt = $wpdb->prepare("
        SELECT COUNT(DISTINCT p.id) AS nb_creneau
        FROM planning p
        WHERE p.secteur = %d
        AND p.jour IN (
            SELECT pc.id
            FROM planning_config pc
            WHERE pc.event_id = %d
            AND pc.event_periode_id = %d
        )
    ", $secteurId, $idEvent, $idPeriode);

    return $wpdb->get_var($rqt);
}

function getBenevoleCount($wpdb, $secteurId, $idEvent, $idPeriode) {
    $rqt = $wpdb->prepare("
        SELECT COUNT(DISTINCT a.userId) AS nb_benevole
        FROM secteurs s
        LEFT JOIN planning p ON p.secteur = s.id
        LEFT JOIN agenda a ON a.planningId = p.id
        WHERE p.secteur = %d
        AND a.event_periode_id = %d
    ", $secteurId, $idPeriode);

    return $wpdb->get_var($rqt);
}

function generateListItem($currData, $adresse, $nameSecteur, $listBadgeNbInscrit, $listBadgePeriodes, $listBadgeVoeux, $badgeNbCreneau, $nbElt, $idEvent, $idPeriode) {
	// [V2] on force les id en int : ils sont concaténés dans le SQL
	// si un appel envoie "5 OR 1=1" on obtient 5 : plus d'injection SQL possible
	// null et '' sont gardés tels quels pour ne pas changer les tests empty() qui suivent
	if ($idEvent !== null && $idEvent !== '') { $idEvent = (int) $idEvent; }
	if ($idPeriode !== null && $idPeriode !== '') { $idPeriode = (int) $idPeriode; }
    return '<li class="btn list-group-item list-group-item-action align-items-center"
        data-id="' . $currData->id . '"
        data-name="' . $currData->name . '"
        data-desc="' . nl2br_textare($currData->descriptif) . '"
        data-loc="' . $currData->localisation . '"
        data-zoom="' . $currData->zoom . '"
        data-adresse="' . $adresse . '"
        data-is-ok="' . $currData->is_valide . '"
        data-is-visible="' . $currData->is_visible . '"
        data-nb-elt="' . $nbElt . '"
        onclick="activeElementOnlySelect(this);
            updateToolbarSecteur(\'' . $nameSecteur . '\');
            updateToolbarSecteurParPeriode(' . $currData->id . ', ' . $idEvent . ', ' . $idPeriode . ', \'' . $nameSecteur . '\');
            findDataById(\'editCalendarBySecteur\', ' . $currData->id . ', ' . $idEvent . ', ' . $idPeriode . ');
            getFicheSecteur(' . $currData->id . ', ' . $idEvent . ', ' . $idPeriode . ');
        ">
        <div class="d-flex" style="cursor:pointer;">
            <div class="flex-grow-1 text-start text-truncate" title="' . $currData->name . '">' .
        ($currData->is_visible == 1 ? $currData->name : '') . '</div>' .
        $listBadgeNbInscrit . $listBadgePeriodes . $listBadgeVoeux . $badgeNbCreneau .
        '</div>
    </li>';
}




function ajax_getListSelecteurSecteur() {
	global $wpdb;
	global $current_user;
	$idEvent = null;
	$idPeriode = null;
	$isAllPeriode = false;
	$nbBenevole = 0;
	$nbCreneau = 0;
	$return = '<li class="list-group-item vide">Aucun(e) information, veuillez en ajouter</li>';
	$optionSave = 0;
	$optionSaveGUI = 'primary';
	$userId = get_current_user_id();
	$listBadgePeriodes = "";
	$listBadgeVoeux = "";
	$listNbBene = [];
	$listNbIsOK = [];
	$listNbVoeux = [];
	$listIsValide = [];
	$badgeIconOk = "";
	$badgeIsFull = "";
	$listNbCreneau = [];
	$badgeNbCreneau = "";
	$nbAffectation = 0;
	$isClosed 	 = 0;
	$nbElt = 0;
	$all_loc_secteur= []; // tableau des auters points de localisation:

	try {
		if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ) {
			$idEvent = intval($_REQUEST['idEvent']);
			$return = '<li class="list-group-item vide">Aucun(e) '.getSecteurName($idEvent).', veuillez en ajouter</li>';
		}
		if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode']) ) {
			$idPeriode = intval($_REQUEST['idPeriode']);
			$isAllPeriode = false;
		}
		else{
			// SI pas de periode ==> on recupere les données (dates, ..) de la derniere periode de l'event
			// on met à jour par le dernier pour les appels des fonctions lors du clic du <li> en mono selection:
			$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
			$isAllPeriode = true;
		}

		// , IFNULL((SELECT count(DISTINCT sp.event_periode_id) FROM secteurs_periodes sp WHERE sp.secteur_id = s.id GROUP BY sp.secteur_id), 0) nbPeriode
		// , (SELECT group_concat(sp.event_periode_id, \",\") FROM secteurs_periodes sp WHERE sp.secteur_id = s.id GROUP BY sp.secteur_id) list_periode
		/*
		$rqt  = "SELECT s.id, s.name, s.descriptif, s.localisation, s.zoom, s.groupe, s.alias , s.is_valide , s.is_visible
					, group_concat(ep.name_periode SEPARATOR '\\n') list_name_periode
					, IFNULL(count(DISTINCT ep.id), 0) nbPeriode
				 FROM secteurs s 
				 LEFT JOIN secteurs_periodes sp on sp.secteur_id = s.id AND sp.date_delete IS NULL
				 LEFT JOIN event_periode ep on ep.id = sp.event_periode_id AND ep.date_delete IS NULL
				 WHERE s.id_event = $idEvent";
			if (!$isAllPeriode){
				$rqt .= " AND ep.id = $idPeriode";
			}
		$rqt .= " AND s.date_delete IS NULL 
				 GROUP BY s.id, s.name, s.descriptif, s.localisation, s.zoom, s.groupe, s.alias , s.is_visible
				 ORDER BY s.name ASC ";
		*/
		$rqt  = "SELECT s.id, s.name, s.descriptif, s.localisation, s.zoom, s.groupe, s.alias , s.is_valide , s.is_visible
					, GROUP_CONCAT(DISTINCT ep.name_periode SEPARATOR '\n') AS list_name_periode
					, count(DISTINCT ep.id) nbPeriode
					, sp.difficulty_id
					, d.color
					, d.icon
				 FROM secteurs s
				 INNER JOIN secteurs_periodes sp ON sp.secteur_id = s.id AND sp.date_delete IS NULL
				 INNER JOIN event_periode ep ON ep.id = sp.event_periode_id "
				 			. (!$isAllPeriode ? " AND ep.id = $idPeriode " : "")." AND ep.date_delete IS NULL
				 LEFT JOIN game_mission_difficulty d ON sp.difficulty_id = d.id 
				 WHERE s.id_event = $idEvent
				 AND s.date_delete IS NULL 
				 GROUP BY     s.id, s.name, s.descriptif, s.localisation, s.zoom, s.groupe, s.alias, s.is_valide, s.is_visible
				 ORDER BY s.name ASC ";
		$rqt = $wpdb->prepare($rqt);
		$data = $wpdb->get_results($rqt);
		if ( $data != null){
			$__event = getEvent($idEvent);
			//$listPeriode = getListPeriodeOfEvent($idEvent);
			$adresse = $__event->adresse." ".$__event->CP." ".$__event->ville;

			$return = '';
			foreach ($data as $key => $currData) {
				if ( is_object($currData) ){
					$nameSecteur = esc_sql($currData->name);
					//$nbPeriode 	 = count($listPeriode);

					
					if ($isAllPeriode){
						$listBadgeNbInscrit = '
							<div class="bagdeNbEvent" >
								<span class="badge text-bg-primary" title="'.$nameSecteur.' est présent sur '.$currData->nbPeriode.' édition: '.$currData->list_name_periode.' ">'
									.$currData->nbPeriode.' édition(s) <i class="fa-solid fa-circle-info"></i>
								</span>&nbsp;
							</div>';
						$nbElt = $currData->nbPeriode;
					}
					else{
						// RECHERCHES par periodes
						// ------------------------------------------------
						// ------------------------------------------------
						$listBadgePeriodes = "";
						$listBadgeVoeux = "";
						$listNbBene = [];
						$listNbIsOK = [];
						$listNbVoeux = [];
						$listIsValide = [];
						$badgeIconOk = "";
						$badgeIsFull = "";
						$listNbCreneau = [];
						$badgeNbCreneau = "";
						$nbAffectation = 0;
						$isClosed 	 = isPeriodeOfEventClose($idEvent, $idPeriode);
						// RECHERCHES les privileges du users
						// ------------------------------------------------
						$optionSave = 0;
						$optionSaveGUI = 'primary';
						if(isResponsableSecteur($userId, $idEvent, $idPeriode, $currData->id)
						|| isAdminEvent($userId, $idEvent)
						|| isCreatorEvent($userId, $idEvent)
						|| in_array('administrator', $current_user->roles)){
							$optionSave += 1;
						}
						else{
							$optionSaveGUI  = 'secondary';
						}
						$optionSave += $isClosed ? 1 : 0; 

						// recuperation des voeux si ya
						//------------------------------------
						$dataVoeux = 0;
						$rqtVoeux = "SELECT av.user_id
									FROM agenda_voeux av
									WHERE av.secteur_id = $currData->id
									AND av.planning_config_id IN (SELECT pc.id
																 FROM planning p, planning_config pc
																 WHERE pc.id = p.jour
																 AND pc.event_id = $idEvent
																 AND pc.event_periode_id = $idPeriode)
									";

						$dataVoeux = $wpdb->get_results($rqtVoeux);
						$nbVoeux = 0;
						foreach ($dataVoeux as $key => $userWish) {
							if ( !isDeleteOrDesinscrit($userWish->user_id, $idEvent, $idPeriode) ){
								$nbVoeux++;
							}
						}
						/*
						if (is_object($dataVoeux) && intval($dataVoeux->nb_voeux) > 0){
							$dataVoeux = intval($dataVoeux->nb_voeux);
						}
						else{
							$dataVoeux = 0;
						}
						*/
						if (!empty($nbVoeux)){
							$listBadgeVoeux .= '
								<div class="bagdeP'.$idPeriode.' ms-1 " >
									<span class="badge text-bg-primary" title="voeux">
											'.$nbVoeux.' Voeux
									</span>
								</div>
								';
						}
						
						$listNbVoeux[] = $nbVoeux;





						// RECHERCHES DE l'icon de validation
						// ------------------------------------------------
						$rql = "SELECT sp.is_valide 
								FROM secteurs_periodes  sp
								WHERE sp.secteur_id = $currData->id
								AND sp.event_periode_id = $idPeriode
								";
						$tabIsValide = $wpdb->get_results($rql);
						foreach ( $tabIsValide as $isOK ) {
							if ($isOK->is_valide == 0){
								$iconOk = get_stylesheet_directory_uri()."/assets/images/nok_icon.png";
							}
							else{
								$iconOk = get_stylesheet_directory_uri()."/assets/images/ok_icon.png";
							}
							$badgeIconOk .= '<div class="bagdeP'.$idPeriode.' ms-1 " style="min-width:16px">
												<img class="" id="imgValidate-'.$currData->id.'" src="'.$iconOk.'" title="Secteur validé"/>
											</div>';
						}

						// RECHERCHES DES CRENEAUX
						// ------------------------------------------------
						$rql = "SELECT count(DISTINCT p.id) nb_creneau
								FROM planning p 
								WHERE p.secteur = $currData->id
								AND p.jour IN ( SELECT pc.id FROM planning_config  pc
												WHERE pc.event_id = $idEvent
												AND pc.event_periode_id = $idPeriode)
								";
						$tabStatNbC = $wpdb->get_results($rql);
						if (is_object($dataStatNbC)){
							$nbCreneau = $dataStatNbC->nb_creneau;
						}
						else{
							$nbCreneau = 0;
						}
						$listNbCreneau[] = $nbCreneau;

						foreach ( $tabStatNbC as $dataStatNbC ) {
							$badgeNbCreneau .= '
							<div class="bagdeP'.$idPeriode.' ms-1 " >
								<span class="badge badge-'.$optionSaveGUI.' " title="'.$dataStatNbC->nb_creneau.' crénau(x) positionné(s) ">'
									.$dataStatNbC->nb_creneau.' crénau'.($dataStatNbC->nb_creneau > 1 ? 'x' : '').'
								</span>
							</div>';
						}


						
						// RECHERCHES les affectations par periodes
						// ------------------------------------------------
						$rql =  "SELECT count(DISTINCT a.userId) nb_benevole
								FROM secteurs s
								LEFT JOIN planning p ON p.secteur = s.id 
								LEFT JOIN agenda a ON a.planningId =p.id 
								WHERE p.secteur = $currData->id
								AND a.event_periode_id = $idPeriode
								";
						$dataStatNbB = $wpdb->get_row($rql);
						if (is_object($dataStatNbB)){
							$nbBenevole = $dataStatNbB->nb_benevole;
						}
						else{
							$nbBenevole = 0;
						}
						$listNbBene[] = $nbBenevole;
						$nbElt = $nbBenevole;

						$listBadgePeriodes .='
							<div class="bagdeP'.$idPeriode.' ms-1 ">
							<span class="badge badge-'.$optionSaveGUI.' " 
								title="'.$nbBenevole.' bénévole(s) inscrit(s) pour la dernière édition">'.$nbBenevole.' pers </span>
							</div>';



						// recherche si complet
						//-----------------------------------------------
						if (getSecteurIsFull($currData->id, $idEvent, $idPeriode)){
							$badgeIsFull = '
								<div class="bagdeP'.$idPeriode.' ms-1">
									<span class="badge badge-'.$optionSaveGUI.' text-bg-success" 
										title="Complet">Complet</span>
								</div>';
						}

						// récuperation des autrs points de localisation:
						// -------------------------------------------------------
						$all_loc_secteur = getAllPointGPSOfSecteur($currData->id);
						// préparation pour l'encodage en JS
						$all_loc_secteur_str = str_replace('"', "'", json_encode($all_loc_secteur));

					} // fin du elseif if ($isAllPeriode){


					$return .= '<li class="btn list-group-item list-group-item-action align-items-center " 
										data-id="'.$currData->id.'"
										data-name="'.$nameSecteur.'"
										data-desc="'.nl2br_textare($currData->descriptif).'"
										data-loc="'.$currData->localisation.'"
										data-loc-more="'.$all_loc_secteur_str.'"
										data-zoom="'.$currData->zoom.'"
										data-adresse="'.$adresse.'"
										data-is-ok='.$currData->is_valide.'
										data-is-visible='.$currData->is_visible.'
										data-nb-elt="'.$nbElt.'"
										data-difficulty="'.$currData->difficulty_id.'"
										data-has-voeux="['.implode(",",$listNbVoeux).']"
										data-nb-periode="['.implode(",", $listNbCreneau).']"
										onclick="activeElementOnlySelect(this); 
												 updateToolbarSecteur(\''.$nameSecteur.'\');
												 updateToolbarSecteurParPeriode('.$currData->id.', '.$idEvent.', '.$idPeriode.', \''.$nameSecteur.'\');
												 findDataById(\'editCalendarBySecteur\', '.$currData->id.', '.$idEvent.', '.$idPeriode.');
												 getFicheSecteur('.$currData->id.','.$idEvent.', '.$idPeriode.');
										">
										<div class="d-flex" style="cursor:pointer;">
											<div class="flex-grow-1 text-start text-truncate" 
												title="'.$currData->name.'">'
												.($currData->is_visible == 1		
													? '<i class="fa-solid fa-eye"  title="Secteur visible sur le formulaire d\'inscription"></i>&nbsp;' 
													: '<i class="fa-solid fa-eye-slash"  title="Secteur caché sur le formulaire d\'inscription"></i>&nbsp;' )
												.'<i class="fa-solid '.$currData->icon.'" style="color:'.$currData->color.'" title="Niveau de difficulkté"></i>&nbsp;'
												.stripslashes((string) $currData->name)
												.'</div>
												&nbsp;
												'.$listBadgeVoeux.$badgeNbCreneau.$listBadgePeriodes
												.$badgeIsFull.$listBadgeNbInscrit.$badgeIconOk.'
											</div>
										</div>
									</li>';
				}
			}
		}
	} catch (Exception $ex) {
		// $isValidate n'est pas vu pas comme objet pour une personne
		//var_dump($isValidate);
		//echo $ex->getMessage();
	}
	// Output "no suggestion" if no hint was found or output correct values
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * affiche l'agenda des secteurs (id) avec le bouton dédition
 */
add_action('wp_ajax_editCalendarBySecteur','ajax_editCalendarBySecteur');
function ajax_editCalendarBySecteur() {
	global $current_user;
	global $wpdb;
	$idEvent = null;
	$idPeriode = null;
	$idSecteur = null;
	$__event = null;
	$return = '';
	$isEmptyBenevole = true;
	$nbInscrit = 0;
	$secteurVide = "<tr class='hidden'><td><div id='secteur-vide'></div></td></tr>";

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])) {
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));
		$__event = getEvent($idEvent);
		if ( !isset($__event->localisation) || empty($__event->localisation) ){
			// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
			if (!is_object($__event)) { $__event = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
			$__event->localisation = '[45.7713547044504, 3.0844277264462]';
			$__event->zoom = 5;
		}
	}
	if (isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])) {
		$idPeriode = intval(esc_sql($_REQUEST['idPeriode']));
	}
	if (isset($_REQUEST['id']) && !empty($_REQUEST['id'])) {
		$idSecteur = intval(esc_sql($_REQUEST['id']));
	}

	if (!empty($idSecteur) && !empty($idEvent) && !empty($idPeriode)) {
		$currPlanningId = null;
		$return = '<tr>
						<td class="align-middle" colspan="2">
							<div class="row justify-content-between">
								<div class="col-md-12  text-start  text-truncate">
									<h5 class="">
									Veuillez ajouter des jours à votre édition, pour afficher le calendrier.
									<br>
									Allez sur la page "Configuration de votre évènement".
									</h5>
								</div>
							</div>
						</td>
					</tr>'
					.$secteurVide;

		$isClosed = isPeriodeOfEventClose($idEvent, $idPeriode);
		$rqt = "SELECT  pc.label_jour, pc.color_day, pc.id
				,  group_concat( TIME_FORMAT(pmatin.horaire, '%Hh%i')   ORDER BY pmatin.horaire ) hMatin
				,  group_concat( TIME_FORMAT(pmatin.horaire_fin, '%Hh%i')   ORDER BY pmatin.horaire ) hfMatin
				,  group_concat( pmatin.id  						  	ORDER BY pmatin.horaire ) listPlanningIdMatin
				,  group_concat( pmatin.quota_min						ORDER BY pmatin.horaire ) matin_quota_min
				,  group_concat( pmatin.quota_max						ORDER BY pmatin.horaire ) matin_quota_max
				,  group_concat( pmatin.auto_lock						ORDER BY pmatin.horaire ) matin_auto_lock
				,  group_concat( pmatin.locked							ORDER BY pmatin.horaire ) matin_locked 

				,  group_concat( TIME_FORMAT(paprem.horaire, '%Hh%i')  	ORDER BY paprem.horaire ) hAprem
				,  group_concat( TIME_FORMAT(paprem.horaire_fin, '%Hh%i')   ORDER BY paprem.horaire ) hfAprem
				,  group_concat( paprem.id 								ORDER BY paprem.horaire ) listPlanningIdAprem
				,  group_concat( paprem.quota_min						ORDER BY paprem.horaire ) aprem_quota_min
				,  group_concat( paprem.quota_max						ORDER BY paprem.horaire ) aprem_quota_max
				,  group_concat( paprem.auto_lock						ORDER BY paprem.horaire ) aprem_auto_lock 
				,  group_concat( paprem.locked							ORDER BY paprem.horaire ) aprem_locked 

				,  group_concat( TIME_FORMAT(psoir.horaire, '%Hh%i')  	ORDER BY psoir.horaire ) hSoir
				,  group_concat( TIME_FORMAT(psoir.horaire_fin, '%Hh%i')   ORDER BY psoir.horaire ) hfSoir
				,  group_concat( psoir.id 								ORDER BY psoir.horaire ) listPlanningIdSoir
				,  group_concat( psoir.quota_min						ORDER BY psoir.horaire ) soir_quota_min
				,  group_concat( psoir.quota_max						ORDER BY psoir.horaire ) soir_quota_max
				,  group_concat( psoir.auto_lock						ORDER BY psoir.horaire ) soir_auto_lock 
				,  group_concat( psoir.locked							ORDER BY psoir.horaire ) soir_locked 
				FROM planning_config pc
				LEFT JOIN planning p ON pc.id = p.jour
				LEFT JOIN planning pmatin ON p.id = pmatin.id 
											AND pmatin.secteur =  $idSecteur
										  	AND pmatin.horaire BETWEEN '00:00' AND '11:59'
										  	AND pc.id = pmatin.jour
				LEFT JOIN planning paprem ON p.id = paprem.id 
											AND paprem.secteur =   $idSecteur
											AND paprem.horaire BETWEEN '12:00' AND '18:59'
											AND pc.id = paprem.jour
				LEFT JOIN planning psoir ON p.id = psoir.id 
											AND psoir.secteur =  $idSecteur
											AND psoir.horaire BETWEEN '19:00:00' AND '24:00:00'
											AND pc.id = psoir.jour
				WHERE pc.is_visible = 1
				AND pc.event_id = $idEvent
				AND pc.event_periode_id = $idPeriode
				Group by pc.label_jour, pc.color_day, pc.id
				ORDER BY pc.ordre";
		//$rqt = $wpdb->prepare($rqt); renvoie null dout erreur
		$calendarSecteur = $wpdb->get_results($rqt);
		if ( $calendarSecteur != null){
			$return = "";
			// supression des valeurs null
			foreach ($calendarSecteur as $currDayUser) {
				$listHMatin 			= explode(",", (string) $currDayUser->hMatin);
				$listHfMAtin 			= explode(",", (string) $currDayUser->hfMatin);
				$listPlanningIdMatin 	= explode(",", (string) $currDayUser->listPlanningIdMatin);

				$listHAprem 			= explode(",", (string) $currDayUser->hAprem);
				$listHfAprem 			= explode(",", (string) $currDayUser->hfAprem);
				$listPlanningIdAprem 	= explode(",", (string) $currDayUser->listPlanningIdAprem);

				$listHSoir 				= explode(",", (string) $currDayUser->hSoir);
				$listHfSoir 			= explode(",", (string) $currDayUser->hfSoir);
				$listPlanningIdSoir 	= explode(",", (string) $currDayUser->listPlanningIdSoir);

				$matin_quota_min 		= explode(",", (string) $currDayUser->matin_quota_min);
				$matin_quota_max 		= explode(",", (string) $currDayUser->matin_quota_max);
				$matin_auto_lock 		= explode(",", (string) $currDayUser->matin_auto_lock);
				$matin_locked 			= explode(",", (string) $currDayUser->matin_locked);

				$aprem_quota_min 		= explode(",", (string) $currDayUser->aprem_quota_min);
				$aprem_quota_max 		= explode(",", (string) $currDayUser->aprem_quota_max);
				$aprem_auto_lock 		= explode(",", (string) $currDayUser->aprem_auto_lock);
				$aprem_locked 			= explode(",", (string) $currDayUser->aprem_locked);
				
				$soir_quota_min 		= explode(",", (string) $currDayUser->soir_quota_min);
				$soir_quota_max 		= explode(",", (string) $currDayUser->soir_quota_max);
				$soir_auto_lock 		= explode(",", (string) $currDayUser->soir_auto_lock);
				$soir_locked 			= explode(",", (string) $currDayUser->soir_locked);
				$__currPlanning 		= null;
				$__currTime		 		= null;
				$__currTimeEnd	 		= null;
				$__nbPlanning 			= null;
				$__currQuotaMin 		= null;
				$__currQuotaMax	 		= null;
				$__currAutoLock 		= null;
				$__currLocked 			= null;
				$thereAreWish 			= false;



				// GPS sur le jour 
				// ----------------------------------
				$loc_pc = "null";
				$zoom_pc = "null";
				$title_GPS = "aucun changement de lieu"; 
				$title_Data_TimeDay = "aucun changement d'information"; 
				$changeLieu = false;
				$rqtSecteurGPS_pc = "SELECT localisation, zoom
						FROM secteur_gps_planning_config
						WHERE planning_config_id = $currDayUser->id
						AND secteur_id = $idSecteur ";
				$secteurGPS_pc = $wpdb->get_row($rqtSecteurGPS_pc);
				if (!empty($secteurGPS_pc)){
					$loc_pc = $secteurGPS_pc->localisation;
					$zoom_pc = intval($secteurGPS_pc->zoom);
					$changeLieu = true;
					$title_GPS = "Lieu spécifique pour ce jour."; 
					$title_Data_TimeDay = "Informations spécifiques pour ce jour."; 
				}
				else{
					$loc_pc = $__event->localisation;
					$zoom_pc = $__event->zoom;
				}


				$return .= '<tr>
								<td class="align-middle">
									<div class="row justify-content-between">
										<div class="col-md-12  text-start  text-truncate">
											<button class="btn badge '.( $changeLieu ? 'text-bg-success' : 'text-bg-info').' " type="button"
											onclick="showModalCRUDSecteurGPS(0, '.$currDayUser->id.', '.$loc_pc.', '.$zoom_pc.', '.intval($changeLieu).', \''.Config_planif_event::__PREFIX_COMPOSANT_FORM_MAP_EDIT_GPS.'\')"
											title="'.$title_GPS.'">
												<i class="fa-solid fa-map-location-dot"></i>
											</button>
											<!--button class="btn badge '.( $changeLieu ? 'text-bg-success' : 'text-bg-info').' " type="button"
												onclick="showModalCRUDSecteurDataTimeDay(1, '.$currPlanningId.', \''.Config_planif_event::__PREFIX_COMPOSANT_FORM_DATA_SECTEUR.'\')"
												title="'.$title_Data_TimeDay.'">
												<i class="fa-solid fa-edit"></i>
											</button-->
											<b style="color:'.$currDayUser->color_day .'" >'.$currDayUser->label_jour.'</b>
											<div class="row">
								';

				// gestion des voeux
				// -------------------------
				// MATIN en 1er et APREM en 2 planning du secteur sans benevole
				for($iTimeDay = 0; $iTimeDay<3; $iTimeDay++){
					$rqtThereAreWish = "SELECT av.user_id
										FROM agenda_voeux av
										WHERE av.secteur_id = $idSecteur
										AND av.periode_dispo = ".($iTimeDay+1)."
										AND av.planning_config_id = $currDayUser->id
					";
					$dataVoeux = $wpdb->get_results($rqtThereAreWish);
					$divWish = '';
					$nbVoeux = 0;
					foreach ($dataVoeux as $key => $userWish) {
						if ( !isDeleteOrDesinscrit($userWish->user_id, $idEvent, $idPeriode) ){
							$nbVoeux++;
						}
					}
					if ($nbVoeux > 0){
						$divWish = '<span class="border border-info rounded-sm">&nbsp;<img title="'.$nbVoeux.' voeux"
									src="'. get_stylesheet_directory_uri(). '/assets/images/wish-green-ok.png" 
									style="max-width:15px">'.$nbVoeux.' voeux&nbsp;</span>';
					}
					$return .= '<div class="col-4 text-center">&nbsp;'. $divWish.'</div>';
				}



				// MATIN en 1er et APREM en 2 planning du secteur sans benevole
				for($iTimeDay = 0; $iTimeDay<3; $iTimeDay++){
					switch ($iTimeDay) {
						case 0:										// MATIN 
							$__currPlanning = $listPlanningIdMatin;
							$__currTime	 	= $listHMatin;
							$__currTimeEnd  = $listHfMAtin;
							$__currQuotaMin = $matin_quota_min;
							$__currQuotaMax	= $matin_quota_max;
							$__currAutoLock = $matin_auto_lock;
							$__currLocked 	= $matin_locked;
							break;
						case 1:										// APREM 
							$__currPlanning = $listPlanningIdAprem;
							$__currTime	 	= $listHAprem;
							$__currTimeEnd  = $listHfAprem;
							$__currQuotaMin = $aprem_quota_min;
							$__currQuotaMax	= $aprem_quota_max;
							$__currAutoLock = $aprem_auto_lock;
							$__currLocked 	= $aprem_locked;
							break;
						case 2:										// SOIR 
							$__currPlanning = $listPlanningIdSoir;
							$__currTime	 	= $listHSoir;
							$__currTimeEnd  = $listHfSoir;
							$__currQuotaMin = $soir_quota_min;
							$__currQuotaMax	= $soir_quota_max;
							$__currAutoLock = $soir_auto_lock;
							$__currLocked 	= $soir_locked;
							break;
					}
					$__nbPlanning 	= sizeof($__currPlanning);
					//---------------------------------------------
					// cas ou pas de planning définit pour ce secteur
					if ($__nbPlanning == 1 && empty($__currPlanning[0])){
						$return .= '<div class="col-4 text-center"></div>';
					}
					// cas ou il y un planning définit pour ce secteur AVEC ou SANS benevole
					else{
						// on gere les mutli planning d'un secteur sur une 1/2 journée
						$currPlanningId = null;
						$return .= '<div class="col-4 text-center">';
						for($i=0; $i < $__nbPlanning; $i++){	// poru memoire for (let item in student) {
							$currPlanningId = $__currPlanning[$i];

							// gestion de l'affichage des quotas
							$strQuota = "";
							if ($__currQuotaMin[$i] > 0 && $__currQuotaMax[$i] > 0 ){
								$strQuota = '<span class="" title="Min:'.$__currQuotaMin[$i].'..Max:'.$__currQuotaMax[$i].'">['.$__currQuotaMin[$i].'..'.$__currQuotaMax[$i].']</span>' ;
							}
							elseif ($__currQuotaMin[$i] > 0 && $__currQuotaMax[$i] <= 0 ) {
								$strQuota = '<span class="" title="Min:'.$__currQuotaMin[$i].'..Max:aucune">['.$__currQuotaMin[$i].'..+]</span>' ;
							}
							elseif ($__currQuotaMin[$i] <= 0 && $__currQuotaMax[$i] > 0 ) {
								$strQuota = '<span class="" title="Min:aucune..Max:'.$__currQuotaMax[$i].'">[-..'.$__currQuotaMax[$i].']</span>' ;
							}

							if ($__currAutoLock[$i] == 1){
								$strQuota .= '<span class="dashicons dashicons-admin-settings align-middle text-warning" title="se verrouille après atteinte du quota max"></span>';
							}

							// nb Inscrit 
							// ----------------------------------
							$rqtNBInscrit = "SELECT DISTINCT a.userId user_id
									FROM agenda a
									WHERE planningId = $currPlanningId";
							$dataNbInscrit = $wpdb->get_results($rqtNBInscrit);
							$nbInscrit = 0;
							foreach ($dataNbInscrit as $key => $userInscrit) {
								if ( !isDeleteOrDesinscrit($userInscrit->user_id, $idEvent, $idPeriode) ){
									$nbInscrit++;
								}
							}
							// GPS sur le planning 
							// ----------------------------------
							$loc_p = "null";
							$zoom_p = "null";
							$title_GPS = "aucun changement de lieu"; 
							$changeLieu = false;
							$rqtSecteurGPS_p = "SELECT localisation, zoom
												FROM secteur_gps_planning
												WHERE planning_id = $currPlanningId
												AND secteur_id = $idSecteur ";
							$secteurGPS_p = $wpdb->get_row($rqtSecteurGPS_p);
							if (!empty($secteurGPS_p)){
								$loc_p = $secteurGPS_p->localisation;
								$zoom_p = intval($secteurGPS_p->zoom);
								$changeLieu = true;
								$title_GPS = "Lieu spécifique pour ce jour à ce créneau horaire."; 
							}
							else{
								$loc_p = $__event->localisation;
								$zoom_p = $__event->zoom;
							}

							$return .= 	'<div class="list-group-item text-start text-truncate">
											<div>
												<strong>'.$__currTime[$i] .(!empty($__currTimeEnd[$i]) ? " à $__currTimeEnd[$i]" : '').'</strong> '
												. $strQuota
												.'<span id="iconAutoLock-'.$currPlanningId.'" data-locked='.$__currLocked[$i].'
													data-quota-max='.$__currQuotaMax[$i] .' data-auto-lock='.$__currAutoLock[$i].'
													class="text-danger '.($__currLocked[$i] == 1 ? '' : 'invisible').'" >
														<span class="dashicons dashicons-lock align-middle">
														</span>
													</span>
													<br>
													<button class="btn badge '.( $changeLieu ? 'text-bg-success' : 'text-bg-info').' " type="button"
													 onclick="showModalCRUDSecteurGPS(1, '.$currPlanningId.', '.$loc_p.', '.$zoom_p.', '.intval($changeLieu).', \''.Config_planif_event::__PREFIX_COMPOSANT_FORM_MAP_EDIT_GPS.'\')"
													 title="'.$title_GPS.'">
														<i class="fa-solid fa-map-location-dot"></i>
													</button>
													<!--button class="btn badge '.( $changeLieu ? 'text-bg-success' : 'text-bg-info').' " type="button"
													 onclick="showModalCRUDSecteurDataTimeDay(1, '.$currPlanningId.', \''.Config_planif_event::__PREFIX_COMPOSANT_FORM_DATA_SECTEUR.'\')"
													 title="'.$title_Data_TimeDay.'">
														<i class="fa-solid fa-edit"></i>
													</button-->
													<br>'. $nbInscrit.' inscrit(s) '
												
												.(
												( getDataEventPeriode($idEvent, $idPeriode)->allow_update_responsable > 0 
												  && isResponsableSecteur($current_user->ID, $idEvent, $idPeriode, $idSecteur) 
												)
												|| in_array('administrator', $current_user->roles)
												|| isAdminEvent($current_user->ID, $idEvent)
												|| isCreatorEvent($current_user->ID, $idEvent) ? 
														($isClosed == false?
															'<button class="btn badge text-bg-warning btn-warning float-end ms-1" type="button" onclick="eraseBenevole('.$currPlanningId.', this)">
																<i class="fa fa-eraser"></i>
															</button>
															<button class="btn badge text-bg-info btn-info float-end ms-1" type="button" onclick="showModalAddBenevole(this, '.$idEvent.', '.$currPlanningId.', \''.$currDayUser->label_jour.' - '.$__currTime[$i].'\', '.$idSecteur.', '.($iTimeDay+1).');">
																<i class="fa-solid fa-user-plus"></i>
															</button>
															<div class=" float-end ms-1">
																<i class="fa-brands fa-stack-overflow fa-edit" onclick="pasteBenevole(this, '.$currPlanningId.')"  data-bs-toggle="tooltip" data-bs-placement="top" title="Coller"></i>
															</div>'
														: '')
														.'
														<div class=" float-end ms-1">
															<i class="fa-regular fa-copy fa-edit" onclick="copyBenevole(this)"  data-bs-toggle="tooltip" data-bs-placement="top" title="Copier"></i>
														</div>'
													: '')
											.'<br><br class="d-sm-none"><br class="d-sm-none"><br class="d-sm-none"></div>
											<div class="mt-sm-10"><!-- pour contenir les a --> 
										';
							// on recherche les agendas des bénévoles
							$rqt = 'SELECT DISTINCT userId, LOWER(uF.meta_value) last_name, LOWER(uL.meta_value) first_name
									FROM agenda a
									INNER JOIN '.$wpdb->prefix.'usermeta uF ON uF.user_id = a.userId and uF.meta_key = \'last_name\'
									INNER JOIN '.$wpdb->prefix.'usermeta uL ON uL.user_id = a.userId and uL.meta_key = \'first_name\' 
									INNER JOIN events_inscrit ei ON ei.user_id = a.userId
									WHERE planningId ='.$currPlanningId
									.' AND a.event_periode_id ='.$idPeriode
									.' AND ei.date_unaffect IS NULL
									 AND ei.date_delete IS NULL
									 ORDER by last_name, first_name';
							$rqt = $wpdb->prepare($rqt);
							$agendaBenevole = $wpdb->get_results($rqt);
							if ( $agendaBenevole != null){
								$isEmptyBenevole = false;
								foreach ($agendaBenevole as $key => $value) { 
									// ucfirst: 1mot uniquement ucwords : chaque mot de la chaîne en majuscule
									$firstname = ucwords((string) $value->first_name);
									$lastname = strtoupper((string) $value->last_name);
									$color = "";
									$tootip = $lastname.' '.$firstname;
									if ( isDeleteOrDesinscrit($value->userId, $idEvent, $idPeriode) ){
										$firstname = substr($firstname, 0, 2)."...";
										$lastname = substr($lastname, 0, 2)."...";
										$color = "text-warning";
										$tootip = "Le bénévole a supprimé son compte ou s'est désinscrit à votre évènement";
									}
									
									//$return .= '<a href="'.admin_url('admin-ajax.php?action=moveToFicheBenevole&id='.$value->userId).'" >' 
									$return .= '<div data-id="'. $value->userId .'" title="'.$tootip.'" >
													<a class="'.$color.'" href="'.admin_url('admin.php?page=benevole_'.$idEvent.'&id='.$value->userId).'" >' 
													.$lastname.' '.$firstname
													.'</a>'
													.'<input type="hidden" name="benevoleDispo[]" data-planning-id="'.$currPlanningId.'" value="'. $value->userId .'">'
												.'</div>';
								}
							}
							// on ferme la div du planning précédent s'il ya 
							$return .= '</div> <!-- des a -->
									</div> <!-- list-group-item -->';
						}
						$return .= '</div><!-- col4 -->';
					}
				}
				$return .= '		</div><!-- row -->
								</div><!-- col12 -->
							</div><!-- row -->
						</td>
					</tr>';
			}
			// on rajoute une div vide avec la id="secteur-vide" qui sert pour le garde fou de suppression dans la fct JS ==> confirmeDeleteSecteur(idSecteur)
			If($isEmptyBenevole == true){
				$return .= $secteurVide;
			}
		}
	}

	// Output "no suggestion" if no hint was found or output correct values
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * ajoute un secteur et secteur export
 * @return -1 : nok sinon l'id du secteur ajouté
 */
add_action('wp_ajax_BDD_addSecteur','ajax_BDD_addSecteur');
function ajax_BDD_addSecteur() {
	global $wpdb;
	global $current_user;
	$return 	= -1; // tout est nok
	$idEvent 	= null;
	$idPeriode 	= null;
	$today 		= new datetime('NOW');
	$today 		= $today->format('Y-m-d H:i:s');

	if ( isset($_REQUEST['idEvent']) 	 && !empty($_REQUEST['idEvent']) ){
		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	 = getLastPeriodeOfEvent($idEvent)->id;
	}

	if ( isset($_REQUEST['idPeriode']) 	 && !empty($_REQUEST['idPeriode']) ){
		$idPeriode 		= intval(esc_sql($_REQUEST['idPeriode']));
	}

	if ( isset($_REQUEST['nameSecteur']) && !empty($_REQUEST['nameSecteur'])
	&&   isset($_REQUEST['isVisible']) // 0 vaut empty
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	) {
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );
			//$nameSecteur 	= esc_sql($_REQUEST['nameSecteur']);
			//$nameSecteur 	= ft_str_suppr_car_spec($nameSecteur, '');
			$nameSecteur 	= str_replace("\\", "", (esc_sql(htmlentities((string) $_REQUEST['nameSecteur']))));
			$descSecteur 	= esc_sql(stripslashes(htmlentities((string) $_REQUEST['descSecteur'])));
			//$descSecteur	= ft_str_suppr_car_spec($descSecteur, '');
			
			// on verifie le contenu de localisation
			$locSecteur = isset($_REQUEST['locSecteur']) ? $_REQUEST['locSecteur'] : null;
			if (is_string($locSecteur)) {
				$decoded = json_decode($locSecteur, true);
				if (is_array($decoded) && count($decoded) === 2 && !in_array(null, $decoded, true)) {
					$locSecteur = esc_sql($_REQUEST['locSecteur']);
				} else {
					$locSecteur = null;
				}
			} else {
				$locSecteur = null;
			}

			$locZoom 		= intval(esc_sql($_REQUEST['locZoom']));
			$isVisible 		= intval(esc_sql($_REQUEST['isVisible']));

			$nbLignRet   = $wpdb->insert( "secteurs"
											, array('id_event' 		=> $idEvent, 
													'name' 			=> $nameSecteur, 
													'descriptif' 	=> $descSecteur, 
													'localisation'	=> $locSecteur, 
													'zoom'			=> $locZoom, 
													'is_visible' 	=> $isVisible) 
										);
			if ($nbLignRet > 0){
				$newIdSecteur = $wpdb->insert_id;
				$difficulty_id = 1;
				// [V2] le js envoie "difficulty" : avec "difficulty_id" les points restaient toujours à 40
				if ( isset($_REQUEST['difficulty']) && !empty($_REQUEST['difficulty']) ){
					$difficulty_id = intval($_REQUEST['difficulty']);
				}
				$return = $wpdb->insert('secteurs_periodes'
						, array('secteur_id' => $newIdSecteur
						, 'event_periode_id' => $idPeriode
						, 'date_create' 	 => $today
						, 'difficulty_id' 	 => $difficulty_id
						));
			}
			$wpdb->query( "COMMIT" );
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}

/**
 * modifie un secteur et secteur export
 * @param id du secteur
 * @return -1 : nok et 1 ok
 */
add_action('wp_ajax_BDD_updateSecteur','ajax_BDD_updateSecteur');
function ajax_BDD_updateSecteur() {
	global $wpdb;
	global $current_user;
	$idEvent 		= null;
	$idSecteur 		= null;
	$nameSecteur 	= null;
	$lPlanning   	= [];
	$return 		= -1; // tout est nok

	if (   isset($_REQUEST['idEvent'])   && !empty($_REQUEST['idEvent'])
		&& isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur'])
		&& isset($_REQUEST['isVisible']) // 0 vaut empty
	) {
		$idEvent 		= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 		= intval(esc_sql($_REQUEST['idPeriode']));
		$idSecteur 		= intval($_REQUEST['idSecteur']); // [V2] id entier
		$nameSecteur 	= str_replace("\\", "", (esc_sql(htmlentities((string) $_REQUEST['nameSecteur']))));
		//$nameSecteur	= ft_str_suppr_car_spec($nameSecteur, '');
		$descSecteur 	= esc_sql(stripslashes(htmlentities((string) $_REQUEST['descSecteur'])));
		//$descSecteur	= ft_str_suppr_car_spec($descSecteur, '');
		
		// on verifie le contenu de localisation
		$locSecteur = isset($_REQUEST['locSecteur']) ? $_REQUEST['locSecteur'] : null;
		if (is_string($locSecteur)) {
			$decoded = json_decode($locSecteur, true);
			if (is_array($decoded) && count($decoded) === 2 && !in_array(null, $decoded, true)) {
				$locSecteur = esc_sql($_REQUEST['locSecteur']);
			} else {
				$locSecteur = null;
			}
		} else {
			$locSecteur = null;
		}


		$locZoom 		= intval(esc_sql($_REQUEST['locZoom']));
		$isVisible 		= intval(esc_sql($_REQUEST['isVisible']));
		$difficulty_id	= intval(esc_sql($_REQUEST['difficulty']));

		if ( isResponsableSecteur($current_user->ID, $idEvent, -1, $idSecteur) 
			|| isAdminEvent($current_user->ID, $idEvent)
			|| isCreatorEvent($current_user->ID, $idEvent)
		){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				$nbLignRet  = $wpdb->update( "secteurs"
											, array('name' 			=> $nameSecteur, 
													'descriptif' 	=> $descSecteur, 
													'localisation'	=> $locSecteur, 
													'zoom'			=> $locZoom, 
													'is_visible' 	=> $isVisible)
											, array( 'id' => $idSecteur ) );
				//if ($nbLignRet > 0){  // exclue car si c'est le meme nom donc 0 changement, 0 ligne retournée
					//$wpdb->update( "export_secteurs", array( 'num_feuille' => $pageExcel, 'ligne_cell' => $cellExcel)
					//                                , array( 'secteur_id' => $idSecteur ));
				//}
				if (   isset($_REQUEST['difficulty'])   && !empty($_REQUEST['difficulty']) ){
					$wpdb->update( "secteurs_periodes"
						, array( 'difficulty_id' => $difficulty_id )
						, array( 'secteur_id' => $idSecteur, 'event_periode_id' => $idPeriode ) );
					
				}
				
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
        $return = 1;
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * modifie un secteur et secteur export
 * @param id du secteur
 * @return -1 : nok et 1 ok
 */
add_action('wp_ajax_BDD_updatePlanningSecteur','ajax_BDD_updatePlanningSecteur');
function ajax_BDD_updatePlanningSecteur() {
	global $wpdb;
	global $current_user;
	$idEvent 		= null;
	$idPeriode 		= null;
	$idSecteur 		= null;
	$nameSecteur 	= null;
	$lPlanning   	= [];
	$return 		= -1; // tout est nok
	$today 			= new datetime('NOW');
	$today 			= $today->format('Y-m-d H:i:s');

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])
	&& isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur'])
	 ) {
		$idEvent 		= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 		= intval(esc_sql($_REQUEST['idPeriode']));
		$idSecteur 		= intval(esc_sql($_REQUEST['idSecteur']));
		$lPlanning   	= isset($_REQUEST['planning']) && !empty($_REQUEST['planning']) ? $_REQUEST['planning'] : [];

		if ( isResponsableSecteur($current_user->ID, $idEvent, $idPeriode, $idSecteur) 
			|| isAdminEvent($current_user->ID, $idEvent)
			|| isCreatorEvent($current_user->ID, $idEvent)
		){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				// ajout à l'édition
				$return = $wpdb->insert('secteurs_periodes'
										, array('secteur_id' => $idSecteur
										, 'event_periode_id' => $idPeriode
										, 'date_create' 	 => $today
										)
							);
				// si deja existant
				if ($return == false){
					$return = $wpdb->update('secteurs_periodes'
							, array('date_delete' => null)
							, array('secteur_id' => $idSecteur
							, 'event_periode_id' => $idPeriode
							)
					);
				}
				// ajout ou delete des plannings
				foreach($lPlanning as $planning){
					if ( isset($planning["planningId"]) ){
						$pId = intval($planning["planningId"]) ;
						// si hide(display none) et planning Id > 0 => on delete
						if (isset($planning["isDelete"]) && $planning["isDelete"] == "true" && $pId > 0 ){
							// ANTIHACK : on verifie qu'il n'y as pas de benevole sur ce planning ... au cas ou ...
							$rqt = 'SELECT count(*) as nb FROM agenda WHERE planningId='.$pId;
							$nbAgenda = $wpdb->get_results($rqt);
							if (empty($nbAgenda) || $nbAgenda->nb ==0 ){
								$wpdb->delete( "planning"	, array( 'id' => $pId ));
							}
						}
						elseif (isset($planning["isDelete"]) && $planning["isDelete"] == "false" &&  $pId < 0 ){	// un nouveau a ajouter
							$return = $wpdb->insert( "planning", array( 'secteur' => $idSecteur
																	,'jour' 	=> intval(esc_sql($planning["jour"]))
																	,'horaire' 	=> esc_sql($planning["horaire"])
																	,'horaire_fin' 	=> empty($planning["hFin"]) ? null : esc_sql($planning["hFin"])
																	,'quota_min' => intval(esc_sql($planning["qmin"]))
																	,'quota_max' => intval(esc_sql($planning["qmax"]))
																	,'auto_lock' => intval(esc_sql($planning["autoLock"])) 
																	,'locked' 	 => intval(esc_sql($planning["locked"]))     ));
						}
						else{	// un ancien a modifier
							$return = $wpdb->update( "planning", array( 'secteur' => $idSecteur
															,'jour' 	=> intval(esc_sql($planning["jour"]))
															,'horaire' 	=> esc_sql($planning["horaire"])
															,'horaire_fin' 	=> empty($planning["hFin"]) ? null : esc_sql($planning["hFin"])
															,'quota_min' => intval(esc_sql($planning["qmin"]))
															,'quota_max' => intval(esc_sql($planning["qmax"]))
															,'auto_lock' => intval(esc_sql($planning["autoLock"]))
															,'locked' 	 => intval(esc_sql($planning["locked"]))        )
													, array( 'id' => $pId ));
						}
					}
				}
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
        $return = 1;
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}

/**
 * modifie un secteur et secteur export
 * @param id du secteur
 */
add_action('wp_ajax_BDD_deleteSecteur','ajax_BDD_deleteSecteur');
function ajax_BDD_deleteSecteur() {
	global $wpdb;
	global $current_user;
	$today = new datetime('NOW');
	$today = $today->format('Y-m-d H:i:s');
	$idEvent = null;
	$return = -1; // tout est nok

	if (isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode']) // peut etre vide
	&& isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur'])	
	) {

		$idEvent 	= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= !empty($_REQUEST['idPeriode']) ? intval(esc_sql($_REQUEST['idPeriode'])) : null;
		$idSecteur 	= intval(esc_sql($_REQUEST['idSecteur']));
		if ( isAdminEvent($current_user->ID, $idEvent)
		|| isCreatorEvent($current_user->ID, $idEvent)
		){
			// Start Transaction
			try{
				if(  empty( $idPeriode ) ){			// si vide alors tous les editions
					$wpdb->query( "START TRANSACTION" );
					$nbLignRet  = $wpdb->update( "secteurs"
						, array( 'date_delete' => $today)
						, array( 'id' => $idSecteur ) 
					);
					$nbLignRet  = $wpdb->update( "responsables_secteurs"
						, array( 'date_delete' => $today)
						, array( 'secteur_id' => $idSecteur ) 
					);

					$nbLignRet  = $wpdb->update( "secteurs_periodes"
						, array( 'date_delete' => $today)
						, array( 'secteur_id' => $idSecteur ) 
					);
				}
				else{
					$nbLignRet  = $wpdb->update( "responsables_secteurs"
						, array( 'date_delete' => $today)
						, array( 'secteur_id' => $idSecteur, 'event_periode_id' => $idPeriode ) 
					);

					$nbLignRet  = $wpdb->update( "secteurs_periodes"
						, array( 'date_delete' => $today)
						, array( 'secteur_id' => $idSecteur, 'event_periode_id' => $idPeriode ) 
					);
					/*
					-- rqt ok => mais on supp pas pr les datas
					$sql = "DELETE FROM agenda 
							WHERE event_id = $idEvent  
							AND event_periode_id = $idPeriode 
							AND planningId in (SELECT Id FROM planning WHERE secteur = $idSecteur) ";
					$nbLignRet  = $wpdb->query($wpdb->prepare($sql));

					$sql = "DELETE FROM planning 
							WHERE secteur = $idSecteur
							AND jour IN (SELECT pc.id FROM planning_config pc where pc.event_periode_id = $idPeriode)";
					$nbLignRet  = $wpdb->query($wpdb->prepare($sql));
					*/
				}
				
				/*
				$wpdb->delete( "secteurs"				, array( 'id' 		  => $idSecteur ));
				$wpdb->delete( "responsables_secteurs"	, array( 'secteur_id' => $idSecteur ));
				//OBSOLET : $wpdb->delete( "export_secteurs"		, array( 'secteur_id' => $idSecteur ));
				// ANTIHACK : on delete les agendas aussi ... au cas ou ...
				$wpdb->query($wpdb->prepare("DELETE FROM agenda WHERE planningId in (SELECT Id FROM planning WHERE secteur = $idSecteur )"));
				$wpdb->delete( "planning"	, array( 'secteur' => $idSecteur ));
				*/
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
        $return = 0;
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * CRUD un point GPS pour un secteur. Ce pt peut etre surle planning ou le jour
 * il y a donc 2 tables
 * @return -1 : nok sinon l'id du secteur ajouté
 */
add_action('wp_ajax_BDD_CRUD_Secteur_GPS','ajax_BDD_CRUD_Secteur_GPS');
function ajax_BDD_CRUD_Secteur_GPS() {
	global $wpdb;
	global $current_user;
	$return 	= -1; // tout est nok
	$idEvent 	= null;
	$idSecteur 	= null;
	$idp	 	= null;
	$mode	 	= null;
	$localisation= null;
	$zoom	 	= null;
	$tabAdresse = ["", "", ""];
	$today 		= new datetime('NOW');
	$today 		= $today->format('Y-m-d H:i:s');
	$nameTableSQL = "";
	$nameIdPOfTableSQL = "";

	if ( isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent']) ){
		$idEvent 		= intval(esc_sql($_REQUEST['idEvent']));
	}
	if ( isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur']) ){
		$idSecteur 		= intval(esc_sql($_REQUEST['idSecteur']));
	}
	if ( isset($_REQUEST['idp']) && !empty($_REQUEST['idp']) ){
		$idp 			= intval(esc_sql($_REQUEST['idp']));
	}
	if ( isset($_REQUEST['mode']) ){
		$mode 			= intval(esc_sql($_REQUEST['mode']));
	}
	if ( isset($_REQUEST['localisation']) && !empty($_REQUEST['localisation']) ){
		$localisation	= esc_sql($_REQUEST['localisation']);
		$tabGPS = json_decode($localisation);
		if (!empty($tabGPS) && is_array($tabGPS) && sizeof($tabGPS) == 2 ){
			$tabAdresse = getAddressFromGPS($tabGPS[0], $tabGPS[1], false);
		}
	}
	if ( isset($_REQUEST['zoom'])  && !empty($_REQUEST['zoom']) ){
		$zoom			= intval(esc_sql($_REQUEST['zoom']));
	}


	if ( !empty($idSecteur) && !empty($idp) && $mode >= 0 
	&& (isAdminEvent($current_user->ID, $idEvent) || isCreatorEvent($current_user->ID, $idEvent))
	) {
		if ($mode == 0){
			$nameTableSQL = "secteur_gps_planning_config";
			$nameIdPOfTableSQL = "planning_config_id";
		}
		else{
			$nameTableSQL = "secteur_gps_planning";
			$nameIdPOfTableSQL = "planning_id";
		}
		// Start Transaction
		try{
			$wpdb->query( "START TRANSACTION" );

			// cas de la suppression => ID negatif
			if ($idp < 0){
				$nbLignRet  = $wpdb->delete( $nameTableSQL
									, array( 'secteur_id' => $idSecteur, $nameIdPOfTableSQL => ($idp*-1) ) 
								);
			}
			// update ou insert
			else{
				$nbLignRet = $wpdb->insert( $nameTableSQL
											, array('secteur_id' 	=> $idSecteur, 
													$nameIdPOfTableSQL => $idp, 
													'localisation'	=> $localisation, 
													'zoom'			=> $zoom,
													'Adresse'		=> $tabAdresse[0],
													'CodePostal'	=> $tabAdresse[1],
													'Ville'			=> $tabAdresse[2],
													) 
										);
				if ($nbLignRet == false){
					$nbLignRet  = $wpdb->update( $nameTableSQL
										, array('localisation'	=> $localisation, 
												'zoom'			=> $zoom,
												'Adresse'		=> $tabAdresse[0],
												'CodePostal'	=> $tabAdresse[1],
												'Ville'			=> $tabAdresse[2],
												)
										, array( 'secteur_id' => $idSecteur, $nameIdPOfTableSQL => $idp ) 
									);
				}
			}
			$wpdb->query( "COMMIT" );
			$return = 1;
		} catch (Exception $ex) {
			//var_dump($ex->getMessage());
			// Error occured, don't save any changes
			$wpdb->query( "ROLLBACK" );
			$return = -1;
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}


/**
 * rename le label du secteur pour un event
 */
add_action('wp_ajax_BDD_renameSecteurLabelle','ajax_BDD_renameSecteurLabelle');
function ajax_BDD_renameSecteurLabelle(){
    global $wpdb;
    global $current_user;
    $return = "";
	$secteurLabelle = null;
	$idEvent = null;

	if (isset($_REQUEST['secteurLabelle']) && !empty($_REQUEST['secteurLabelle'])
	&& isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])   ) {
		$secteurLabelle = esc_sql($_REQUEST['secteurLabelle']);
		$secteurLabelle = ft_str_suppr_car_spec($_REQUEST['secteurLabelle'], '');
		$idEvent = intval(esc_sql($_REQUEST['idEvent']));

		if (  isAdminEvent($current_user->ID, $idEvent)
			|| isCreatorEvent($current_user->ID, $idEvent)
		){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				$return = $wpdb->update('mod17_events', array('secteur_name'=>$secteurLabelle), array('ide' => $idEvent));
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX

}



/**
 * modifie un secteur et secteur export
 * @param id du secteur
 */
add_action('wp_ajax_BDD_updateResponsableSecteur','ajax_BDD_updateResponsableSecteur');
function ajax_BDD_updateResponsableSecteur() {
    global $wpdb;
    global $current_user;
    $return = "";
	$idSecteur = 0;
	$idEvent = null;
	$today = new datetime('NOW');
	$today = $today->format('Y-m-d H:i:s');

	if (isset($_REQUEST['idSecteur']) && !empty($_REQUEST['idSecteur'])
	&& isset($_REQUEST['idEvent']) && !empty($_REQUEST['idEvent'])  
	&& isset($_REQUEST['idPeriode']) && !empty($_REQUEST['idPeriode'])  
	) {
		$idSecteur 		= intval(esc_sql($_REQUEST['idSecteur']));
		$idEvent 		= intval(esc_sql($_REQUEST['idEvent']));
		$idPeriode 		= intval(esc_sql($_REQUEST['idPeriode']));
		// [V2] chaque id de la liste devient un nombre, une valeur trafiquée devient 0
		$listRespId 	= array_map('intval', (array) $_REQUEST['listRespId']); // [V2] ids entiers

		if ( isResponsableSecteur($current_user->ID, $idEvent, $idPeriode, $idSecteur) 
			|| isAdminEvent($current_user->ID, $idEvent)
			|| isCreatorEvent($current_user->ID, $idEvent)
		){
			// Start Transaction
			try{
				$wpdb->query( "START TRANSACTION" );
				$return = $wpdb->insert('secteurs_periodes'
										, array('secteur_id' => $idSecteur
										, 'event_periode_id' => $idPeriode
										, 'date_create' 	 => $today
										)
									);
				// si deja existant
				if ($return == false){
					$return = $wpdb->update('secteurs_periodes'
							, array('date_delete' => null)
							, array('secteur_id' => $idSecteur
							, 'event_periode_id' => $idPeriode
							)
					);
				}
				// on supprime et on ajoute
				$return = $wpdb->delete('responsables_secteurs'
										, array('secteur_id'=>$idSecteur
										, 'event_id' => $idEvent
										, 'event_periode_id' => $idPeriode
										)
								);
				
				foreach($listRespId as $currUserId){
					if ($currUserId > 1){		// on ne prend pas l'id du admin WP et du Gestionnaire
						// si vide alors c'est un nouveau planning pour une nouvelle periode
						$isInscritOfPeriode = isInscritOfPeriodeEvent( $currUserId,  $idEvent,  $idPeriode);
						if ($isInscritOfPeriode == false){
							applyInscriptionByManagerOfPeriodeEvent($currUserId, $idEvent, $idPeriode);
						}
						$return = $wpdb->insert('responsables_secteurs'
												, array('secteur_id' => $idSecteur
												, 'event_id' 		 => $idEvent
												, 'event_periode_id' => $idPeriode
												, 'date_update' 	 => $today
												, 'user_id'			 => esc_sql($currUserId))
											);
					}
				}
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
}



/**
 * modifie un secteur et secteur export
 * @param id du secteur
 */
/* [V2] ajax_updateDBBenevoleSecteur supprimée : code mort (ancien glisser-déposer admin_managerPlanning, plus appelé) et dangereux (injection SQL, aucun contrôle de droits). */



/**
 * modifie un secteur et secteur export
 * @param list pour agenda de id planning et id user
 */
/* [V2] ajax_BDD_updateAffectationSecteur -> migrée dans src/Ajax/Affectation/UpdateAffectationsSecteurAction.php */






/**
    =============================================================================
            AJAX Gestion de la page d'acceuil - notification
            fichier : admin_profile_benevole.php
    =============================================================================
 */

 add_action('wp_ajax_BDD_notifNewBene','ajax_BDD_notifNewBene');
 function ajax_BDD_notifNewBene() {
	 global $wpdb;
	 global $current_user;
	 $return ='';
	 $idEvent = null;
	 $mode = null;
 
	 if (isset($_REQUEST['idEvent'])  && !empty($_REQUEST['idEvent'])
	 && isset($_REQUEST['mode'])
	 && isset($_REQUEST['stat'])  ) {
		 $idEvent 	= (int)(esc_sql($_REQUEST['idEvent']));
		 $mode 		= (int)(esc_sql($_REQUEST['mode']));  // 0 => agenda 1 => voeux
		 $stat 		= (int)(esc_sql($_REQUEST['stat']));
 
		 if (isCreatorEvent($current_user->ID, $idEvent) || isAdminEvent( $current_user->ID, $idEvent) ){
			// Start Transaction pour le creator
			try{
				$wpdb->query( "START TRANSACTION" );
				if ($mode == 0){
					$return = $wpdb->update('mod17_events'
									, array('notif_new_inscrit_agenda' => $stat)
									, array('ide' => $idEvent, 'user_id' => $current_user->ID));
				}
				else{
					$return = $wpdb->update('mod17_events'
									, array('notif_new_inscrit_voeux' => $stat)
									, array('ide' => $idEvent, 'user_id' => $current_user->ID));
				}
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
			// Start Transaction pour l'admin
			try{
				$wpdb->query( "START TRANSACTION" );
				if ($mode == 0){
					$return = $wpdb->update('admin_event'
									, array('notif_new_inscrit_agenda' => $stat)
									, array('event_id' => $idEvent, 'user_id' => $current_user->ID));
				}
				else{
					$return = $wpdb->update('mod17_events'
									, array('notif_new_inscrit_voeux' => $stat)
									, array('ide' => $idEvent, 'user_id' => $current_user->ID));
				}
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		 }
 
	 }
	 echo $return;
	 wp_die(); // Important pour terminer l'exécution du script AJAX
 }


 
 add_action('wp_ajax_BDD_notifRespNewBene','ajax_BDD_notifRespNewBene');
 function ajax_BDD_notifRespNewBene() {
	global $wpdb;
	global $current_user;
	$return ='';
	$idEvent = null;
	$idPeriode = null;
	$idSecteur = null;
 
	if (isset($_REQUEST['idEvent'])  && !empty($_REQUEST['idEvent'])
	&& isset($_REQUEST['idPeriode'])  && !empty($_REQUEST['idPeriode'])
	&& isset($_REQUEST['idSecteur'])  && !empty($_REQUEST['idSecteur'])
	&& isset($_REQUEST['stat'])  ) {
		$idEvent 	= (int)(esc_sql($_REQUEST['idEvent']));
		$idPeriode 	= (int)(esc_sql($_REQUEST['idPeriode']));
		$idSecteur 	= (int)(esc_sql($_REQUEST['idSecteur']));
		$stat 		= (int)(esc_sql($_REQUEST['stat']));
 
		if ( isResponsableSecteur($current_user->ID, $idEvent, $idPeriode, $idSecteur) ){
			try{
				$wpdb->query( "START TRANSACTION" );
				$return = $wpdb->update('responsables_secteurs'
								, array('notif_inscrit' => $stat)
								, array('event_id' => $idEvent
										, 'event_periode_id' => $idPeriode
										, 'user_id' => $current_user->ID
										, 'secteur_id' => $idSecteur));
				$wpdb->query( "COMMIT" );
			} catch (Exception $ex) {
				//var_dump($ex->getMessage());
				// Error occured, don't save any changes
				$wpdb->query( "ROLLBACK" );
			}
		}
	}
	echo $return;
	wp_die(); // Important pour terminer l'exécution du script AJAX
 }




 /*
 =======================================================
 Badge
 =======================================================
  */

// Récupérer les badges actuels
add_action('wp_ajax_getBadgesBenevole', 'ajax_getBadgesBenevole');
function ajax_getBadgesBenevole() {
    global $wpdb;
    $idBenevole = intval($_POST['idBenevole']);
    $idPeriode = intval($_POST['idPeriode']);
    
    if ($idBenevole <= 0) {
        wp_send_json_error(['message' => 'ID bénévole invalide.', 'statu' => 0]);
    }

    $badges = $wpdb->get_results(
        $wpdb->prepare("SELECT b.id, b.label, bu.palier_id
						FROM game_badge_user bu, game_badge b
						WHERE bu.badge_id = b.id
						AND user_id = %d
						AND event_periode_id = %d"
						, $idBenevole, $idPeriode)
    ); // $wpdb->get_col() par defaut la 1ere colonne
    
	if ($badges === false) {
		wp_send_json_error([
			'message' => "Erreur lors de l'ajout du badge ID $idBenevole.",
			'sql_error' => $wpdb->last_error
			, 'statu' => 0
		]);
	}
    wp_send_json_success(['badges' => $badges, 'statu' => intval(!empty($badges))]);
    wp_die();
}

// Mettre à jour les badges
add_action('wp_ajax_BDD_updateBadgeBenevole', 'ajax_updateBadgeBenevole');
function ajax_updateBadgeBenevole() {
    global $wpdb;

    $idBenevole = isset($_POST['idBenevole']) ? intval($_POST['idBenevole']) : 0;
    $idPeriode = isset($_POST['idPeriode']) ? intval($_POST['idPeriode']) : 0;
    $badges = isset($_POST['badges_id']) && is_array($_POST['badges_id']) ?  $_POST['badges_id'] : [];
    $paliers = isset($_POST['paliers_id']) && is_array($_POST['paliers_id']) ? $_POST['paliers_id'] : [];

    if ($idBenevole <= 0 || sizeof($badges) != sizeof($paliers) ) {
        wp_send_json_error(['message' => 'Information envoyées invalides.', 'statu' => 0]);
    }

    $today = current_time('mysql'); // Utilise le fuseau horaire WordPress + bon format Y-m-d H:i:s

    // Supprimer les anciens badges
    $deleted = $wpdb->delete('game_badge_user', ['user_id' => $idBenevole, 'event_periode_id' => $idPeriode]);

    if ($deleted === false) {
        wp_send_json_error([
            'message' => 'Erreur lors de la suppression des anciens badges.',
            'sql_error' => $wpdb->last_error
			, 'statu' => 0
        ]);
    }

    // Ajouter les nouveaux
    foreach ($badges as $key => $badge_id) {
		$inserted = $wpdb->insert('game_badge_user', [
								'user_id' => $idBenevole,
								'event_periode_id' => $idPeriode,
								'badge_id' => $badge_id,
								'palier_id' => !empty($paliers[$key]) ? $paliers[$key] : null,
								'awarded_at' => $today
								]);

        if ($inserted === false) {
            wp_send_json_error([
                'message' => "Erreur lors de l'ajout du badge ID $badge_id.",
                'sql_error' => $wpdb->last_error
				, 'statu' => 0
            ]);
        }
    }

    wp_send_json_success(['message' => 'Badges mis à jour avec succès.', 'statu' => 1]);
    wp_die();
}




/**
 * pour l moderateur
 */
add_action('wp_ajax_update_event_field', 'update_event_field');
function update_event_field() {
    check_ajax_referer('planif_event_security', 'security_nonce');

	global $current_user;

    if (!in_array("moderateur",  $current_user->roles)) {
        wp_send_json_error('Non autorisé');
    }

    global $wpdb;
	$result = false;
	
	if (isset($_REQUEST['event_id'])  && !empty($_REQUEST['event_id'])
	&& isset($_REQUEST['field']) 
	&& isset($_REQUEST['value']) 
	) {
		$event_id = intval($_POST['event_id']);
		$field = sanitize_text_field($_POST['field']);
		$value = intval($_POST['value']);

		// Vérification que le champ est valide
		$allowed_fields = ['moderateur_blocked', 'moderateur_bloc_badge', 'moderateur_bloc_jeton'];
		if (!in_array($field, $allowed_fields)) {
			wp_send_json_error('Champ non autorisé');
		}

		$result = $wpdb->update(
			"{$wpdb->prefix}events",
			[$field => $value],
			['ide' => $event_id],
			['%d'],
			['%d']
		);
	}

    if ($result !== false) {
        wp_send_json_success();
    } else {
        wp_send_json_error('Échec de la mise à jour');
    }
}

