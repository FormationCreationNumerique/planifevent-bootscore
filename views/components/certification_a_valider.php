<?php 


global $current_user;
global $pagenow;
global $wpdb;

// ne permet pas d'aovir le temps client mais juste serveur
//$currDate = new datetime('NOW');
//$currDate = $currDate->format('d/m/Y à H:i');

$nomOrga    = "";	
$statuOrga  = "";
$nomEvent 	= "";
$adresseEvent = "";

$AucuneSaisiPresident = false;

$event_id = 0;
$__event = null;
if ( !isset($idEvent) || empty($idEvent) ){
	$event_id = getURLEventID();
	$__event = getEvent($event_id);
}
else{
	$event_id = $idEvent;
	$__event = getEvent($event_id);
}
$__event = getEvent($event_id);
$__currPeriodeData = null;
if ( !isset($event_periode_id) || empty($event_periode_id) ){
	$__currPeriodeData = getLastPeriodeOfEvent($event_id)->id;
}
else{
	$__currPeriodeData = getDataEventPeriode($event_id, $event_periode_id);
}


if ( !empty($__event) && !empty($__currPeriodeData) ){
	$nomEvent = $__event->name." ".$__currPeriodeData->name_periode;
	$adresseEvent = htmlspecialchars((string) $__event->adresse)." ".htmlspecialchars((string) $__event->CP)." ".htmlspecialchars((string) $__event->ville);
	/// ==================== droit_image_config ============================
	$nomOrga    = htmlspecialchars((string) $__currPeriodeData->droit_image_name_orga);
	if (empty($nomOrga)) $nomOrga = $nomEvent;
	$statuOrga  = htmlspecialchars((string) $__currPeriodeData->droit_image_statu_orga);
	if (empty($statuOrga)) $statuOrga = "association";
	
	// récuperation de l'id du président
	$president = $wpdb->get_row("SELECT *
							FROM certification_responsable
							WHERE event_periode_id = $event_periode_id
							ORDER BY date_declare DESC
							LIMIT 1
							");
	if (empty($president)){
		$AucuneSaisiPresident = true;
		// Création d'un objet standard
		// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
		if (!is_object($president)) { $president = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
		$president->civilite = "";
		$president->prenom = "";
		$president->nom = "";
		$president->statu = "";
	}
}

$user_name = "";
$user_prenom = "";
$user_email = "";
$user_adresse = "";
$user_cp = "";
$user_ville = "";
$date_naiss = "";
$ville_naiss = "";
$nationalite = "";
$date_start1 = "";
$date_start2 = "";
$date_end = "";
$date_send = "";
$date_valider = "";
$isDepuis = true;

if( isset($user_id) && !empty($user_id) ){
	$user_info 	= get_userdata($user_id);
	$dataEI 	= getDataEventInscrit($idEvent, $event_periode_id, $user_id);
	if (empty($dataEI->code_authentification)){
		// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
		if (!is_object($dataEI)) { $dataEI = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
		$dataEI->code_authentification = setCodeAttestationEventInscrit($idEvent, $event_periode_id, $user_id);
	}
	$user_name 	= $user_info->last_name;
	$user_prenom= $user_info->first_name;
	$user_email = $user_info->user_email;
	
	$dataVolumHoraire = getVolumeHoraire($user_id, $event_id, $event_periode_id);
	// suite demande de précision

	$dataCertif = getDataCertification($user_id, $event_periode_id); 
	if (!empty($dataCertif)) {
		if ( $dataCertif->isDepuis == "1" ){
			$date_start1 = $dataCertif->date_start;
		}
		else{
			$date_start2 = $dataCertif->date_start;
			$date_end = $dataCertif->date_end;
		}
		$date_send = new datetime($dataCertif->date_create);
		$date_send = $date_send->format('d/m/Y');
		if ( !empty($dataCertif->date_validate) ){
			$date_valider = new datetime($dataCertif->date_validate);
			$date_valider = $date_valider->format('d/m/Y');
		}
	}
}



?>


<?php
// [V2] sécurité : toutes les données saisies (président, organisme, codes, dates) sont
// échappées à l'affichage (esc_html / esc_attr) pour éviter une faille XSS stockée.
/*
=================================================================================
====================		  formulaire		 ====================
=================================================================================
*/
?>
<form id="formDroitImageEvent" class="form-inline" action="" method="post"  >

	<span class="container  bg-light text-dark">


		<div class="row">
			<div class="col-md-12">
				<div class="alert alert-info">
					Ces documents prouvent son engagement au sein de votre structure, lui permettant d'être reconnu sur le marché professionnel par la suite, tels que :
					<div class="d-flex justify-content-center">
						<img src="<?= get_stylesheet_directory_uri()."/assets/images/parcoursup.jpg" ?> "  class="mx-2" style="max-width: 100px; " />
						<img src="<?= get_stylesheet_directory_uri()."/assets/images/Linkedin.jpg" ?> "  class=" mx-2"  style="max-width: 100px; " />
					</div>	
					Votre bénévole bénéficie de deux attestations:
					<br> - une par défaut définit par Planif Event
					<br> - une personnalisable dont un membre agrée de votre manifestation doit valider, dont vous. Après avoir étudiée la demande.
				</div>
			</div>
		</div> <!-- alert alert-info -->

		<table class="table table-striped">
		<thead>
			<tr>
			<th scope="col" class="text-center align-middle">Télécharger</th>
			<th scope="col" class="text-center align-middle">Code de vérsification 
				<br><a href="<?=esc_url(home_url("/index.php/verification-certificat"))?>"  target="_blank">sur ce lien</a>
			</th>
			<th scope="col" class="text-center align-middle" colspan="2">Statu</th>
			</tr>
		</thead>
		<tbody>
			<!-- ============================= Planif Event ============================= -->
			<tr>
				<td>
					<a  href="<?= admin_url('admin-ajax.php?action=pdf_attestation&id='.$user_id)."&ide=$event_id&idp=$event_periode_id" ?> " 
						 target="_blank">
						<i class="fas fa-file-pdf"></i><span> Planif Event</span>
					</a>
				</td>
				<td align="center">
					<h5>
					<span class="badge text-bg-success">
						<?= esc_html((string) $dataEI->code_authentification); ?>
					</span>
					</h5>
				</td>
				<td colspan="2">Non modifiable</td>
			</tr>
			<!-- ============================= Personnaliser ============================= -->
			<tr id="scrollTarget">
				<td id="linkPDFCertifPerso">
				<?php if (empty($date_valider)) : ?>
					<span><i class="fas fa-file-pdf"></i> Personnalisée</span>
				<?php else: ?>
					<?php // [V2] id du bénévole et non de l'organisateur connecté : le PDF restait vide ?>
					<a  href="<?= admin_url('admin-ajax.php?action=pdf_attestation_perso&id='.(int) $user_id)."&ide=$event_id&idp=$event_periode_id" ?> " 
						 target="_blank">
						<i class="fas fa-file-pdf"></i><span> Personnalisée</span>
					</a>
				<?php endif; ?>
				</td>

			<?php 
			// si'l y a une demande
			// -------------------------------------------------------
			if (!empty($dataCertif)) : 
			?>
				<td align="center">
					<h5>
						<span id="certif_code" class="badge <?=  ( empty($date_valider) ? "text-bg-secondary" : "text-bg-success") ?> ">
							<?= esc_html((string) $dataCertif->code_authentification); ?>
						</span>
					</h5>
				</td>
				<td>
					<div id="certif_date" >
						<?=  (empty($date_valider) ? "En attente" : "Validée le " . esc_html((string) $date_valider)) ?>
					</div>
					<div id="loaderSendCertif" class="hidden alert alert-primary" role="alert">
						<i class="fa fa-refresh fa-spin"></i> Envoie en cours ...
					</div>
				</div>
				</td>
				<td>
					<?php if (empty($date_valider)) : ?>
					<div class="form-check form-switch" id="zoneBtnEdit">
						<input type="checkbox" class="form-check-input" id="csEdit" onclick="setTimeout(scollEditeurCertif, 200, this)"
							data-bs-toggle="collapse" data-bs-target="#collapseEdit" aria-expanded="false" aria-controls="collapseEdit">
						<label class="form-check-label" for="csEdit">Etudier la demande du <?= esc_html((string) $date_send) ?></label>
					</div>
					<?php else: ?>
					<div>
						Demandée le <?= esc_html((string) $date_send) ?>
					</div>
					<?php endif; ?>
				</td>
			<?php else: ?>
				<td>Aucune demande envoyée</td>
			<?php endif; ?>
			</tr>
		</tbody>
		</table>





		<?php if (!empty($dataCertif)) : ?>
		<!-- editeur -->
		<div class="collapse" id="collapseEdit">
			<div class="shadow p-3 mb-3 bg-white rounded">
				<div class="mb-3 row">
					<div class="col-md-12 ">
						Je soussigné 
						<?php // ---------------------------------------- INFO PRESIENT ----------------------------------------?>
						<div id="rowEditPresident" class="<?= ($AucuneSaisiPresident == true ? '' : 'hidden') ?>">
							<select name="certif_civilite" id="certif_civilite" data-def="<?= esc_attr((string) $president->civilite) ?>" value="<?= esc_attr((string) $president->civilite) ?>" >
								<option value="Madame">Madame</option>
								<option value="Mademoiselle">Mademoiselle</option>
								<option value="Monsieur">Monsieur</option>
							</select>
							<span class="badge text-bg-warning">Requis</span>
							<input id="certif_prenom" type="text" data-def="<?= esc_attr(ucfirst((string) $president->prenom)) ?>" value="<?= esc_attr(ucfirst((string) $president->prenom)) ?>" placeholder="Prénom">
							<span class="badge text-bg-warning">Requis</span>
							<input id="certif_nom" type="text" data-def="<?= esc_attr(ucfirst((string) $president->nom)) ?>" value="<?= esc_attr(ucfirst((string) $president->nom)) ?>"s placeholder="Nom">,
							ayant le rôle de 
							<input id="certif_statu" type="text"  data-def="<?= esc_attr(ucfirst((string) $president->statu)) ?>" value="<?= esc_attr(ucfirst((string) $president->statu)) ?>" placeholder="Président.e, Directeur.trice, ...">
							<span class="badge text-bg-warning">Requis</span>
						<?php if ($AucuneSaisiPresident == false) : ?>
							<i class="fa-regular fa-rectangle-xmark" title="Annuler la modification" 
								onclick="jQuery('#rowEditPresident').addClass('hidden');jQuery('#rowDisplayPresident').removeClass('hidden');
										 jQuery('#certif_stat_orga').val(jQuery('#certif_stat_orga').data('def'));
										 jQuery('#certif_prenom').val(jQuery('#certif_prenom').data('def'));
										 jQuery('#certif_nom').val(jQuery('#certif_nom').data('def'));
										 jQuery('#certif_statu').val(jQuery('#certif_statu').data('def'));
										"></i>
						<?php endif; ?>
						</div>
						<?php if ($AucuneSaisiPresident == false) : ?>
						<div id="rowDisplayPresident" class="<?= ($AucuneSaisiPresident == false ? '' : 'hidden') ?>">
							<?= "<b>".esc_html(ucfirst((string) $president->civilite))
								." ".esc_html(ucfirst((string) $president->prenom))
								." ".esc_html(ucfirst((string) $president->nom))
								."</b>, ayant le rôle de <b>".esc_html(ucfirst((string) $president->statu))."</b>"
							 ?>
							<i class="fa-solid fa-edit" title="Changer les propriétés de l'organisme" 
								onclick="jQuery('#rowEditPresident').removeClass('hidden');jQuery('#rowDisplayPresident').addClass('hidden');"></i>
						</div>
						<?php endif; ?>

							 de  
								
						<?php // ---------------------------------------- INFO ORGANISME ----------------------------------------?>
						<div id="rowEditOrga" class="<?= (empty($__currPeriodeData->droit_image_name_orga) ? '' : 'hidden') ?>">
							<input id="certif_name_orga" type="text" data-def="<?= esc_attr((string) $statuOrga) ?>" value="<?= esc_attr((string) $statuOrga) ?>">
							<span class="badge text-bg-warning">Requis</span>
							<input  id="certif_stat_orga" type="text" data-def="<?= esc_attr((string) $nomOrga) ?>" placeholder="Association" value="<?= esc_attr((string) $nomOrga) ?>">
							<span class="badge text-bg-warning">Requis</span>
						<?php if (!empty($__currPeriodeData->droit_image_name_orga)) : ?>
							<i class="fa-regular fa-rectangle-xmark" title="Annuler la modification" 
								onclick="jQuery('#rowEditOrga').addClass('hidden');jQuery('#rowDisplayOrga').removeClass('hidden');
										jQuery('#certif_name_orga').val(jQuery('#certif_name_orga').data('def'));
										jQuery('#certif_stat_orga').val(jQuery('#certif_stat_orga').data('def'));
										"></i>
						<?php endif; ?>
							<div class="alert alert-dark">
							Ces changements apparaîtront sur toutes les certifications et attestations de droit à l'image cette édition. 
							</div>
						</div>
					<?php if (!empty($__currPeriodeData->droit_image_name_orga)) : ?>
						<div id="rowDisplayOrga" class="<?= (!empty($__currPeriodeData->droit_image_name_orga) ? '' : 'hidden') ?>">
							<?= "<b>" . esc_html($statuOrga . " " . $nomOrga) . "</b>" ?>
							<i class="fa-solid fa-edit" title="Changer les propriétés de l'organisme" 
								onclick="jQuery('#rowEditOrga').removeClass('hidden');jQuery('#rowDisplayOrga').addClass('hidden');"></i>
						</div>
					<?php endif; ?>

						<?php // ---------------------------------------- INFO Bnevole ----------------------------------------?>
							certifie que
							<?= esc_html(ucfirst((string) $user_prenom)." ".strtoupper((string) $user_name)) ?>
						, demeurant à <?= htmlspecialchars((string) $dataCertif->user_adresse); ?>
						<?= htmlspecialchars((string) $dataCertif->user_cp); ?> <?= htmlspecialchars((string) $dataCertif->user_ville); ?>
						, né (e) le : <?= htmlspecialchars((string) $dataCertif->date_naiss); ?>
						à <?= htmlspecialchars((string) $dataCertif->ville_naiss); ?>
						, de nationalité : <?= htmlspecialchars((string) $dataCertif->nationalite); ?>

						<?php // ---------------------------------------- DEPUIS ----------------------------------------?>
						<br><br>
						<div>
						<input type="radio" name="radio_date_end" 
							value="0" <?= $dataCertif->isDepuis == "1" ? 'checked' : '' ?>  
							onchange="jQuery('#date_start1').prop('disabled', false);
										jQuery('#date_start2').prop('disabled', true);
										jQuery('#date_end').prop('disabled', true);"
							>
						est bénévole dans l’association: <?= esc_html((string) $nomOrga) ?>, 
						<br>depuis le: 
							<input type="date" class="form-control" name="date_start1" id="date_start1" 
								value="<?= htmlspecialchars((string) $date_start1); ?>"
								<?= $dataCertif->isDepuis == "0" ? 'disabled' : '' ?> 
								>
						</div>
						<?php // ---------------------------------------- DE ... AU ----------------------------------------?>
						<div>
						<input type="radio" name="radio_date_end" 
							value="1" <?= $dataCertif->isDepuis == "0"  ? 'checked' : '' ?>  
							onchange="jQuery('#date_start1').prop('disabled', true);
										jQuery('#date_start2').prop('disabled', false);
										jQuery('#date_end').prop('disabled', false);"
							>  
						a été bénévole dans l’association: <?= esc_html((string) $nomOrga) ?>, 
						<br>du 
						<input type="date" class="form-control" name="date_start2" id="date_start2" 
							value="<?= htmlspecialchars((string) $date_start2); ?>" 
								<?= $dataCertif->isDepuis == "1" ? 'disabled' : '' ?> 
								> 
							au
						<input type="date" class="form-control" name="date_end" id="date_end" 
							value="<?= htmlspecialchars((string) $date_end); ?>" 
								<?= $dataCertif->isDepuis == "1" ? 'disabled' : '' ?> 
								> 
								</div>
								<br>
						<br>
						<?php // ---------------------------------------- FONCTION ----------------------------------------?>
						<b>Nature des fonctions exercées dans l'association: </b>
						<textarea name="supplement" id="supplement" rows="5" style="width:100%;" placeholder="saisir vos fonctions exercées"><?php 
							if ( empty($dataCertif->fonctions)){
								foreach ($dataVolumHoraire as $fonction) { 
									$dateJourEvent = (new Datetime($fonction->dateDay))->format("d-m-Y");
									echo ("$fonction->name: le $dateJourEvent pour un volume horaire de $fonction->hours_diff heures et  $fonction->minutes_diff. minutes");
									echo("&#13;");
								}
							}
							else{
								echo nl2br_textare(htmlspecialchars((string) $dataCertif->fonctions));
							}
							?>
						</textarea>
						<?php // ---------------------------------------- VOLUM Horaire ----------------------------------------?>
						<br>Volume horaire hebdomadaire: 
						<input type="time" class="form-control" name="qt_hebdo" id="qt_hebdo"
							value="<?= esc_attr((string) formatHeureSansSecondes($dataCertif->h_hebdo)); ?>" >
						<br>Nombre total d’heures effectuées:
						<input type="time" class="form-control" name="qt_tt" id="qt_tt"
							value="<?= esc_attr((string) formatHeureSansSecondes($dataCertif->h_total)); ?>" >

						<br>
						<br>
						J’atteste sur l’honneur l’exactitude des renseignements fournis ci-dessus.
					</div>
				</div>
				<div class="mb-3 row">
					<div class="col-md-12">
						<div class="d-flex justify-content-center">
							<a class="btn btn-primary btn-small" href="#" role="button" id="btnValidCertif" onclick="validerCertif(<?= intval($__currPeriodeData->id).', '.intval($user_id) ?>)" >Valider la demande</a>	
						</div>
					</div>
				</div>


			</div><!--shadow-->
		</div><!--collapse edit-->
		<?php endif; ?>

	</div>
</form>
