<?php 


global $current_user;
//global $pagenow;
global $wpdb;

// ne permet pas d'aovir le temps client mais juste serveur
//$currDate = new datetime('NOW');
//$currDate = $currDate->format('d/m/Y à H:i');
$event_id = 0;
$__event = null;
$__currPeriodeData = null;
$dataPeriode = null;

$nomOrga    = "";	
$statuOrga  = "";
$nomEvent 	= "";
$adresseEvent = "";
$AucuneSaisiPresident = false;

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
$user_id = null;
$isUserConnected = !empty($current_user) || !empty($current_user->ID);
$isDepuis = true;
$isfirstAskCertif = true;


if ( !isset($idEvent) || empty($idEvent) ){
	$event_id = getURLEventID();
	$__event = getEvent($event_id);
}
else{
	$event_id = $idEvent;
	$__event = getEvent($event_id);
}
$__event = getEvent($event_id);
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
		$president = new stdClass();
		// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
		if (!is_object($president)) { $president = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
		$president->civilite = "M / Mme";
		$president->prenom = "............................";
		$president->nom = "............................";
		$president->statu = "............................";
	}
}

if( $isUserConnected ){
	$user_id 	= $current_user->ID;
	$user_info 	= get_userdata($current_user->ID);
	$dataEI 	= getDataEventInscrit($idEvent, $event_periode_id, $user_id);
	if (empty($dataEI->code_authentification)){
		// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
		if (!is_object($dataEI)) { $dataEI = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
		$dataEI->code_authentification = setCodeAttestationEventInscrit($idEvent, $event_periode_id, $user_id);
	}
	$user_name 	= $user_info->last_name;
	$user_prenom= $user_info->first_name;
	$user_email = $user_info->user_email;
	
	$dataVolumHoraire = getVolumeHoraire($current_user->ID, $event_id, $event_periode_id);
	// suite demande de précision
	$dataCertif = getDataCertification($current_user->ID, $event_periode_id); 
	
	if ( !empty($dataCertif) ){
		$isfirstAskCertif = false;
		if ( $dataCertif->isDepuis == "1" ){
			$date_start1 = $dataCertif->date_start;
		}
		else{
			$date_start2 = $dataCertif->date_start;
			$date_end = $dataCertif->date_end;
		}
		$date_send = new datetime($dataCertif->date_create);
		$date_send = $date_send->format('Y-m-d');
		if ( !empty($dataCertif->date_validate) ){
			$date_valider = new datetime($dataCertif->date_validate);
			$date_valider = $date_valider->format('Y-m-d');
		}
	}
	else{
		// Création d'un objet standard
		$dataCertif = new stdClass();
		$dataCertif->isDepuis = "0";

		// la certif par defaut récupere les dates de l'edition
		$dataPeriode = getDatesPlanningConfigPeriode(intval($__currPeriodeData->id));
		if ( !empty($dataPeriode) 
		&& !empty($dataPeriode->date_prep_min) 
		&& !empty($dataPeriode->date_prep_max) ){
			$date_start2 = new datetime($dataPeriode->date_prep_min);
			$date_start2 = $date_start2->format('Y-m-d');
			$date_end = new datetime($dataPeriode->date_prep_max);
			$date_end = $date_end->format('Y-m-d');
		}
	}
}



?>


<div?php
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
					Ces documents certifient votre niveau d'engagement dans la structure, pour ensuite être valorisé sur le marché du travail, tels que:
					<div class="d-flex justify-content-center">
						<img src="<?= get_stylesheet_directory_uri()."/assets/images/parcoursup.jpg" ?> "  class="mx-2" style="max-width: 100px; " />
						<img src="<?= get_stylesheet_directory_uri()."/assets/images/Linkedin.jpg" ?> "  class=" mx-2"  style="max-width: 100px; " />
					</div>	
					Vous bénéficiez de deux attestations:
					<br> - une par défaut définit par Planif Event
					<br> - une personnalisable et valider par un membre agrée de la manifestation.
				</div>
			</div>
		</div> <!-- alert alert-info -->

		<table class="table table-striped">
		<thead>
			<tr>
			<th scope="col" class="text-center align-middle">Télécharger</th>
			<th scope="col" class="text-center align-middle">Code de vérification 
				<br><a href="<?=esc_url(home_url("/index.php/verification-certificat"))?>" target="_blank">sur ce lien</a>
			</th>			<th scope="col" class="text-center align-middle" colspan="2">Statu</th>
			</tr>
		</thead>
		<tbody>
			<!-- ============================= Planif Event ============================= -->
			<tr>
				<td>
					<a  href="<?= admin_url('admin-ajax.php?action=pdf_attestation&id='.$current_user->ID)."&ide=$event_id&idp=$event_periode_id" ?> " 
						 target="_blank">
						<i class="fas fa-file-pdf"></i><span> Planif Event</span>
					</a>
				</td>
				<td  class="row d-flex justify-content-center  align-middle">
					<div class="col4 align-self-center " style="font-size: 1.6rem !important;">
						<div class="badge text-bg-success">
							<?= esc_html((string) $dataEI->code_authentification); ?>
						</div>
					</div>
					<div id="" class=" col-3 align-self-center <?php echo (1 ? '' :'hidden' ); ?>" 
						onclick="navigator.clipboard.writeText('<?= esc_js((string) $dataEI->code_authentification) ?>');" style="cursor:pointer;">
						<div class="border border-info rounded">
							&nbsp; <i class="fa-regular fa-copy fa-edit"></i>
						</div>
					</div>
				</td>
				<td colspan="2">Non modifiable</td>
			</tr>
			<!-- ============================= Personnaliser ============================= -->
			<tr id="scrollTarget">
				<td id="linkPDFCertifPerso">
				<?php if (empty($date_valider)) : ?>
					<span><i class="fas fa-file-pdf"></i> Personnalisée</span>
				<?php else: ?>
					<a  href="<?= admin_url('admin-ajax.php?action=pdf_attestation_perso&id='.$current_user->ID)."&ide=$event_id&idp=$event_periode_id" ?> " 
						 target="_blank">
						<i class="fas fa-file-pdf"></i><span> Personnalisée</span>
					</a>
				<?php endif; ?>
				</td>

				<?php 
				// 
				// ============================ Nouveau code de verification perso
				// 
				// ?>
				<td  class="row d-flex justify-content-center  align-middle">
					<?php if ( $isfirstAskCertif == false ) : ?>
					<div class="col4 align-self-center " style="font-size: 1.6rem !important;">
						<div class="badge <?=  ( empty($date_valider) ? "text-bg-secondary" : "text-bg-success") ?>">
							<?= esc_html((string) $dataCertif->code_authentification); ?>
						</div>
					</div>
					<div id="" class=" col-3 align-self-center <?php echo (1 ? '' :'hidden' ); ?>" 
						onclick="navigator.clipboard.writeText('<?= esc_js((string) $dataCertif->code_authentification) ?>');" style="cursor:pointer;">
						<div class="border border-info rounded">
							&nbsp; <i class="fa-regular fa-copy fa-edit"></i>
						</div>
					</div>
					<?php endif; ?>
				</td>


				<td>
					<div id="certif_date" >
					<?php if ($isfirstAskCertif == false ) : ?>
						<?=  esc_html( empty($date_valider) ? "En attente de validation ($date_send)" : "Valider le $date_valider") ?>
					<?php endif; ?>
					</div>
					<div id="loaderSendCertif" class="hidden alert alert-primary" role="alert">
						<i class="fa fa-refresh fa-spin"></i> Envoie en cours ...
					</div>
				</div>
				</td>
				<td>
					<div class="form-check form-switch" id="divCheckboxEdit">
						<input type="checkbox" class="form-check-input" id="csEdit" onclick="setTimeout(scollEditeurCertif, 200, this)"
							data-bs-toggle="collapse" data-bs-target="#collapseEdit" aria-expanded="false" aria-controls="collapseEdit">
							<?php if (!empty($date_send)) : ?>
								<label class="form-check-label" for="csEdit">Modifier</label>
							<?php else: ?>
								<label class="form-check-label" for="csEdit">Editer une demande</label>
							<?php endif; ?>
					</div>
				</td>
			</tr>
		</tbody>
		</table>






		<!-- editeur -->
		<div class="collapse" id="collapseEdit">
			<?php if (!empty($date_valider)) : ?>
			<div class="row">
				<div class="col-md-12">
					<div class="alert alert-danger">
						Attention, si vous validez votre modification, votre fichier pdf actuel, ne sera plus actif.
						</br>Il ne vous sera plus possible de le retrouver, veuillez donc à le <b>télécharger avant sur vos équipements. </b>
					</div>
				</div>
			</div> <!-- alert alert-info -->
			<?php endif; ?>

			<div class="shadow p-3 mb-3 bg-white rounded">
				<div class="mb-3 row">
					<div class="col-md-12 ">
					<?php if ($AucuneSaisiPresident == true) : ?>
						<div class="alert alert-dark">
							Les zones en pointillés seront remplies par l'organisateur lors de l'envoi de votre demande. 
						</div>
					<?php endif; ?>
						Je soussigné <?= esc_html((string) $president->civilite) ?>
					<?php // ---------------------------------------- INFO President ----------------------------------------?>
							<?= esc_html(ucfirst((string) $president->prenom)
							." ".ucfirst((string) $president->nom)
							." 	ayant le rôle de ".ucfirst((string) $president->statu)) ?>
							 de  <?= esc_html($statuOrga." ".$nomOrga); ?> certifie que
					<?php // ---------------------------------------- INFO BENVOLE ----------------------------------------?>
							<?= esc_html(ucfirst((string) $user_prenom)." ".strtoupper((string) $user_name)) ?>
						, demeurant à 
						<br>
						<span class='badge text-bg-warning'>Requis</span>
						<input type="text" class="form-control" name="user_adresse" id="user_adresse" value="<?= htmlspecialchars((string) $dataCertif->user_adresse); ?>"
							placeholder="Saisir votre adresse" onchange="" required>
						<br><span class='badge text-bg-warning'>Requis</span>
							<input type="text" class="form-control bfh-phone" name="user_cp" id="user_cp" value="<?= htmlspecialchars((string) $dataCertif->user_cp); ?>"
							placeholder="code postal" onchange="" pattern="[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}" data-format="ddddd" size="5" maxlength="5">
							<span class='badge text-bg-warning'>Requis</span>
							<input type="text" class="form-control" name="user_ville" id="user_ville" value="<?= htmlspecialchars((string) $dataCertif->user_ville); ?>"
							placeholder="ville" onchange="" required>
						,
						<br><br> né (e) le : 
						<span class='badge text-bg-warning'>Requis</span>
						<input type="date" class="form-control" name="dateNaiss" id="date_naiss" value="<?= htmlspecialchars((string) $dataCertif->date_naiss); ?>"
							placeholder="date de naissance" onchange="" required>
						à 
						<span class='badge text-bg-warning'>Requis</span>
						<input type="text" class="form-control" name="ville_naiss" id="ville_naiss" value="<?= htmlspecialchars((string) $dataCertif->ville_naiss); ?>"
							placeholder="ville de naissance" onchange="" required>,
						<br><br> de nationalité : 
						<span class='badge text-bg-warning'>Requis</span>
						<input type="text" class="form-control" name="nationalite" id="nationalite" value="<?= htmlspecialchars((string) $dataCertif->nationalite); ?>"
							placeholder="votre nationalité" onchange="" required>
						
					<?php // ---------------------------------------- DEPUIS ----------------------------------------?>
						<br><br>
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
						<br>
						<input type="radio" name="radio_date_end" 
							value="1" <?= $dataCertif->isDepuis == "0"  ? 'checked' : '' ?>  
							onchange="jQuery('#date_start1').prop('disabled', true);
										jQuery('#date_start2').prop('disabled', false);
										jQuery('#date_end').prop('disabled', false);"
							>  
					<?php // ---------------------------------------- DU .... AU ----------------------------------------?>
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
				<?php // ---------------------------------------- FONCTION ----------------------------------------?>
						<br>
						<br>
						<b>Nature des fonctions exercées dans l'association: </b>
						<textarea name="supplement" id="supplement" rows="5" style="width:100%;"
						 placeholder="saisir vos fonctions exercées"><?php //pour ne pas avoir les espace en
							if ( empty($dataCertif->fonctions)){
								$totalH = 0;
								$totalMin = 0;
								foreach ($dataVolumHoraire as $fonction) { 
									$totalH += intval( $fonction->hours_diff); 
									$totalMin += intval( $fonction->minutes_diff); 
									$dateJourEvent = (new Datetime($fonction->dateDay))->format("d-m-Y");
									echo ("$fonction->name: le $dateJourEvent pour un volume horaire de $fonction->hours_diff heures et  $fonction->minutes_diff. minutes");
									echo("&#13;");
								}
								if (!empty($totalMin)){
									$totalH += floor($totalMin / 60);
									$totalMin = $totalMin % 60;
								}
								$dataCertif->h_total = "$totalH:$totalMin";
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
							<a class="btn btn-primary btn-small" href="#" role="button" id="btnSendCertif" onclick="sendCertif(<?php echo intval($__currPeriodeData->id); ?>)" >Envoyer la demande</a>	
						</div>
					</div>
				</div>


			</div><!--shadow-->
		</div><!--collapse edit-->

	</div>
</form>
