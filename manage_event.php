<?php 
/*
    Template Name: ManageEvent
*/
//phpinfo();

global $current_user;
global $pagenow;


if(empty($current_user) || empty($current_user->ID)){
		//wp_head();
		wp_redirect( home_url('wp-login.php') );
		exit;
}
else{
	get_header();
}

?>


<div class="container">
	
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
=================================================================================
====================		  corps de page		 ====================
=================================================================================
*/
?>
    
	<div class="row" id="mainContainer">
		<div class="col-md-12" id="">
			<h3>Liste de mes inscriptions aux évènements</h3>
			<div class="list-group">
				<?php
				global $wpdb;
				$rqt = "SELECT DISTINCT e.ide, e.name, e.descriptif, ep.id event_periode_id, ep.date_start, ep.date_end, ep.name_periode, ep.comment, ep.date_delete
						FROM mod17_events e, events_inscrit ei, event_periode ep
						WHERE e.ide = ep.event_id
						AND e.ide = ei.event_id
						AND ei.user_id =  $current_user->ID
						ORDER BY ep.date_start DESC, e.name";

				$rowHtml = '<ul class="list-group">';
				$today = new DateTime();
				$iconResp = '<br><i class="fa-solid fa-people-roof"></i> Responsable de secteur';
				$iconAdmin = '<br><i class="fas fa-user-shield"></i> Adminsitrateur';
				$iconCreator ='<br><i class="fas fa-user-crown"></i> Créateur de l\'évènement';

				$listEvent = $wpdb->get_results($rqt );

				$rowHtml = "";
				foreach ($listEvent as $row) {
					$dateStart = new DateTime($row->date_start);
					$dateEnd = new DateTime($row->date_end);
					$interval = $dateStart->diff($dateEnd);
					$nbJours = intval($interval->format('%a'))+1;

					$isCreator =  isCreatorEvent($current_user->ID, $row->ide);
					$isAdminEvent =  isAdminEvent($current_user->ID, $row->ide);
					$isResponsableSecteur =  isResponsableSecteur( $current_user->ID, $row->ide, $row->event_periode_id);

					if(!$isResponsableSecteur){
						$iconResp = '';
					}
					if(!$isAdminEvent){
						$iconAdmin = '';
					}
					if(!$isCreator){
						$iconCreator = '';
					}

					if(empty($row->date_delete) || $isCreator ){
						$rowHtml .= '
							<a href="'.admin_url( 'admin.php?page=event_'.$row->ide).'" class="list-group-item list-group-item-action">';
						$rowHtml .= '<div class="d-flex w-100 justify-content-between">
										<h5 class="mb-1">
											<small><span class="badge text-bg-primary">'.$nbJours.' jour'.($nbJours > 1 ? 's' : '').'</span> </small> &nbsp;'
											.$row->name.' '.$row->name_periode.' 
										</h5>';
						$rowHtml .='</div>
									'.$iconResp.$iconAdmin.$iconCreator.'
									<p class="mb-1">'.$row->descriptif.'</p>';

								if($dateEnd == $dateStart){
									$rowHtml .='	<small>Le '.ft_dateToFrench($row->date_start, "l d F Y").'</small>';
								}if($dateEnd > $dateStart){
									$rowHtml .='	<small>Du '.ft_dateToFrench($row->date_start, "l d F Y").' au '.ft_dateToFrench($row->date_end, "l d F Y").'</small>';
								}		

						$rowHtml .='<p class="mb-1">'.$row->comment.'</p>
							</a>
						';
					}

				}

				echo $rowHtml;
				?>
			</div>

		</div>
	</div>
</div>




<?php get_footer(); ?>