<?php //wp_head(); ?>


<?php 

// [V2] Config_planif_event est chargé par src/Core/Theme.php

$idEvent = getURLEventID();
$__event = getEvent($idEvent);

if ( !isset($__event->localisation) || empty($__event->localisation) ){
	// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
	if (!is_object($__event)) { $__event = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
	$__event->localisation = '[45.7713547044504, 3.0844277264462]';
	$__event->zoom = 5;
}

$__event;



/***
 * @return le tableau HTML avec les jours et les selecteurs d'heures
 */
function createTablePlanning($idEvent){
	global $wpdb;
	$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
	$rqt 			 = "SELECT  id, label_jour, color_day 
						FROM planning_config pc
						WHERE pc.event_id = $idEvent
						AND pc.event_periode_id = $idPeriode
						AND pc.is_visible = 1
						ORDER BY ordre";
	//$rqt 			 = $wpdb->prepare($rqt);
	$planning_config = $wpdb->get_results($rqt);
	$return = '<table class="table table-striped ">
				<thead>
				<tr>
					<th scope="col" class=" fw-bold">Jour</th>
					<th scope="col" colspan="2" class=" fw-bold">Heures définies</th>
				</tr>
				</thead>
				<tbody id="containerTableModal">';
	if ( $planning_config != null){
		foreach ($planning_config as $currDayConfig) {
			$return .= "<tr>
							<th scope='row' style='color:".$currDayConfig->color_day."' >
								<div class='text-start text-truncate ' style='width: 100px;' title='$currDayConfig->label_jour' >$currDayConfig->label_jour</div>
							</th>
							<td>
								<div class='row g-0'>
									<div class='col-md-8'>
										<select size='5' class='form-control timeRangeSelect' data-jour-id='$currDayConfig->id' id='lpHDebIdDay-$currDayConfig->id'>
										</select>
									</div>
									<div class='col-md-4'>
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
										<label>Débute à :</label>
										<span class='timeRange' id='valHDebIdDay-$currDayConfig->id'>8:00</span>
									</div>
									<div class='col-md-5'>
										<input type='checkbox' class='form-control' id='locked-$currDayConfig->id' data-format='dd'>
										<span>Verrouiller</span>
									</div>
								</div>
								<div class='row'>
									<div class='col-md-12'>
										<input type='range' class='form-control-range' id='p1HDebIdDay-$currDayConfig->id' 
											min='0' max='24' step='0.25' value='8'
										onInput=\"jQuery('#valHDebIdDay-$currDayConfig->id').html(ft_decimalToTime(jQuery(this).val()) );\">
									</div>
								</div>
								<div class='row'>
									<div class='col-md-3'>
										<input type='number' class='form-control' id='qMin-$currDayConfig->id' data-format='dd' placeholder='Min'>
									</div>
									<div class='col-md-3'>
										<input type='number' class='form-control' id='qMax-$currDayConfig->id' data-format='dd' placeholder='Max'
										onInput=\" controleCheckboxAutoLock($currDayConfig->id, jQuery('#qMin-$currDayConfig->id').val(), this); \">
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
	return $return;
}
?>

<div class="container-fluid">
	<?php /*
	<!-- 
	=============================================================================
						Modal pour la mise a jour
	=============================================================================
	-->
		
	/*
	<!-- 
	=============================================================================
						Modal envoie email
	=============================================================================
	-->
	*/
	include PE_THEME_DIR . '/views/components/modal_email.php'; 

	/*
	<!-- 
	=============================================================================
						creation du secteur
	=============================================================================
	-->
	*/
	?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalAddUpdateSecteur">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Ajout d'un(e) <?php echo getSecteurName($idEvent);?></h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
                </div>
                <form id="formAddUpdateSecteur" class="hidden">
                    <div class="row">
                        <div class="col-md-12 wp-bp-content-width">
                            <div class="mb-3 row">
								<label for="visibleSecteur" class="col-md-2 col-form-label text-end fw-bold">Visible:</label>

								<div class="col form-check form-switch">
									<input id="cbIsVisibleSecteur" name="visibleSecteur" type="checkbox" role="switch" class="form-check-input" >
									<label class="form-check-label col-form-label-sm p-0" for="cbIsVisibleSecteur">
										Visible
									</label>
								</div>

                            </div>
                            <div class="mb-3 row">
                                <label for="nameSecteur" class="col-md-2 col-form-label text-end fw-bold">Points</label>
                                <div class="col-md-3">
									<?php
										// CALCUL POINTS
										$__listDifficulte = get_difficulty_points();
										$htmlSelectEditPlanning = "<select id='selectDifficulty' name='selectDifficulty'>";
										foreach ($__listDifficulte as $key => $value) {
											$htmlSelectEditPlanning .= "<option value='$value->id' style='color:$value->color' >"
																		."<i class='fa-solid $value->icon'></i> "
																			.(40*(1+floatval($value->ratio)))." Points : $value->label</option>";
										}
										$htmlSelectEditPlanning .= "</select>";
										echo $htmlSelectEditPlanning;
									?>
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label for="nameSecteur" class="col-md-2 col-form-label text-end fw-bold">Nom</label>
                                <div class="col-md-10">
                                    <input type="text" class="form-control" name="nameSecteur"
                                    aria-describedby="nameSecteurHelp" placeholder="Saisir le nom du <?php echo getSecteurName($idEvent);?>" required>
                                </div>
                            </div>
                            <div class="mb-3 row">
                                <label for="descSecteur" class="col-md-2 col-form-label text-end fw-bold">Descriptif</label>
                                <div class="col-md-10">
									<textarea class='form-control' name='descSecteur' id='descSecteur' rows='3' class="col-md-12"
										aria-describedby="descSecteurHelp"  placeholder="Saisir les explications nécéssaires"></textarea>
                                </div>
                            </div>
							<?php 
								$__prefix_composant_form_map = Config_planif_event::__PREFIX_COMPOSANT_FORM_MAP_EDIT_ALL ;
								include PE_THEME_DIR . '/views/components/form_map.php'; 
							?>
							<?php /*
								if ( empty($__event) || empty($__event->CP) ){
									echo('
									<div class="mb-3 row">
										<div class="col-md-12 ">
											<div id="noAdresse" class="alert alert-warning">En définissant un code postal à l\'évènement, vous aurez des points GPS plus précis</div>
										</div>
									</div>');
								}*/
							?>
                            <!--div class="mb-3 row">
								<div class="col-md-2 ">
									<label class="col-form-label text-end fw-bold">Localisation</label>
									Latitude:<br>
									<input type="number" step="0.00001" class="form-control"  id="locLat" name="locLat" aria-describedby="locHelp" placeholder="" >
									Longitude:<br>
									<input type="number" step="0.00001" class="form-control" id="locLong"  name="locLong" aria-describedby="locHelp" placeholder="" >
									Zoom:<br>
									<input type="number" step="1" class="form-control" id="locZoom"  name="locZoom" aria-describedby="locHelp" placeholder="" >
								</div>
								<div id="containerMapEdit" class="col-sm-9"></div>
                            </div-->
                        </div>
                    </div>
                    <!--div class="row">
                        <div class="col-md-12 wp-bp-content-width">
                            <div class="mb-3 row">
                                <label for="groupeSecteur" class="col-md-3 col-form-label">Regrouper sous le nom de :</label>
                                <div class="col-md-9">
                                    <input type="text" class="form-control" name="groupeSecteur"
                                    aria-describedby="groupeSecteurHelp" placeholder="Saisir le nom qui groupe ce secteur avec d'autres secteurs">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 wp-bp-content-width">
                            <div class="mb-3 row">
                                <label for="pageExcel" class="col-md-4 col-form-label">Page Excel</label>
                                <div class="col-md-8">
                                    <input type="text" name="pageExcel" class="form-control bfh-phone" 
                                    data-format="ddddd"  placeholder="Saisir numéro de la feuille Excel">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 wp-bp-content-width">
                            <div class="mb-3 row">
                                <label for="cellExcel" class="col-md-4 col-form-label">Cellule Excel</label>
                                <div class="col-md-8">
                                    <input type="text" name="cellExcel" class="form-control bfh-phone"
                                    data-format="ddddd"  placeholder="Saisir numéro de la feuille Excel">
                                </div>
                            </div>
                        </div>
                    </div-->
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnAddSecteur">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>
    
	<?php
	/*
	<!-- 
	=============================================================================
						Update du planning du secteur
	=============================================================================
	-->
	*/
	?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalUpdatePlanningSecteur">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Plannning <?php echo getSecteurName($idEvent);?> : Heures et caractéristiques</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
                </div>
                <form id="formAddUpdatePlanningSecteur" class="hidden">
					<!-- definition du planning -->
                    <div class="row">
                        <div class="col-md-12 wp-bp-content-width" id="containerArrayPlanning">
								<?php //echo createTablePlanning($idEvent); ?>
                        </div>
                    </div>
                </form>
				<div id="NoDay" class="row hidden">
					<div class="col-md-12 wp-bp-content-width badge text-bg-secondary">
						<h5 class="">
						Veuillez ajouter des jours à votre édition, pour afficher le calendrier.
						<br>
						Allez sur la page "Configuration de votre évènement".
						</h5>
					</div>
				</div>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnSavePlanningSecteur">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>
	


	<?php
	/*
	<!-- 
	=============================================================================
						Update GPS secteur
	=============================================================================
	-->
	*/
	?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalCRUDSecteurGPS">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Géolocalisation : Définir un lieu différent à ce moment de l'organisation.</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
                </div>
                <form id="formCRUDSecteurGPS" class="hidden">
					<?php 
						$__prefix_composant_form_map =  Config_planif_event::__PREFIX_COMPOSANT_FORM_MAP_EDIT_GPS;
						include PE_THEME_DIR . '/views/components/form_map.php'; 
					?>

					<?php /*
						if ( empty($__event) || empty($__event->CP) ){
							echo('
							<div class="mb-3 row">
								<div class="col-md-12 ">
									<div id="noAdresse" class="alert alert-warning">En définissant un code postal à l\'évènement, vous aurez des points GPS plus précis</div>
								</div>
							</div>');
						} */
					?>
					<!--div class="mb-3 row">
						<!--div class="col-md-12 "><div id="zonelabelAdressFull"></div></div->
						<div class="col-md-3 text-end">
							<b><label for="nameEvent" class="col-form-label">Localisation: </label></b>
							<button type="button" class="btn btn-primary" onclick="displayMapAdresse()" >
							Afficher sur la carte
							</button>
						</div>
						<div class="col-sm-8" id="inputAdressFull">
							<div class="mb-3 row">
								<div class="col-sm-12">
									<input type="text" class="form-control" name="adresseEvent"  value=""
										placeholder="Votre adresse">
								</div>
							</div>
							<div class="row">
								<div class="col-sm-3">
									<input type="text" name="CPEvent" class="form-control bfh-phone" value=""
										data-format="ddddd" size=5 placeholder="Le code postal">
								</div>
								<div class="col-sm-9">
									<input type="text" class="form-control" name="villeEvent"  value=""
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
					<div class="mb-3 row">
						<div class="col-md-2 ">
							<label class="col-form-label text-end fw-bold">Localisation</label>
							Latitude:<br>
							<input id="locLatSecteurGPS" name="locLat" 
								type="number" step="0.00001" class="form-control" aria-describedby="locHelp" placeholder="" >
							Longitude:<br>
							<input id="locLongSecteurGPS" name="locLong"
								type="number" step="0.00001" class="form-control" aria-describedby="locHelp" placeholder="" >
							Zoom:<br>
							<input id="locZoomSecteurGPS" name="locZoom" 
								type="number" step="1" class="form-control" aria-describedby="locHelp" placeholder="" >
						</div>
						<div id="containerMapEditSecteurGPS" class="col-md-9"></div>
					</div-->
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-danger  me-auto" id="btnSuppSecteurGPS">Supprimer</button>
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnSaveSecteurGPS">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>


	<?php
	/*
	<!-- 
	=============================================================================
						Update Jour/heure Data secteur
	=============================================================================
	-->
	*/
	?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalCRUDSecteurDataTimeDay">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Informations & Questions  spécifiques</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
                </div>
                <form id="formCRUDSecteurDataTimeDsay" class="hidden">
					<?php 
						
						include PE_THEME_DIR . '/views/components/accordion_structure.php';
					?>
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-danger  me-auto" id="btnSuppSecteurDataTimeDay">Supprimer</button>
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnSaveSecteurDataTimeDay">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>

	<?php /*
	<!-- 
	=============================================================================
						suppression du secteur
	=============================================================================
	-->
	*/?>

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteSecteur">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression <?php echo getSecteurName($idEvent);?></h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-start">
				<div class="text-center"><b>Confirmez-vous la suppréssion du/de <?php echo(getSecteurName($idEvent))?>  ?</b></div>*
				<br>
 				<div class="mb-3">
					<div class="form-check-inline">
						<input class="form-check-input" type="radio" name="deleteForAllPeriode" value="1" checked>
						<label class="form-check-label" for="exampleRadios1">
							Pour édition :<?php echo getHTMLSelectPeriodPubliOfEvent($idEvent, false, "", "selectPeriodeForDeleteSecteur"); ?>
							<br>Ce/Cette <?php echo(getSecteurName($idEvent))?> pourra se réinscrire sur les éditions futurs
						</label>
					</div>
					<br>
					<br>
					<div class=" form-check-inline">
						<input class="form-check-input" type="radio" name="deleteForAllPeriode" value="2">
						<label class="form-check-label" for="exampleRadios2">
							Définitivement pour tout l'évènement
						</label>
					</div>
				</div>
				<div class="invisible loaderDelete"><i class="fa fa-refresh fa-spin"></i> Suppréssion en cours ...</div>
			</div>
            <div class="hidden loaderData alert alert-dark" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteSecteur">Oui, supprimer</button>
			<button type="button" class="btn btn-primary hide" id="btnDeleteSecteurOk">Ok</button>
		  </div>
		</div>
	  </div>
	</div>
	
	<?php /*
	<!-- 
	=============================================================================
						Ajout d'un responsable du secteur
	=============================================================================
	-->
	*/?>

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalAddBenevole">
	  <div class="modal-dialog  modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title text-start  text-truncate">Responsables <?php echo getSecteurName($idEvent);?></h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<?php 
			$listeOfSelect = 'listBenevole'; 
			$isMutliSelect = true; 
			$nameFctCallBackFiltre = 'reset_selecteur_benevole_by_filtre';
			include_once PE_THEME_DIR . '/views/components/selecteur_data.php'; 
			?>
			<?php /*
			<div id="cbEdition" class="row" >
				<div class="col-md-3">
					<b>Pour quelle édition :</b> 
                </div>
				<div class="col-md-10 wp-bp-content-width">
					<?php  echo getHTMLCheckBoxPeriodPubliOfEvent($idEvent, true, "", "selectPeriodeAddREsp"); ?>
                </div>
			</div>
			*/ ?>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary hide" id="btnAddBenevoleOk">Ok</button>
		  </div>
		</div>
	  </div>
	</div>
    
	
	<?php /*
	<!-- 
	=============================================================================
						Corps de page
	=============================================================================
	-->
	*/
	?>

	<div class="row" id="mainContainer">
        
	<?php /*
        <!-- 
		---------------- Retour traitement confirmation suppression du secteur ---------------
        -->
	*/?>
		<div class="offset-md-2 col-md-8 sticky-top position-absolute">
            <!-- fenetre generique -->
            <div id="alertLoadRunning" class="hidden alert alert-primary alert-dismissible hide">
                 <strong><i class="fa fa-refresh fa-spin"></i> Chargement des données en cours ...</strong>
            </div>
            <div id="alertUpdateRunning" class="hidden alert alert-warning alert-dismissible hide">
                 <strong><i class="fa fa-refresh fa-spin"></i> Traitement en cours :</strong>
            </div>
            <!-- update -->
            <div id="alertUpdateError" class="hidden alert alert-danger alert-dismissible hide">
                 <strong> Traitement en erreur </strong> - Reessayez ou contactez votre administrateur
            </div>
            <div id="alertUpdateSuccess" class="hidden alert alert-success alert-dismissible hide">
                 <strong> Traitement réussi </strong>
            </div>

            <!-- delete secteur -->
            <div id="alertDeleteError" class="hidden alert alert-danger alert-dismissible hide">
                 <strong> Suppression avec erreur </strong> - Reessayez ou contactez votre administrateur
            </div>
            <div id="alertDeleteSuccess" class="hidden alert alert-success alert-dismissible">
                 <strong> Suppression réussi </strong>
            </div>
        </div>
	<?php /*
        <!-- 
		------------------------------------------------------------------------
							liste des secteurs
		------------------------------------------------------------------------
		-->
	*/?>
		<div class="col-md-5">
            <div class="row subtitle">
                <div class="col-md-9 ">
            		<div class="row" id="rowDisplaySecteurLabelle">
						<h4 class="col-md-12 ">

						
					<?php  
						global $current_user;
						if( in_array('administrator', $current_user->roles)
						//|| isResponsableSecteur($current_user->ID, $idEvent)
						|| isAdminEvent($current_user->ID, $idEvent)
						|| isCreatorEvent($current_user->ID, $idEvent) ) :
					?>
							<i class="fa-solid fa-edit btn btn-info btn-sm" 
							title="Changer le nom"
							onclick="jQuery('#rowEditSecteurLabelle').removeClass('hidden');jQuery('#rowDisplaySecteurLabelle').addClass('hidden');"></i> 
					<?php 
						endif;
					?>


							<?php echo $secteurLabelle = ucfirst(getSecteurName($idEvent));?>
						</h4>
                	</div>
					<?php  
						global $current_user;
						if( in_array('administrator', $current_user->roles)
						//|| isResponsableSecteur($current_user->ID, $idEvent)
						|| isAdminEvent($current_user->ID, $idEvent)
						|| isCreatorEvent($current_user->ID, $idEvent) ) :
					?>
					<div class="row toast-header hidden" id="rowEditSecteurLabelle">
						<div class="form-inline" >
							<div class="mb-3">
								<input type="text" class="col-md-9 btn-sm" name="secteurLabelle" id="secteurLabelle" size=33 value="<?php echo $secteurLabelle; ?>"
									aria-describedby="secteurLabelleHelp" placeholder="Le nouveau nom" required>
								&nbsp;
								<button type="submit" class="btn btn-outline-secondary btn-sm"  onclick="jQuery('#rowEditSecteurLabelle').addClass('hidden');jQuery('#rowDisplaySecteurLabelle').removeClass('hidden');"><i class="fas fa-backspace"></i></button>
								&nbsp;
								<button type="submit" class=" btn btn-outline-success btn-sm" onclick="setRenameSecteur(<?php echo $idEvent; ?>);"><i class="far fa-check-circle"></i></button>
							</div>
						</div>
					</div>
					<?php 
						endif;
					?>
                </div>
				<?php  
					global $current_user;
					if( in_array('administrator', $current_user->roles)
					//|| isResponsableSecteur($current_user->ID, $idEvent)
					|| isAdminEvent($current_user->ID, $idEvent)
					|| isCreatorEvent($current_user->ID, $idEvent) ) :
				?>
                	<div class="col-md-3">
						<?php // [V2] il manquait l'argument idSecteur (null) : tout était décalé et la carte ne s'affichait pas à la création ?>
						<button id="btnNewSecteur" class="btn btn-sm btn-info" type="button"
							 onclick="editAddSecteur(<?php echo $idEvent.', null, null, '.$__event->localisation.', '.$__event->zoom.', \''.Config_planif_event::__PREFIX_COMPOSANT_FORM_MAP_EDIT_ALL.'\''; ?>)"
							 data-adresse="<?php echo(esc_html($__event->adresse.' '.$__event->CP.' '.$__event->ville)) ?>">
							<div><i class="fas fa-street-view"></i> Ajouter</div>
						</button>
                	</div>
				<?php 
					endif;
				?>
            </div>

			<?php 
				$listeOfSelect = 'lSecteurs'; 
				$isMutliSelect = false; 
				//$displaySelectPeriode = false;
				$displayFiltre = false;
				$nameFctCallBackSelecteurPeriode = 'reset_admin_ficheSecteur';
				include PE_THEME_DIR . '/views/components/selecteur_data.php';
			?>

			<div class="row">
				<div class="col-md-12">
                    <div id="ficheSecteur">
                    </div>
                </div>
			</div>
			<div class="row">
				<div class="col-md-12">
                    <div class="text-center invisible loaderDataSecteur alert alert-primary ">
                        <i class="fa fa-refresh fa-spin"></i> Chargement des données ...
                    </div>
                </div>
            </div>
		</div>

	<?php /*
		<!-- 
		------------------------------------------------------------------------
							Agenda des secteurs
		------------------------------------------------------------------------
		-->
	*/?>

		<div class="col-md-7 wp-bp-content-width">
			<div class="row hidden" id="rowTitlePeriode">
				<div class="col-md-12 wp-bp-content-width alert alert-dark m-0 p-1 fw-bold">
					Vous travaillez sur : <?php  echo getHTMLSelectPeriodPubliOfEvent($idEvent, false, "changePeriodeOnSecteur(this);"); ?>
                </div>
			</div>
			<div class="row hidden  align-items-center" id="rowTitleName">
			</div>
			<div class="row">
				<div class="col-md-12">
					<div id="loaderToolbar"  class="invisible hidden alert alert-primary text-center">
						<i class="fa fa-refresh fa-spin"></i> Chargement des données...
					</div>
				</div>
			</div>
			<div class="align-items-center" id="rowTitleBtnSave">
				<div class="col-md-10 wp-bp-content-width">
					<h4>Sélectionnez un(e) <?php echo getSecteurName(getURLEventID());?> pour afficher ses bénévoles</h4> 
                </div>
			</div>
			<div class="row">
				<div class="col-md-12 wp-bp-content-width">
					<table class="table table-striped table-scroll">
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
					  <tbody id="containerTable">
						  <?php echo getAgendaEmpty($idEvent); ?>
					  </tbody>
					</table>
				</div>
			</div>
		</div>

		
	</div>
</div>