<?php
/*
    Template Name: Secteur_desc
*/



get_header();
// zone diapoerama des events
// get_template_part( 'template-parts/planifevent/front-page/cover' );



// initialisation des variables
global $wpdb;

$idEvent 		= null;
$idPeriode 		= null;
$idSecteur 		= null;
$__event		= null;
$__event_periode= null;
$dataDescSecteur= null;
$tabGPS 		= null;
$isClosed 		= false;
$periodeIsOFF   = true;
$rowTable 		= "";

if ( isset($_GET['id']) && !empty($_GET['id']) 
&&  isset($_GET['pe']) && !empty($_GET['pe']) 
&&  isset($_GET['ids']) && !empty($_GET['ids']) 
){
	$idEvent 		= (int) esc_sql($_GET['id']);
	$idPeriode 		= (int) esc_sql($_GET['pe']);
	$idSecteur 		= (int) esc_sql($_GET['ids']);
	$isClosed 		= isPeriodeOfEventClose($idEvent, $idPeriode);
	$userid			= null;
	$all_loc_secteur= [];
	$__event 		= getEvent($idEvent);
	$__event_periode = getDataEventPeriode($idEvent, $idPeriode);
	// message de retour
	
	// teste si periode actif
	$rqt = "SELECT DATEDIFF(date_end, NOW()) nbDay
			FROM event_periode
			WHERE event_id = $idEvent
			AND id = $idPeriode";
	$dataSQL = $wpdb->get_row($rqt );
	$periodeIsOFF = (empty($dataSQL) || $dataSQL->nbDay < 0 ? true: false);	


	$rqtDescSecteur = "SELECT s.id, s.name, s.descriptif
					, IFNULL(s.localisation, '') localisation, IFNULL(s.zoom, 13) zoom
					FROM secteurs s
					JOIN secteurs_periodes sp ON sp.secteur_id = s.id AND sp.event_periode_id = $idPeriode
					WHERE s.id_event = $idEvent
					AND s.is_visible = 1 
					AND s.date_delete IS NULL 
					AND sp.date_delete IS NULL 
					AND s.id = $idSecteur
					GROUP BY s.name, s.id
					ORDER BY s.name ASC";
	$dataDescSecteur = $wpdb->get_row($rqtDescSecteur);
	if (!empty($dataDescSecteur)){
		$tabGPS = json_decode($dataDescSecteur->localisation);
		// si pas défini on prend celui de l'event
		if ( empty($tabGPS) || !is_array($tabGPS) || sizeof($tabGPS) != 2){
			$tabGPS = json_decode($__event->localisation);
		}
	}

	
	$rqtPlanningSecteur = "SELECT pc.id, pc.label_jour, pc.color_day
					,  group_concat( TIME_FORMAT(pmatin.horaire, \"%Hh%i\")   	ORDER BY pmatin.horaire ) hMatin
					,  group_concat( TIME_FORMAT(pmatin.horaire_fin, \"%Hh%i\") ORDER BY pmatin.horaire ) hfMatin
					,  group_concat( pmatin.id  						  	ORDER BY pmatin.horaire ) listPlanningIdMatin
					,  group_concat( pmatin.quota_min						ORDER BY pmatin.horaire ) matin_quota_min
					,  group_concat( pmatin.quota_max						ORDER BY pmatin.horaire ) matin_quota_max
					,  group_concat( pmatin.auto_lock						ORDER BY pmatin.horaire ) matin_auto_lock
					,  group_concat( pmatin.locked							ORDER BY pmatin.horaire ) matin_locked 

					,  group_concat( TIME_FORMAT(paprem.horaire, \"%Hh%i\")  	ORDER BY paprem.horaire ) hAprem
					,  group_concat( TIME_FORMAT(paprem.horaire_fin, \"%Hh%i\") ORDER BY paprem.horaire ) hfAprem
					,  group_concat( paprem.id 								ORDER BY paprem.horaire ) listPlanningIdAprem
					,  group_concat( paprem.quota_min						ORDER BY paprem.horaire ) aprem_quota_min
					,  group_concat( paprem.quota_max						ORDER BY paprem.horaire ) aprem_quota_max
					,  group_concat( paprem.auto_lock						ORDER BY paprem.horaire ) aprem_auto_lock 
					,  group_concat( paprem.locked							ORDER BY paprem.horaire ) aprem_locked 

					,  group_concat( TIME_FORMAT(psoir.horaire, \"%Hh%i\")  	ORDER BY psoir.horaire ) hSoir
					,  group_concat( TIME_FORMAT(psoir.horaire_fin, \"%Hh%i\")	ORDER BY psoir.horaire ) hfSoir
					,  group_concat( psoir.id 								ORDER BY psoir.horaire ) listPlanningIdSoir
					,  group_concat( psoir.quota_min						ORDER BY psoir.horaire ) soir_quota_min
					,  group_concat( psoir.quota_max						ORDER BY psoir.horaire ) soir_quota_max
					,  group_concat( psoir.auto_lock						ORDER BY psoir.horaire ) soir_auto_lock 
					,  group_concat( psoir.locked							ORDER BY psoir.horaire ) soir_locked 
					FROM planning_config pc
					LEFT JOIN planning p ON pc.id = p.jour
					LEFT JOIN planning pmatin ON p.id = pmatin.id 
												AND pmatin.secteur =  $idSecteur
												AND pmatin.horaire BETWEEN \"00:00\" AND \"11:59\"
												AND pc.id = pmatin.jour
					LEFT JOIN planning paprem ON p.id = paprem.id 
												AND paprem.secteur =   $idSecteur
												AND paprem.horaire BETWEEN \"12:00\" AND \"18:59\"
												AND pc.id = paprem.jour
					LEFT JOIN planning psoir ON p.id = psoir.id 
												AND psoir.secteur =  $idSecteur
												AND psoir.horaire BETWEEN \"19:00:00\" AND \"24:00:00\"
												AND pc.id = psoir.jour
					WHERE pc.is_visible = 1
					AND pc.event_id = $idEvent 
					AND pc.event_periode_id = $idPeriode
					Group by pc.label_jour, pc.color_day, pc.id
					ORDER BY pc.ordre";

	//ATTENTION FAIT METTRE à NULL : $rqtPlanningSecteur = $wpdb->prepare($rqtPlanningSecteur);
	$calendarSecteur = $wpdb->get_results($rqtPlanningSecteur);
	if ( $calendarSecteur != null){
		$rowTable = "";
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
			$linkGPS = "";
			$changeLieu = false;
			$rqtSecteurGPS_pc = "SELECT localisation, zoom
					, gps.Adresse
					, IFNULL( IF(LENGTH(`CodePostal`)<5, CONCAT(\"0\", `CodePostal`),`CodePostal`) , \"\") CodePostal
					, gps.Ville
					FROM secteur_gps_planning_config gps
					WHERE planning_config_id = $currDayUser->id
					AND secteur_id = $idSecteur ";
			$secteurGPS_pc = $wpdb->get_row($rqtSecteurGPS_pc);
			if (!empty($secteurGPS_pc)){
				$loc_pc = $secteurGPS_pc->localisation;
				$zoom_pc = intval($secteurGPS_pc->zoom);
				$changeLieu = true;
				$title_GPS = $secteurGPS_pc->Adresse."<br>".$secteurGPS_pc->CodePostal." ".$secteurGPS_pc->Ville;
				$linkGPS = "&nbsp;<a target='blank' href='".genere_url_gmap($secteurGPS_pc->localisation)."'>s'y rendre</a>";
				$namePtGPS = '<strong>'.$currDayUser->label_jour.'</strong> ';
				$all_loc_secteur[] = array("name"=>$namePtGPS, "tabGPS"=>$loc_pc);
			}
			else{
				$loc_pc = $__event->localisation;
				$zoom_pc = $__event->zoom;
			}


			$rowTable .= '<tr>
							<td class="align-middle">
								<div class="row justify-content-between">
									<div class="col-md-12  text-start  text-truncate">
									<b style="color:'.$currDayUser->color_day .'" >'.$currDayUser->label_jour.' </b>'
									.( $changeLieu ?
										'<div class="" title="'.$title_GPS.'">
											<i class="text-warning fa-solid fa-map-location-dot"></i>'.$linkGPS.'<br>'.$title_GPS.'
										</div>'
										: '').
										'<div class="row">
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
				$rowTable .= '<div class="col-4 text-center">&nbsp;'. $divWish.'</div>';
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
					$rowTable .= '<div class="col-4 text-center"></div>';
				}
				// cas ou il y un planning définit pour ce secteur AVEC ou SANS benevole
				else{
					// on gere les mutli planning d'un secteur sur une 1/2 journée
					$currPlanningId = null;
					$rowTable .= '<div class="col-4 text-center">';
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
											, gps.Adresse
											, IFNULL( IF(LENGTH(`CodePostal`)<5, CONCAT(\"0\", `CodePostal`),`CodePostal`) , \"\") CodePostal
											, gps.Ville
											FROM secteur_gps_planning gps
											WHERE planning_id = $currPlanningId
											AND secteur_id = $idSecteur ";
						$secteurGPS_p = $wpdb->get_row($rqtSecteurGPS_p);
						if (!empty($secteurGPS_p)){
							$loc_p = $secteurGPS_p->localisation;
							$zoom_p = intval($secteurGPS_p->zoom);
							$changeLieu = true;
							$title_GPS = $secteurGPS_p->Adresse."<br>".$secteurGPS_p->CodePostal." ".$secteurGPS_p->Ville;
							$linkGPS = "&nbsp;<a target='blank' href='".genere_url_gmap($secteurGPS_p->localisation)."'>s'y rendre</a>";
							$namePtGPS = '<strong>'.$currDayUser->label_jour.': '.$__currTime[$i] .(!empty($__currTimeEnd[$i]) ? " &agrave; $__currTimeEnd[$i]" : '').'</strong> ';
							$all_loc_secteur[] = array("name"=>$namePtGPS, "tabGPS"=>$loc_p);
						}
						else{
							$loc_p = $__event->localisation;
							$zoom_p = $__event->zoom;
						}

						$rowTable .= 	'<div class="list-group-item text-start text-wrap">
											<div>
											<strong>'.$__currTime[$i] .(!empty($__currTimeEnd[$i]) ? " à $__currTimeEnd[$i]" : '').'</strong> '
											. $strQuota
											.'<span id="iconAutoLock-'.$currPlanningId.'" data-locked='.$__currLocked[$i].'
												data-quota-max='.$__currQuotaMax[$i] .' data-auto-lock='.$__currAutoLock[$i].'
												class="text-danger '.($__currLocked[$i] == 1 ? '' : 'invisible').'" >
													<span class="dashicons dashicons-lock align-middle">
													</span>
												</span>
												<br>'
												. $nbInscrit.' inscrit(s) '
												.( $changeLieu ?
												'<div class="" title="'.$title_GPS.'">
													<i class="text-warning fa-solid fa-map-location-dot"></i>'.$linkGPS.'<br>'.$title_GPS.'
												</div>' : '' )
										.'</div>
										<div><!-- pour contenir les a --> 
									';
						// on ferme la div du planning précédent s'il ya 
						$rowTable .= '</div> <!-- des a -->
								</div> <!-- list-group-item -->';
					}
					$rowTable .= '</div><!-- col4 -->';
				}
			}
			$rowTable .= '		</div><!-- row -->
							</div><!-- col12 -->
						</div><!-- row -->
					</td>
				</tr>';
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
            Modal ....
=============================================================================
*/
?>
	<div class="modal fade" id="" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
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
    
<div class="container bg-light text-dark  container-fluid">

<?php
/*
		---------------- Retour traitement confirmation suppression du secteur ---------------
*/
?>


	<div class="offset-md-2 sticky-top">
		<!-- periode off -->
		<div id="" class="col-md-10 mt-5 position-absolute alert alert-danger <?php echo ($periodeIsOFF ?  '' : 'hidden alert-dismissible');?>" >
			<strong> Cet évènement est passé </strong>
		</div>
		<!-- periode is closed -->
		<div id="" class="col-md-10 mt-5 position-absolute alert alert-danger <?php echo ($isClosed ?  '' : 'hidden alert-dismissible');?>" >
			<strong>  Cet évènement est cloturé. </strong>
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
if ( !empty($__event)  ) :
?>
	

	<div class="row ">
		<div class="col-md-12 mb-2">
			<div class="card"> 
				<div class="card-header"> 
					<div class="row ">
					<?php 
						if (!empty($__event->logo_url)){
							echo "
							<div class='col-md-1 text-center m-0 p-0'>
								<img title='$__event->name' src='$__event->logo_url' 
									style=\"max-width:40px;max-height:40px;\" />
								</div>
							<div class='col-md-11'>";
						}
						else{
							echo "<div class='col-md-12'>";
						}
					?>
						<h5 class="card-title">
							<?php 
							$dateStart = new DateTime($__event_periode->date_start);
							$dateEnd   = new DateTime($__event_periode->date_end);
							$interval  = $dateStart->diff($dateEnd);
							$strTime   = '';
							//$rowHtml .='<b>Ouvert au public : </b>';
							if($dateEnd == $dateStart){
								$strTime .='Le '.ft_dateToFrench($__event_periode->date_start, "l d F Y");
							}if($dateEnd > $dateStart){
								$strTime .='Du '.ft_dateToFrench($__event_periode->date_start, "l d F Y").' au '.ft_dateToFrench($__event_periode->date_end, "l d F Y");
							}

							echo "$__event->name - $__event_periode->name_periode - $strTime";
							?>
							<button class="btn btn-sm btn-info float-end" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDetail" aria-expanded="false" aria-controls="collapseDetail">
								<i class="fa-solid fa-circle-info"></i> Voir les détails
							</button>
						</h5>
						</div>
					</div>
				</div>
				<div class="collapse" id="collapseDetail">
					<div class="card-body">
						<div class="row">
							<div class="col-md-12">
								<div class="p-4 p-md-5 mb-4 bg-body-tertiary rounded-3 m-1 p-2 text-break">
									<?php 
									$rowHtml = "";
									$rowHtml .='<p class="mb-1">'.nl2br_html($__event->descriptif).'</p>';
									$rowHtml .= "<hr>";
									$rowHtml .='<p class="mb-1">'.nl2br_html($__event_periode->comment).'</p>';
									echo $rowHtml;
									?>
								</div>
							</div>
						</div>
					</div>
				</div> <!-- card_body -->
			</div> <!-- card -->
		</div>
	</div>

<?php 
endif;

if ( !empty($dataDescSecteur)  ) :
?>

<div class="row">
	<div class="col-sm-12 mb-2">
		<div class="card">
			<div class="card-header">
				<h5 class="card-title">
					<b><?php echo $dataDescSecteur->name;?></b>
				</h5>
				<div class="">
					cliquez sur 
					<a href="<?php echo genere_url_gmap(json_encode($tabGPS)); ?>" target="blank">
						<i class="text-warning fa-solid fa-map-location-dot"></i> s'y rendre
					</a> pour se géolocaliser et établir les itinéraires
				</div>
			</div>
			<div class="card-body">
				<div class="row">
					<div class="col-sm-12">
						<div class="p-4 p-md-5 mb-4 bg-body-tertiary rounded-3 m-1 p-2 text-break">
							<?php echo nl2br_html($dataDescSecteur->descriptif); ?>
						</div>
					</div>
				</div>


				<div class="row">
					<?php // -----------------  Colonne 1  ------------------------------ ?>
					<div class="col-sm-5">

						<div class="row m-1">
							<div class="col-md-4">
								<b><i class="fa-solid fa-map-location-dot"></i> Adresse</b>:
								<br>
								<a href="<?php echo genere_url_gmap(json_encode($tabGPS)); ?>" target="blank">
									<i class="text-warning fa-solid fa-map-location-dot"></i> s'y rendre
								</a>
							</div>
							<div class="col-md-8">
								<?php 
								if ( !empty($tabGPS) && is_array($tabGPS) && sizeof($tabGPS) == 2){
									echo getAddressFromGPS($tabGPS[0], $tabGPS[1], true);
								}
								else{
									echo "$__event->adresse<BR>$__event->CP $__event->ville";
								}
								?>
							</div>
						</div>

						<div class="row">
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
									<script>
										<?php 
										echo "
											setTimeout(displayMap, 200, '', 400
														, ".json_encode($tabGPS)."
														, ".stripslashes(json_encode($all_loc_secteur))."
														, ".( !empty($dataDescSecteur->zoom) ? $dataDescSecteur->zoom : $__event->zoom)."
														, '<b>$dataDescSecteur->name</b>', 0, 1);
											";
										
										?>
									</script>
										<div id="containerMap" class="col-sm-12 collapse show" data-bs-parent="#accordSecteurEvent">
											<div id="map" style="height: 400px;">
											</div>
										</div>
										<div id="containerQRcode" class="col-sm-12 collapse" data-bs-parent="#accordSecteurEvent">
											Flasher le QR-Code pour se géolocaliser et établir les itinéraires.
											<br>
											<img src="<?php echo genere_qrcode(home_url( '/index.php/equipe?id='.$idEvent.'&pe='.$idPeriode.'&ids='.$idSecteur)
																			,$idEvent, $idPeriode
																			, true);?>" width="300" />
										</div>
									</div>
								</div>
							</div>
						</div>


					</div>

					<?php // -----------------   Colonne 2 : TABLEAU  ------------------------------ ?>
					<div class="col-sm-7">
						<div class=" row">
							<div class="col-md-12 wp-bp-content-width">
							<table class="table table-striped">
							<thead>
								<tr>
									<td>
										<div class="row">
											<div class="col-4 text-center"><b>Matin</b></div>
											<div class="col-4 text-center"><b>Après-midi</b></div>
											<div class="col-4 text-center"><b>Soir</b></div>
										</div>
									</td>
								</tr>
							</thead>
							<tbody>
								<?php echo $rowTable; ?>
							</tbody>
							</table>
							</div>
						</div>

					</div>
				</div>


			</div>
		</div>
	</div>
</div>
        
</div>

<?php 

 endif;

get_footer(); 
?>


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
</script>