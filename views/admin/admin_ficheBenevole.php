<?php
/**
 * AIDE : 
 * Voici le SQL pour affiche l'agenda+secteur d'un benevole ici le 264
 *          SELECT * FROM planning p , secteurs s, agenda a WHERE p.secteur = s.id and a.planningId = p.id and a.userid = 264 
 */


/*
if (isset($_REQUEST['mode']) && !empty($_REQUEST['mode'])){
	if (isset($_REQUEST['id']) && !empty($_REQUEST['id']) ){
		$idUser = intval(esc_sql($_REQUEST['id']));
		//$user_info = get_userdata( $idUser );
		echo "<input id='idbenevoleToDisplay' type='hidden' value=$idUser /> ";
		/*echo '<script type="text/javascript">
				jQuery(document).ready(function($) {
				//window.onload = function () { 
					//findDataById('.$idUser.', "editCalendarByUser");
					//updateBtnSaveAgenda('.$idUser.', "'.strtoupper((string) $user_info->last_name).'", "'.ucwords((string) $user_info->first_name).'");
				//}
				});
				</script>';*
	}
}
*/


//wp_head(); 

$idEvent = getURLEventID();

?>

<div class="container-fluid">

	
<?php /*
	=============================================================================
						IMPORT des bénévoles
	=============================================================================
*/?>
	<div class="modal fade" tabindex="-1" role="dialog" id="modalImport">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Import des bénévoles</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<?php //include PE_THEME_DIR . '/views/components/EnCoursDev.php'; ?>

			<div id="errorImport" class="hidden alert alert-warning">
				
			</div>


			<div id="collapseCopy" class="collapse show">
				<div class="row">
					<div class="col-md-12 wp-bp-content-width">
						<h4>Copier-colle les données dans le zone d'écriture</h4>
						<p>Copier les données issues depuis votre tableur (Excel, Calc, ...) et ensuite coller les données ci-dessous :</p>
					</div>
				</div>
				<div class="row mb-3 ">
					<div class="col-md-12 wp-bp-content-width">
						<textarea id="excel_data" title="Coller vos données ci-dessous" ></textarea>
					</div>
				</div>
				<div class="d-flex justify-content-center">
					<button  id="btnConvertImport" class="btn btn-outline-info" onclick="tableurToTable()">Analyser</button>
				</div>
			</div>

			<div id="collapsePast" class="collapse" >
				<div class="row mb-3 ">
					<div class="col-md-4">
						<span class="badge text-bg-warning">Requis</span> <b>Nom</b> et <b>Prénom</b>
					</div>
					<div class="col-md-8 d-flex justify-content-end">
						<button id="btnResetConvertImport" class="btn btn-warning" onclick="resetToTable()">Retour</button>
					</div>
				</div>
				<?php
				/*
				<div class="row mb-3 ">
					<div class="col-md-12 wp-bp-content-width ">
						<div class="form-check form-check-inline">
							<input type="checkbox" id="activeAccount" name="activeAccount" value="1" class="form-check-input">
							<label class="form-check-label" for="activeAccount"> Activer leurs comptes</label>
						</div>
					</div>
				</div>
				*/
				?>
				<div class="row mb-3 ">
					<div class="col-md-12 wp-bp-content-width ">
						<?php echo(getHTMLSelectPeriodPubliOfEvent($idEvent, false, null, "selectPeriodeImport")); ?>
					</div>
				</div>

				<div class="row mb-3 " >
					<div class="col-md-12 wp-bp-content-width displayScroll">
						<table id="excel_table"  class="table table-striped  table-sm table-dark">
							<thead id="excel_table_thead">
							</thead>
							<tbody id="excel_table_tbody">
							</tbody>
						</table>
					</div>
				</div>
			</div>


			<div class="hidden loaderImport alert alert-info"><h5><i class="fa fa-refresh fa-spin"></i> Transfert en cours ...</h5></div>

		</div>
		<div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnImportOk" onclick="sendImportBenevole(<?php echo $idEvent; ?>)">Importer</button>
		  </div>
		</div>
	  </div>
	</div>
    
	
<?php 
/*
	<!-- 
	=============================================================================
						Modal envoie email
	=============================================================================
	-->
*/
	include PE_THEME_DIR . '/views/components/modal_email.php'; 
?>
<?php 
/*
	<!-- 
	=============================================================================
						Modal badge +  skill
	=============================================================================
	-->
*/
	include PE_THEME_DIR . '/views/components/modal_badge_skill.php'; 
?>
<?php 
/*
	<!-- 
	=============================================================================
						Modal pour suppression du benevole
	=============================================================================
	-->
*/
?>

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteBenevole">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression du bénévole</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-start">
				<div class="text-center"><b>Confirmez-vous la suppréssion du bénévole ?</b></div>
				<div>Le bénévoles aura toujours accès à ses données et ses emplois du temps.</div>
				<div>Ses privileges seront supprimés.</div>
				<br>
 				<div class="mb-3">
					<div class="form-check-inline">
						<input class="form-check-input" type="radio" name="deleteForAllPeriode" value="1" checked>
						<label class="form-check-label" for="exampleRadios1">
							Pour édition : <?php echo getHTMLSelectPeriodPubliOfEvent($idEvent, false, "", "selectPeriodeForDelete"); ?>
							<br>Il pourra se réinscrire sur les éditions futurs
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
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteBenevole">Oui, supprimer</button>
		  </div>
		</div>
	  </div>
	</div>
	
	
	
<?php /*
	<!-- 
	=============================================================================
						confirmation suppression du benevole
	=============================================================================
	-->
	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalConfirmDeleteBenevole">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression du bénévole - succés</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-center">
				<div class="alert <?php echo ($statusDelete > -1 ? "alert-danger" : "alert-info") ?>" role="alert">
				<?php 
					if ($statusDelete > -1){
						echo "Un probléme est suvenu sur la suppression du bénévole Numéro :<b>$statusDelete</b>";
					}else{
						echo "Bénévole supprimé avec succé";
					}
				?>
				</div>
			</div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">OK</button>
		  </div>
		</div>
	  </div>
	</div>
*/?>

	
	
	<?php 
	/*
	=============================================================================
						Modal pour update du benevole
	=============================================================================
	*/
	include_once PE_THEME_DIR . '/views/components/modal_update_data_query.php'; 
	include_once PE_THEME_DIR . '/views/components/modal_update_data_benevole.php'; 
	include_once PE_THEME_DIR . '/views/components/modal_add_mission.php'; 
	$title_modal_certif = "Valider une attestation certifiant de l'engagement";
	include_once PE_THEME_DIR . '/views/components/modal_certification.php';  

    /*
	<!-- 
        =============================================================================
            Modal pour sélectionner le secteur dans le planning 
        =============================================================================
	<div class="modal fade" id="modalAddMission" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title text-start  text-truncate" id="modalAddMissionTitle"></h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class='row'>
					<div class='col-md-4'>
						Qui commence à <span class='timeRange' id='labFiltreHDeb'>8:00</span>
					</div>
					<div class='col-md-8'>
						<input type='range' class='form-control-range' id='filtreHDeb' min='0' max='24' step='0.5' value='8'
						onInput="jQuery('#labFiltreHDeb').html(ft_decimalToTime(jQuery(this).val()) ); findAffectationByTime(this, '#listAffectation');">
					</div>
				</div>
				<div class="invisible loaderModalAdd"><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
				<div class="container" id="modalAddMissionContainer">
				</div>
		  </div>
		  
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnSaveAffect">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>
    -->
*/?>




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
						<div id="modalDroitImage_alertUpdateError" class="hidden alert alert-danger alert-dismissible" role="alert">
							<strong> Mise à jour avec erreur </strong> - Reessayez ou contactez votre administrateur
						</div>
						<!-- sucess -->
						<div id="modalDroitImage_alertUpdateSuccess" class="hidden alert alert-success alert-dismissible" role="alert">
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
						Modal action groupées
	=============================================================================
	*/
	?>

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalActGroup">
	  <div class="modal-dialog modal-xl" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Actions groupées</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="row">
					<div class="offset-md-2 col-md-8 sticky-top">
						<!-- fenetre generique -->
					</div>
				</div>
                <?php include PE_THEME_DIR . '/views/components/EnCoursDev.php'; ?>
				<?php
				$listeOfSelect = 'listBenevoleActGrp';
				$isMutliSelect = true; 
				$nameFctCallBackSelecteurPeriode = "callBackSelecteurBeneActGrp";
				//$nameFctCallBackFiltre = "";
				include PE_THEME_DIR . '/views/components/selecteur_data.php'; 
				?>
		  </div>
		  	<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
		  	</div>
		</div>
	  </div>
	</div>








<?php /*
        <!-- ----------------  Retour traitement confirmation suppression des opérations --------------- -->
*/?>
		<div class="offset-md-2 sticky-top ">
            <!-- fenetre generique -->
            <div id="alertLoadRunning" class="col-md-10 hidden position-absolute alert alert-primary alert-dismissible ">
                 <strong><i class="fa fa-refresh fa-spin"></i> Chargement des données en cours ...</strong>
            </div>
            <div id="alertUpdateRunning" class="col-md-10 hidden position-absolute alert alert-warning alert-dismissible ">
                 <strong><i class="fa fa-refresh fa-spin"></i> Traitement en cours ...</strong>
            </div>
            <!-- update -->
            <div id="alertUpdateError" class="col-md-10 hidden position-absolute alert alert-danger alert-dismissible ">
                 <strong> Traitement en erreur </strong> - Reessayez ou contactez votre administrateur
            </div>
            <div id="alertUpdateSuccess" class="col-md-10 hidden position-absolute alert alert-success alert-dismissible ">
                 <strong> Traitement réussi !</strong> 
            </div>
        </div>
    
	
<?php /*
	<!-- 
	=============================================================================
						Corps de page
	=============================================================================
	-->
*/?>
	<div class="row" id="mainContainer">
	
	
<?php /*
		<!-- 
		------------------------------------------------------------------------
							liste des users avec leur infos
		------------------------------------------------------------------------
		-->
*/?>
		
		<div class="col-md-5">
			<div class="row">
				<div class="col-md-2">
					<h4 class=" subtitle">Bénévoles</h4>
				</div>
				<?php 
					global $current_user; 
					if( isCreatorEvent($current_user->ID, $idEvent) || isAdminEvent( $current_user->ID, $idEvent)  ) :
				?>
				<div class="col-md-10 ">
						<nav class="navbar navbar-expand-lg navbar-dark ">
							<button class="navbar-toggler bg-dark" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
								<span class="navbar-toggler-icon"></span>
							</button>
							<div class="collapse navbar-collapse" id="navbarNav">
								<div class="border border-secondary rounded p-1 me-1">
									<ul class="navbar-nav">
										<li class="nav-item m-0 me-1">
											<button class="btn btn-sm btn-info" type="button" onclick="displayModalUserDataToUpdate(-1,<?php echo $idEvent ?>, -1, false)">
												<div><i class="fa-solid fa-user-plus"></i> Ajouter</div>
											</button>
										</li>
										<li class="nav-item m-0">
											<button class="btn btn-sm btn-info" type="button" onclick="showModalImport()">
												<div><i class="fa-solid fa-file-arrow-up"></i> Importer</div>
											</button>
										</li>
									</ul>
									des comptes inactifs
								</div>
								<!-- email groupé
								div class="border border-secondary rounded p-1">
									<ul class="navbar-nav">
										<li class="nav-item m-0 me-1">
											<button class="btn btn-sm btn-info" type="button" data-bs-toggle="modal" data-bs-target="#modalActGroup">
												<div><i class="fa-solid fa-envelope"></i> Emails</div>
											</button>
										</li>
									</ul>
									groupé
								</div-->
							</div>
						</nav>
				</div>
				<!--div class="col-md-3">
					<a class="btn btn-info" target="_blank" href="<?php //echo(esc_url(home_url( '/index.php/inscription?id='.$idEvent.'&pe='.getLastPeriodeOfEvent($idEvent)->id))); ?>" >
						<div><i class="fa-solid fa-person-circle-plus"></i> Ajouter</div>
				</a>
				</div-->
				<?php
					endif;
				?>
			</div>
			<?php //include_once PE_THEME_DIR . '/views/components/selecteur_benevole.php';  ?>
			<?php
			$listeOfSelect = 'listBenevole';
			$isMutliSelect = false; 
			$nameFctCallBackSelecteurPeriode = 'reset_admin_ficheBenevole';
			$nameFctCallBackFiltre = "reset_by_filtre";
			include PE_THEME_DIR . '/views/components/selecteur_data.php'; 
			?>
			<div class="row">
				<div class="col-md-12">
					<div id="dataUser">
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-md-12">
					<div class="text-center invisible loaderDataUser alert alert-primary ">
						<i class="fa fa-refresh fa-spin"></i> Chargement des données ...
					</div>
				</div>
			</div>
		</div>


	
<?php /*
		<!-- 
		------------------------------------------------------------------------
							Agenda
		------------------------------------------------------------------------
		-->
*/?>

		<div class="col-md-7 wp-bp-content-width">
			<!--div class="row" id="rowTitlePeriode">
			</div-->
			
			<div class="row hidden" id="rowTitlePeriode">
				<div class="col-md-12 wp-bp-content-width alert alert-dark m-0 p-1 fw-bold">
					Vous travaillez sur : <?php  echo getHTMLSelectPeriodPubliOfEvent($idEvent, false, "changePeriodeOnBenevole(\"#selectPeriode\", null);"); ?>
                </div>
			</div>
			<div class="row hidden" id="rowTitleName">
			</div>
			<div class="row">
				<div class="col-md-12">
					<div id="loaderToolbarUser"  class="invisible hidden alert alert-primary text-center">
						<i class="fa fa-refresh fa-spin"></i> Chargement des données ...
					</div>
				</div>
			</div>
			<div class=" align-items-center" id="rowTitleBtnSave">
				<div class="col-md-10 wp-bp-content-width">
					<h4>Sélectionnez un bénévole pour afficher son agenda</h4> 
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



<script>

jQuery(document).ready(function($) {
    // varaible global 
    // ------------------------------------------
    // pour récuperer le tableau du calendar en mode "reset"
    $defaultContainerTable = jQuery('#containerTable').clone();
    $defaultMainContainer = jQuery('#mainContainer').clone();
    reset_admin_ficheBenevole();
    callBackSelecteurBeneActGrp();
});
</script>
