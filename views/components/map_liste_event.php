
<?php

global $wpdb;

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
			FROM mod17_events e, event_periode ep ".
			(isset($__user_id) ? ", events_inscrit ei " : "")
			." WHERE e.ide = ep.event_id".
			(isset($__user_id) ? " AND ei.event_id = e.ide AND ei.user_id = $__user_id " : "")
			."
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
			FROM mod17_events e, event_periode ep ".
			(isset($__user_id) ? ", events_inscrit ei " : "")
			." WHERE e.ide = ep.event_id".
			(isset($__user_id) ? " AND ei.event_id = e.ide AND ei.user_id = $__user_id " : "")
			."
			AND e.is_visible = 1
			AND (ep.is_visible = 1
				OR ep.link_wish_is_visible = 1)
			AND e.date_delete IS NULL
			AND ep.date_delete IS NULL
			AND ep.date_end < NOW()
			ORDER BY ep.date_start DESC, e.name ";
$listEventPast = $wpdb->get_results($rqtPast );




?>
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
									, "url" => esc_url(home_url( "/index.php/". ($curEvent->link_wish_is_visible == 1 ? "inscription-voeux" : "inscription" )  ."?id=$curEvent->ide&pe=$curEvent->id"))
									);
			}
			//$all_loc_event_str = str_replace('"', "'", json_encode($all_loc_event));
			$all_loc_event_str = json_encode($all_loc_event);
			if ( !empty($all_loc_event) ){
				echo "<div id='containerMap' class='col-sm-12' data-loc='$all_loc_event_str'></div>";
			}
			else{
				echo "<div class='alert alert-info'>Aucune</div>";
			}
			?>
			
		</div>
		<!-- /.col-md-8 -->
	</div>