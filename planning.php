<?php


wp_redirect(home_url());


/*
    Template Name: Planning
*/
get_header();
global $wpdb;
$idEvent = getURLEventID();

?>
<script type="text/javascript" >

	jQuery(document).ready(function($) {
		// variable global 
		// ------------------------------------------
		// pour récuperer le tableau du calendar en mode "reset"
		$defaultContainerTable = jQuery('#containerTable').clone();
		
		/**/
		jQuery('#btnFindUser').click(function () {
			//disabled
			$('#loader').removeClass('invisible');
			divFind = '<div><i class="fa fa-search"></i> Rechercher</div>';
			divLoad = '<div><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>';
			
			jQuery('#btnFindUser').empty(); 
			jQuery('#btnFindUser').prop('disabled', true);
			jQuery('#btnFindUser').append(divLoad);
			
			$('#listUser li').remove();
			if ( $('#valToSearch').val().length > 0 ){
				jQuery.post(
					ajaxurl,
					{
						action: 'getListBenevole',
						valToSearch: $('#valToSearch').val()
					},
					function(output){
						//console.log(output);
						$('#listUser li').remove();				// double remove pour la percistence
						//$('#loaderUser').hide();
						$('#listUser').append(output);
						$('#loader').addClass('invisible');
						jQuery('#btnFindUser').empty(); 
						jQuery('#btnFindUser').prop('disabled', false);
						jQuery('#btnFindUser').append(divFind);
					}
				);
			}
		});
	});
	
	
	
	/*
	function findCalendarByUser(idUser, btn){
		if(idUser !=null ){
			jQuery(btn).find('i').removeClass('fa-eye');
			jQuery(btn).find('i').addClass('fa-refresh fa-spin');
			jQuery('button[onclick*="findCalendarByUser"]').prop('disabled', true);
			jQuery('button[onclick*="findCalendarByUser"]').removeClass('btn-success');
			jQuery('button[onclick*="findCalendarByUser"]').addClass('btn-primary');
			jQuery('#containerTable').empty(); 
			jQuery('#containerTable').append($defaultContainerTable.html());
			jQuery('.loaderCalendar').removeClass('invisible');
			jQuery.ajax({
				type: "POST",
				context: btn,
				url: $local+"../wp-content/themes/wp-bootstrap-4-child/getCalendarByUser.php",
				data: {
					idUser: idUser
				},
				success: function (output) {
					jQuery('.loaderCalendar').addClass('invisible');
					jQuery('button[onclick*="findCalendarByUser"]').prop('disabled', false);
					jQuery(btn).find('i').removeClass('fa-refresh fa-spin');
					jQuery(btn).find('i').addClass('fa-eye');
					jQuery(btn).removeClass('btn-primary');
					jQuery(btn).addClass('btn-success');
					jQuery('#containerTable').empty(); 
					jQuery('#containerTable').append(output);
				}
			});
		}
	}*/

</script>

<div class="container inscription">
	
	<div class="p-4 p-md-5 mb-4 bg-body-tertiary rounded-3 rounded-0">
	  <div class="container">
		<h1 class="display-4">Rechercher un agenda d'un bénévole</h1>
	  </div>
	</div>
	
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

	
	<div class="row">
		<div class="col-md-5 wp-bp-content-width">
			<form class="form-inline">
				<input type="text" class="form-control" name="valToSearch" id="valToSearch" placeholder="Saisir l'email ou le nom d'une personne à rechercher">
				<div class="invisible">aaa</div>
				<button class="btn btn-primary" type="button" id="btnFindUser" >
					<div><i class="fa fa-search"></i> Rechercher</div>
				</button>
			</form>
			<div class="invisible">aaa</div>
			<h4>Liste des bénévoles trouvés :</h4>
			<div class="d-flex justify-content-center">
				<div id="loader" class="invisible"><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
			</div>
			<ul class="list-group displayScrollForListUser" id="listUser">
				<li class="list-group-item">0 bénévoles trouvés</li>
			</ul>
		</div>
		
		<div class="col-md-7 wp-bp-content-width">
			<div class="row">
				<div class="col-md-12 wp-bp-content-width">
					<table class="table table-striped">
					  <thead>
						<tr>
						  <th scope="col"></th>
						  <th scope="col">Matin</th>
						  <th scope="col">Après-midi</th>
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


<?php get_footer(); ?>
