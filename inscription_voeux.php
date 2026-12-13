<?php
/*
    Template Name: Inscription_voeux
*/
// Sécurité
if (!defined('ABSPATH')) exit;


/*
	--------- pas utuiliser ---------
	nameDay : nom du jour
	timeDay : si true => matin sinon aprem
	ListSecteurInStr : option dun select

function createOptionForSelect($nameDay, $timeDay)
{
	global $wpdb;
	global $listDispoUser;
	$rqt = 'SELECT p.id, Concat(IFNULL(TIME_FORMAT( p.horaire, "%H:%i"), ""), " ", s.name) "value", p.locked
			FROM planning p, secteurs s 
			WHERE p.secteur = s.id And p.jour LIKE "'.$nameDay.'" AND (p.horaire '.$timeDay.' "12:00" OR p.horaire IS null)
			-- ORDER BY `s.`name` ASC'; // réflechire à mettre le "non, aucune dispo en 1er"

	$ListSecteur = $wpdb->get_results($rqt );
	$ListSecteurInStr = "";
	$isSelected = "";
	foreach ($ListSecteur as $row) {
		if ($listDispoUser != null){
			foreach ($listDispoUser as $currDispo) {
				if ($currDispo == $row->id){
					$isSelected = "selected";
					break;
				}
			}
		}
		$ListSecteurInStr .= "<option value='".$row->id."' ".$isSelected."   ". (p.locked>0 ? "disabled" : "") .">".$row->value."</option>";
		$isSelected = "";
	}
    return $ListSecteurInStr;
}*/

/**
 * affiche la liste de tous les secteurs
 * @param idEvent
function createOptionForAllSelect($idEvent, $idPeriode){
	global $wpdb;
	$ListSecteurInStr = "";
	$eventData = null;

	if (!empty($idEvent) && !empty($idPeriode) ){
		$eventData = getEvent($idEvent);
		$rqt = "SELECT s.id, s.name, s.descriptif, IF(IFNULL(s.localisation, '') = '[, ]', '',s.localisation) localisation, IFNULL(s.zoom, 13) zoom
					, GROUP_CONCAT( DISTINCT pMatin.jour) jour_matin
					, GROUP_CONCAT( DISTINCT pAprem.jour) jour_aprem
					, GROUP_CONCAT( DISTINCT pSoir.jour)  jour_soir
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
		$ListSecteurInStr = "<option class='text-start  text-truncate' value='-1' data-jour-matin='[-1]' data-jour-aprem='[-1]'  data-jour-soir='[-1]' > --- Tous ---</option>";
		foreach ($ListSecteurWithDay as $row) {
			$urlSecteurPub = home_url( '/index.php/equipe?id='.$idEvent.'&pe='.$idPeriode.'&ids='.$row->id);
			$urlQRCode 	   = genere_qrcode($urlSecteurPub, $idEvent, $idPeriode, true);
			/* ancien version avec le QR directement sur le google map
			$urlMap = genere_url_gmap(esc_html($row->localisation));
			$urlQRCode = "";
			$urlQRCode = (!empty($row->localisation) ? genere_qrcode_gmap($row->localisation, true) : "");
			* /
			$zoom = intval(esc_html($row->zoom)) <= 0 ? 13 : intval(esc_html($row->zoom));
			//$urlQRCode = genere_qrcode_gmap($row->localisation, true);
			//$urlQRCode = str_replace("\\", "\\\\", $urlQRCode);
			//$urlQRCode = "https://planifevent.fr/wp-content/uploads/qr_code/005_file_68a8b011c85676ab792ea806c4177149.png";
			$ListSecteurInStr .= "<option class='text-start  text-truncate' value='".$row->id."' 
									data-desc		 ='".nl2br_html(esc_html($row->descriptif))."'
									data-loc-event	 ='".esc_html($eventData->localisation)."'
									data-loc		 ='".esc_html($row->localisation)."'
									data-zoom		 ='".$zoom."'
									data-url-map	 ='".$urlSecteurPub."'
									data-url-qr	 	 ='".$urlQRCode."'
									data-jour-matin	 ='[".$row->jour_matin."]'
									data-jour-aprem  ='[".$row->jour_aprem."]' 
									data-jour-soir   ='[".$row->jour_soir."]'
									data-ide		 =$idEvent
									data-idp		 =$idPeriode
									>"
									.$row->name."</option>";
		}
	}
    return $ListSecteurInStr;
}
 */

/**
 * GESTION DES DOC
 * @param idEvent
 * @param idPeriode
 *
function getHTMLListDoc($idEvent, $idPeriode){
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
*/


function arrayDispoISEmpty($listDispoUser){
	$ret = true;
	foreach ($listDispoUser as $currDispo) {
		if (!empty($currDispo)){
			$ret = false;
			break;
		}
	}
	return $ret;
}


// initialisation des variables
global $wpdb;
global $current_user;
global $listDispoUser; 
wp_get_current_user();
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
$userIsInscritOfEventNotPeriode = false;
$idEvent 		= isset($_GET['id']) ? (int) esc_sql($_GET['id']) : -1;
$idPeriode 		= isset($_GET['pe'])  ? (int) esc_sql($_GET['pe'])  : -1;
$isClosed 		= isPeriodeOfEventClose($idEvent, $idPeriode);
$userid			= null;
$alreadyInscrit = false;
$formatAnswer 	= true;
$alreadyInscritButAutoDelete = false;

$__event = getEvent($idEvent);
$__event_periode = getDataEventPeriode($idEvent, $idPeriode);
$__tabCustomQuery = ft_get_dataCustomQuestionActif($idEvent, $idPeriode);
$upload_dir = wp_upload_dir();
$avatar_default = $upload_dir["baseurl"]."\avatar\user_icon.png";
// message de retour
$messageModalIscriptionEmptyContact = '<h4>Il manque des informations ou elles sont mal renseignées.</h4>'
										.'<br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>.'
										.'<br>Veuillez vérifier que vous avez mis au moins un moyen de contact :'
										.'<br>- pour le(s) numéro(s) de téléphone, il faut 10 chiffres'
										.'<br>- pour votre email soit bien saisie, pas déjà renseigné et non à usage unique'
										.'<br>Veuillez saisir au moins, un créneau sur le calendrier.'
										.'<br> Merci.';
$messageModalIscriptionError = '<span class="badge text-bg-dark"><h4> Erreur </h4></span><br>La site web a rencontré une erreur.<br>Veuillez refaire svp.';
//$messageModalIscriptionLoginAlready = '<span class="badge text-bg-dark"><h4> Vous avez déjà une compte ! </h4></span><br>Le prénom et nom existe déjà dans le site web.<br>Veuillez vous connecter.';
$messageModalIscriptionEmailAlready = '<span class="badge text-bg-dark"><h4> Vous êtes déjà inscrit sur cette évènement </h4></span><br>'
										.'<br>Veuillez vous connecter pour modifier votre inscription.'
										.'<br>Un email vous a été envoyé.';
$messageModalIscriptionOneDispo = '<span class="badge text-bg-dark"><h4> Manque des informations: </h4></span><br>Pour valider une inscription, il faut au moins une affectation sur le calendrier<br>Veuillez ressaisir svp.';
$messageModalIscriptionEmmptyQuery = '<span class="badge text-bg-dark"><h4> Manque des informations: </h4></span><br>Pour valider une inscription, il faut répondre aux questions requis<br>Veuillez ressaisir svp.';
$messageModalIscriptionBadFormatAnswer = '<span class="badge text-bg-dark"><h4> Des informations sont mal renseignées: </h4></span><br>Pour valider une inscription, il faut répondre aux questions de type date et nombre au bon format<br>Veuillez ressaisir svp.';
$messageModalIscriptionOk = '<span class="badge text-bg-success"><h4> Félicitation ! </h4></span><br>Inscription Validée';
$messageModalIscriptionUserExistNotInscrit = '<span class="badge text-bg-success"><h4> Inscription Validée ! </h4></span><br>'
											.'<span class="badge text-bg-dark">'
												.'<h5> Vous avez déjà une compte ! </h5>'
											.'</span>'
											.'<br>Veuillez vous connecter si vous souhaitez modifier votre inscription.'
											.'<br>Un email vous a été envoyé.';
$messageModalIscription = null;

// teste si periode actif
$rqt = "SELECT DATEDIFF(date_end, NOW()) nbDay
		FROM event_periode
		WHERE event_id = $idEvent
		AND id = $idPeriode";
$dataSQL = $wpdb->get_row($rqt );
$periodeIsOFF = (empty($dataSQL) || $dataSQL->nbDay < 0 ? true: false);


// Formulaire envoyé
// ----------------------------------------------
if (!empty($_POST) ){
	try{
		// Start Transaction
		//$wpdb->query('SET AUTOCOMMIT = 0;');// Specify 0 here
		$wpdb->query( "START TRANSACTION;" );

		// -------------------------------------------------------
		// -- 		cas d'un new USER ou non connecté			--
		// -------------------------------------------------------
		// récuperation des valeurs
		if(empty($current_user) || empty($current_user->ID)){
			$firstname 		= isset($_POST['firstname']) ? esc_sql($_POST['firstname']) 	: '';
			$firstname 		=  strtolower(ft_str_suppr_car_spec($firstname, ''));
			$lastname 		= isset($_POST['lastname']) ? esc_sql($_POST['lastname']) 	: '';
			$lastname 		=  strtolower(ft_str_suppr_car_spec($lastname, ''));
			$password		= isset($_POST['password']) ? esc_sql($_POST['password']) 		: '';
			$email 			= isset($_POST['email']) 	?  strtolower(ft_str_suppr_acc_car_spec_email(esc_sql($_POST['email']), '')) 		: '';
			$phoneFixe 		= isset($_POST['phoneFixe']) ? ft_str_suppr_acc_car_spec(esc_sql($_POST['phoneFixe']), '') 	: '';
			$phoneMobile 	= isset($_POST['phoneMobile']) ? ft_str_suppr_acc_car_spec(esc_sql($_POST['phoneMobile']), '') : '';
			$adresse 		= isset($_POST['adresse']) 	? str_replace('\\', '', esc_sql($_POST['adresse'])) : '';
			$adresse 		= ft_str_suppr_car_spec($adresse, '');
			$CP 			= isset($_POST['CP']) 		? esc_sql($_POST['CP']) 			: '';
			$CP 			= ($CP == "" ? null : (int) $CP);
			$ville 			= isset($_POST['ville']) 	? esc_sql($_POST['ville']) 		: '';
			$ville 			= strtoupper(ft_str_suppr_car_spec($ville, ''));
			$userid 		= null;

			$login = ft_create_login_by_contact($email, $phoneMobile, $phoneFixe);

			if ( !empty($firstname) && !empty($lastname) && !empty($login) 
			//	pour les contacter
			&& ft_check_moyen_contact($phoneFixe, $phoneMobile, $email)
			// password
			&& isset($_POST['password']) && !empty($_POST['password']) 
			){

				// -------------------------------------------------------
				// -- 		cas d'un new USER PUR						--
				// -------------------------------------------------------
				if ( email_exists($email) == false && username_exists($login) == false  ) {	// fonction interne à wordpress
					$userdata = array(
						'user_login' 	=>  $login,
						'user_pass' 	=>  $password, 	//	NULL, When creating a new user, `user_pass` is expected.
						'first_name'	=>  $firstname,
						'last_name' 	=>  $lastname,
						'display_name'  => ucwords($firstname).' '.strtoupper($lastname),
						'user_email'    =>  $email,
						'role'    		=>  "benevole"
					);
					$userid = wp_insert_user( $userdata ) ;
					//var_dump( $wpdb->last_query );   	// affiche la derniere rqt sql de wordpress
					//On success
					if ( !$wpdb->last_error  && !is_wp_error( $userid ) ) {
						wp_set_password($password, $userid );
						// insertion de l'avatar
						//-----------------------------------------------------
						if ( !empty($_FILES['userpic']) ) {
							add_or_update_user_avatar($userid, 'userpic');
						}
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
						//$updated = update_user_meta($userid, 'agenda_date', new Datetime());
						//$updated = update_user_meta($userid, 'is_validate', null);
					}
					else{
						$messageModalIscription = $messageModalIscriptionError;
					}
				}
			}
			else{
				$messageModalIscription = $messageModalIscriptionEmptyContact;
			}
		}
		else{
			$userid = $current_user->ID;
		}

		if ($messageModalIscription == null) {
			// le user existe mais pas connecté
			if ( empty($userid) && email_exists($email) ){
				$userid =  email_exists($email);
				$messageModalIscription = $messageModalIscriptionUserExistNotInscrit;
			}
			else if ( empty($userid) &&  username_exists($login) ){
				$userid =  username_exists($login);
				//$userid = get_user_by('login', $login); return objet user
				$messageModalIscription = $messageModalIscriptionUserExistNotInscrit;
			}

			
			// teste si deja inscrit mais le bene c'est delete
			// ------------------------------------------------------------
			if(!empty($current_user) && !empty($current_user->ID)){
				$rqt = "SELECT count(*) nb
						FROM events_inscrit ei
						WHERE ei.event_id = $idEvent
						AND event_periode_id = $idPeriode
						AND ei.user_id =  $current_user->ID
						AND ei.date_unaffect IS NULL
						AND ei.date_delete IS NOT NULL
						";
				$nbInscrit = $wpdb->get_row($rqt );

				$alreadyInscritButAutoDelete = (!empty($nbInscrit) && $nbInscrit->nb > 0 ? true: false);
			}

			// insertion de la fiche : cad AUTO DELETE
			//-----------------------------------------------------
			if( $alreadyInscritButAutoDelete ){
				$e = $wpdb->update('events_inscrit',
							array(
								'date_inscrit' 		=> (new Datetime())->format('Y-m-d H:i:s'),
								'date_update' 		=> (new Datetime())->format('Y-m-d H:i:s'),
								'date_validate' 	=> null,
								'date_delete' 		=> null,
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
			else if ( !empty($userid) && !($alreadyInscrit = isInscritOfPeriodeEvent($userid, $idEvent, $idPeriode)) ){
				$userIsInscritOfEventNotPeriode = true;
				$e = $wpdb->insert(
					'events_inscrit',
					array(
						'user_id' 			=> $userid,
						'event_id' 			=> $idEvent,
						'event_periode_id'	=> $idPeriode,
						'date_inscrit' 		=> (new Datetime())->format('Y-m-d H:i:s'),
						'date_update' 		=> (new Datetime())->format('Y-m-d H:i:s'),
						'date_validate' 	=> null
					)
				);
			}
			else{
				$messageModalIscription = $messageModalIscriptionEmailAlready;
			}


			// insertion des reponses aux questions personnalisés
			//-----------------------------------------------------
			if (!empty($userid) && ft_checkInputRequisInPostCustomQuestion($idEvent, $idPeriode, $__tabCustomQuery)){
				// supp des réponses : cad AUTO DELETE et CAS du user deja inscrit sur l'event mais pas la periode
				//-----------------------------------------------------
				if( $alreadyInscritButAutoDelete || $userIsInscritOfEventNotPeriode || $alreadyInscrit){
					// statut : 0 => actif, -1=> supprimer, 1 => inactif
					$rqt = "SELECT a.id
							FROM answer a, `query` q
							WHERE a.user_id = $userid
							and a.query_id = q.id
							and q.event_id = $idEvent
							and q.statut = 0
							";
					$listAnswerToDelete = $wpdb->get_results($rqt);
					foreach ($listAnswerToDelete as $keyQ => $currA) {
						$wpdb->delete( "answer"	, array( 'id' 	=> $currA->id,) );
					}
				}
				// on insert dans tous les cas
				//-----------------------------------------------------
				foreach ($__tabCustomQuery as $keyQ => $currQ) {
					if (isset($_POST["q_$currQ->id"])){
						// Cas du CheckBox qui péut retourner un tableau
						//------------------------------------------------
						if (intval($currQ->type) ==  5){
							// [V2] le JS envoie une valeur seule au lieu d'un tableau quand une seule case est cochée
							$query_value = trim(implode(',', (array) $_POST["q_$currQ->id"])); // [V2] (array) : évite une TypeError PHP 8 si une seule valeur est reçue
						}
						else{
							$query_value =  $_POST["q_$currQ->id"];
							$query_value = ft_str_suppr_car_spec($query_value, '');
						}
						// pas bon format DATE et Number
						if ( ft_checkInputFormatOKInPostCustomQuestion($currQ->type, $query_value) ){
							$wpdb->insert(
								'answer',
								array(
									'user_id' 			=> $userid,
									'query_id' 			=> $currQ->id,
									'query_value' 		=> esc_attr($query_value)
								)
							);
						}
						else{
							$messageModalIscription = $messageModalIscriptionBadFormatAnswer;
							$formatAnswer = false;
							break;
						}
					}
				}
				
				// insertion des dispo si c'est obligatoire
				//-----------------------------------------------------
				$ret_inst_voeux = false;
				if ($__event_periode->wish_is_display_calendar == "1"){
					if ( $formatAnswer && !empty($userid) && isset($_POST['selectVoeux']) ){
						$listVoeuxDispoUser = $_POST['selectVoeux'];
						if ( !empty($listVoeuxDispoUser) && !arrayDispoISEmpty($listVoeuxDispoUser) ){
							//exit( var_dump( $wpdb->last_query ) );
							// insertion de la fiche : cad AUTO DELETE
							//-----------------------------------------------------
							if( $alreadyInscritButAutoDelete || $userIsInscritOfEventNotPeriode || $alreadyInscrit){
								foreach ($listVoeuxDispoUser as $currDispo) {
									if (!empty($currDispo)){
										$currDispo = explode(",", $currDispo);
										// 3 identifiants: user_id, secteur, planning_config
										if (sizeof($currDispo) == 3){
											$wpdb->delete('agenda_voeux', array('user_id'=>$userid, 'planning_config_id'=>intval($currDispo[1]) ));
										}
									}
								}
							}
							foreach ($listVoeuxDispoUser as $currDispo) {
								if (!empty($currDispo)){
									$currDispo = explode(",", $currDispo);
									// 3 identifiants: user_id, secteur, planning_config
									if (sizeof($currDispo) == 3){
										$ret_inst_voeux = $wpdb->insert(
															'agenda_voeux',
															array(
																'user_id' 			=> $userid,
																'secteur_id' 		=> intval($currDispo[0]),
																'planning_config_id'=> intval($currDispo[1]),
																'periode_dispo' 	=> intval($currDispo[2]),
															)
														);
										if (!$ret_inst_voeux) break;
									}
								}
								// controle le quota max et dc l'auto verrous du planning du secteur
								// pas besoins 
								//checkAutoVerrouAffectation($idEvent, $idPeriode, $currDispo);
							}
						}
						else{
							// est-ce autoriser d'avoir le calendrier vide
							if ($__event_periode->allow_wish_calendar_empty == "0"){
								$messageModalIscription = $messageModalIscriptionOneDispo;
							}
							else{
								$ret_inst_voeux = true;
							}
						}
		
					}
					else{
						$messageModalIscription = $messageModalIscriptionOneDispo;
					}
				}
				else{
					$ret_inst_voeux = true;
				}
				
				if ($ret_inst_voeux){
					// All ok, save the changes
					$wpdb->query( "COMMIT;" );
					// on ajoute l'export en PDF via un link
					// plus besoin car on ouvre un compte
					//$messageModalIscription = $messageModalIscriptionOk . '<br><a href="'.admin_url('admin-ajax.php?action=pdf_benevole_by_benevole&id='.$userid).'" class="float-end" target="_blank"><i class="fas fa-file-pdf"></i> Exporter en PDF la fiche</a>';
					
					// envoie d'email
					$_REQUEST['idb'] = $userid;
					$_REQUEST['ide'] = $idEvent;
					$_REQUEST['idp'] = $idPeriode;
					$_REQUEST['a'] = $email;
					//$_REQUEST['cc'] = getListEmailAdmin(); // fonction a faire
					$_REQUEST['subject'] = "résumé de votre inscription.";
					$_REQUEST['message'] = "Veuillez trouver en PJ votre planning pour votre participation.\n\nIl sera validé prochainement.";
					if ($userIsInscritOfEventNotPeriode || $alreadyInscrit){
						$_REQUEST['message'] .= "\n\nAttention : vous avez déjà une compte.
												\nVeuillez vous connecter si vous souhaitez modifier votre inscription.";
					}
					ajax_sendEmail(false);
					// notification de l'inscription pour l'admin
					//---------------------------------------------
					//---------------------------------------------
					try {
						// recherche du creator event
						//---------------------------------------------
						$rqt = 'SELECT user_id, notif_new_inscrit_voeux FROM `mod17_events` WHERE `ide` = '.$idEvent;
						$sqlCreator = $wpdb->get_row($rqt);
						if (!empty($sqlCreator) && intval($sqlCreator->notif_new_inscrit_voeux) == 1 ) {
							$user_info = get_userdata( $sqlCreator->user_id );
							// envoie d'email de notification
							$_REQUEST['idb'] = $userid;
							$_REQUEST['ide'] = $idEvent;
							$_REQUEST['idp'] = $idPeriode;
							$_REQUEST['a'] = $user_info->user_email;
							//$_REQUEST['cc'] = getListEmailAdmin(); // fonction a faire
							$_REQUEST['subject'] = "Nouvelle inscription - copie du mail de ".ucwords($firstname).' '.strtoupper($lastname);
							$_REQUEST['message'] = "Veuillez trouver en PJ votre planning pour votre participation.\n\nIl sera validé prochainement.";
							if ($userIsInscritOfEventNotPeriode || $alreadyInscrit){
								$_REQUEST['message'] .= "\n\nAttention : vous avez déjà une compte.
														\nVeuillez vous connecter si vous souhaitez modifier votre inscription.";
							}
							ajax_sendEmail(false);
						}
						// recherche des user id qui sont admin
						//---------------------------------------------
						$rqt = 'SELECT user_id, notif_new_inscrit_voeux
								FROM `admin_event` 
								WHERE date_unaffect IS NULL 
								AND `event_id` = '.$idEvent;
						$sqlAdmin = $wpdb->get_results($rqt);
						if(!empty($sqlAdmin) ){
							foreach ($sqlAdmin as $currAdmin) {
								if (!empty($currAdmin) && intval($currAdmin->notif_new_inscrit_voeux) == 1 ) {
									$user_info = get_userdata( $currAdmin );
									// envoie d'email de notification
									$_REQUEST['idb'] = $userid;
									$_REQUEST['ide'] = $idEvent;
									$_REQUEST['idp'] = $idPeriode;
									$_REQUEST['a'] = $user_info->user_email;
									//$_REQUEST['cc'] = getListEmailAdmin(); // fonction a faire
									$_REQUEST['subject'] = "Nouvelle inscription - copie du mail de ".ucwords($firstname).' '.strtoupper($lastname);
									$_REQUEST['message'] = "Veuillez trouver en PJ votre planning pour votre participation.\n\nIl sera validé prochainement.";
									if ($userIsInscritOfEventNotPeriode || $alreadyInscrit){
										$_REQUEST['message'] .= "\n\nAttention : vous avez déjà une compte.
																\nVeuillez vous connecter si vous souhaitez modifier votre inscription.";
									}
									ajax_sendEmail(false);
								}
							}
						}
					} catch (\Throwable $th) {
					}
				}
				
			}
			else{
				$messageModalIscription = $messageModalIscriptionEmmptyQuery;
				$alreadyInscrit = false;
			}
		}

		
	} catch (Exception $ex) {
		//var_dump($ex->getMessage());
		// Error occured, don't save any changes
		$wpdb->query( "ROLLBACK;" );
	}

	// Retour de BUTON
	//-----------------------------------------------------
	// on affiche un message dans tous les cas

	if ($messageModalIscription != null) {
		// le commit est fait si  $userIsInscritOfEventNotPeriode == true
		$wpdb->query( "ROLLBACK;" );
		get_header();
		//wp_head();
		if ( $alreadyInscritButAutoDelete || $userIsInscritOfEventNotPeriode ){
			echo "<script type='text/javascript' >
						jQuery(document).ready(function($) {
							jQuery('#h1ModalIscription').append('$messageModalIscription');
							jQuery('#modalInscription').modal('toggle');
							jQuery('.warningData').show();
						});
					</script>";
		}
		else{
			echo "<script type='text/javascript' >
						jQuery(document).ready(function($) {
							returnToUpdateDB(-1);
							jQuery('#h1ModalIscription').append('$messageModalIscription');
							jQuery('#modalInscription').modal('toggle');
							jQuery('.warningData').show();
						});
					</script>";
		}
	}
	else {
		if(empty($current_user) || empty($current_user->ID)){
			if ( !empty($login) && !empty($password) ){
				$creds = array(
					'user_login'    => $login,
					'user_password' => $password,
					'remember'      => true
				);
				$user = wp_signon( $creds, false );
			}
		}
		else{
			$user = $current_user;
		}
		if ( is_wp_error($user) ){
			echo $user->get_error_message();
		}
		else{
			wp_clear_auth_cookie();
			do_action('wp_login', $user->ID);
			wp_set_current_user($user->ID);
			wp_set_auth_cookie($user->ID, true);
			wp_safe_redirect( home_url( '/wp-admin/' ) );
			exit;
		}
	}
}
else {
	get_header();
	//p_head();
	// teste si deja inscrit
	if(!empty($current_user) && !empty($current_user->ID)){
		/*
		$rqt = "SELECT count(*) nb
				FROM events_inscrit ei
				WHERE ei.event_id = $idEvent
				AND event_periode_id = $idPeriode
				AND ei.user_id =  $current_user->ID
				AND ei.date_unaffect IS NULL
				AND ei.date_delete IS NULL
				";
		$nbInscrit = $wpdb->get_row($rqt );

		$alreadyInscrit = (!empty($nbInscrit) && $nbInscrit->nb > 0 ? true: false);
		*/
		if ( !isAdminEvent( $current_user->ID, $idEvent) && !isCreatorEvent($current_user->ID, $idEvent) ){
			$alreadyInscrit = isInscritOfPeriodeEvent($current_user->ID, $idEvent, $idPeriode);
		}
	}
}
?>


<?php
/*
=================================================================================
====================		  Corps de page					 ====================
=================================================================================
*/
?>


<?php
/*
=============================================================================
            Modal pour le retour apres validation
=============================================================================
*/
?>
	<div class="modal fade" id="modalInscription" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title" id="exampleModalLabel">Inscription</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			  <div class="container alert alert-warning" role="alert" id="h1ModalIscription">

			  </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
		  </div>
		</div>
	  </div>
	</div>
    
<?php
/*
        =============================================================================
            Modal pour sélectionner le secteur dans le planning 
        =============================================================================
*/
include_once PE_THEME_DIR . '/views/components/modal_add_mission.php';  

?>

<div class="container bg-light text-dark">

<?php
/*
		---------------- Retour traitement confirmation suppression du secteur ---------------
*/
?>


	<div class="offset-md-2 sticky-top">
		<!-- fenetre generique -->
		<div id="alertUpdateRunning" class="col-md-10 mt-5 hidden position-absolute alert alert-primary alert-dismissible">
			<strong><i class="fa fa-refresh fa-spin"></i> Création de votre espace d'inscription...</strong>
		</div>
		<!-- update -->
		<div id="alertUpdateError" class="col-md-10 mt-5 hidden position-absolute alert alert-danger alert-dismissible">
			<strong> Traitement en erreur </strong> - Reessayez ou contactez votre gestionnaire
		</div>
		<!-- deja inscrit -->
		<div id="alertAlreadyInscrit" class="col-md-10 mt-5 position-absolute alert alert-primary <?php echo ($alreadyInscrit ?  '' : 'hidden alert-dismissible');?>" >
			<strong> <?php echo $messageModalIscriptionUserExistNotInscrit; ?></strong>
		</div>
		<!-- periode off -->
		<div id="" class="col-md-10 mt-5 position-absolute alert alert-danger <?php echo ($periodeIsOFF ?  '' : 'hidden alert-dismissible');?>" >
			<strong>  L'inscription de cet évènement est dépassée </strong>
		</div>
		<!-- periode is closed -->
		<div id="" class="col-md-10 mt-5 position-absolute alert alert-danger <?php echo ($isClosed ?  '' : 'hidden alert-dismissible');?>" >
			<strong> L'inscription de cet évènement est cloturée. </strong>
		</div>
	</div>


<?php
if ($__event->moderateur_blocked){
    echo "<div class='alert alert-warning m-5'>Désactivé par les modérateurs</div>";
}
else if (!$isClosed):
	if (!$periodeIsOFF):
		if (!$alreadyInscrit ):
?>
	
	<div class="row ">
		<div class="offset-md-12 container-fluid">
			<div class="p-4 p-md-5 mb-4 bg-body-tertiary rounded-3 rounded-0" style="padding:2rem 0rem">
				<div class="container text-break">
					<div class="row ">
						<?php 
						if (!empty($__event->logo_url)){
							echo "
							<div class='col-md-2 text-center'>
								<img title='$__event->name' src='$__event->logo_url' 
									style=\"max-width:120px;max-height:120px;\" />
								</div>
							<div class='col-md-10'>";
						}
						else{
							echo "<div class='col-md-12'>";
						}
						?>
							<h1 class="display-4"><?php echo "$__event->name"  ?></h1>
							<h3 class="display-5"><?php echo "$__event_periode->name_periode"  ?></h3>
						</div>
					</div>
					<div class="lead">
					<a href="txtwelcome" name="txtwelcome"></a>
					<?php 
					
					$dateStart = new DateTime($__event_periode->date_start);
					$dateEnd = new DateTime($__event_periode->date_end);
					$interval = $dateStart->diff($dateEnd);
					$rowHtml ='';
					/*$nbJours = intval($interval->format('%a'))+1;
					$rowHtml = '<span class="badge text-bg-primary">'.$nbJours.' jour'.($nbJours > 1 ? 's' : '').'</span> &nbsp;';
					if($dateEnd == $dateStart){
						$rowHtml .='	<b>Le '.ft_dateToFrench($__event_periode->date_start, "l d F Y").'</b>';
					}if($dateEnd > $dateStart){
						$rowHtml .='	<b>Du '.ft_dateToFrench($__event_periode->date_start, "l d F Y").' au '.ft_dateToFrench($__event_periode->date_end, "l d F Y").'</b>';
					}
					if ($nbJours > 0){
						$datePrepMin = new DateTime($row->date_prep_min);
						$datePrepMax = new DateTime($row->date_prep_max);
						$rowHtml .='<b>'.$nbJours.' jour'.($nbJours > 1 ? 's' : '').' de préparatif : </b>';
						if($datePrepMax == $datePrepMin){
							$rowHtml .='le '.ft_dateToFrench($row->date_prep_min, "l d F Y");
						}if($datePrepMax > $datePrepMin){
							$rowHtml .='du '.ft_dateToFrench($row->date_prep_min, "l d F Y").' au '.ft_dateToFrench($row->date_prep_max, "l d F Y");
						}
						$rowHtml .='</br>';
					}*/
					
					//$rowHtml .='<b>Ouvert au public : </b>';
					if($dateEnd == $dateStart){
						$rowHtml .='Le '.ft_dateToFrench($__event_periode->date_start, "l d F Y");
					}if($dateEnd > $dateStart){
						$rowHtml .='Du '.ft_dateToFrench($__event_periode->date_start, "l d F Y").' au '.ft_dateToFrench($__event_periode->date_end, "l d F Y");
					}
					$rowHtml .= getHTMLPictureHome($idEvent, $idPeriode);
					$rowHtml .='<br><br>';
					$rowHtml .='<p class="mb-1">'.nl2br_html($__event->descriptif).'</p>';
					$rowHtml .='<p class="mb-1">'.nl2br_html($__event_periode->comment).'</p>';

					echo $rowHtml;
					?>
					</div>

					<a href="doc" name="doc"></a>
					<?php 
					/*
					============================
							GESTION DES DOC
					============================
					 */
					$rowHtmlDoc = getHTMLListDoc($idEvent, $idPeriode);
					if ( !empty($rowHtmlDoc)) :
					?>

					<hr>
					<div class="row">
						<div class="col-md-12 wp-bp-content-width">
							<h2 class="subtitle">Document(s) disponible(s)</h2>
						</div>
					</div>
					<div class="row ">
						<div class='col-md-12'>
							<?php echo $rowHtmlDoc; ?>
						</div>
					</div>
					
					<?php 
					endif;
					?>



					<hr>
					<h5 class="display-5">
						Votre login de connexion sera votre <span class="badge text-bg-dark">email</span>
					 <?php if ((bool)$__event_periode->is_display_bene_phone_mob ||(bool)$__event_periode->is_display_bene_phone_fix ) :?>
						ou votre <span class="badge text-bg-dark">numéro de téléphone</span> fixe ou mobile
					 <?php endif; ?>
					</h5>
					<div class="row pt-2">
						<div class="col-md-12 text-center">
							<div class="">
								<a class="btn btn-outline-info" href="https://planifevent.fr/wp-content/uploads/Tuto/Pas-a-pas-inscription-PlanifEvent.pdf" role="button"><i class="fas fa-chalkboard-teacher"></i> Tuto Pas à pas d'inscription</a>
							</div>
						</div>
					</div>
				</div>
			</div>
				<div class="hidden warningData alert alert-warning" role="alert">
					<?php echo  $messageModalIscription; ?>
				</div>
		</div>
	</div>

	
<?php
/*
		---------------- ELEMENT personnalise issu de Wordpress ---------------
*
?>

	<div class="row">
		<div class="col-md-12 ">
			<div id="" class="">

					<?php
					while ( have_posts() ) : the_post();

						get_template_part( 'template-parts/planifevent/content', 'page' );

						// If comments are open or we have at least one comment, load up the comment template.
						if ( comments_open() || get_comments_number() ) :
							comments_template();
						endif;

					endwhile; // End of the loop.
					?>

			</div><!-- #primary -->
		</div>
	<!-- /.col-md-8 -->
	</div>
	<!-- /.row -->

*/
?>



<?php

/*
=================================================================================
====================		  Identification		 ====================
=================================================================================
*/
?>


	<form id="formInscription" action="" method="post" enctype="multipart/form-data">

<?php
	if(empty($current_user) || empty($current_user->ID)):
?>

		<div class="row">
			<div class="col-md-12 wp-bp-content-width">
				<h2 class="subtitle">Identification</h2>
			</div>
		</div>
		<div class="row">
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<div class="col-md-12 ">
						<label for="userpic" class="col-md-3 col-form-label">Photo/Avatar:</label>
						<input type="file" name="userpic" id="userpic"  accept=".jpg,.jpeg,.png" onchange="loadFile(event, 'output')" >
						
						<div class="hidden alert alert-warning" id="alertImage" role="alert"></div>
					</div>
				</div>
				<div class="mb-3">
					<div class="d-flex justify-content-center">
						(50 Mo max, JPEG, JPG, PNG)
					</div>
				</div>
				<div class="mb-3">
					<div class="d-flex justify-content-center">
						<img id="output" width="200" src="<?php echo $avatar_default; ?>" />
					</div>
				</div>
			</div>
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="firstname" class="col-sm-3 col-form-label">Prénom</label>
					<div class="col-sm-9">
						<input type="text" class="form-control" name="firstname" id="firstname" value="<?php echo htmlspecialchars((string) $firstname); ?>"
						aria-describedby="firstnameHelp" placeholder="Saisir votre prénom"
						 required>
						 <span class='badge text-bg-warning'>Requis</span>
					</div>
				</div>
				<div class="mb-3 row">
					<label for="lastname" class="col-sm-3 col-form-label">Nom</label>
					<div class="col-sm-9">
						<input type="text" class="form-control" name="lastname" id="lastname" value="<?php echo htmlspecialchars((string) $lastname); ?>"
						aria-describedby="lastnameHelp" placeholder="Saisir votre nom" 
						 required><span class='badge text-bg-warning'>Requis</span>
					</div>
				</div>
				<div class="mb-3 row">
					<label for="password" class="col-sm-3 col-form-label">Mot de passe</label>
					<div class="col-sm-9">
						<div class="input-group-prepend">
							<input type="password" class="form-control" name="password" id="password" value="<?php echo htmlspecialchars((string) $password); ?>"
							aria-describedby="passwordHelp" placeholder="Saisir votre mot de passe" required>
							<button id="btnEyePass" class="btn btn-sm btn-secondary" type="button" onclick="ft_showPass('password', 'eye')">
								<i class="fas fa-eye-slash" id="eye"></i>
							</button>
						</div>
						<span class='badge text-bg-warning'>Requis</span>
					</div>
				</div>	
			</div>
		</div>

<?php
/*
=================================================================================
====================		  Moyens de contact			 ====================
=================================================================================
*/
?>
		<div class="row">
			<div class="col-md-12 wp-bp-content-width">
				<h2 class="subtitle">Moyens de contact</h2>
				<h5><span class='badge text-bg-warning'>Requis</span> un email et/ou un numéro de téléphone</h5>
			</div>
		</div>
		
		<div class="row">
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="email" class="col-sm-3 col-form-label">Adresse Mail</label>
					<div class="col-sm-9">
						<input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars((string) $email); ?>"
						aria-describedby="emailHelp" placeholder="Saisir votre email">
					</div>
				</div>
			</div>
			<?php if ((bool)$__event_periode->is_display_bene_adress) : ?>
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="adresse" class="col-sm-3 col-form-label">Adresse Postale</label>
					<div class="col-sm-9">
						<input type="text" class="form-control" name="adresse" id="adresse" value="<?php echo htmlspecialchars((string) $adresse); ?>"
						placeholder="Saisir votre adresse" >
					</div>
				</div>
			</div>
			<?php endif; ?>
		</div>


		<div class="row">
			<?php if ((bool)$__event_periode->is_display_bene_phone_fix) : ?>
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="phoneFixe" class="col-sm-3 col-form-label">Téléphone fixe</label>
					<div class="col-sm-9">
					<input id="phone" type="text" name="phoneFixe" class="form-control bfh-phone" value="<?php echo esc_attr((string) $phoneFixe); ?>" 
						pattern="[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}"  placeholder="Saisir votre téléphone fixe" minlength="10" maxlength="10">
					</div>
				</div>
			</div>
			<?php endif; ?>
			<?php if ((bool)$__event_periode->is_display_bene_adress) : ?>
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="CP" class="col-sm-3 col-form-label">Code postal</label>
					<div class="col-sm-9">
						<input type="text" name="CP" class="form-control bfh-phone" value="<?php echo htmlspecialchars((string) $CP); ?>"
						data-format="ddddd"  placeholder="Saisir votre code postal"  size=5>
					</div>
				</div>
			</div>
			<?php endif; ?>
		</div>


		<div class="row">
			<?php if ((bool)$__event_periode->is_display_bene_phone_mob) : ?>
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="phoneMobile" class="col-sm-3 col-form-label">Téléphone mobile</label>
					<div class="col-sm-9">
						<input id="mobile" type="tel" name="phoneMobile" class="form-control bfh-phone" value="<?php echo esc_attr((string) $phoneMobile); ?>"
						pattern="[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}" placeholder="Saisir votre téléphone mobile">
					</div>
				</div>
			</div>
			<?php endif; ?>
			<?php if ((bool)$__event_periode->is_display_bene_adress) : ?>
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="ville" class="col-sm-3 col-form-label">Ville</label>
					<div class="col-sm-9">
						<input type="text" class="form-control" name="ville" id="ville" value="<?php echo htmlspecialchars((string) $ville); ?>"
						placeholder="Saisir votre ville" >
					</div>
				</div>
			</div>
			<?php endif; ?>
		</div>
<?php
	endif; // end if(empty($current_user))
?>
		<a href="query" name="query"></a>
		<div class="mb-3 row">
			<div class="col-md-12 wp-bp-content-width">
				<h2 class="subtitle">Renseignements complémentaires</h2>
			</div>
		</div>



<?php
/*
=================================================================================
====================		  Question personnalisé			 ====================
=================================================================================
*/

	echo ft_get_inputCustomQuestion($idEvent, $idPeriode, $__tabCustomQuery);


	if ($__event_periode->wish_is_display_calendar == "1"):
?>


		<div class="mb-3 row">
			<div class="col-md-12 wp-bp-content-width">
				<h2 class="subtitle">
					Disponibilités
					<?php if ($__event_periode->allow_wish_calendar_empty  == "0" ): ?>
					<span class='badge text-bg-warning'>Requis</span>
					<?php endif; ?>
				</h2>
				<p>Pour nous indiquer vos disponibilités, cliquez sur le créneaux de votre choix et faites votre sélection parmis les options proposées.</p>
				<?php //echo getListSecteur();?>
			</div>
		</div>

		<?php
		if ($__event_periode->wish_is_display_finder_calendar):
		?>
		
		<div class="shadow p-3 mb-5 bg-white rounded">
			<div class="row">
				<div class="col-sm-12">
					<b>Rechercher un bénévole</b>
				</div>
			</div>
			<div class="row">
				<div class="col-sm-12">
					<p>Vous pouvez rechercher un bénévole qui s'est inscrit et reprendre ses affectations, selon les contraintes actuelles</p>
				</div>
			</div>
			<?php
			// ====================		FORM EDT bene à trouver		 ====================
			?>
			<div class="mb-3 row d-flex justify-content-center">
				<label for="firstnametofind" class="col-sm-1 col-form-label">Prénom</label>
				<div class="col-sm-3">
					<input type="text" class="form-control" name="firstnametofind" id="firstnametofind" value="<?php echo htmlspecialchars((string) $firstname); ?>"
					aria-describedby="firstnametofindHelp" placeholder="Saisir le prénom du bénévole à rechercher">
				</div>
				<label for="lastnametofind" class="col-sm-1 col-form-label">Nom</label>
				<div class="col-sm-3">
					<input type="text" class="form-control" name="lastnametofind" id="lastnametofind" value="<?php echo htmlspecialchars((string) $lastname); ?>"
					aria-describedby="lastnametofindHelp" placeholder="Saisir le nom du bénévole à rechercher" >
				</div>
				<div class="col-sm-2">
					<button id="btnFindUser" class="btn btn-secondary" type="button" onclick="<?php echo "findAffectationByUserName(".$idEvent.", ".$idPeriode.");"; ?>">
						<i class="fa-solid fa-magnifying-glass"></i> Rechercher
					</button>
				</div>
				<div class="d-flex justify-content-center">
					<div id="loaderFindBenevole" class="invisible alert alert-primary "><i class="fa fa-refresh fa-spin"></i> Recherche ...</div>
				</div>
			</div>
			<?php
			// ====================		 EDT bene trouvé		 ====================
			?>

			<div class="collapse" id="collapseExample">
				<div class="card card-body">
					<div class="row">
						<div class="col-sm-12">
							<b>Bénévoles trouvés (cliquez dessus pour afficher ses affectations):</b>
							<ul class="list-group displayScrollForListUser" id="listUser" style="cursor:pointer">
								<li class="list-group-item">0 bénévoles trouvés</li>
							</ul>
						</div>
					</div>

					<div class="row">
						<div class="col-md-12 wp-bp-content-width">
							<table class="table table-striped"  id="containerTableFindBenevole">
							</table>
						</div>
					</div>


				</div>
			</div>

		</div>

		
		<?php
		endif; // wish_is_display_finder_calendar
		?>
		

		<div class="mb-3 row">
			<div class="col-md-12 justify-content-center">
				<b>Filtrer par <?php echo(getSecteurName($idEvent))?> :</b>
				<select id="filtreSecteur" class="text-start  text-truncate"  style="max-width: 100%;" onchange="findAffectationBySecteur(this);" >
					<?php echo createOptionForAllSelect($idEvent, $idPeriode);?>
				</select>
			</div>
		</div>

		<div class="mb-3 row">
			<div id="descSect" class="col-sm-12">
			</div>
		</div>
		<div class="mb-3 row">
			<div id="containerMap" class="col-sm-6">
			</div>
			<div id="containerQrcode" class="col-sm-6">
				
			</div>
		</div>

		

		<a href="calendar" name="calendar"></a>
		
		<div class="mb-3 row">
			<div class="col-md-12 wp-bp-content-width">
			<table class="table table-striped">
			  <thead>
				<tr>
					<td>
						<div class="row">
							<div class="col-4 text-center"><b>Matin</b> 00h - 12h</div>
							<div class="col-4 text-center"><b>Après-midi</b> 12h - 19h</div>
							<div class="col-4 text-center"><b>Soir</b> 19h - 00h</div>
						</div>
					</td>
				</tr>
			  </thead>
			  <tbody>
				  <?php echo getAgendaEmptyToInscription($idEvent, $idPeriode, 1);?>
			  </tbody>
			</table>
			</div>
		</div>
        

<?php

	endif; // wish_is_display_calendar


/*
=============================================================================
            BUTON Création du User
=============================================================================
*/
?>

<?php 
	if(empty($current_user) || empty($current_user->ID)):
?>
			<div class="mb-3 row">
				<div class="col-md-12 d-flex justify-content-center">
					<div class="form-check">
						<input class="form-check-input" type="checkbox" value="" id="cgv" name="cgv" required>
						<label class="form-check-label" for="cgv">
						Accepter les 
						<a class="wp-block-pages-list__item__link" href="<?php echo home_url("/index.php/conditions-generales-de-vente-et-dutilisation/"); ?>">CGVU</a>
						</label>
						<span class="badge text-bg-warning">Requis</span>
					</div>
				</div>
			</div>
<?php
	endif; // end if CGVU)
?>




		<div class="mb-3 row">
			<div class="col-md-12 wp-bp-content-width">
				<div class="d-flex justify-content-center">
					<!--input name="valider" type="hidden" /-->
					<?php if ($__event_periode->link_wish_is_blocked == "0" ): ?>
  						<input type="submit" class="btn btn-info" value="Valider son inscription">
					<?php else:	?>
						<div class="alert alert-warning">Inscription close</div>
					<?php endif; ?>
					<div class="col-sm-2">
						<a class="btn btn-outline-info" href="https://planifevent.fr/wp-content/uploads/Tuto/Pas-a-pas-inscription-PlanifEvent.pdf" role="button"><i class="fas fa-chalkboard-teacher"></i> Besoin d'aide ?</a>
					</div>
				</div>
				
				<div class="d-flex justify-content-center">
					<div id="loader" class="invisible"><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
				</div>
			</div>
		</div>
	</form>
</div>
<?php
		endif; // alreadyInscrit
	endif; // periodeIsOFF
endif; // isClosed
?>


<?php get_footer(); ?>


<script type='text/javascript' >
	/*
	jQuery(document).ready(function($) {

    
        // Attach an event for when the user submits the form
        $('#formInscription').on('submit', function(event) {
			waitingToUpdateDB();
			jQuery('#loader').removeClass('invisible');
            // Prevent the page from reloading
            //event.preventDefault();
        });
	});
	*/
	
	function waiting() {
		//document.getElementById("formInscription").submit();
		//let forms = document.getElementById("formInscription")

		//if (jQuery("#formInscription").valid()) {
			waitingToUpdateDB();
			jQuery('#loader').removeClass('invisible');
		//}

		//jQuery(btn).prop('disabled', true);
		//document.formInscription.submit(); // pour n'activté que le lacement du submit soit par un clic et non un entré
		//jQuery('#formInscription' ).submit();
	}
	
</script>