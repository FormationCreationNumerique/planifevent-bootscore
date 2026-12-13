<?php

//wp_head(); 

$idEvent = getURLEventID();

if (isset($_GET['idp']) && !empty($_GET['idp']) ){
	$idPeriode 	= intval($_GET['idp']);
}
else{
	$idPeriode = getLastPeriodeOfEvent($idEvent)->id;
}




/**
 * Create the function to output the contents of our Dashboard Widget.
 * retourne le nombre de benevoles
 */
function dashboard_widgets_manager_export($idEvent, $idPeriode) {
	$ret = "";
	if (!empty($idEvent) && !empty($idPeriode) ){
		$ret =  
		'<div class="">
			<div class="row">
				<div class="col-md-12">
				<ul class="list-group">
					<li class="list-group-item"><i class="far fa-file-excel"></i>
					<a href='.admin_url('admin-ajax.php?action=xls_planning&ide='.$idEvent.'&idp='.$idPeriode).' target="_blank">Planning</a>
					</li>
					<li class="list-group-item"><i class="far fa-file-excel"></i>
					<a href='.admin_url('admin-ajax.php?action=xls_liste_benevole_par_secteur&ide='.$idEvent.'&idp='.$idPeriode).' target="_blank">Liste des bénévoles</a>
					</li>
					<li class="list-group-item"><i class="far fa-file-excel"></i>
					<a href='.admin_url('admin-ajax.php?action=xls_liste_benevole_secteur_complet&ide='.$idEvent.'&idp='.$idPeriode).' target="_blank">Liste des bénévoles par '.getSecteurName($idEvent).'</a>
					</li>
					</hr>
					</hr>
					<li class="list-group-item"><i class="far fa-file-excel"></i>
					<a href='.admin_url('admin-ajax.php?action=xls_liste_benevole_all_edit&ide='.$idEvent.'&idp='.$idPeriode).' target="_blank">Tous  les bénévoles sur toutes les éditions avec turnover</a>
					</li>
				</ul>
				</div>
			</div>
		</div>
		';
	}
	return $ret;
}




/**
 * Create the function to output the contents of our Dashboard Widget.
 * retourne le nombre de benevoles
 */
function dashboard_widgets_custom_query($idEvent, $idPeriode) {
	global $wpdb;
	$rowHTML = '';
	// ajout des questions dans le dashboard
	// ---------------------------------------------------------------
	$rqt = "SELECT  q.id, q.label, q.label_sumup, q.type, q.list_value
			FROM query q
			WHERE q.statut = 0
			AND type >=3 
			AND q.event_id = $idEvent
			and q.event_periode_id = $idPeriode
			ORDER BY rang";
	$tabCustomQuery = $wpdb->get_results($rqt);
	foreach ($tabCustomQuery as $keyQ => $currQ) {
		$label = $currQ->label_sumup;
		if (!empty($currQ->list_value)){
			$list_value = explode("\\n", (string) $currQ->list_value);
		}
		if (empty($label)){
			$label = $currQ->label;
		}
		$rowHTML .= '
					<li class="list-group-item text-start text-info text-truncate">
						<b> '.$label .' </b> : 
					</li>
					';
		foreach ($list_value as $key => $value) {
			$rowHTML .= '
					<div class="">
						<div class="row">
							<div class="col-md-12 text-start ms-4 text-truncate text-secondary">
							<b>'.$value.'</b> : '
								;
			
			$rqt = "SELECT count(a.query_value) nb
					FROM answer a 
					WHERE a.query_id = $currQ->id
					AND a.query_value LIKE '%$key%'
					and a.user_id in (SELECT user_id FROM events_inscrit WHERE event_id = $idEvent AND event_periode_id =$idPeriode AND date_delete IS NULL)
					";
			$q_nb = $wpdb->get_row($rqt);


			$rowHTML .= 	$q_nb->nb.'
							</div>
						</div>
					</div>';
		}
		$rowHTML .= '</li>';
	}

   	echo $rowHTML;
}






/**
 * retourne le tableau des nombre de benevols par jour avec progesse bar
 */
function dashboard_widget_function_nb_benevole_secteur($idEvent, $idPeriode) {
	global $wpdb;
	$return 	= "";
	if (!empty($idEvent) && !empty($idPeriode) ){
		$rowTrHTML = '<tr>
						<th scope="row" class="text-start  text-wrap" width: 100px title="%s" > %s </th>
						<td>%s</td>
						<td>%s</td>
					</tr>';

		$rqt = "SELECT s.name
				, count(DISTINCT ei.user_id) nb_benevole
				, count(DISTINCT p.id) nb_creneau 
				FROM secteurs s
				LEFT JOIN planning p ON p.secteur = s.id 
				LEFT JOIN agenda a ON a.planningId =p.id 
				JOIN events_inscrit ei ON ei.user_id = a.userId 
				WHERE s.id_event = $idEvent
				AND a.event_id = $idEvent
				AND a.event_periode_id = $idPeriode
				AND ei.event_id = $idEvent 
				AND ei.event_periode_id = $idPeriode
				AND ei.date_delete IS NULL
				AND ei.date_unaffect IS NULL
				GROUP by s.name;";
		$calendarNbUser = $wpdb->get_results($rqt);
		if ( $calendarNbUser != null){
			$return = "";
		}
		foreach ($calendarNbUser as $currData) {
				$return .= sprintf($rowTrHTML, $currData->name,  $currData->name, $currData->nb_benevole, $currData->nb_creneau);
		}
		echo '<div class="">
				<div class="row">
					<div class="col-md-12">
						<table class="table table-striped">
							<thead>
							<tr>
								<th scope="col"></th>
								<th scope="col" class="text-center">Bénévole</th>
								<th scope="col" class="text-center">Créneau</th>
							</tr>
							</thead><tbody>'.$return.'</tbody>
						</table>
					</div>
				</div>
		</div>';
	}
}




/**
 * Create the function to output the contents of our Dashboard Widget.
 * retourne le nombre de benevoles
 */
function get_nb_benevole($idEvent, $idPeriode) {
	global $wpdb;
	$nbTotalUser = 0;
	$rqt = "SELECT count(*) nb	
			FROM events_inscrit ei
			WHERE event_id = $idEvent 
			AND event_periode_id = $idPeriode
			AND ei.date_delete IS NULL
			AND ei.date_unaffect IS NULL";
	$nbUser = $wpdb->get_row($rqt);
		$nbTotalUser = $nbUser->nb;
	return $nbTotalUser;
}




function dashboard_widget_function_list_benevole_more_one_secteur($idEvent, $idPeriode) {
	global $wpdb;
	$return 	= "";
	if (!empty($idEvent) && !empty($idPeriode) ){
		$rowTrHTML = '<tr>
						<th scope="row" class="text-start  text-wrap" width: 100px title="%s"> %s </th>
						<td>%s</td>
						<td>%s</td>
					</tr>';

		$rqt = "SELECT DISTINCT 
				 CONCAT(UCASE(lastN.meta_value), ' ', UCASE(LEFT(firstN.meta_value, 1)), SUBSTRING(firstN.meta_value, 2)) fullname
				, Count(DISTINCT s.name) nb_secteur_aff
				, GROUP_CONCAT(DISTINCT CONCAT('- ', s.name) SEPARATOR '<BR>') list_secteur_name
				FROM ".$wpdb->prefix."users u
				JOIN ".$wpdb->prefix."usermeta firstN ON firstN.user_id = u.id and firstN.meta_key = \"first_name\"
				JOIN ".$wpdb->prefix."usermeta lastN ON lastN.user_id = u.id and lastN.meta_key = \"last_name\"
				JOIN agenda a oN a.userId = u.ID
				JOIN planning p ON p.id = a.planningId
				JOIN secteurs s ON s.id = p.secteur
				JOIN secteurs_periodes sp ON sp.secteur_id = s.id
				JOIN planning_config pc ON pc.id = p.jour
				WHERE s.date_delete IS NULL
				AND sp.date_delete IS NULL
				AND pc.is_visible = 1
				AND a.event_id = $idEvent
				AND a.event_periode_id =  $idPeriode
				AND sp.event_periode_id =  $idPeriode
				GROUP BY u.id  
				HAVING nb_secteur_aff >1
				ORDER BY nb_secteur_aff DESC, fullname ASC";
		$listData = $wpdb->get_results($rqt);
		if ( $listData != null){
			$return = "";
		}
		foreach ($listData as $currData) {
				$return .= sprintf($rowTrHTML, $currData->fullname,  $currData->fullname, $currData->nb_secteur_aff, $currData->list_secteur_name);
		}
		echo '<div class="">
				<h6 class="subtitle"><span id="login" class="badge text-bg-info">'.sizeof($listData).'</span> Bénévoles réparities sur plus de 1 '.getSecteurName($idEvent).':</h6>
				<div class="row">
					<div class="col-md-12">
						<table class="table table-striped">
							<tbody>'.$return.'</tbody>
						</table>
					</div>
				</div>
		</div>';
	}
}



/**
 * Create the function to output the contents of our Dashboard Widget.
 * retourne le nombre de benevoles
 */
function dashboard_widgets_urssaf($idEvent, $idPeriode) {
    global $wpdb;
	$data_periode = null;

    // Requête SQL (avec préparation pour sécurité)
    // $rqt = $wpdb->prepare("
    //     SELECT
    //         pc.label_jour,
    //         CONCAT(
    //             FLOOR(SUM(
    //                 CASE
    //                     WHEN p.horaire_fin IS NOT NULL THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, p.horaire_fin), 0)
    //                     WHEN HOUR(p.horaire) BETWEEN 0 AND 11 THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('12:00:00')), 0)
    //                     WHEN HOUR(p.horaire) BETWEEN 12 AND 18 THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('19:00:00')), 0)
    //                     WHEN HOUR(p.horaire) BETWEEN 19 AND 23 THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('23:59:59')), 0)
    //                     ELSE 0
    //                 END
    //             ) / 3600),
    //             ' h ',
    //             LPAD(FLOOR((SUM(
    //                 CASE
    //                     WHEN p.horaire_fin IS NOT NULL THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, p.horaire_fin), 0)
    //                     WHEN HOUR(p.horaire) BETWEEN 0 AND 11 THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('12:00:00')), 0)
    //                     WHEN HOUR(p.horaire) BETWEEN 12 AND 18 THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('19:00:00')), 0)
    //                     WHEN HOUR(p.horaire) BETWEEN 19 AND 23 THEN
    //                         GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('23:59:59')), 0)
    //                     ELSE 0
    //                 END
    //             ) % 3600) / 60), 2, '0')
    //         ) AS duree_totale_hh_mm,
    //         COUNT(*) AS nombre_entrees,
    //         SUM(CASE WHEN p.horaire_fin IS NULL THEN 1 ELSE 0 END) AS nombre_horaires_sans_fin
    //     FROM `planning` p
    //     INNER JOIN planning_config pc ON p.jour = pc.id
    //     INNER JOIN agenda a ON a.planningId = p.id
	// 	INNER JOIN events_inscrit ei ON ei.event_id = a.event_id AND ei.event_periode_id = a.event_periode_id
	// 	WHERE ei.is_benevole = 1
	// 	AND a.event_id = %d
	// 	AND a.event_periode_id = %d
	// 	GROUP BY pc.label_jour
	// 	ORDER BY pc.ordre",
    //     $idEvent, $idPeriode
    // );
    // $results = $wpdb->get_results($rqt);

	require_once PE_THEME_DIR . '/views/pdf/pdf_urssaf.php';
	$pdf_urssaf = new PDFUrssaf($idEvent, $idPeriode);
	$results = $pdf_urssaf->results;

    if (empty($results)) {
        return '<div class="alert alert-info">Aucune donnée disponible pour cette période</div>';
    }
	
    $data_periode = getEventPeriode($idEvent, $idPeriode);
	if (empty( $data_periode->code_authentification)){
		// [V2] get_row() renvoie null si pas de ligne, avant PHP 8 écrire $x->prop sur null passait avec un warning
		if (!is_object($data_periode)) { $data_periode = new stdClass(); } // [V2] évite le fatal error PHP 8 quand la requête ne renvoie rien
		$data_periode->code_authentification = setCodeAttestationEdition($idPeriode);
	}

    // Calcul des totaux
    $total_heure = $pdf_urssaf->total_heure;//array_sum(array_column($results, 'duree_totale_hh_mm'));
    $total_entrees = $pdf_urssaf->total_entrees;//array_sum(array_column($results, 'nombre_entrees'));
    $total_sans_fin = array_sum(array_column($results, 'nombre_horaires_sans_fin'));
    $taux_global = ($total_entrees > 0) ? round(100 - (($total_sans_fin/$total_entrees)*100), 1) : 100;

    ob_start(); // Début de la capture de sortie
    ?>

    <div class=" mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Récapitulatif du temps de travail </h5>
        </div>
        <div class="card-header p-1 d-flex justify-content-center">
			<a href="<?= admin_url("admin-ajax.php?action=pdf_attestation_urssaf&ide=$idEvent&idp=$idPeriode") ?>" 
					class="btn btn-sm btn-light" target="_blank">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
			Code d'authenticité:&nbsp; <span class="badge rounded-pill text-bg-success me-2" style="font-size: 1rem; padding: 5px 10px;"><?= $data_periode->code_authentification?></span>
			<div id="" class=" col-2 text-center " 
				onclick="navigator.clipboard.writeText('<?= $data_periode->code_authentification ?>');" style="cursor:pointer;">
				<div class="border border-info rounded">
					&nbsp; <i class="fa-regular fa-copy fa-edit"></i>
				</div>
			</div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th class="ps-4">Jour</th>
                            <th class="text-center">Durée totale</th>
                            <th class="text-center">Tâches accomplies</th>
                            <th class="text-center">Complétude</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $ligne): ?>
                            <?php
                            $taux = ($ligne->nombre_entrees > 0)
                                ? 100 - (($ligne->nombre_horaires_sans_fin/$ligne->nombre_entrees)*100)
                                : 100;
                            $bg_class = ($ligne->nombre_horaires_sans_fin == 0) ? 'bg-success' : 'bg-warning';
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?php echo esc_html($ligne->label_jour); ?></td>
                                <td class="text-center"><?php echo esc_html($ligne->duree_totale_hh_mm); ?></td>
                                <td class="text-center">
                                    <?php echo esc_html($ligne->nombre_entrees); ?>
                                    <?php if ($ligne->nombre_horaires_sans_fin > 0): ?>
                                        <span class="badge rounded-pill text-bg-danger ms-1">
                                            <?php echo esc_html($ligne->nombre_horaires_sans_fin); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
								<!-- completude -->
                                <td class="text-center">
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar <?php echo $bg_class; ?>"
                                             role="progressbar"
                                             style="width: <?php echo esc_attr($taux); ?>%"
                                             aria-valuenow="<?php echo esc_attr($taux); ?>"
                                             aria-valuemin="0"
                                             aria-valuemax="100">
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light">
                            <tr>
                                <th class="ps-4">Total</th>
                                <th class="text-center"><?php echo esc_html($total_heure); ?></th>
                                <th class="text-center"><?php echo esc_html($total_entrees); ?></th>
                                <th class="text-center">
                                    <div class="d-flex align-items-center justify-content-center">
                                        <div class="progress" style="height: 10px; width: 80%;">
                                            <div class="progress-bar <?php echo ($taux_global == 100) ? 'bg-success' : 'bg-warning'; ?>"
                                                 role="progressbar"
                                                 style="width: <?php echo esc_attr($taux_global); ?>%"
                                                 aria-valuenow="<?php echo esc_attr($taux_global); ?>"
                                                 aria-valuemin="0"
                                                 aria-valuemax="100">
                                            </div>
                                        </div>
                                        <span class="ms-2"><?php echo esc_html($taux_global); ?>%</span>
                                    </div>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-light text-muted small">
                <span class="badge rounded-pill text-bg-danger">!</span>: Horaires sans heure de fin
				<br>
				<b>La "Complétude"</b> correspond au pourcentage d'horaires correctement renseignés avec une heure de fin.
				<div class="mt-2">
					<span class="badge bg-success text-white">100%</span> : Tous les horaires sont complets<br>
					<span class="badge bg-warning text-dark">70-99%</span> : Certains horaires manquent<br>
					<span class="badge bg-danger text-white">&lt;70%</span> : Problème critique (beaucoup d'horaires incomplets)
				</div>
            </div>
        </div>

        <?php
        return ob_get_clean(); // Retourne la sortie capturée
    }









/**
* retourne le tableau des nombre de benevols par jour avec progesse bar
*/
function dashboard_widget_function_nb_benevole($idEvent, $idPeriode) {
	global $wpdb;
	$nbTotalUser = intval(get_nb_benevole($idEvent, $idPeriode));

   	$rowTrDayHTML = "";
   	$currDayUserMatin = null;
   	$currDayUserAprem = null;
	if (!empty($idEvent) && !empty($idPeriode) ){
		/*
		$rqt = 'SELECT distinct pc.label_jour, pc.color_day
		,   IFNULL(CASE WHEN p.horaire < "12:00:00" THEN  count(DISTINCT a.userId) END , 0) AS "matin"
		,   IFNULL(CASE WHEN p.horaire >= "12:00:00" THEN count(DISTINCT a.userId)  END, 0) AS "aprem" 
		FROM planning_config pc 
		LEFT JOIN planning p ON pc.id = p.jour 
		LEFT JOIN agenda a ON a.planningId = p.id  
		JOIN events_inscrit ei ON ei.user_id = a.userId 
		 WHERE pc.is_visible = 1
		 AND ei.event_id = '.$idEvent.' AND ei.event_periode_id = '.$idPeriode.'
		 AND a.event_id = '.$idEvent
		.' AND a.event_periode_id = '.$idPeriode
		.' AND pc.event_id = '.$idEvent
		.' AND pc.event_periode_id = '.$idPeriode 
		.' AND ei.date_delete IS NULL
		   AND ei.date_unaffect IS NULL'
		.' Group by pc.label_jour ORDER BY  pc.ordre;';*/
		$rqt = "SELECT *
				FROM planning_config pc 
				WHERE pc.is_visible = 1 
				AND pc.event_id = $idEvent
				AND pc.event_periode_id = $idPeriode
				Group by pc.label_jour ORDER BY  pc.ordre;";
		$calendarNbUser = $wpdb->get_results($rqt);
		if ( $calendarNbUser != null){
			$rowTrDayHTML = "";
		}
		foreach ($calendarNbUser as $currDayUser) {
			$nbUser =[];
			for($timeDay=0; $timeDay<4; $timeDay++){
				$operateur = "";
				switch ($timeDay) {
					case 0:  $operateur = " AND p.horaire BETWEEN '00:00' AND '11:59'";  break;	// matin
					case 1:  $operateur = " AND p.horaire BETWEEN '12:00' AND '18:59'";  break; 	// aprem
					case 2:  $operateur = " AND p.horaire BETWEEN '19:00' AND '24:00'";  break;	// soir
					case 3:  $operateur = "";  break;	// le total
					//case 3:  $operateur = "p.horaire BETWEEN '19:00' AND '24:00' OR p.horaire BETWEEN '00:00' AND '04:59'";  break;	// soir
				}
				$rqt = "SELECT count(DISTINCT a.userId) nb
						FROM planning p
						JOIN agenda a 
						JOIN events_inscrit ei ON ei.user_id = a.userId
						WHERE p.jour = $currDayUser->id
						AND a.planningId = p.id
						AND ei.event_id = $idEvent AND ei.event_periode_id = $idPeriode
						AND a.event_id = $idEvent
						AND a.event_periode_id = $idPeriode
						AND ei.date_delete IS NULL
						AND ei.date_unaffect IS NULL
						$operateur
						";
				$nbUser[] = intval($wpdb->get_row($rqt)->nb);
			}
			$nbTotalUserOfDay 	= $nbUser[3];
			$percentMatin	= round($nbUser[0]/$nbTotalUser*100)."%";
			$percentAprem	= round($nbUser[1]/$nbTotalUser*100)."%";
			$percentSoir	= round($nbUser[2]/$nbTotalUser*100)."%";
			$percentDay		= round(($nbTotalUserOfDay)/$nbTotalUser*100)."%";
			

			$rowTrDayHTML .= '
					<tr>
						<th scope="row" class=" p-1" colspan=4><div class="text-start m-0 p-0 text-break" style="color:'.$currDayUser->color_day.'" title="'.$currDayUser->label_jour.'"> '.$currDayUser->label_jour.' </div> </th>
					</tr>
					<tr>
					<td style="width:25%" class="align-middle">
						<div class="row align-items-center">
							<div class="col-md-3">'.$nbUser[0].'</div>
							<div class="col-md-9">
								<div class="progress">
									<div class="progress-bar progress-bar-striped" role="progressbar" 
									style="width: '.$percentMatin.'" aria-valuenow="'.$percentMatin.'" aria-valuemin="0" aria-valuemax="100">
									</div>
									'.$percentMatin.'
								</div>
							</div>
						</div>
					</td>
					<td style="width:25%" class="align-middle">
						<div class="row align-items-center">
							<div class="col-md-3">'.$nbUser[1].'</div>
							<div class="col-md-9">
								<div class="progress">
										<div class="progress-bar progress-bar-striped" role="progressbar" 
										style="width: '.$percentAprem.'" aria-valuenow="'.$percentAprem.'" aria-valuemin="0" aria-valuemax="100">
										</div>
										'.$percentAprem.'
								</div>
							</div>
						</div>
					</td>
					<td style="width:25%" class="align-middle">
						<div class="row align-items-center">
							<div class="col-md-3">'.$nbUser[2].'</div>
							<div class="col-md-9">
								<div class="progress">
									<div class="progress-bar progress-bar-striped" role="progressbar" 
									style="width: '.$percentSoir.'" aria-valuenow="'.$percentSoir.'" aria-valuemin="0" aria-valuemax="100">
									</div>
									'.$percentSoir.'
								</div>
							</div>
						</div>
					</td>
					<td style="width:25%" class="align-middle">
						<div class="row align-items-center">
							<div class="col-md-3">'.$nbTotalUserOfDay.'</div>
							<div class="col-md-9">
								<div class="progress">
									<div class="progress-bar progress-bar-striped" role="progressbar" 
									style="width: '.$percentDay.'" aria-valuenow="'.$percentDay.'" aria-valuemin="0" aria-valuemax="100">
									</div>
									'.$percentDay.'
								</div>
							</div>
						</div>
					</td>
				</tr>';
		}
		
		echo '<div class="">
				<div class="row">
					<div class="col-md-12">
						<table class="table table-striped">
							<thead>
							<tr>
								<th scope="col" class="text-center" style="width:25%">Matin</th>
								<th scope="col" class="text-center" style="width:25%">Après-midi</th>
								<th scope="col" class="text-center" style="width:25%">Soir</th>
								<th scope="col" class="text-center" style="width:25%">Total</th>
							</tr>
							</thead><tbody>'.$rowTrDayHTML.'</tbody>
						</table>
					</div>
				</div>
			</div>';
	}
}



$nbBenevole = get_nb_benevole($idEvent, $idPeriode);


?>

<div class="container-fluid">
	<div class="row">
		<div class="col-md-12 wp-bp-content-width alert alert-dark m-0 p-1 fw-bold">
		Vous travaillez sur : <?php echo getHTMLSelectPeriodPubliOfEvent($idEvent, false,"changePeriode(this);", "selectPeriodeDB", $idPeriode); ?>
		</div>
	</div>
	<div class="invisible loader"><i class="fa fa-refresh fa-spin"></i> Chargement en cours ...</div>
	<div class="row">
		
		<div class="col-md-4">
			<h6 class="subtitle">Export Excel</h6>
			<div id="zoneExcel">
			<?php 
				echo dashboard_widgets_manager_export($idEvent, $idPeriode);
			?>
			</div>
			<br>
			<br>
			<h6 class="subtitle">Indicateurs personnalisés</h6>
			
		<?php 
			echo dashboard_widgets_custom_query($idEvent, $idPeriode);
		?>
		</div>
		
		<div class="col-md-4">
			<h6 class="subtitle"> Déclaration URSSAF</h6>

		<?php 
			echo dashboard_widgets_urssaf($idEvent, $idPeriode);
		?>


		<?php 
			echo '<h6 class="subtitle"><span id="login" class="badge text-bg-info">'.$nbBenevole.'</span> Bénévoles réparities sur les jours:</h6>';
			echo  dashboard_widget_function_nb_benevole($idEvent, $idPeriode);
		?>
		<?php 
			echo  dashboard_widget_function_list_benevole_more_one_secteur($idEvent, $idPeriode);
		?>
		</div>

		<div class="col-md-4">
		<?php 
			echo '<h6 class="subtitle"><span id="login" class="badge text-bg-info">'.$nbBenevole.'</span> Bénévoles réparities sur les '.getSecteurName($idEvent).' :</h6>';
			echo  dashboard_widget_function_nb_benevole_secteur($idEvent, $idPeriode);
		?>
		</div>
	</div>
	
</div>




<script type='text/javascript' >
	/*jQuery(document).ready(function($) {
		//jquery("#selectPeriode").on('change', alert("cc") );
		
		//jQuery("#selectPeriode").unbind('change')
        //jQuery("#selectPeriode").addEventListener('click', alert("cc"));
	});
	*/
	

	function changePeriode(e){
		//let e = document.getElementById("selectPeriode");
		let idPeriode = jQuery(e).val();	//e.value;
		// on cherche le param page
		let queryString = window.location.search;
		let urlParams = new URLSearchParams(queryString);
		if (urlParams.has('page')) {
			page = urlParams.get('page');
			
			// on recréer l'url avec page et idp
			let theUrl = new URL(window.location.href);
			theUrl.search = ""; //Remove any params
			theUrl.href //as a string

			let newURl = theUrl.href+'?page='+page+'&idp='+idPeriode;
			window.location = newURl;
		}
	}


	
	function dd(){
		let e = document.getElementById("selectPeriode");
		let idPeriode = e.value;
		jQuery.post(
        ajaxurl,
        {
            action  : 'dashboard_widgets_manager_export',
            idEvent : ft_getURLIdEvent(),
			idPeriode : idPeriode,
        },
        function(output){
            jQuery('.loader').removeClass('invisible');
            if (output != ''){
                jQuery("#zoneExcel").append(output);
            	jQuery('.loader').addClass('invisible');
            }
        });
	}

</script>