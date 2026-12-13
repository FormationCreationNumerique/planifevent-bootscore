<?php 

/*
    Template Name: mon-compte
*/


//wp_head(); //get_header(); 

?>

<?php
global $current_user;
$emailError = null;
$msgErrorEmail = '<br><span class="badge text-bg-danger"><h4> Erreur sur votre email. </h4></span><br>Veuillez vérifier avoir bien écris un email valide.';


if ( metadata_exists( 'user', $current_user->ID, 'email_error' ) ) {
	$emailError = get_user_meta($current_user->ID, 'email_error',true);
	echo "<script type='text/javascript' >
				jQuery(document).ready(function($) {
					jQuery('#bodyModalErrorEmail').append('$msgErrorEmail');
					jQuery('#modalErrorEmail').modal('toggle');
					jQuery('.warningData').show();
				});
			</script>";
}


?>

<?php 
/**
 * ============================================================
 * Info Bull
 * ============================================================
 */
?>
<div class="offset-md-2 sticky-top">
	<!-- periode is closed -->
	<div id="" class=" col-md-10  alert alert-danger <?php echo ($emailError ?  '' : 'hidden alert-dismissible');?>" >
		<strong>Veuillez vérifier avoir bien écris un email valide. </strong>
	</div>
</div>


<div class="container-fluid">
	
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


	<?php
/*
=============================================================================
            Modal pour le retour apres validation
=============================================================================
*/
?>
	<div class="modal fade" id="modalErrorEmail" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title" id="exampleModalLabel">Inscription</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			  <div class="container alert alert-warning" role="alert" id="bodyModalErrorEmail">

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
						Modal pour suppression du benevole
	=============================================================================
*/
?>

	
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
				<p  class="text-center"><b>Confirmez-vous la suppression de votre compte ?</b></p>
				<br>
				<p>Cette action supprimera l'accès à vos coordonnées personnelles (nom, prénom, email, adresse, téléphones) pour tous les évènements inscris.</p>
				<p>Pour la pérennité des évènements dont vous vous êtes inscrit, les organisateurs gardent toujours vos affectations leur permettant ainsi de vous remplacer plus sereinement.
				</p>
				<p>Vous ne retrouverez plus vos agendas, la suppression est définitive.</p>
				<div class="invisible loaderDeleteBenevole"><i class="fa fa-refresh fa-spin"></i> Suppréssion en cours ...</div>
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
						Modal pour suppression de l'inscription
	=============================================================================
*/
?>

	
	<div class="modal fade" tabindex="-1" role="dialog" id="modalDeleteInscription">
	  <div class="modal-dialog" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Suppression de votre inscription à l'évènement </h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
			<div class="text-start">
				<h5 id="titleAllEdition" class="text-center hidden">Confirmez-vous le retrait de votre inscription à <b>toutes les éditions</b> cet évènement ?</h5>
				<h5 id="titleSingleEdition" class="text-center hidden">Confirmez-vous le retrait de votre inscription à <b>l'édition</b> de cet évènement ?</h5>
				<br>
				<p id="descSingleEdition">Cette action supprimera l'accès à vos coordonnées personnelles (nom, prénom, email, adresse, téléphones, ...).</p>
				<p>Pour la pérennité de l'évènement, l'organisateur garde toujours vos affectations lui permettant ainsi de vous remplacer sereinement.
				</p>
				<p>Vous retrouverez vos agendas si vous vous réinscrivez.</p>
				<div class="invisible loaderDelete badge text-bg-primary"><i class="fa fa-refresh fa-spin"></i> Suppréssion en cours ...</div>
			</div>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-warning" id="btnDeleteInscription">Oui, supprimer</button>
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
?>
	<?php 
	$can_change_avatar = true;
	include_once PE_THEME_DIR . '/views/components/modal_update_data_benevole.php';  
	include_once PE_THEME_DIR . '/views/components/modal_update_password_benevole.php';  
	?>
    
<?php
/*
	=============================================================================
						Corps de page
	=============================================================================
*/
?>

	<div class="row" id="mainContainer">
	

<?php
/*
		----------------  Retour traitement confirmation suppression du benevole ---------------
*/
?>
        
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

<?php
/*
		------------------------------------------------------------------------
							liste des users avec leur infos
		------------------------------------------------------------------------
*/
?>
		
		<div class="col-md-5">
			<div id="dataUser">
				<?php  
					echo ajax_getHTMLDataPersoBenevole(1);
				?>
			</div>
			<div class="text-center">
				<div class="invisible loaderDataUser"><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
			</div>
		</div>
		<div class="col mt-5">
			<?php
			// si benevole pas moderateur
			if (!empty($current_user->roles) 
				&& count($current_user->roles) > 0 
				&& in_array("benevole", $current_user->roles)
			) :


			    $public_enabled = boolval(get_user_meta($current_user->ID, 'pe_public_profile', true));
				$public_slug    = get_user_meta($current_user->ID, 'pe_public_slug', true);
				$url_public 	= esc_url(home_url('/' . $public_slug . '/')); 
				?>
				<div class="mb-3 row">
			    	<h3 class="subtitle">Page publique de mes missions</h3>
				</div>
				<form method="post" id="zonePagePub">
					<div class="mb-3 row">
						<div class="col">
							<div class="form-check form-switch">
								<input type="checkbox" role="switch" class="form-check-input" 
									id="pe_public_profile" name="pe_public_profile"
									onclick="activatePagePublic( Number(jQuery(this).is(':checked')) )"  <?php checked($public_enabled, true); ?> >
								<label class="form-check-label" for="pe_public_profile">
									Activer la page publique de vos missions, badges, des points, ... afin de les valoriser sur le CV, site web, ...
								</label>
							</div>
						</div>
					</div>
					<div class="mb-3 row">
						<div class="col">
							<strong>Lien public:</strong>
						</div>
					</div>
					<div class="mb-3 row">
						<div class="col ">
							<a id="urlPagePublic" href="<?= $url_public ?>" target="_blank" class="<?php echo (!$public_enabled ? 'hidden' : ''); ?>"  >
								<code><?= $url_public ?></code>
							</a>
							<em id="txtEmptyUrlPagePublic" class="<?php echo ($public_enabled ? 'hidden' :'' ); ?>" >
								Activez la page publique pour générer le lien
							</em>
						</div>
					</div>
					<div class="mb-3 row">
						<div id="linkCopyUrlPagePublic" class=" col-2 text-center <?php echo ($public_enabled ? '' :'hidden' ); ?>" 
							onclick="navigator.clipboard.writeText('<?= $url_public ?>');" style="cursor:pointer;">
							<div class="border border-info rounded">
								&nbsp;Copier <i class="fa-regular fa-copy fa-edit"></i>
							</div>
						</div>
					</div>
				</form>
				<div class="text-center">
					<div class="hidden alert alert-primary" id="loaderPagePublicUser"><i class="fa fa-refresh fa-spin"></i> Traitement ...</div>
				</div>
			<?php endif; // si benevole pas moderateur ?>
		</div><!-- col page pub -->
	</div><!-- row -->
	<?php
	
	//$_GET['id'] = $e->event_id;

	// si benevole pas moderateur
	if (!empty($current_user->roles) 
		&& count($current_user->roles) > 0 
		&& in_array("benevole", $current_user->roles)
	) {
		$__user_id = $current_user->ID;
		$__is_public = false;
		include PE_THEME_DIR . '/views/components/mur_benevole.php';
	}
	?>
</div>




<?php //get_footer(); ?>