<?php 
/*
    Template Name: create-event
*/
//phpinfo();
global $current_user;
global $pagenow;
$isUserConnected = false;

if(!empty($current_user) && !empty($current_user->ID)){
	$isUserConnected = true;
	if($pagenow != 'admin.php' ){
		//wp_head();
		wp_redirect( admin_url('admin.php?page=create-event') );
		exit;
	}
}
else{
	// initialisation des variables
	global $wpdb;
	$firstname 		= null;
	$lastname 		= null;
	$login 			= null;
	$password 		= null;
	$email 			= null;
	$phoneFixe 		= null;
	$phoneMobile 	= null;
	/*$adresse 		= null;
	$CP 			= null;
	$ville 			= null;*/
	$user 			= null; 

	// message de retour
	$messageModalIscriptionEmptyContact = '<h4>Il manque des informations ou elles sont mal renseignées.</h4>'
											.'<br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>.'
											.'<br>Veuillez vérifier que votre email soit bien saisie, pas déjà renseigné,  et non à usage unique'
											.'<br>Veuillez saisir au moins une période sur votre évènement.'
											.'<br> Merci.';
	$messageModalIscriptionError = '<span class="badge text-bg-dark"><h4> Erreur </h4></span><br>La site web a rencontré une erreur.<br>Veuillez refaire svp.';
	$messageModalIscriptionLoginAlready = '<span class="badge text-bg-dark"><h4> Vous avez déjà une compte ! </h4></span><br>Le prénom et nom existe déjà dans le site web.<br>Veuillez vous connecter.';
	$messageModalIscriptionEmailAlready = '<span class="badge text-bg-dark"><h4> Vous avez déjà une compte ! </h4></span><br>Votre email existe déjà dans le site web.<br>Veuillez vous connecter.';
	$messageModalIscriptionOneDispo = '<span class="badge text-bg-dark"><h4> Manque des informations: </h4></span><br>Pour valider une inscription, il faut au moins une affectation sur le calendrier.<br>Veuillez ressaisir svp.';
	$messageModalIscriptionOk = '<span class="badge text-bg-success"><h4> Félicitation ! </h4></span><br>Inscription Validée';
	$messageModalIscription = null;

	$currDate = new datetime('NOW');
	$currDate = $currDate->format('Y-m-d-H-i-s');


	// Formulaire envoyé
	// ----------------------------------------------
	if (!empty($_POST) ){
		// -------------------------------------------------------
		// -- 				cas new USER						--
		// -------------------------------------------------------
		// récuperation des valeurs
		if(empty($current_user) || empty($current_user->ID)){
			$firstname 		= isset($_POST['firstname']) ? esc_sql($_POST['firstname']) 	: '';
			$firstname = ft_str_suppr_car_spec($firstname, '');
			$lastname 		= isset($_POST['lastname']) ? esc_sql($_POST['lastname']) 	: '';
			$lastname = ft_str_suppr_car_spec($lastname, '');
			$password		= isset($_POST['password']) ? esc_sql($_POST['password']) 		: '';
			$email 			= isset($_POST['email']) 	? esc_sql($_POST['email']) 		: '';
			$login 			= $email;//ft_create_unique_login($firstname, $lastname);
			/*
			$phoneFixe 		= isset($_POST['phoneFixe']) ? ft_str_suppr_acc_car_spec(esc_sql($_POST['phoneFixe']), '') 	: '';
			$phoneMobile 	= isset($_POST['phoneMobile']) ? ft_str_suppr_acc_car_spec(esc_sql($_POST['phoneMobile']), '') : '';
			$adresse 		= isset($_POST['adresse']) 	? str_replace('\\', '', esc_sql($_POST['adresse'])) : '';
			$CP 			= isset($_POST['CP']) 		? esc_sql($_POST['CP']) 			: '';
			$CP 			= ($CP == "" ? null : (int) $CP);
			$ville 			= isset($_POST['ville']) 	? esc_sql($_POST['ville']) 		: '';
			*/

			if ( !empty($firstname) && !empty($lastname) && !empty($email) && is_string(filter_var($email, FILTER_VALIDATE_EMAIL)) && !ft_is_temp_mail($email)
			// password
			&& isset($_POST['password']) && !empty($_POST['password']) 
			// Event / periode
			&& isset($_POST['nameEvent']) && !empty($_POST['nameEvent']) 
			//&& isset($_POST['statut']) 
			&& isset($_POST['namePeriode']) && !empty($_POST['namePeriode']) 
			&& isset($_POST['dateStart']) && !empty($_POST['dateStart']) 
			&& isset($_POST['dateEnd']) && !empty($_POST['dateEnd']) 
			//&& isset($_POST['visible']) && !empty($_POST['visible']) 
			){
				if ( email_exists($email) == false ) {	// fonction interne à wordpress
					try{
						// Start Transaction
						$wpdb->query( "START TRANSACTION" );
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
							
							if ( !empty($login) && !empty($password) ){
								$creds = array(
									'user_login'    => $login,
									'user_password' => $password,
									'remember'      => true
								);
								$user = wp_signon( $creds, false );
							}
							// insertion de l'user_plus
							//-----------------------------------------------------
							/*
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
							*/
							// connection du user pour avoir le user id sur la fonction ajax
							//-----------------------------------------------------
							wp_clear_auth_cookie();
            				do_action('wp_login', $user->user_login, $user->ID);
							wp_set_current_user($user->ID);
							wp_set_auth_cookie($user->ID, true);


							// insertion de l'évent
							//-----------------------------------------------------
							$_REQUEST['name'] 			=  $_POST['nameEvent'];
							$_REQUEST['siteweb'] 		=  $_POST['siteweb'];
							$_REQUEST['adresseEvent'] 	=  $_POST['adresseEvent'];
							$_REQUEST['CPEvent'] 		=  $_POST['CPEvent'];
							$_REQUEST['villeEvent'] 	=  $_POST['villeEvent'];
							$_REQUEST['localisation'] 	= isset($_POST['locLat']) && isset($_POST['locLong']) 
															? esc_sql($_POST['locLat']).','.esc_sql($_POST['locLong']) // [V2] sans crochets : ajax_BDD_CUD_EventConfig les ajoute déjà
															: '45.7713547044504,3.0844277264462';
							$_REQUEST['zoom'] 			=  esc_sql($_POST['locZoom']);
							$_REQUEST['descriptif'] 	=  $_POST['desc'];
							//$_REQUEST['isVisible'] 	= $_POST['statut'];
							$_REQUEST['periodeId'] 		= $_POST['periodeId'];
							$_REQUEST['periodeName'] 	= $_POST['namePeriode'];
							$_REQUEST['periodeDateS'] 	= $_POST['dateStart'];
							$_REQUEST['periodeDateE'] 	= $_POST['dateEnd'];
							//$_REQUEST['periodeVisible'] = $_POST['visible'];
							$_REQUEST['periodeDesc'] = $_POST['comment'];
							$urlevent = ajax_BDD_CUD_EventConfig(true);
							// redirection vers le compte
							//-----------------------------------------------------
							if(!empty($urlevent) && $urlevent != -1){
								// All ok, save the changes
								$wpdb->query( "COMMIT" );
								//wp_redirect( esc_url($urlevent) );
								wp_safe_redirect( esc_url($urlevent) );
								// wp_redirect( admin_url('admin.php?page=create-event') );
								exit;
							}
							//$updated = update_user_meta($userid, 'agenda_date', new Datetime());
							//$updated = update_user_meta($userid, 'is_validate', null);
						}
						else{
							$messageModalIscription = $messageModalIscriptionError;
						}
					} catch (Exception $ex) {
						//var_dump($ex->getMessage());
						// Error occured, don't save any changes
						$wpdb->query( "ROLLBACK" );
					}
				}
				else{
					$messageModalIscription = $messageModalIscriptionEmailAlready;
				}
			
			}
			else{
				$messageModalIscription = $messageModalIscriptionEmptyContact;
			}
		}
	}
	// si faild ou pas submit
	get_header();
	//wp_head();
    // Error occured, don't save any changes
    $wpdb->query( "ROLLBACK" );

}

?>


<div class="container  bg-light text-dark">
	
<?php
/*
		---------------- ELEMENT personnalise issu de Wordpress ---------------
*/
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






	<div  >
    


	<?php
/*
		---------------- Retour traitement confirmation suppression du ---------------
*/
?>
		<div class="offset-md-2 col-md-8 sticky-top">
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

            <!-- delete -->
            <div id="alertDeleteError" class="hidden alert alert-danger alert-dismissible hide">
                 <strong> Suppression avec erreur </strong> - Reessayez ou contactez votre administrateur
            </div>
            <div id="alertDeleteSuccess" class="hidden alert alert-success alert-dismissible">
                 <strong> Suppression réussi </strong>
            </div>
        </div>



		<div class="hidden loaderData alert alert-primary" role="alert">
			<i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
		</div>
		<div class="hidden warningData alert alert-warning" role="alert">
			<h4>Il manque des informations ou elles sont mal renseignées.</h4>
			<br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>
			<br>Pour les périodes de vos manifestations, veuillez définir les dates. Les dates de début sont inferieures aux dates de fin.
		</div>

		<div class="row">
			<div class="offset-md-12 container-fluid">
				<div class="<?php echo (empty($messageModalIscription) ? 'hidden' : ''); ?> warningData alert alert-warning" role="alert">
					<?php echo  $messageModalIscription; ?>
				</div>
			</div>
		</div>


<?php
/*
=================================================================================
====================		  formulaire		 ====================
=================================================================================
*/
?>
	<div class="row">
		<div class="col-md-12 ">
			<p class="lead">Créer votre évènement et collaborer dynamiquement sur son organsiation</p>
		</div>
	</div>
	<form id="formAddUpdateEvent" action="" method="post"  enctype="multipart/form-data">
	<div class="shadow p-3 mb-5 bg-white rounded">
		<div class="row">
			<div class="col-md-12 wp-bp-content-width">
				<h2 class="subtitle">Votre évènement</h2>
			</div>
		</div>

<?php 
	echo ajax_getHTMLFormEvent(); 
?>
	</div><!--  shadow-->


<?php
	if(empty($current_user) || empty($current_user->ID)):
?>
	<div class="shadow p-3 mb-5 bg-white rounded">
		<div class="row">
			<div class="col-md-12 wp-bp-content-width">
				<h2 class="subtitle">Compte pour configurer vote évènement et les agandas de vos intervenants</h2>
			</div>
		</div>

		<div class="mb-3 row">
			<div class="col-md-3 text-end">
				<span class='badge text-bg-warning'>Requis</span>
				<label for="firstname" class="col-form-label fw-bold">Prénom:</label>
			</div>
			<div class="col-md-8">
				<input type="text" class="form-control" name="firstname" id="firstname" value="<?php echo htmlspecialchars((string) $firstname); ?>"
				aria-describedby="firstnameHelp" placeholder="Votre prénom" required>
			</div>
		</div>
		<div class="mb-3 row">
			<div class="col-md-3 text-end">
				<span class='badge text-bg-warning'>Requis</span>
				<label for="lastname" class="col-form-label fw-bold">Nom:</label>
			</div>
			<div class="col-md-8">
				<input type="text" class="form-control" name="lastname" id="lastname" value="<?php echo htmlspecialchars((string) $lastname); ?>"
				aria-describedby="lastnameHelp" placeholder="Votre nom" required>
			</div>
		</div>
		<div class="mb-3 row">
			<div class="col-md-3 text-end">
				<span class='badge text-bg-warning'>Requis</span>
				<label for="email" class="col-form-label fw-bold">Email:</label>
			</div>
			<div class="col-md-8">
				<input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars((string) $email); ?>"
				aria-describedby="emailHelp" placeholder="Saisir votre email" required>
			</div>
		</div>
		<div class="mb-3 row">
			<div class="col-md-3 text-end">
				<span class='badge text-bg-warning'>Requis</span>
				<label for="password" class="col-form-label fw-bold">Mot de passe:</label>
			</div>
			<div class="col-md-8">
				<input type="password" class="form-control" name="password" id="password" value="<?php echo htmlspecialchars((string) $password); ?>"
				aria-describedby="passwordHelp" placeholder="Saisir votre mot de passe" required>
			</div>
		</div>
		<!--div class="mb-3 row">
			<div class="col-md-3 text-end">
			</div>
			<div class="col-md-8">
			</div>
		</div-->

	</div>
<?php
/*
=================================================================================
====================		  Moyens de contact			 ====================
=================================================================================

	<div class="shadow p-3 mb-5 bg-white rounded">
		<div class="row">
			<div class="col-md-12 wp-bp-content-width">
				<h2 class="subtitle">Moyens de contact</h2>
			</div>
		</div>
		
		<div class="row">
			<div class="col-md-6 wp-bp-content-width">
				<div class="mb-3 row">
					<label for="adresse" class="col-sm-3 col-form-label">Adresse Postale</label>
					<div class="col-sm-9">
						<input type="text" class="form-control" name="adresse" id="adresse" value="<?php echo htmlspecialchars((string) $adresse); ?>"
						placeholder="Saisir votre adresse">
					</div>
				</div>
				<div class="mb-3 row">
					<label for="CP" class="col-sm-3 col-form-label">Code postal</label>
					<div class="col-sm-9">
						<input type="text" name="CP" class="form-control bfh-phone" value="<?php echo htmlspecialchars((string) $CP); ?>"
						data-format="ddddd"  placeholder="Saisir votre code postal">
					</div>
				</div>
				<div class="mb-3 row">
					<label for="ville" class="col-sm-3 col-form-label">Ville</label>
					<div class="col-sm-9">
						<input type="text" class="form-control" name="ville" id="ville" value="<?php echo htmlspecialchars((string) $ville); ?>"
						placeholder="Saisir votre ville">
					</div>
				</div>
			</div>
			<div class="col-md-6 wp-bp-content-width">
				<div class="row g-2">
					<div class="col-md-6 mb-3">
						<label for="phoneFixe">Téléphone Fixe</label>
						<input id="phone" type="text" name="phoneFixe" class="form-control bfh-phone" value="<?php echo esc_attr((string) $phoneFixe); ?>" 
						pattern="[0-9]{2} [0-9]{2} [0-9]{2} [0-9]{2} [0-9]{2}"  minlength="10" maxlength="10" size="10" data-format="dd dd dd dd dd">
					</div>
					<div class="col-md-6 mb-3">
						<label for="phoneMobile">Téléphone Mobile</label>
						<input id="mobile" type="tel" name="phoneMobile" class="form-control bfh-phone" value="<?php echo esc_attr((string) $phoneMobile); ?>"
						data-format="dd dd dd dd dd">
					</div>
				</div>
			</div>
		</div>

	</div>

*/
?>
<?php
	endif; // end if(empty($current_user))
?>



<?php
if(empty($current_user) || empty($current_user->ID)):
?>

			<div class="mb-3 row">
				<div class="col-md-12 ">
					<div class="form-check">
						<span class="badge text-bg-warning">Requis</span>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
						<input class="form-check-input" type="checkbox" value="" id="cgv" name="cgv" required>
						<label class="form-check-label" for="cgv">
							En cochant cette case, vous certifiez avoir lu et accepté sans réserve les présentes 
							<a class="wp-block-pages-list__item__link" href="<?php echo home_url("/index.php/conditions-generales-de-vente-et-dutilisation/"); ?>">CGVU</a>
						</label>
					</div>
				</div>
			</div>
<?php
	endif; // end if CGVU)
?>
			<div class="row">
				<div class="col-md-2 offset-md-5">
					<?php
						if ($isUserConnected){
							echo '<input type="submit" class="btn btn-info" id="btnCreateEvent" onclick="createNewEventUserConnected()"  value="Valider">';
						}
						else{
							echo '<input type="submit" class="btn btn-info" id="btnCreateEvent" onclick="waiting()" value="Valider" >';
						}
					?>
				</div>
			</div>
		</form>
	</div>
</div>



<script type="text/javascript" >
	function waiting() {
		document.getElementById("formInscription").submit();
		waitingToUpdateDB();
		jQuery('#loaderData').removeClass('invisible');
	}

	jQuery(document).ready(function($) {
		window.globalVariableCptPeriode = -2; // il y a deja une -1
		initDescEditor("desc");
	});
</script>

<?php 
	if(empty($current_user) || empty($current_user->ID)):
		get_footer();
	endif; // end if CGVU)
?>


