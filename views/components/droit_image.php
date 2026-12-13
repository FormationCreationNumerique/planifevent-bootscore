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
$duree 		= "";
$territoire = "monde, tous pays";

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
$__currPeriodeDI = null;
if ( !isset($event_periode_id) || empty($event_periode_id) ){
	$__currPeriodeDI = getLastPeriodeOfEvent($event_id)->id;
}
else{
	$__currPeriodeDI = getDataEventPeriode($event_id, $event_periode_id);
}

$dataPeriode = getDatesPlanningConfigPeriode(intval($__currPeriodeDI->id));
$datePeriode = "";
if ( !empty($dataPeriode) 
&& !empty($dataPeriode->date_prep_min) 
&& !empty($dataPeriode->date_prep_max) ){
	$start = new datetime($dataPeriode->date_prep_min);
	$start = $start->format('d/m/Y');
	$end = new datetime($dataPeriode->date_prep_min);
	$end = $end->format('d/m/Y');
	$datePeriode =  $start ." au " . $end;
}


if ( !empty($__event) && !empty($__currPeriodeDI) ){
	$nomEvent = $__event->name." ".$__currPeriodeDI->name_periode;
	$adresseEvent = htmlspecialchars((string) $__event->adresse)." ".htmlspecialchars((string) $__event->CP)." ".htmlspecialchars((string) $__event->ville);
	/// ==================== droit_image_config ============================
	$nomOrga    = htmlspecialchars((string) $__currPeriodeDI->droit_image_name_orga);
	if (empty($nomOrga)) $nomOrga = $nomEvent;
	$statuOrga  = htmlspecialchars((string) $__currPeriodeDI->droit_image_statu_orga);
	if (empty($statuOrga)) $statuOrga = "association";
	$duree 		= htmlspecialchars((string) $__currPeriodeDI->droit_image_duree);
	$territoire = htmlspecialchars((string) $__currPeriodeDI->droit_image_territoire);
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
$ville_sign = "";
$codeSignIsSend = 0;
$user_id = null;
$isUserConnected = !empty($current_user) || !empty($current_user->ID);
if( $isUserConnected ){
	$user_id = $current_user->ID;
	$user_info = get_userdata($current_user->ID);
	$user_name = $user_info->last_name;
	$user_prenom = $user_info->first_name;
	$user_email = $user_info->user_email;
	// gestion trop compliqué, il renvoie +2 codes s'il recharge la page
	// un trigger suppr tout les NULL
}



/** 
 * @return -1 s'il y a une code de signatuare est déjà signé
 * @return 0 s'il y a aucun code de signatuare envoyé ou qui a plus de 5min
 * @return 1 s'il y a une code de signatuare envoyé, moins de 5min
 * 
*/
function haveSignDroitImage($user_email, $idPeriode){
	global $wpdb;
	$hasCodeSign = 0;

	if (!empty($user_email) ){
		$rqt  = "SELECT (CASE
							WHEN code_sign_valide_datetime IS NOT NULL THEN -1
							WHEN TIMESTAMPDIFF(MINUTE, code_sign_send_datetime, NOW()) < 5 THEN 1
							ELSE 0
						END) as etat
						FROM droit_image_sign
						WHERE user_email = %s
						AND event_periode_id = %d
						Order by code_sign_send_datetime DESC";
		// [V2] requête préparée : l'e-mail est une chaîne, il ne doit jamais être collé tel quel dans le SQL
		$data = $wpdb->get_row($wpdb->prepare($rqt, (string) $user_email, (int) $idPeriode));
		$hasCodeSign = intval($data->etat ?? 0);
	}
	return $hasCodeSign;
}


?>


<?php
/*
=================================================================================
====================		  formulaire		 ====================
=================================================================================
*/
?>
<form id="formDroitImageEvent" class="form-inline" action="" method="post"  >

	<div class="container  bg-light text-dark">

		<div class="shadow p-3 mb-3 bg-white rounded">
			<div class="mb-3 row">
				<div class="col-md-12 ">
					Je soussigné <?php /*
					<input type="text" class="form-control" name="user_prenom" id="user_prenom" value="<?php // echo ucfirst($user_prenom); ?>" placeholder="Votre prénom" >
					<input type="text" class="form-control" name="user_prenom" id="user_prenom" value="<?php // echo ucfirst($user_name); ?>" placeholder="Votre prénom" >
					*/
					echo ucfirst($user_prenom)." ".strtoupper($user_name);
					?>
					,
					demeurant à 
					<br>
					<span class='badge text-bg-warning'>Requis</span>
					<input type="text" class="form-control" name="user_adresse" id="user_adresse" value="<?php echo htmlspecialchars((string) $user_adresse); ?>"
						placeholder="Saisir votre adresse" onchange="checkControleSaisi()" required>
					<br><span class='badge text-bg-warning'>Requis</span>
						<input type="text" class="form-control bfh-phone" name="user_cp" id="user_cp" value="<?php echo htmlspecialchars((string) $user_cp); ?>"
						placeholder="code postal" onchange="checkControleSaisi()" pattern="[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}[0-9]{2}" data-format="ddddd" size="5" maxlength="5">
						<span class='badge text-bg-warning'>Requis</span>
						<input type="text" class="form-control" name="user_ville" id="user_ville" value="<?php echo htmlspecialchars((string) $user_ville); ?>"
						placeholder="ville" onchange="checkControleSaisi()" required>
					,
					<br><br> né (e) le : 
					<span class='badge text-bg-warning'>Requis</span>
					<input type="date" class="form-control" name="dateNaiss" id="date_naiss" value="<?php echo htmlspecialchars((string) $date_naiss); ?>"
						placeholder="date de naissance" onchange="checkControleSaisi()" required>
					à 
					<span class='badge text-bg-warning'>Requis</span>
					<input type="text" class="form-control" name="ville_naiss" id="ville_naiss" value="<?php echo htmlspecialchars((string) $ville_naiss); ?>"
						placeholder="ville de naissance" onchange="checkControleSaisi()" required>,
					<br><br> de nationalité : 
					<span class='badge text-bg-warning'>Requis</span>
					<input type="text" class="form-control" name="nationalite" id="nationalite" value="<?php echo htmlspecialchars((string) $nationalite); ?>"
						placeholder="votre nationalité" onchange="checkControleSaisi()" required>, agissant en mon nom personnel.
					<br>
					<br>Autorise / autorisons les photographes, ses agents, ayants droit, ainsi que son client
					, <b><?php echo $statuOrga; ?> <?php echo $nomOrga; ?></b> à reproduire et exploiter mon image ﬁxée dans le cadre de photographies pour
					la prestation de la promotion et la communication du <b><?php echo $nomEvent?></b>
						à <b><?php echo $adresseEvent?></b>.
					<br>
					Qui a lieu les <b><?php echo $datePeriode ?></b> à <b><?php echo $adresseEvent?></b>.
					<br>
					<br>Cette autorisation emporte la possibilité pour l'organisation d’apporter à la ﬁxation initiale de mon image toutes modifications, 
						adaptations ou suppressions qu’il jugera utile. 
						Le photographe pourra notamment l’utiliser, la publier, la reproduire, l’adapter ou la modiﬁer, seule ou en combinaison avec d’autres matériels, par 
						tous Ies moyens, méthodes ou techniques actuellement connues ou à venir.
					<br>
					<br>Cette autorisation est valable pour une utilisation :
					<ul>
						<li>- Pour une durée de : <?php echo $duree; ?> ans,</li>
						<li>- Sur les territoires : <?php echo $territoire; ?>,</li>
						<li>- Sur tous les supports matériels et immatériels, en tous formats connus ou inconnus à ce jour, et notamment, sans que cette liste soit exhaustive : support papier (tirages des photographies), catalogues et éditions diverses, CDROM / DVDROM et autres supports numériques connus et inconnus a ce jour, tout support audiovisuel, notamment cinéma, TV et par tous moyens inhérents a ce mode de communication, internet (incluant Intranet, Extranet, Blogs, réseaux sociaux), tous vecteurs de réception confondus (smartphones, tablettes, etc.), médias presse (spots publicitaires télévisuels, spots publicitaires cinématographiques), supports de communication interne, supports promotionnels (PLV, ILV, campagnes d’afﬁchage en tous lieux, toutes dimensions et sur tous supports (urbain, aéroports, gares, transports en commun, etc.), supports destinés à la vente (produits de merchandising : cartes postales, posters, tee-shirt, etc.), droit d’intégration dans une autre œuvre / œuvre multimédia.</li>
					</ul>
					<br>Je garantis n’être lié(e) par aucun accord avec un tiers, de quelque nature que ce soit, ayant pour objet ou pour effet de limiter ou empêcher la mise en œuvre de la présente autorisation.
					<br>La présente autorisation d’exploitation de mon droit à l’image est consentie à titre gratuit.
					<br>
					<br>
					<div class="text-end">
						Fait à 
						<span class='badge text-bg-warning'>Requis</span>
						<input type="text" class="form-control" name="ville_sign" id="ville_sign" value="<?php echo htmlspecialchars((string) $ville_sign); ?>"
							placeholder="Saisir le lieu de signature" onchange="checkControleSaisi()" required>, le <span id="currDate"><span><?php //echo $currDate; ?>

					</div>
				</div>
			</div>
		</div>

		<div class="alert alert-dark">
			<div class="mb-3 row">
				<div class="col-md-12">
					<b>Signature élèctronique</b>
					<br>Vous allez recevoir un code sur votre boîte mail pour certifier la signature électronique..
				</div>
			</div>
			<div class="mb-3 row">
				<div class="col-md-12">
					<div class="d-flex justify-content-center">
						<div><span class='badge text-bg-warning'>Requis</span></div>
						<input type="email" class="form-control" name="user_email_sign" id="user_email_sign" value="<?php echo htmlspecialchars((string) $user_email); ?>"
							aria-describedby="user_email_signHelp" placeholder="Votre email" onchange="checkControleSaisi()" required>
						<a class="btn btn-info btn-small disabled" href="#" role="button" id="btnSendCodeDroitImage" onclick="sendCodeSign(<?php echo ($__currPeriodeDI->id); ?>)" >Recevoir le code</a>	
					</div>
				</div>
			</div>
			<hr>
			<div class="mb-3 row">
				<div class="col-md-12">
					<div class="d-flex justify-content-center ">
						<input type="text" class="form-control invisible" name="input_code" id="input_code" value=""
							aria-describedby="input_codeHelp" placeholder="Votre code" required>
						<a class="btn btn-info btn-small invisible" href="#" role="button" id="btnValiderDroitImage"
							onclick="validerDroitImage(<?php echo $__currPeriodeDI->id; ?>)" >
							Signer
						</a>	
					</div>
				</div>
			</div>
			<div class="mb-3 row">
				<div class="offset-md-12 container-fluid">
					<div id="alertFixSendCodeSign" class="hidden alert alert-primary  text-center" role="alert">
						<i class="fa fa-refresh fa-spin"></i> Envoie du code en cours ...
					</div>
					<div id="alertFixEmailError"  class="hidden alert alert-warning  text-center" role="alert">
                		<strong> Envoie du code sur un mauvais email </strong>. Reessayez avec un autre email.
					</div>
					<div id="alertFixBDDError" class="hidden hide alert alert-danger alert-dismissible  text-center" role="alert">
						<strong> Envoie du code avec erreur </strong>. Reessayez ou contactez votre administrateur.
					</div>
					<div id="alertFixSendCodeOK"  class="hidden alert alert-success  text-center" role="alert">
						<i class="fa-regular fa-paper-plane"></i>
						<b> Code envoyé</b>, valable pendant <strong><span class="countdown"></span></strong>.
						<div>Veuillez regarder votre boite mail sur:</div> <strong><div id="emailTXT"></div></strong>.
					</div>

					
					<div id="alertFixSignRun" class="hidden alert alert-primary  text-center" role="alert">
						<i class="fa fa-refresh fa-spin"></i> Signature en cours ...
					</div>
					<div id="alertFixCodeSignError" class="hidden hide alert alert-danger alert-dismissible  text-center" role="alert">
						<strong> Votre code de signature n'est plus valide</strong>. Veuillez vérifier.
					</div>
					<div id="alertFixCodeIsUse"  class="hidden alert alert-warning  text-center" role="alert">
                		<strong> Envoie du code déjà activé</strong>. Reessayez avec un autre code.
					</div>
					<div id="alertFixCodeFake"  class="hidden alert alert-warning  text-center" role="alert">
                		<strong> Envoie frauduleux</strong>. Reessayez avec un autre code.
					</div>
					<div id="notEmptyDroitImage" class="hidden alert alert-danger">
						<div ><i class="fa-solid fa-trianghiddenle-exclamation"></i> Veuillez remplir tous les champs et vérifier qu'ils soient conformes (date, code postal).</div>
					</div>
				</div>
			</div>

		</div> <!-- alert alert-info -->
	</div>
</form>


<script type='text/javascript' >
	jQuery(document).ready(function($) {
		//window.globalVariableCptPeriode = -2; // il y a deja une -1
        let strDate = ft_getTime('fr');
        jQuery("#currDate").html(strDate);
	});
</script>
