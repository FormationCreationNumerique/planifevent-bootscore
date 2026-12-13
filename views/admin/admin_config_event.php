
<?php //wp_head(); ?>

<?php

$idEvent = getURLEventID();
$__event = getEvent($idEvent);
$__lastPeriode = getLastPeriodeOfEvent($idEvent);


function createHTMLListEventCreatedAndOuEdition($idEvent){
	global $wpdb;
	global $current_user;
	$return = "";
	$htmlListSelectEvent = "<select id='selectImportEvent' onChange='showPeriodOfEvent(this)'>";
	$htmlListSelectPeriode = "<select id='selectImportPeriode' onChange='showBtnImportValid(this)'>";
	$hidden = "";
	
	// les events dont le user est le createur
	if (isCreatorEvent($current_user->ID , $idEvent)){
		$rqt = "SELECT e.ide, e.name
				FROM mod17_events e
				WHERE e.user_id  = $current_user->ID 
				AND e.date_delete IS NULL
				ORDER BY e.name";
	}
	// ou uniquement les éditions de l'event en vigueur pour l'admin
	else{
		$rqt = "SELECT e.ide, e.name
				FROM mod17_events e
				JOIN admin_event ae ON ae.event_id = e.ide
				WHERE e.date_delete IS NULL
				AND e.ide = $idEvent
				AND ae.user_id  = $current_user->ID 
				AND ae.date_delete IS NULL
				ORDER BY e.name";
	}
	$ListEvent = $wpdb->get_results($rqt);

	foreach ($ListEvent as $key => $event) {
		$htmlListSelectEvent .= "<option value='$event->ide'>$event->name</option>";  

		$rqt = "SELECT * FROM event_periode 
				WHERE event_id  = $event->ide AND date_delete IS NULL
				ORDER BY name_periode";
		$ListPeriode = $wpdb->get_results($rqt);
		foreach ($ListPeriode as $key => $periode) {
			$htmlListSelectPeriode .= "<option class='optP-$event->ide $hidden' value='$periode->id'>$periode->name_periode</option>"; 
		}
		$hidden = "hidden";
	}
	$htmlListSelectPeriode .= "</select>";
	$htmlListSelectEvent .= "</select>";

	$return = "<div class='mb-3'>
					<label class='form-check-label'>
						Mes évènements: 
					</label>
					$htmlListSelectEvent
				</div>
				<div class='mb-3'>
				<label class='form-check-label'>
					Les éditions: 
				</label>
				$htmlListSelectPeriode
				</div>";

	return $return;
}


?>

<div id="mainContainer" class="container-fluid">

<?php
/*
=============================================================================
					Modal pour la mise a jour de l'event
=============================================================================
*/

include PE_THEME_DIR . '/views/components/modal_event.php';

?>


<?php
//================== Ajout d'un admin ===============================
?>

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalAddAdmin">
	  <div class="modal-dialog  modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title text-start  text-truncate">Administrateur</h5>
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
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary hide" id="btnAddBenevoleOk">Ok</button>
		  </div>
		</div>
	  </div>
	</div>
    

<?php
//================== creation du jour ===============================
?>


	<div class="modal fade" tabindex="-1" role="dialog" id="modalAddUpdateDay">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Ajout/Edit d'un jour</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
                <form id="formAddUpdateDay" >
                    <div class="mb-3 row">
                        <div class="col-md-4 offset-md-1">
							<div class="form-check form-switch">
								<input type="checkbox" role="switch" class="form-check-input" 
									id="isVisibleDay" name="visibleDay" checked >
								<label class="form-check-label" for="isVisibleDay">
									Afficher sur le formulaire
								</label>
							</div>
						</div>
                        <label for="colorDay" class="col-md-3 col-form-label fw-bold text-md-end">Couleur :</label>
						<div id="cp-component" class="input-group col-md-3">
							<input type="hidden" name="colorDay" value="#269faf" class="form-control" />
							<span class="input-group-addon"><i class=" border border-secondary" style="vertical-align: bottom;"></i></span>
						</div>
					</div>
                    <div class="mb-3 row">
                        <label for="dateDay" class="col-md-2 col-form-label fw-bold text-md-end">Date:</label>
                        <div class="col-md-3">
                            <input type="date" name="dateDay" class="form-control" 
							<?php 
							$today = new datetime('NOW');
							$today = $today->format('Y-m-d');
							echo ' value="'.$today.'" '; 
							?>
							 required
                            oninput="jQuery('#nameDay').val(ft_changNomLettreDuJour(jQuery(this).val()) );">
                        </div>
                    </div>
                    <div class="row">
                        <label for="nameDay" class="col-md-2 col-form-label fw-bold text-md-end">Nom du jour:</label>
                        <div class="col-md-3">
                          <input type='checkbox' class='form-control' id='cbCustomName' oninput="changeNameDay(jQuery(this).is(':checked') );">
                          <span class=" fw-bold">Personalisé</span>
                        </div>
						<div><span class="badge text-bg-warning">Requis</span></div>
                    </div>
                    <div class="mb-3 row">
                        <div class="col-md-9 offset-md-2">
                          <input type="text" class="form-control" name="nameDay" id="nameDay" disabled
                            aria-describedby="nameDayHelp" placeholder="Saisir le nom du jour"  >
                        </div>
                    </div>
                   <input type="text" name="id" class="hidden" >
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnValidateDay">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>

<?php
/*
=================================================================================
====================		  suppression du jour		 ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteDay">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression du jour</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-center">
				Confirmez-vous la suppréssion du jour ?
			</div>
            <div class="hidden loaderData alert alert-dark" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteDayConfirm">Oui, supprimer</button>
		  </div>
		</div>
	  </div>
	</div>

<?php
/*
=================================================================================
====================		  creation d'une question		 ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalAddUpdateQuestion">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Ajout/Edit d'une question</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
                <form id="formAddUpdateDay" >
					<div class="row">
						<div class="col-md-6">
							<div class="mb-3 row">
								<div class="col-md-11 offset-md-1">
									<div class="form-check form-switch">
										<input type="checkbox" role="switch" class="form-check-input" 
											id="isActif" name="isActif" checked >
										<label class="form-check-label" for="isActif">
											Afficher sur le formulaire
										</label>
									</div>
								</div>
								<!--b><label for="statut" class="col-sm-3 col-form-label text-md-end">Visible:</label></b>
								<div class="col-md-3 btn-group btn-group-toggle" data-bs-toggle="buttons">
									<label class="btn btn-info">
										<input type="radio" name="statut" id="isNoActif" value="1" selected> Non
									</label>
									<label class="btn btn-info active">
										<input type="radio" name="statut" id="isActif" value="0"> Oui
									</label>
								</div-->
							</div>
							<div class="mb-3 row">
								<div class="col-md-11 offset-md-1">
									<div class="form-check form-switch">
										<input type="checkbox" role="switch" class="form-check-input" 
											id="isRequis" name="isRequis" >
										<label class="form-check-label" for="isRequis">
											Requis sur le formulaire
										</label>
									</div>
								</div>
								<!--b><label for="statut" class="col-sm-3 col-form-label text-md-end">Requis:</label></b>
								<div class="col-md-3 btn-group btn-group-toggle" data-bs-toggle="buttons">
									<label class="btn btn-info active">
										<input type="radio" name="statut" id="isNoRequis" value="0" selected> Non
									</label>
									<label class="btn btn-info ">
										<input type="radio" name="statut" id="isRequis" value="1"> Oui
									</label>
								</div-->
							</div>
							<div class="row">
								<label for="labelQ" class="col-md-12 col-form-label">
									<span class="badge text-bg-warning">Requis</span><b>Question: </b>
								</label>
							</div>
							<div class="mb-3 row">
								<div class="col-md-12">
								<input type="text" class="form-control" name="labelQ" id="labelQ"
									aria-describedby="labelQHelp" placeholder="Saisir la question" onkeyup="displayQuestion()">
								</div>
							</div>
							<div class="row">
								<b><label for="labelQ_sumup" class="col-md-12 col-form-label text-md-end">Nom de l'indicateur : </label></b>
							</div>
							<div class="mb-3 row">
								<div class="col-md-12">
									<p>Pour la fiche bénévole et les exports tableurs/PDF</p>
									<input type="text" class="form-control" name="labelQ_sumup" id="labelQ_sumup"
										aria-describedby="labelQ_sumupHelp" placeholder="Saisir l'intitulé">
								</div>
							</div>
							<div class="row">
								<b><label for="comment" class="col-md-12 col-form-label text-md-end">Commentaire : </label></b>
							</div>
							<div class="mb-3 row">
								<div class="col-md-12">
									<textarea class='form-control' name='comment' id='comment' rows='3' class="col-md-12" onkeyup="displayQuestion()"
										aria-describedby="commentHelp"  placeholder="Saisir les explications nécéssaires"></textarea>
								</div>
							</div>
							<div class="mb-3 row">
								<b><label for="typeQuestion" class="col-sm-3 col-form-label text-md-end">Type: </label></b>
								<div><span class="badge text-bg-warning">Requis</span></div>
								<div class="col-md-9">
									<select id="typeQuestion" onchange="displayQuestion();">
										<option value=1 selected="true">Zone libre une ligne</option>
										<option value=2>Zone libre multi-lignes</option>
										<option value=3>Liste déroulante</option>
										<option value=4>Case à option</option>
										<option value=5>Case à cocher</option>
										<option value=6>Date</option>
										<option value=7>Nombre</option>
									</select>
								</div>
							</div>
							<div class="invisible" id="zoneValues">
								<div class="row">
									<b><label for="comment" class="col-md-12 col-form-label text-md-end">Valeurs :</label></b>
									<div><span class="badge text-bg-warning">Requis</span></div>
								</div>
								<div class="mb-3 row" >
									<div class="col-md-12">
										<p>Ecrire les valeurs attendues. Chaque retour à la ligne correspond à une valeur</p>
										<p>Pour les <b>Cases à option</b>, la 1ere ligne correspond à la valeur par défaut</p>
										<textarea name="textarea" rows="4" class="col-md-12" id="listValue"  onkeyup="displayQuestion()">Valeur 1
Valeur2
...</textarea>
									</div>
								</div>
							</div>
						</div>
						<div class="col-md-6 ">
							<div class="row">
								<div class="col-md-12">
									<H4>Visualisation:</h4>
								</div>
							</div>
							<div class="row">
								<div class="col-md-12">
								</div>
							</div>
							<div class="row sticky-top">
								<div class="col-md-12 alert alert-info">
									<div id="zoneVisu" class=" sticky-top">
									</div>
								</div>
							</div>
                    	</div>
                    </div>
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnValidateQuestion">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>

<?php
/*
=================================================================================
====================		  suppression d'une question	 ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteQuery">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression d'une question</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-center">
				Confirmez-vous la suppréssion de la question ?
			</div>
            <div class="hidden loaderData alert alert-dark" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteQueryConfirm">Oui, supprimer</button>
		  </div>
		</div>
	  </div>
	</div>
<?php
/*
=================================================================================
====================		  suppression d'un event	 ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteEvent">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression de l'évènement</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-center">
				Confirmez-vous la suppréssion de l'évènement ?
				<!--p>Si vous avez des inscrits, la suppression s'applique sur l'accès des responsables de secteur et des administrateurs.</p>
				<p>Les bénévoles inscrits à votre évènement garderont leur fiche. A eux d'abandonner leur adhésion..</p-->
			</div>
            <div class="hidden loaderDeleteEvent alert alert-dark" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteEventConfirm">Oui, supprimer</button>
		  </div>
		</div>
	  </div>
	</div>

<?php
/*
=================================================================================
====================		  import d'une edition	 ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalImportEdition">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Importer les données d'une autre édition</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
            <div class="hidden loaderImport alert alert-primary" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
            </div>
			<p>En tant que créateur, vous pouvez importer toutes les éditions de tous les évènements dont vous avez crées.</p>
			<p>En tant qu'administrateur, vous ne pouvez importer que les éditions de l'évènement en vigueur.</p>

			<div class="row">
				<div class="col-md-12">
					<?php echo createHTMLListEventCreatedAndOuEdition($idEvent); ?>
				</div>
			</div>


			<div class="row">
				<div class="col-md-12">
					<label class="form-check-label" >
						Vous souhaitez reprendre :
					</label>
					<div class="form-check">
						<input class="cbAllDisabled" type="checkbox" value="1" id="cbConfig"  disabled="disabled"/>
						<label class="form-check-label" for="cbConfig">
							la configuration (autorisation, Affichage, Droit à l'image)
						</label>
					</div>
					<div class="form-check">
						<input class="cbAllDisabled" type="checkbox" value="1" id="cbTxtWelcome"  disabled="disabled"/>
						<label class="form-check-label" for="cbTxtWelcome">
							le texte d'accueil
						</label>
					</div>
					<div class="form-check">
						<input class="cbAllDisabled" type="checkbox" value="1" id="cbDoc"  disabled="disabled"/>
						<label class="form-check-label" for="cbDoc">
							les fichiers (documents PDF, tableur, ...)
						</label>
					</div>
					<div class="form-check">
						<input class="cbAllDisabled" type="checkbox" value="1" id="cbQuery"  disabled="disabled"/>
						<label class="form-check-label" for="cbQuery">
							les questions
						</label>
					</div>
				</div>
			</div>
				
			<div class="row">
				<div class="col-md-12">
					<div class="form-check">
						<input class="cbModeCopie cbAllDisabled" type="checkbox" value="1" id="cbDays"  disabled="disabled"
							onchange="let cb = document.getElementById('cbDays');
									  jQuery('#cbSecteur').attr('disabled', !cb.checked);
									  jQuery('#cbSecteur').removeAttr('checked');
									  jQuery('#cbPlanning').attr('disabled', 'disabled');
									  jQuery('#cbPlanning').removeAttr('checked');
									  jQuery('#cbPlanningGPS').attr('disabled', 'disabled');
									  jQuery('#cbPlanningGPS').removeAttr('checked');
									  jQuery('#cbResponsable').attr('disabled', 'disabled');
									  jQuery('#cbResponsable').removeAttr('checked');
									  jQuery('#cbBenevolesOffLine').attr('disabled', 'disabled');
									  jQuery('#cbBenevolesOffLine').removeAttr('checked');
									  jQuery('#cbBenevoles').attr('disabled', 'disabled');
									  jQuery('#cbBenevoles').removeAttr('checked');
									  ">
						<label class="form-check-label" for="cbDays">
							les jours
						</label>
					</div>
					<div class="form-check">
						<input class="cbModeCopie cbAllDisabled" type="checkbox" value="2" id="cbSecteur" disabled="disabled"
							onchange="let cb = document.getElementById('cbSecteur');
									  jQuery('#cbPlanning').attr('disabled', !cb.checked);
									  jQuery('#cbPlanning').removeAttr('checked');
									  jQuery('#cbPlanningGPS').attr('disabled', 'disabled');
									  jQuery('#cbPlanningGPS').removeAttr('checked');
									  jQuery('#cbResponsable').attr('disabled', 'disabled');
									  jQuery('#cbResponsable').removeAttr('checked');
									  jQuery('#cbBenevolesOffLine').attr('disabled', 'disabled');
									  jQuery('#cbBenevolesOffLine').removeAttr('checked');
									  jQuery('#cbBenevoles').attr('disabled', 'disabled');
									  jQuery('#cbBenevoles').removeAttr('checked');
									  ">
						<label class="form-check-label" for="cbSecteur">
							les <?php echo getSecteurName($idEvent)?>(s) attaché.e(s) aux jours
						</label>
					</div>
					<div class="form-check">
						<input class="cbModeCopie cbAllDisabled" type="checkbox" value="3" id="cbPlanning" disabled="disabled"
							onchange="let cb = document.getElementById('cbPlanning');
									  jQuery('#cbPlanningGPS').attr('disabled', !cb.checked);
									  jQuery('#cbPlanningGPS').removeAttr('checked');
									  jQuery('#cbResponsable').attr('disabled', 'disabled');
									  jQuery('#cbResponsable').removeAttr('checked');
									  jQuery('#cbBenevolesOffLine').attr('disabled', 'disabled');
									  jQuery('#cbBenevolesOffLine').removeAttr('checked');
									  jQuery('#cbBenevoles').attr('disabled', 'disabled');
									  jQuery('#cbBenevoles').removeAttr('checked');
									  ">
						<label class="form-check-label" for="cbPlanning">
							les plannings des <?php echo getSecteurName($idEvent)?>(s)
						</label>
					</div>
					<div class="form-check">
						<input class="cbModeCopie cbAllDisabled" type="checkbox" value="4" id="cbPlanningGPS" disabled="disabled"
							onchange="let cb = document.getElementById('cbPlanningGPS');
									  jQuery('#cbResponsable').attr('disabled', !cb.checked);
									  jQuery('#cbResponsable').removeAttr('checked');
									  jQuery('#cbBenevolesOffLine').attr('disabled', 'disabled');
									  jQuery('#cbBenevolesOffLine').removeAttr('checked');
									  jQuery('#cbBenevoles').attr('disabled', 'disabled');
									  jQuery('#cbBenevoles').removeAttr('checked');
									  ">
						<label class="form-check-label" for="cbPlanningGPS">
							les point GSP des planning des <?php echo getSecteurName($idEvent)?>(s)
						</label>
					</div>
					<div class="form-check">
						<input class="cbModeCopie cbAllDisabled" type="checkbox" value="5" id="cbResponsable" disabled="disabled"
							onchange="let cb = document.getElementById('cbResponsable');
									  jQuery('#cbBenevolesOffLine').attr('disabled', !cb.checked);
									  jQuery('#cbBenevolesOffLine').removeAttr('checked');
									  jQuery('#cbBenevoles').attr('disabled', 'disabled');
									  jQuery('#cbBenevoles').removeAttr('checked');
									  ">
						<label class="form-check-label" for="cbResponsable">
							les responsables des <?php echo getSecteurName($idEvent)?>(s)
						</label>
					</div>
					<div class="form-check">
						<input class="cbModeCopie cbAllDisabled" type="checkbox" value="6" id="cbBenevolesOffLine" disabled="disabled"
							onchange="let cb = document.getElementById('cbBenevolesOffLine');
									  jQuery('#cbBenevoles').attr('disabled', !cb.checked);
									  jQuery('#cbBenevoles').removeAttr('checked');
									  ">
						<label class="form-check-label" for="cbBenevolesOffLine">
							les agendas des bénévoles importés (sans création de compte) avec inscription à l'édition
						</label>
					</div>
					<div class="form-check alert alert-warning">
						<input class="cbModeCopie cbAllDisabled" type="checkbox" value="7" id="cbBenevoles" disabled="disabled">
						<label class="form-check-label" for="cbBenevoles">
							les agendas des bénévoles actifs (ayant un compte) avec inscription à l'édition
						</label>
						<i class="fa-solid fa-triangle-exclamation"></i> Vigilance : vos intervenants peuvent mal prendre qu'on affecte leur agenda sans demander leur avis.
					</div>
					
				</div>
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnImportEditionConfirm">Oui, Importer</button>
		  </div>
		</div>
	  </div>
	</div>









<?php
/*
=================================================================================
====================		  modificaiton d'une édition		 ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalEditEdition">
	  <div class="modal-dialog modal-xl" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Modification d'une édition</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div id="formUpdateEdition">
			</div>
            <div class="hidden loaderData alert alert-dark" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnEditEditionConfirm">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>



	<?php
/*
=================================================================================
====================		  modification du texte de édition ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalUpdateDescEdition">
	  <div class="modal-dialog modal-xl" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Texte de bienvenue sur le formulaire</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div id="formUpdateDescEdition">
				<div class="mb-3 row">
					<div class="col-md-10 offset-md-1">
						<textarea class="form-control col-md-12 rich-editor" name="periodeDesc" id="periodeDesc" rows="3"
							aria-describedby="periodeDescHelp"  placeholder="Saisir les explications nécéssaires">
						</textarea>
					</div>
				</div><!-- row -->
			</div>
            <div class="hidden loaderData alert alert-dark" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnUpdateDescEditionConfirm">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>

	


	<?php
/*
=================================================================================
====================		  suppression d'une édition		 ====================
=================================================================================
*/
?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteEdition">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression d'une édition</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-center">
				Confirmez-vous la suppréssion de cette édition ?
			</div>
            <div class="hidden loaderData alert alert-dark" role="alert">
                <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
            </div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteEditionConfirm">Oui, supprimer</button>
		  </div>
		</div>
	  </div>
	</div>


<?php
/*
=================================================================================
====================		  Corps de page					 ====================
=================================================================================
*/
?>

<?php
/*
		---------------- Retour traitement confirmation suppression du secteur ---------------
*/
?>
	<div class="row">
		<div class="offset-md-2 col-md-8 sticky-top position-absolute">
            <!-- fenetre generique -->
            <div id="alertUpdateRunning" class="hidden alert alert-warning alert-dismissible hide">
                 <strong><i class="fa fa-refresh fa-spin"></i> Traitement en cours ...</strong>
            </div>
            <!-- update -->
            <div id="alertUpdateError" class="hidden alert alert-danger alert-dismissible hide">
                 <strong> Mise à jour avec erreur </strong> - Reessayez ou contactez votre administrateur
            </div>
            <div id="alertUpdateSuccess" class="hidden alert alert-success alert-dismissible hide">
                 <strong> Mise à jour réussi </strong>
            </div>

            <!-- delete secteur -->
            <div id="alertDeleteError" class="hidden alert alert-danger alert-dismissible hide">
                 <strong> Suppression avec erreur </strong> - Reessayez ou contactez votre administrateur
            </div>
            <div id="alertDeleteSuccess" class="hidden alert alert-success alert-dismissible">
                 <strong> Suppression réussi </strong>
            </div>
        </div>
    </div>
	<div class="row">
		<div class="col-md-12 ">
			<div id="zoneFicheEvent" >
				<?php ajax_getHTMLFicheEvent(getURLEventID());?>
			</div>
			<div id="loaderEvent" class="hidden alert alert-primary">
				<div ><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
			</div>
        </div>
    </div>

<?php
/*
		---------------- 1ere ligne 1ere colonne ---------------
*/
?>
	<div class="row">
		<div class="col-md-5 ">
			<div class="row " >
				<div class="col-md-9">
					<div class="subtitle">
						<h4 class="">Configuration de vos éditions</h4>
					</div>
				</div>
				<div class="col-md-3">
					<div class="subtitle">
						<button class="btn btn-info btn-sm" type="button" onclick="ModalEditEdition(true)">
							<i class="fas fa-edit""></i> Ajouter
						</button>
					</div>
				</div>
			</div>

			<?php 
				$listeOfSelect = 'lEditions'; 
				$isMutliSelect = false; 
				$displaySelectPeriode = false;
				$displayFiltre = false;
				include PE_THEME_DIR . '/views/components/selecteur_data.php';
			?>
		</div><!-- 1er row 1er col -->

<?php
/*
		---------------- 1ere ligne 2eme colonne ---------------
*/
?>
		<div class="col-md-7 ">

			<div class="row " id="">
				<div class="col-md-12 ">
					<div id="loaderZoneToobarEdition" class="hidden alert alert-primary">
						<div ><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
					</div>
					<div id="zoneToobarEdition" class="">

						<div class="row">
							<div class="col-md-12">
								<div class="subtitle">
								Intitulé : ....
								</div> 
							</div> 
						</div> 
						<div class="row mb-2">
							<div class="col-md-12">
								Ouvert au public du ..... au .....
							</div><!-- col -->
						</div><!-- row -->

						<div class="card mt-1 mb-2 border border-secondary rounded" style="max-width: none; padding:0px">
							<h5 class="card-header">
								<i class="fa-solid fa-list-check"></i>
								Liens des formulaires d'inscription à communiquer
							</h5><!-- card-header -->

					
							<div class="card-body">
								<div class="row ">
									<div class="col-md-12">
									Vous pouvez demander au bénévole soit de :
									</div>
								</div>
								<div class="row ">
									<div class="col-md-12">
										<div class="row mb-1">
											<div class="col-md-12">
												<a href="" class="">
													<i class="fa-solid fa-link"></i> Saisir son agenda :
												</a>l'intervenant se positionne sur des créneaux horaires, que vous définisez dans "secteurs".
											</div>
										</div>
										<hr>
										<div class="row  mb-1">
											<div class="col-md-12">
												<a href="" class="">
												<i class="fa-solid fa-link"></i> Saisir ses voeux :
												</a>l'intervenant se positionne sur des périodes (matin, après-midi, soir) sans voir les horaires, des "secteurs". 
												les "périodes" s'affichent selon les créneaux horaires, que vous définisez dans "secteurs".
												L'agenda des intervenants avec les heures, sera à définir par vous et/ou vos responsables de "secteurs".
												<br>Pour le "Mode voeux", pensez à retirer, "Autoriser la modification des agendas par les bénévoles", ci-dessous:
											</div>
										</div>
									</div>
								</div>
							</div><!-- card-body -->
						</div><!-- card -->
		
					
					</div>
                </div>
			</div>
		</div><!-- col 2eme -->
	</div><!-- row 1 -->


<?php
/*
		---------------- 2eme ligne 1ere colonne ---------------
*/
?>


	<div class="row">
		<div class="col-md-5 ">
			<div class="row " >
				<div class="col-md-12">
					<div class="subtitle">
						<h4 class="">Visualisation du formulaire</h4>
					</div>
				</div>
			</div>

			<div class="row " >
				<div class="col-md-12">
					<ul class="nav nav-tabs" id="headerOngletVisuForm">
						<li class="nav-item">
							<a class="nav-link active" id="ongletAgendaForm" data-bs-toggle="collapse" href="#collapseVisuFormAgenda" role="button" aria-expanded="false" aria-controls="collapseDesc"
							onclick="jQuery('#headerOngletVisuForm > li > a').removeClass('active');jQuery('#ongletAgendaForm').addClass('active');">
								Sur agenda
							</a>
						</li>
						<li class="nav-item">
							<a class="nav-link" id="ongletWishForm" data-bs-toggle="collapse" href="#collapseVisuFormVoeux" role="button" aria-expanded="false" aria-controls="collapseQuery"
							onclick="jQuery('#headerOngletVisuForm > li > a').removeClass('active');jQuery('#ongletWishForm').addClass('active');">
								Sur voeux
							</a>
						</li>
					</ul>
				</div>
			</div>

			<div class="row " >
				<div class="col-md-12 border border-secondary rounded">
					<div class="accordion accordion-flush" id="accordionVisuForm">
						<div class="" style="max-width: none;">
							<?php
							/*
									---------------- Visu form Agenda ---------------
							*/
							?>
							<div id="collapseVisuFormAgenda" class="collapse show" aria-labelledby="ongletAgendaForm" data-bs-parent="#accordionVisuForm">
								<iframe id="zoneVisuFormAgenda"
									title="visualisation du formulaire"
									width="100%"
									height="500"
									src="">
								</iframe>
							</div>
							<div id="collapseVisuFormVoeux" class="collapse" aria-labelledby="ongletVoeuxForm" data-bs-parent="#accordionVisuForm">
								<iframe id="zoneVisuFormVoeux"
									title="visualisation du formulaire"
									width="100%"
									height="500"
									src="">
								</iframe>
							</div>
						</div>

					</div>
				</div>
			</div>

		</div>



<?php
/*
		---------------- 2eme ligne 2eme colonne ---------------
*/
?>

		<div class="col-md-7 ">

			<div id="zoneStrucFormEdition" class="">
				<!--div class="row" id="">
					<div class="col-md-12 ">
						<div class="subtitle">
							<h4 class="">Structure du formulaire d'inscription et des privilèges</h4>
						</div>
					</div>
				</div-->

				<ul class="nav nav-tabs" id="headerOngletEdition">
					<li class="nav-item">
						<a class="nav-link active " id="ongletFormEdition" data-bs-toggle="collapse" href="#collapseForm" role="button" aria-expanded="false" aria-controls="collapseForm"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletFormEdition').addClass('active');">
							<i class="far fa-edit"></i> Formulaire d'inscription
						</a>
					</li>
					<!--li class="nav-item">
						<a class="nav-link" id="ongletDoc" data-bs-toggle="collapse" href="#collapseDoc" role="button" aria-expanded="false" aria-controls="collapseDoc"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletDoc').addClass('active');">
							Documents
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="ongletQuery" data-bs-toggle="collapse" href="#collapseQuery" role="button" aria-expanded="false" aria-controls="collapseQuery"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletQuery').addClass('active');">
							Questions
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="ongletDay" data-bs-toggle="collapse" href="#collapseDay" role="button" aria-expanded="false" aria-controls="collapseDay"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletDay').addClass('active');">
							Jours d'organisation
						</a>
					</li-->
					<li class="nav-item">
						<a class="nav-link" id="ongletDisplay" data-bs-toggle="collapse" href="#collapseOptDisplay" role="button" aria-expanded="false" aria-controls="collapseOptDisplay"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletDisplay').addClass('active');">
							<i class="fa-solid fa-signs-post"></i> Affichage
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="ongletAllow" data-bs-toggle="collapse" href="#collapseAllow" role="button" aria-expanded="false" aria-controls="collapseAllow"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletAllow').addClass('active');">
							<i class="fa-solid fa-sliders"></i> Autorisations
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="ongletDroitImage" data-bs-toggle="collapse" href="#collapseDroitImage" role="button" aria-expanded="false" aria-controls="collapseDroitImage"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletDroitImage').addClass('active');">
							<i class="fa-solid fa-camera-retro"></i> Droit à l'image
						</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="ongletCertification" data-bs-toggle="collapse" href="#collapseCertification" role="button" aria-expanded="false" aria-controls="collapseCertification"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletCertification').addClass('active');">
							<i class="fa-solid fa-graduation-cap"></i> Certification
						</a>
					</li>
					<?php /*
					<li class="nav-item">
						<a class="nav-link" id="ongletBaremePoint" data-bs-toggle="collapse" href="#collapseBaremePoint" role="button" aria-expanded="false" aria-controls="collapseBaremePoint"
						onclick="jQuery('#headerOngletEdition > li > a').removeClass('active');jQuery('#ongletBaremePoint').addClass('active');">
							<i class="fa-solid fa-coins"></i> Bareme des points
						</a>
					</li>
					*/
					?>
				</ul>


			
				<div class="accordion accordion-flush" id="accordionConfigEdition">
					<div class=" border border-secondary rounded" style="max-width: none;">

					<?php 
					
						$__SHOW_DAY = true;
						include PE_THEME_DIR . '/views/components/accordion_structure.php';

					?>


					<?php
						/*
								---------------- liste option d'affichage ---------------
						*/
						?>
						<div id="collapseOptDisplay" class="collapse" aria-labelledby="display" data-bs-parent="#accordionConfigEdition">
							<div class="card-body">
								<div id="zoneOptiDisplay">

									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="csIsDisplayBeneAdresse"
													onclick="optionIsDisplayPeriode('is_display_bene_adress', Number(jQuery(this).is(':checked')) ); " >
												<label class="form-check-label" for="csIsDisplayBeneAdresse">
													Afficher la saisie de l'adresse postal à l'inscription
												</label>
											</div>
										</div>
									</div>
									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="csIsDisplayBenePhoneMob"
													onclick="optionIsDisplayPeriode('is_display_bene_phone_mob',  Number(jQuery(this).is(':checked')) ); " >
												<label class="form-check-label" for="csIsDisplayBenePhoneMob">
													Afficher la saisie du numéro de téléphone mobile à l'inscription
												</label>
											</div>
										</div>
									</div>
									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="csIsDisplayBenePhoneFix"
													onclick="optionIsDisplayPeriode('is_display_bene_phone_fix',  Number(jQuery(this).is(':checked')) ); " >
												<label class="form-check-label" for="csIsDisplayBenePhoneFix">
													Afficher la saisie du numéro de téléphone mobile à l'inscription
												</label>
											</div>
										</div>
									</div>


									<div class="mb-3 row">
										<div class="col-md-12">
											<b>Sur la "saisie agenda" :</b>
										</div>
									</div>

									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchIsDisplayCalendar"
													onclick="optionIsDisplayPeriode('is_display_calendar', Number(jQuery(this).is(':checked')) ); 
															optionIsDisplayPeriode('is_display_finder_calendar', Number(jQuery(this).is(':checked')) 
																					, 'customSwitchIsDisplayFinderCalendar' );
															" >
												<label class="form-check-label" for="customSwitchIsDisplayCalendar">
													Afficher le calendrier et la recherche des inscrits
												</label>
											</div>
										</div>
									</div>
									
									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchIsDisplayFinderCalendar" 
													onclick="optionIsDisplayPeriode('is_display_finder_calendar', Number(jQuery(this).is(':checked')) );" >
												<label class="form-check-label" for="customSwitchIsDisplayFinderCalendar">
													Afficher la recherche des calendriers des inscrits
												</label>
											</div>
										</div>
									</div>

									
									<div class="mb-3 row">
										<div class="col-md-12">
											<b>Sur la "saisie voeux" :</b>
										</div>
									</div>
									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchIsDisplayCalendarOnWish"
													onclick="optionIsDisplayPeriode('wish_is_display_calendar', Number(jQuery(this).is(':checked')) );
															optionIsDisplayPeriode('wish_is_display_finder_calendar', Number(jQuery(this).is(':checked')) 
																					, 'customSwitchIsDisplayFinderCalendarOnWish' );
															" >
												<label class="form-check-label" for="customSwitchIsDisplayCalendarOnWish">
													Afficher le calendrier et la recherche des inscrits
												</label>
											</div>
										</div>
									</div>
									
									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchIsDisplayFinderCalendarOnWish" 
													onclick="optionIsDisplayPeriode('wish_is_display_finder_calendar',  Number(jQuery(this).is(':checked')) );" >
												<label class="form-check-label" for="customSwitchIsDisplayFinderCalendarOnWish">
													Afficher la recherche des calendriers des inscrits
												</label>
											</div>
										</div>
									</div>

								</div>




								<div id="loaderOptDisplay" class="hidden alert alert-primary">
									<div ><i class="fa fa-refresh fa-spin"></i> Chargement des options d'affichage ...</div>
								</div>


							</div>
						</div>

						<?php
						/*
								---------------- liste autorisation ---------------
						*/
						?>
						<div id="collapseAllow" class="collapse" aria-labelledby="allow" data-bs-parent="#accordionConfigEdition">
							<div class="card-body">
								<div id="loaderAllow" class="hidden alert alert-primary">
									<div ><i class="fa fa-refresh fa-spin"></i> Chargement des autorisations ...</div>
								</div>
								
								<div id="zoneOptiAllow">
									<div class="mb-3 row">
										<div class="col-md-12">
											<b>Sur la "saisie agenda" :</b>
										</div>
									</div>

									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchIsMultiTime"
													onclick="isMultiTime( Number(jQuery(this).is(':checked')) )" >
												<label class="form-check-label" for="customSwitchIsMultiTime">
													Autoriser l'inscription multiple sur une même heure.
												</label>
											</div>
										</div>
									</div>

									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchAllowAgendaCalendarEmpty"
													onclick="allowAgendaCalendarEmpty( Number(jQuery(this).is(':checked')) )" >
												<label class="form-check-label" for="customSwitchAllowAgendaCalendarEmpty">
													Autoriser l'inscription avec un calendrier vide
												</label>
											</div>
										</div>
									</div>

									<div class="mb-3 row">
										<div class="col-md-12">
											<b>Sur la "saisie voeux" :</b>
										</div>
									</div>
									
									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchAllowWishCalendarEmpty"
													onclick="allowWishCalendarEmpty( Number(jQuery(this).is(':checked')) )" >
												<label class="form-check-label" for="customSwitchAllowWishCalendarEmpty">
													Autoriser l'inscription avec un calendrier vide
												</label>
											</div>
										</div>
									</div>

									<div class="mb-3 row">
										<div class="col-md-12">
											<b>Lors de leur connexion à leur compte :</b>
										</div>
									</div>

									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchIsAllowEditBenevole"
													onclick="allowEditBenevole( Number(jQuery(this).is(':checked')) )" >
												<label class="form-check-label" for="customSwitchIsAllowEditBenevole">
													Autoriser la modification des agendas par les bénévoles.
												</label>
											</div>
										</div>
									</div>

									
									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchIsAllowEditResponsable" 
													onclick="allowEditResponsable( Number(jQuery(this).is(':checked')) )" >
												<label class="form-check-label" for="customSwitchIsAllowEditResponsable">
													Autoriser la modification des agendas et des plannings par les résponsables de <?php echo getSecteurName(getURLEventID()); ?>.
												</label>
											</div>
										</div>
									</div>

									<div class="mb-3 row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input type="checkbox" role="switch" class="form-check-input" 
													id="customSwitchAllow_acces_page_secteur"
													onclick="allowAccesPageSecteur( Number(jQuery(this).is(':checked')) )" >
												<label class="form-check-label" for="customSwitchAllow_acces_page_secteur">
													Autoriser la lecture (uniquement) de la page "<?php echo getSecteurName($idEvent); ?>" à tous les bénévoles en plus des résponsables
												</label>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>

						
						

						<?php
						/*
								---------------- param droit image ---------------
						*/
						?>
						<div id="collapseDroitImage" class="collapse" aria-labelledby="display" data-bs-parent="#accordionConfigEdition">
							<div class="card-body">
								<div id="zoneDroitImage">

									<div class="row">
										<div class="col-md-12">
											<div class="form-check form-switch">
												<input id="customSwitchDiHasPopup" type="checkbox" role="switch" class="form-check-input"
													onclick="displayPopupDroitImage(  Number(jQuery(this).is(':checked')) )" >
												<label class="form-check-label" for="customSwitchDiHasPopup">
													Afficher une fenêtre incitative pour remplir l'attestation, lors de la connexion à l'évènement.
												</label>
											</div>
										</div>
									</div>
									<div class="mb-3 row">
										<div class="col-md-12">
											Cette option n'est pas soumise au bouton d'enregistrement ci-bas. Le fait de cliquer l'enclenche.
										</div>
									</div>

									
									<fieldset class="border rounded ps-2 pe-2">
										<legend  class="text-secondary w-auto ps-2 pe-2">Organisme</legend>
										<div class="alert alert-info">
											<div class="alert alert-dark">
												<div class="d-flex flex-row bd-highlight">
													<div class="">
														<i class="fa-solid fa-circle-info p-2"></i>
													</div>
													<div class="">
														Ces informations sont aussi demandées pour la <i class="fa-solid fa-graduation-cap"></i> certification.
														<br>Elles sont donc communes aux deux parties.
													</div>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Nom de l'organisme :
												</div>
												<div class="col-md-9">
													<input id="di_name_orga" type="text" class=""> <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Statu juridique (Association, ...) :
												</div>
												<div class="col-md-9">
													<input id="di_stat_orga" type="text" class="" placeholder="Association" > <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Adresse :
												</div>
												<div class="col-md-9">
													<input type="text" class="" name="di_orga_adresse" id="di_orga_adresse" 
													placeholder="Saisir le numéro, la rue, ..." onchange="" required> <span class='badge text-bg-warning'>Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Code postal :
												</div>
												<div class="col-md-9">
													<input type="text" class=" bfh-phone" name="di_orga_cp" id="di_orga_cp" 
													placeholder="code postal" onchange="" pattern="[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}" 
													data-format="ddddd" size="5" maxlength="5"> <span class='badge text-bg-warning'>Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Ville :
												</div>
												<div class="col-md-9">
													<input type="text" class="" name="di_orga_ville" id="di_orga_ville" 
													placeholder="Saisir la ville" onchange="" required> <span class='badge text-bg-warning'>Requis</span>
												</div>
											</div>
											
											<?php // ---------------------  Bouton enrgistrment ----------------?>
											<div class="mb-3 row">
												<div class="col-md-2 offset-md-3">
													<div class="">
														<button type="submit"  class="btn btn-info btn-small" href="#"
															onclick="saveOrganismeDI()" disabled="true" >
															Enregistrer
														</button>	
													</div>
												</div>
											</div>
											<div id="AlertFormNotEmptyOrgaDI" class="hidden alert alert-danger">
												<div ><i class="fa-solid fa-trianghiddenle-exclamation"></i> Veuillez remplir tous les champs</div>
											</div>
										</div><!-- alert -->
									</fieldset>	
										
									<fieldset class="border rounded ps-2 pe-2">
										<legend  class="text-secondary w-auto ps-2 pe-2">Détails</legend>
										<div class="alert alert-info">
											<div class="row">
												<div class="col-md-2 text-md-end">
													Durée :
												</div>
												<div class="col-md-10">
													<input id="di_duree" type="numeric" value="3" class="" min="1" size=3>
													an(s) <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-10 offset-md-2">
												Temps, pendant lequel que vous allez concerver les supports visuels.
												</div>
											</div>
											
											<div class="row">
												<div class="col-md-2 text-md-end">
													Térritoire :
												</div>
												<div class="col-md-10">
													<input id="di_territoire" type="text" class="" > <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-10 offset-md-2">
													lieux où vous serez amener à diffuser vos supports visuels.
												</div>
											</div>
											
											<div class="row">
												<div class="offset-md-1 col-md-10">
													<div id="diNbAtte" class="fw-bold"></div>
													<div class="alert alert-warning hidden"  id="rowNbAtt">
														Toutes modifications invalident les attestations de droit à l'image existantes.
														<div class="form-check form-switch" >
															<input id="customSwitchAlowUpdateDroitImage" type="checkbox" role="switch" class="form-check-input" 
															onclick="activeBtnSigne(Number(jQuery(this).is(':checked')))" >
															<label class="form-check-label" for="customSwitchAlowUpdateDroitImage">
																Accepter de supprimer les attestations de droit à image existantes, pour finaliser l'enregistrement.
															</label>
														</div>
													</div>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-2 offset-md-2">
													<div class="">
														<button type="submit"  class="btn btn-info btn-small" href="#"  id="btnSaveConfigDroitImage"
															onclick="saveConfigDroitImage()" disabled="true" >
															Enregistrer
														</button>	
													</div>
												</div>
											</div>
											<div id="AlertFormNotEmptyConfigDI" class="hidden alert alert-danger">
												<div ><i class="fa-solid fa-trianghiddenle-exclamation"></i> Veuillez remplir tous les champs</div>
											</div>
										</div><!-- alert -->
									</fieldset>	

								</div><!-- zoneDroiteInfo -->

								<div id="loaderDroitImage" class="hidden alert alert-primary">
									<div ><i class="fa fa-refresh fa-spin"></i> Chargement des options des attestation au droit à l'image ...</div>
								</div>
								<div id="notEmptyDroitImage" class="hidden alert alert-danger">
									<div ><i class="fa-solid fa-trianghiddenle-exclamation"></i> Veuillez remplir tous les champs</div>
								</div>


							</div>
						</div>

						<?php
						/*
								---------------- param CERTIFICATION ---------------
						*/
						?>
						<div id="collapseCertification" class="collapse" aria-labelledby="display" data-bs-parent="#accordionConfigEdition">
							<div class="card-body">
								<div id="loaderCertif" class="hidden alert alert-primary">
									<div ><i class="fa fa-refresh fa-spin"></i> Chargement des informations sur les certifications ...</div>
								</div>
								<div id="zoneCertif">

									<fieldset class="border rounded ps-2 pe-2">
										<legend  class="text-secondary w-auto ps-2 pe-2">Organisme</legend>
										<div class="alert alert-info">
											<div class="alert alert-dark">
												<div class="d-flex flex-row bd-highlight">
													<div class="">
														<i class="fa-solid fa-circle-info p-2"></i>
													</div>
													<div class="">
														Ces informations sont aussi demandées pour l'attestation du <i class="fa-solid fa-camera-retro"></i> droit à l'image.
														<br>Elles sont donc communes aux deux parties.
													</div>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Nom de l'organisme :
												</div>
												<div class="">
													<input id="certif_name_orga" type="text" class=""> <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Statu juridique :
												</div>
												<div class="">
													<input id="certif_stat_orga" type="text" class="" placeholder="Association, SARL, ..." > <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Adresse :
												</div>
												<div class="">
													<input type="text" class="" name="certif_orga_adresse" id="certif_orga_adresse" 
													placeholder="Saisir le numéro, la rue, ..." onchange="" required> <span class='badge text-bg-warning'>Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Code postal :
												</div>
												<div class="">
													<input type="text" class=" bfh-phone" name="certif_orga_cp" id="certif_orga_cp" 
														placeholder="code postal" onchange="" pattern="[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}" data-format="ddddd" size="5" maxlength="5"> <span class='badge text-bg-warning'>Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Ville :
												</div>
												<div class="">
													<input type="text" class="" name="certif_orga_ville" id="certif_orga_ville" 
													placeholder="Saisir la ville" onchange="" required> <span class='badge text-bg-warning'>Requis</span>
												</div>
											</div>
											
											<?php // ---------------------  Bouton enrgistrment ----------------?>

											<div class="mb-3 row">
												<div class="col-md-2 offset-md-3">
													<div class="">
														<button type="submit"  class="btn btn-info btn-small" href="#"
															onclick="saveOrganismeCertif()" disabled="true" >
															Enregistrer
														</button>	
													</div>
												</div>
											</div>
											<div id="AlertFormNotEmptyOrgaCertif" class="hidden alert alert-danger">
												<div ><i class="fa-solid fa-trianghiddenle-exclamation"></i> Veuillez remplir tous les champs</div>
											</div>
										</div>
									</fieldset>
									<fieldset class="border rounded ps-2 pe-2">
										<legend  class="text-secondary w-auto ps-2 pe-2">Responsable</legend>
										<div class="alert alert-info">
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Civilité :
												</div>
												<div class="">
													<select name="certif_civilite" id="certif_civilite">
														<option value="Madame">Madame</option>
														<option value="Mademoiselle">Mademoiselle</option>
														<option value="Monsieur">Monsieur</option>
													</select>
													<span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Prénom :
												</div>
												<div class="">
													<input id="certif_prenom" type="text" class=""> <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Nom :
												</div>
												<div class="">
													<input id="certif_nom" type="text" class=""> <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-3 text-md-end">
													Statu professionnel :
												</div>
												<div class="">
													<input id="certif_statu" type="text" class="" placeholder="Président.e, Directeur.trice, ..." > <span class="badge text-bg-warning">Requis</span>
												</div>
											</div>
											<div class="mb-3 row">
												<div class="col-md-2 offset-md-3">
													<div class="">
														<button type="submit"  class="btn btn-info btn-small" href="#" 
															onclick="saveConfigCertification()" disabled="true" >
															Enregistrer
														</button>	
													</div>
												</div>
											</div>
										</div><!-- alert-info-->
										<div id="AlertFormNotEmptyRespCertif" class="hidden alert alert-danger">
											<div ><i class="fa-solid fa-trianghiddenle-exclamation"></i> Veuillez remplir tous les champs</div>
										</div>
										<div id="AlertFormRespCertifOK" class="hidden alert alert-success">
											<div ><i class="fa-solid fa-trianghiddenle-exclamation"></i> Enregistrement réussi</div>
										</div>

									</fieldset>

								</div><!-- zoneCertif-->

							</div>
						</div><!-- collapseCertification -->



						<?php
						/*
								---------------- param BAREME POINT ---------------
						<div id="collapseBaremePoint" class="collapse" aria-labelledby="display" data-bs-parent="#accordionConfigEdition">
							<div class="card-body">
								<div id="loaderBaremePoint" class="hidden alert alert-primary">
									<div ><i class="fa fa-refresh fa-spin"></i> Chargement des informations sur le bareme des points ...</div>
								</div>
								<div id="zoneBaremePoint">

									<div class="wrap">
										<h2>Définir les points par niveau pour cette édition</h2>
										<table class="widefat striped" id="tabCustomBaremePoints" data-event-id="<?php echo esc_attr($event_id); ?>">
											<thead>
												<tr>
													<th>Niveau</th>
													<th>Points attribués</th>
													<th>Min</th>
													<th>Max</th>
												</tr>
											</thead>
											<tbody>
												<?php 
												$difficulties = get_event_difficulty_points();
												foreach ($difficulties as $d): ?>
												<tr  data-difficulty-id="<?php echo esc_html($d['id']); ?>" >
													<td><strong><?php echo esc_html($d['id'].") ".$d['label']); ?></strong></td>
													<td>
														<input type="number" class="inputPoint"
															id="pointsInput_level_<?php echo esc_html($d['id']); ?>"
															min="<?php echo esc_attr($d['points_min']); ?>"
															max="<?php echo esc_attr($d['points_max']); ?>"
															value="<?php echo esc_attr($d['points']); ?>" />
													</td>
													<td><?php echo esc_html($d['points_min']); ?></td>
													<td><?php echo esc_html($d['points_max']); ?></td>
												</tr>
												<?php endforeach; ?>
											</tbody>
										</table>
										<button class="button button-primary mt-3" onclick="saveConfigBaremePoint()" disabled="true">Enregistrer</button>
									</div>
									
								</div><!-- zone Bareme point -->

							</div>
						</div><!-- collapseBaremePoint -->
						*/
						?>


					</div>

				</div>
			</div><!-- zoneStrucFormEdition -->

		</div><!-- 2eme col -->
		
	</div>
</div>