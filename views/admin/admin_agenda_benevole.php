<?php

//wp_head(); ?>

<?php
global $current_user;
//$_SESSION['idbenevole'] = $current_user->ID;
$user_info              = get_userdata($current_user->ID);
$strFullNameResp        = '<h1>'.strtoupper((string) $user_info->last_name)." ".ucfirst((string) $user_info->first_name)."</h1>";

$idEvent = getURLEventID();

?>

<style>
	.displayScroll {
		max-height: 250px; /*fall back for IE8, Safari 5.1, Opera Mini and pre-4.4 Android browsers*/
		/* height: calc(60% - 150px); */
		overflow-y:scroll; /*better to decide how you want to handle this than to let the browser decide*/
	}
	.fa-edit{
		cursor:pointer;
	}
</style>
<div class="container-fluid">

	
	
	<!-- 
	=============================================================================
						Modal pour suppression du benevole
	=============================================================================
	-->

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteBenevole">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression de votre compte </h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-center">
				Confirmez-vous votre suppréssion ?
				<div class="invisible loaderDelete"><i class="fa fa-refresh fa-spin"></i> Suppréssion en cours ...</div>
			</div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteBenevole">Oui, supprimer</button>
		  </div>
		</div>
	  </div>
	</div>
	
	<?php
	/*
	=============================================================================
						Modal droit à l'image
	=============================================================================
	*/
	?>

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDroitImage">
	  <div class="modal-dialog modal-xl" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Autorisation d’exploitation du droit à l’image</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="row">
					<div class="offset-md-2 col-md-8 sticky-top">
						<!-- fenetre generique -->
						<div id="loaderSendSign" class="hidden alert alert-primary" role="alert">
							<i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
						</div>
						<div id="modalDroitImage_alertUpdateRunning" class="hidden alert alert-warning alert-dismissible hide" role="alert">
							<strong><i class="fa fa-refresh fa-spin"></i> Signature en cours ...</strong>
						</div>
						<!-- warning -->
						<div id="modalDroitImage_alertMissingValue"  class="hidden alert alert-warning alert-dismissible hide" role="alert">
							<h4>Il manque des informations ou elles sont mal renseignées.</h4>
							<br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>
							<br>Pour les périodes de vos manifestations, veuillez définir les dates. Les dates de début sont inferieures aux dates de fin.
						</div>
						<!-- error -->
						<div id="modalDroitImage_alertUpdateError" class="hidden alert alert-danger alert-dismissible hide" role="alert">
							<strong> Mise à jour avec erreur </strong> - Reessayez ou contactez votre administrateur
						</div>
						<!-- sucess -->
						<div id="modalDroitImage_alertUpdateSuccess" class="hidden alert alert-success alert-dismissible hide" role="alert">
							<strong> Signature réussie </strong>
						</div>
					</div>
				</div>
                <?php //include PE_THEME_DIR . '/views/components/EnCoursDev.php'; ?>
				<?php
				//include PE_THEME_DIR . '/views/components/droit_image.php'; 
				?>
		  </div>
		  	<div class="modal-footer">
				<div class="row">
					<div class="col-md-12">
						<div class="form-check form-switch">
							<input type="checkbox" role="switch" class="form-check-input" id="customSwitchNoDisplayDIByUser"
								onclick="noDisplayDIByUser( Number(jQuery(this).is(':checked')) )" >
							<label class="form-check-label" for="customSwitchNoDisplayDIByUser">
								Ne plus afficher.
							</label>
						</div>
					</div>
				</div>
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
		  	</div>
		</div>
	  </div>
	</div>





	<?php 
	/*
	=============================================================================
						Modal pour update du benevole
	=============================================================================
	*/
	include_once PE_THEME_DIR . '/views/components/modal_update_data_query.php';  
	include_once PE_THEME_DIR . '/views/components/modal_add_mission.php';  
	include_once PE_THEME_DIR . '/views/components/modal_certification.php';  
	?>
    
    
<?php 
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
						Corps de page
	=============================================================================
	-->
*/
?>
	<div class="row" id="mainContainer">
	
        <!-- 
		----------------  Retour traitement confirmation suppression du benevole ---------------
        -->
        
		<div class="offset-md-2 col-md-8 sticky-top position-absolute">
            <!-- fenetre generique -->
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
        </div>

		<!-- 
		------------------------------------------------------------------------
							liste des users avec leur infos
		------------------------------------------------------------------------
		-->
		
		<div class="col-md-5">
			<h3 class="subtitle">Mes informations complémentaires</h3>
			<div id="dataUserQuery" class="mt-2">
				<?php  echo ajax_getHTMLQueryCustom(1);   ?>
			</div>
			<div class="text-center">
				<div class="hide loaderDataUserQuery  alert alert-primary "><i class="fa fa-refresh fa-spin"></i> Chargement des données...</div>
			</div>

			<h3 class="subtitle">L'événement</h3>
			<?php include PE_THEME_DIR . '/views/components/title_event.php'?>

		</div>


		<!-- 
		------------------------------------------------------------------------
							Agenda
		------------------------------------------------------------------------
		-->

		<div class="col-md-7">
			<div class="row" id="rowTitleName">
				<?php ajax_DISPLAY__ToolbarAgendaBenevole( $current_user->ID, $idEvent); ?>
			</div>
			<div class="row" id="rowTitlePeriode">
				<div class="col-md-10 wp-bp-content-width">
					<?php  echo getHTMLSelectPeriodPubliOfEvent($idEvent, false, "changePeriodeOnMyPlanning(this, $current_user->ID);"); ?>
                </div>
			</div>
			<div class="row">
				<div class="col-md-12">
					<div id="loaderToolbarUser"  class="invisible hidden alert alert-primary ">
						<i class="fa fa-refresh fa-spin"></i> Chargement des données...
					</div>
				</div>
			</div>
			<div class="" id="rowTitleBtnSave">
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
						  <?php //echo ajax_editCalendarByUser($current_user->ID, $idEvent, $eventLastPeriode->id); ?>
					  </tbody>
					</table>
				</div>
			</div>
		</div>
		
	</div>
</div>


<script>

jQuery(document).ready(function($) {
    // varaible global 
    // ------------------------------------------
    // pour récuperer le tableau du calendar en mode "reset"
    $defaultContainerTable = jQuery('#containerTable').clone();
    /*
    jQuery("#selectPeriode option:first").attr('selected','selected');
    jQuery("#selectPeriode option:first").trigger( "click" );*/
    jQuery("#selectPeriode").val(jQuery("#selectPeriode option:first").val());
    jQuery("#selectPeriode").trigger( "change" );
});

</script>
