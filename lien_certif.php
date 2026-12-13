<?php
/*
    Template Name: lien_certif
*/

// Sécurité
if (!defined('ABSPATH')) exit;

get_header();

$idEvent = null;

?>


<?php
/*
		---------------- ELEMENT personnalise issu de Wordpress ---------------
*/
?>
<div class="container-fluid bg-light text-dark">
	<div class="row">
		<div class="col-md-12 ">
			<div id="" class="">

					<?php
					/*
					while ( have_posts() ) : the_post();

						get_template_part( 'template-parts/planifevent/content', 'page' );

						// If comments are open or we have at least one comment, load up the comment template.
						if ( comments_open() || get_comments_number() ) :
							comments_template();
						endif;

					endwhile; // End of the loop.*/
					?>

			</div><!-- #primary -->
		</div>
	<!-- /.col-md-8 -->
	</div>
	<!-- /.row -->


	
	<!--div class="row">
		<div class="col-md-12 ">
			<button class="btn btn-sm btn-info" type="button" onclick=""  >
				<div><i class="fas fa-edit"></i> Créer un évènement</div>
			</button>
		</div>
		<!-- /.col-md-8 ->
	</div>
	<!-- /.row -->

	<div class="row">
		<div class="col-md-12 ">
			<div class="p-4 p-md-5 mb-4 bg-body-tertiary rounded-3 pt-3 pb-3">
				<div class="">
					<div class="row">
						<div class="col-md-12 ">
							<h1>Vérifier un certificat Planif Event </h1>
							<p class="lead">
								La certification Planif Event atteste d’un niveau de maîtrise et d'engagemnt dans le bénévolat. 

							</p>
							<p class="lead">Veuillez saisir le "code de vérification" du certificat à vérifier</p>
							<div class=" d-flex justify-content-center">
								<form class="form-inline">
									<div class="mb-3 mx-sm-3 mb-2 ">
										<form id="formInscription" action="" method="post" enctype="multipart/form-data">
											<input type="text" class="form-control " name="code" id="code" placeholder="Code" size=33>
											&nbsp;
											<button type="submit" class="btn btn-dark "><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
										</form>
									</div>
								</form>
							</div>
						</div>
					</div>
				</div> <!-- d-none d-sm-block-->
			</div> <!-- jumbotron-->
		</div>	<!-- /.col-md-12 -->
	</div>	<!-- /.row -->
	<div class="row">
		<div class="col-md-12" >
			<?php
			if ( isset($_GET['code']) && !empty($_GET['code'])  ){
				try {
					// [V2] sécurité : le code vient de l'adresse (?code=...). On le nettoie et on ne
					// l'affiche plus jamais tel quel (faille XSS : un lien piégé pouvait exécuter du JavaScript).
					$code     = sanitize_text_field(wp_unslash((string) $_GET['code']));
					$codeHtml = esc_html($code);
					$rqt = "SELECT * 
							FROM certification
							WHERE code_authentification = %s ";
					$rqt = $wpdb->prepare($rqt, $code);
					$e = $wpdb->get_row($rqt );

					// si vide on cherche dans les certifs peersonalisé
					if (empty($e) ){
						// rechee pour le default
						$rqt = "SELECT * 
								FROM events_inscrit
								WHERE code_authentification = %s ";
						$rqt = $wpdb->prepare($rqt, $code);
						$e = $wpdb->get_row($rqt );
					}
					
					if (empty($e) ){
						echo "<div class='alert alert-danger'><strong>Code: $codeHtml invalide</strong></div>";
					}
					else {
						// $user_info_bene = get_userdata( $e->user_id );
						// $firstnameBene = ucwords((string) $user_info_bene->first_name);
						// $lastnameBene = strtoupper((string) $user_info_bene->last_name);
						// echo "<div class='alert alert-success text-center'>Code: $code validé de "
						// ."<strong>$firstnameBene $lastnameBene</strong></div>";
						echo "<div class='text-success text-center'>Code <strong>$codeHtml</strong> valide</div>";

						$_GET['id'] = $e->event_id ?? null; // [V2] la table certification n'a pas cette colonne

						$__user_id = $e->user_id;
						$__is_public = true;
						include PE_THEME_DIR . '/views/components/mur_benevole.php';
					}
				} catch (\Throwable $th) {
					//throw $th;
				}
			}
			?>
		</div>	<!-- /.col-md-12 -->
	</div>	<!-- /.row -->



</div>
<!-- /.container -->

<?php get_footer();?>

