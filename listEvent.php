<?php
/*
    Template Name: Liste des events
*/
//wp_head();

// Sécurité
if (!defined('ABSPATH')) exit;

get_header();
get_template_part( 'template-parts/planifevent/front-page/cover' );
//$today = new DateTime();

/**
 * @return le code HTML d'une tuile d'un event
 */
/**
 * [V2] Lien du bouton "S'inscrire" au format lisible
 *      /organisateur/edition/inscription/ (ou /inscription-voeux/ si l'édition passe par les vœux).
 *      Si l'événement ou l'édition n'a pas encore de slug, on garde l'ancien lien ?id=..&pe=..
 */
function pe_url_inscription($row): string {
	$page = ($row->link_wish_is_visible == 1 ? 'inscription-voeux' : 'inscription');
	if (!empty($row->event_slug) && !empty($row->periode_slug)) {
		return home_url('/' . rawurlencode((string) $row->event_slug) . '/' . rawurlencode((string) $row->periode_slug) . '/' . $page . '/');
	}
	return add_query_arg(['id' => (int) $row->ide, 'pe' => (int) $row->id], home_url('/' . $page . '/'));
}

function getHTMLWelcomeEvent($listEvent){

	//$rowHtml = '<ul class="list-group">';
	$rowHtml = '';

	if (!empty($listEvent)){
		foreach ($listEvent as $row) {
			$dateStart = new DateTime($row->date_start);
			$dateEnd = new DateTime($row->date_end);
			$interval = $dateStart->diff($dateEnd);
			//$nbJours = intval($interval->format('%a'))+1;
			$nbJours = $row->nb_jour_prep;
		
		
		$rowHtml .= '<div class="col-12">';
			$rowHtml .= '
			<div class="card border-info" style="padding:0px; margin-bottom:10px; max-width: 100%;">
				<div class="card-header">
					<div class="row">';
		
				if (!empty($row->logo_url)){
					$rowHtml .= "
					<div class='col-md-1 text-center m-0 p-0'>
						<img title='$row->name' src='$row->logo_url' 
							style=\"max-width:40px;max-height:40px;\" />
						</div>
					<div class='col-md-11'>";
				}
				else{
					$rowHtml .= "<div class='col-md-12'>";
				}
		
				$rowHtml .= 
							$row->name.' '.$row->name_periode
							.'<div class="float-end">
								<a href="'.esc_url(pe_url_inscription($row)).'" class="btn btn-info btn-sm">
									<i class="fa-regular fa-address-card"></i> S\'inscrire
								</a>
							</div>
						</div>
					</div>
				</div>
				<div class="card-body text-info">';
			//$rowHtml .= '<a href="./index.php/inscription?id='.$row->ide.'&pe='.$row->id.'" class="list-group-item list-group-item-action">';
			
			// BODY CARD - COLONNE 1
			// -------------------------------------
		
			$rowHtml .='
						<div class="row align-items-center">
							<div class="col-md-10">';
		
		
			if ($nbJours > 0){
				$datePrepMin = new DateTime($row->date_prep_min);
				$datePrepMax = new DateTime($row->date_prep_max);
				$rowHtml .='<b> <i class="fa-solid fa-people-carry-box"></i> Préparatif</b>: '.$nbJours.' jour'.($nbJours > 1 ? 's' : '').' ';
				if($datePrepMax == $datePrepMin){
					$rowHtml .='le '.ft_dateToFrench($row->date_prep_min, "D d M Y");
				}if($datePrepMax > $datePrepMin){
					$rowHtml .='du '.ft_dateToFrench($row->date_prep_min, "D d M Y").' au '.ft_dateToFrench($row->date_prep_max, "D d M Y");
				}
				$rowHtml .='</br>';
			}
			
			$rowHtml .='<b><i class="fa-solid fa-child-reaching"></i> Ouvert au public </b> : ';
			if($dateEnd == $dateStart){
				$rowHtml .='le '.ft_dateToFrench($row->date_start, "D d M Y");
			}if($dateEnd > $dateStart){
				$rowHtml .='du '.ft_dateToFrench($row->date_start, "D d M Y").' au '.ft_dateToFrench($row->date_end, "D d M Y");
			}
			$rowHtml .='</br>';
			
			$rowHtml .='
								<b><i class="fa fa-globe"></i> </b>:
								<a href="'. ($row->siteweb ? $row->siteweb : '#').'"  target="_blank">'.$row->siteweb.'</a>
								<br>
								<b><i class="fa-solid fa-map-location-dot"></i> </b>: '.$row->adresse.' '.$row->CP.' '.$row->ville.'
							</div>';
		
			// BODY CARD - COLONNE 2
			// -------------------------------------
							if (!empty($row->logo_url)){
								$rowHtml .= "
								<div class='col-md-2 text-end'>
									<img title='$row->name' src='$row->logo_url' 
										style=\"max-width:120px;max-height:120px;\" />
								</div>";
							}
		
			$rowHtml .='</div>';
		
			/*
			Gestion des caracteres HTML mauvais
			--------------------------------------------
			$nbChar = 255;
			if ( strlen((string) $row->descriptif) > $nbChar){
				$rowHtml .='<div class="mb-1 text-wrap">'. nl2br_html(substr((string) $row->descriptif, 0, $nbChar))."...".'</div>';
			}
			else{
				$rowHtml .='<div class="mb-1 text-wrap">'. nl2br_html($row->descriptif).'</div>';
			}
			if ( strlen((string) $row->comment) > $nbChar){
				$rowHtml .='<div class="mb-1 text-wrap">'. nl2br_html(substr((string) $row->comment, 0, $nbChar))."...".'</div>';
			}
			else{
				$rowHtml .='<div class="mb-1 text-wrap">'.nl2br_html($row->comment).'</div>';
			}*/
		
			$rowHtml .='
				</div>
			</div>
			';
			/*	$rowHtml .= '<div class="d-flex w-100 justify-content-between">
								<h5 class="mb-1">';
		
								if($nbJours > 0){
									$rowHtml .='<small><span class="badge text-bg-primary">'.$nbJours.' jour'.($nbJours > 1 ? 's' : '').' de préparatif</span> </small> &nbsp;';
								}
								$rowHtml .= $row->name.' - '.$row->name_periode.'
								</h5>
								<div>
									<button class="btn btn-info" type="button" ><i class="fa-regular fa-address-card"></i> S\'inscrire</button>
								</div>
							</div>';
		
			if($dateEnd == $dateStart){
				$rowHtml .='	<b>Le '.ft_dateToFrench($row->date_start, "D d M Y").'</b>';
			}if($dateEnd > $dateStart){
				$rowHtml .='	<b>Du '.ft_dateToFrench($row->date_start, "D d M Y").' au '.ft_dateToFrench($row->date_end, "D d M Y").'</b>';
			}		
			
			$rowHtml .='<p class="mb-1">'.$row->descriptif.'</p>
						<p class="mb-1">'.$row->comment.'</p>';
			
			$rowHtml .='</a>';*/
	$rowHtml .= '</div>';
		}
	}
	else{
		$rowHtml = "<div class='col-12'><div class='alert alert-info'>Aucun</div></div>";
	}
	//$rowHtml .= '</ul>';

	return $rowHtml;
}




?>



<?php
global $wpdb;
global $current_user;

$rqtRun = "SELECT e.ide
			, e.name
			, e.descriptif
			, IF(IFNULL(localisation, '') = '[, ]', '', localisation) localisation
			, IFNULL(zoom, 13) zoom
			, e.logo_url
			, e.siteweb
			, e.adresse
			, e.CP
			, e.ville
			, ep.id
			, e.slug  AS event_slug
			, ep.slug AS periode_slug
			, ep.name_periode
			, ep.comment
			, ep.date_closed
			, ep.date_start
			, ep.date_end
			, ep.link_wish_is_visible
			, (SELECT count(*) FROM planning_config pc 
				WHERE pc.event_id = e.ide
				AND pc.event_periode_id = ep.id
				AND is_visible = 1) as nb_jour_prep
			, (SELECT min(pc.dateDay) 
				FROM planning_config pc 
				WHERE pc.event_id = e.ide
				AND pc.event_periode_id = ep.id
				AND is_visible = 1) as date_prep_min
			, (SELECT max(pc.dateDay) FROM planning_config pc 
				WHERE pc.event_id = e.ide
				AND pc.event_periode_id = ep.id
				AND is_visible = 1) as date_prep_max
			FROM mod17_events e, event_periode ep
			WHERE e.ide = ep.event_id
			AND e.is_visible = 1
			AND (ep.is_visible = 1
				OR ep.link_wish_is_visible = 1)
			AND e.date_delete IS NULL
			AND ep.date_delete IS NULL
			AND ep.date_end >= NOW()
			ORDER BY ep.date_start, e.name ";
$listEventRunning = $wpdb->get_results($rqtRun );

$rqtPast = "SELECT e.ide
		, e.name
		, e.descriptif
		, IF(IFNULL(localisation, '') = '[, ]', '', localisation) localisation
		, IFNULL(zoom, 13) zoom
		, e.logo_url
		, e.siteweb
		, e.adresse
		, e.CP
		, e.ville
		, ep.id
		, e.slug  AS event_slug
		, ep.slug AS periode_slug
		, ep.name_periode
		, ep.comment
		, ep.date_closed
		, ep.date_start
		, ep.date_end
		, ep.link_wish_is_visible
		, (SELECT count(*) FROM planning_config pc 
			WHERE pc.event_id = e.ide
			AND pc.event_periode_id = ep.id
			AND is_visible = 1) as nb_jour_prep
		, (SELECT min(pc.dateDay) 
			FROM planning_config pc 
			WHERE pc.event_id = e.ide
			AND pc.event_periode_id = ep.id
			AND is_visible = 1) as date_prep_min
		, (SELECT max(pc.dateDay) FROM planning_config pc 
			WHERE pc.event_id = e.ide
			AND pc.event_periode_id = ep.id
			AND is_visible = 1) as date_prep_max
		FROM mod17_events e, event_periode ep
		WHERE e.ide = ep.event_id
		AND e.is_visible = 1
		AND (ep.is_visible = 1
			OR ep.link_wish_is_visible = 1)
		AND e.date_delete IS NULL
		AND ep.date_delete IS NULL
		AND ep.date_end < NOW()
		ORDER BY ep.date_start DESC, e.name ";
$listEventPast = $wpdb->get_results($rqtPast );




?>

<?php
/*
		---------------- ELEMENT personnalise issu de Wordpress ---------------
*/
?>
<div class="container-fluid text-dark p-0">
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
	</div>-->

	<div class="row pb-4">
		<div class="col-md-12 ">
			<div class=" d-flex justify-content-center">
				<form class="form-inline">
					<div class="mb-3 mx-sm-3 m-2 ">
							<input type="text" class="form-control " id="findNameEvent" placeholder="Rechercher un évènement pour vous inscrire" size=33>
							&nbsp;
							<button type="submit" class="btn btn-dark "><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
					</div>
				</form>
			</div>
		</div>
	</div>
	
	<!-- /.row -->



	<div class="row m-2">
		
		<?php
		/* 
		---------------------------------------------
		 cartographie
		---------------------------------------------
		*/
		?>

		<div class="col-md-5 ">
			<div class="row">
				<div class="col-md-12 ">
			<?php
			$all_loc_event = [];
			$all_loc_event_str = "";
			// event passé
			foreach ($listEventPast as $curEvent) {
				$all_loc_event[] = array("name"=>$curEvent->name, "tabGPS"=>esc_html($curEvent->localisation)
									//, "url" => esc_url(home_url( "/index.php/". ($curEvent->link_wish_is_visible == 1 ? "inscription-voeux" : "inscription" )  ."?id=$curEvent->ide&pe=$curEvent->id"))
									);
			}
			// event en cours
			foreach ($listEventRunning as $curEvent) {
				$all_loc_event[] = array("name"=>$curEvent->name, "tabGPS"=>esc_html($curEvent->localisation)
									, "isAffected"=>1
									, "url" => esc_url(pe_url_inscription($curEvent)) // [V2] lien lisible /organisateur/edition/inscription/
									);
			}
			//$all_loc_event_str = str_replace('"', "'", json_encode($all_loc_event));
			$all_loc_event_str = json_encode($all_loc_event);
			//   <!-- d-none d-sm-block : Cette div est cachée sur mobile, visible sur tablette et PC -->
			echo "<div id='containerMap' class='col-sm-12 d-none d-sm-block' data-loc='$all_loc_event_str'></div>";
			?>
				</div>
			</div>
			
			<div class="row">
				<div class="col-md-12 mt-5">
					<div class="subtitle">Actualités</div>
				</div>
			</div>
		</div><!-- /.col-md-5 -->
		
		<?php
		/* 
		---------------------------------------------
		 tuile des events
		---------------------------------------------
		*/
		?>
		<div class="col-md-7 ">

			<div class="row">
				<div class="col-md-12 ">
					<div class="subtitle">Événements  en cours</div>
				</div>
			</div>
			<div class="row">
					<?php
					echo getHTMLWelcomeEvent($listEventRunning);
					?>
			</div>

			<div class="row">
				<div class="col-md-12 ">
					<div class="subtitle mt-5">Événements passés</div>
				</div>
			</div>

			<div class="row">
					<?php
					echo getHTMLWelcomeEvent($listEventPast);
					?>
			</div>
		</div><!-- /.col-md-7-->
	</div><!-- /.row -->

</div><!-- /.container -->

<?php get_footer();?>


