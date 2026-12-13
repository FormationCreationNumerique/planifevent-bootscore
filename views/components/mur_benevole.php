<?php
// Sécurité
if (!defined('ABSPATH')) exit;



if ( ! isset($__is_public) ){
    $__is_public = true;
}

if ( $__is_public == false ){
    // Modal certif
    include_once __DIR__ . '/modal_certification.php';  
}

$current_user_ID = null;
$current_user_ID = isset($__user_id) ? $__user_id : null;
if ( empty($current_user_ID) ){
    $current_user_ID = isset($_GET['idu']) ? (int) esc_sql($_GET['idu']) : null;
}

$dataVolumHoraire = null;

if ( empty($current_user_ID) ):
?>


<div class="alert alert-danger alert-dismissible hide" role="alert">
    <strong>  Aucune bénévole </strong>
</div>

<?php
else: 
    global $wpdb;
    $listEvent       = getListEventCurentUser( (isset($__user_id) ? $__user_id : null) );
    $user_info       = get_userdata($__user_id);
	$strFullNameResp = '<h1 class="subtitle">'.ucfirst((string) $user_info->first_name)." ".strtoupper((string) $user_info->last_name)."</h1>";

?>


<!-- <div class="row">
    <div class="col-12 ms-5">
        <h3 class="subtitle"><?= $__is_public == false ? 'Mes ' : '' ?>Engagements</h3>
    </div>
</div> -->

<div class="row">
<?php if ( $__is_public ):?>
    <div class="col-md-5">
        <div class="alert alert-info" role="alert">
            <div class="row">
                <div class="col-sm-3" >
                    <?= custom_user_avatar($__user_id, 128)?>
                </div>
                <div class="col-sm-9 text-start text-break" >'
                    <?= $strFullNameResp; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif;?>
    <div class="col">
        <div class="card-body text-center">
          <div class="d-flex justify-content-center mb-4">
            <h4 class="mt-2 me-2"><?= $__is_public == false ? 'Vos j' : 'J' ?>etons d'engagement   </h4>
            <div class="badge rounded-pill text-bg-success me-2" style="font-size: 1.5rem; padding: 10px 20px;">
                <?= getPointBenevole($__user_id); ?>
            </div>
          </div>
        </div>
    </div>
</div>
<hr>

<div class="row">
    <div class="col-md-5">
            <div class="row">
                <div class="col-md-12 ms-5">
                    <h4 class="subtitle"><?= $__is_public == false ? 'Ma ' : '' ?>Cartographie</h4>
                </div>
            </div>
            <?php include_once __DIR__ . '/map_liste_event.php'; ?>
            
            <div class="row">
                <div class="col-12 ms-5 mt-5">
                    <h3 class="subtitle"><?= $__is_public == false ? 'Mes ' : '' ?>Badges</h3>
                </div>
            </div>
            <?php
            
            include_once __DIR__ . '/desc_badge.php';
            echo pe_badges_full(1, $current_user_ID);
            ?>
    </div>
    <div class="col-md-7" id="">
        <div class="row">
            <div class="col-md-12 ms-5 mt-sm-5 mt-md-0 ">
                <h4 class="subtitle"><?= $__is_public == false ? ' Mes notifications / ' : '' ?>En savoir plus sur mes engagements</h4>
            </div>
        </div>

        <div class="row">
            <?php
            // select des events
            //--------------------
            $rowHtml = "<select class=' col-md-12 m-3 p-2'>";
            if (!empty($listEvent)){
                foreach ($listEvent as $event) {
                    if( intval($event->moderateur_blocked) == 1 )  {
                        continue;
                    }
                    $rowHtml .= '<option value="'.$event->ide.'" class="text-truncate"
                                    data-bs-toggle="collapse" href="#collapseEvent'.$event->ide.'" role="button" aria-expanded="true" aria-controls="collapseEvent'.$event->ide.'" 
                                    >'.$event->name.'</option>';
                }
            }
            else{
                $rowHtml .= "<option>Aucun</option>";
            }
            $rowHtml .= "</select>
            </div>"; // row
            
            // accordeon
            //--------------------
            $rowHtml .= '<div class="accordion" id="accordionEvent">';
            $is_first_to_show = true;
            foreach ($listEvent as $keyE => $event) {
                if( intval($event->moderateur_blocked) == 1 )  {
                    continue;
                }

                $rqtLPeriode = "SELECT DISTINCT ep.id
                , ep.date_start
                , ep.date_end
                , ep.name_periode
                , IFNULL(ep.comment, '') comment
                , ep.date_delete
                , (SELECT count(*) FROM planning_config pc WHERE  pc.event_periode_id = ep.id AND is_visible = 1) as nb_jour_prep
                , (SELECT min(pc.dateDay) FROM planning_config pc WHERE pc.event_periode_id = ep.id AND is_visible = 1) as date_prep_min
                , (SELECT max(pc.dateDay) FROM planning_config pc WHERE pc.event_periode_id = ep.id AND is_visible = 1) as date_prep_max
                , (SELECT date_update FROM events_inscrit ei WHERE ei.event_id = $event->ide 
                                                    AND ei.user_id =  $current_user_ID
                                                    AND ei.date_delete IS NOT NULL
                                                    AND ei.event_periode_id = ep.id ) date_update
                , (SELECT date_validate FROM events_inscrit ei WHERE ei.event_id = $event->ide 
                                                    AND ei.user_id =  $current_user_ID
                                                    AND ei.date_delete IS NOT NULL
                                                    AND ei.event_periode_id = ep.id ) date_validate
                FROM event_periode ep
                WHERE  ep.event_id = $event->ide 
                AND ep.date_delete is NULL
                AND (ep.date_end >= NOW()
                OR EXISTS (SELECT * 
                            FROM events_inscrit ei 
                            WHERE ei.event_id = $event->ide 
                            AND ei.user_id =  $current_user_ID
                            AND ei.event_periode_id = ep.id ))
                ORDER BY ep.date_start DESC";
                $listPeriode = $wpdb->get_results($rqtLPeriode );

                $isCreator 				=  isCreatorEvent($current_user_ID, $event->ide);
                $isAdminEvent 			=  isAdminEvent($current_user_ID, $event->ide);
                $modaleOrLinkCertification = "";

                if(empty($event->date_delete) || $isCreator ){
                    $rowHtml .= '
                    <div class="collapse '.($is_first_to_show  ? 'show' : '').' card border-info" id="collapseEvent'.$event->ide.'"
                    data-bs-parent="#accordionEvent" style="padding:0px; max-width: 100%; border-bottom: 1px solid;">
                        <div class="card-header text-truncate">
                            <div class="row ">';
                        // gestion du logo
                        if (!empty($event->logo_url)){
                            $rowHtml .= "
                            <div class='col-md-1 text-center m-0 p-0'>
                                <img title='$event->name' src='$event->logo_url' 
                                    style=\"max-width:40px;max-height:40px;\" />
                            </div>
                            <div class='col-md-8'>";
                        }
                        else{
                            $rowHtml .= "<div class='col-md-9'>";
                        }
            
                        $rowHtml .= "$event->name";
                        
                        // select des périodes
                        $rowHtml .= "</div><select class='col-md-3 float-end'>";
                        foreach ($listPeriode as $periode) {

                            $rowHtml .= '<option value="'.$periode->id.'" class="text-truncate"
                                            data-bs-toggle="collapse" href="#collapsePeriode'.$periode->id.'" role="button" aria-expanded="true" aria-controls="collapsePeriode'.$periode->id.'" 
                                            >'.$periode->name_periode.'</option>';
                        }
                        $rowHtml .= "</select>";
                        
                        $rowHtml .= ' 
                                    </div>
                                </div>
                        <div class="card-body text-info">';
                    
                        if ( !$__is_public ){
                            $switchNotif = '<div class="form-check form-switch">
                                                <input type="checkbox" role="switch" class="form-check-input" 
                                                    id="csNotifNewBeneAgenda'.$event->ide.'"
                                                    '.(adminIsNotifNewBeneAgenda($current_user_ID, $event->ide, 0) 
                                                    || creatorIsNotifNewBeneAgenda($current_user_ID, $event->ide, 0)
                                                        ? 'checked' : '').'
                                                    onclick="notifNewBene('.$event->ide.', 0, Number(jQuery(this).is(\':checked\'))  )" >
                                                <label class="form-check-label" for="csNotifNewBeneAgenda'.$event->ide.'">
                                                    Notification nouvelle inscription sur le formulaire des agendas.
                                                </label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input type="checkbox" role="switch" class="form-check-input" 
                                                    id="csNotifNewBeneVoeux'.$event->ide.'"
                                                    '.(adminIsNotifNewBeneAgenda($current_user_ID, $event->ide, 1) 
                                                    || creatorIsNotifNewBeneAgenda($current_user_ID, $event->ide, 0)
                                                        ? 'checked' : '').'
                                                    onclick="notifNewBene('.$event->ide.', 1, Number(jQuery(this).is(\':checked\')) )" >
                                                <label class="form-check-label" for="csNotifNewBeneVoeux'.$event->ide.'">
                                                    Notification nouvelle inscription sur le formulaire des voeux.
                                                </label>
                                            </div>';
                            // affichage des boutons pour etre notifier
                            if( $isCreator || $isAdminEvent ){
                                $rowHtml .= "<div>$switchNotif</div>";
                            }

                        }
                    //$rowHtml .='<p class="mb-1">'.nl2br_html($event->descriptif)."</p>";
                    
                    // ajotue du site web et adresse
                    $rowHtml .= '<div class="row pb-3">
                        <div class="col-md-12">
                            <b><i class="fa fa-globe"></i> Site web</b>: '. ($event->siteweb ? '<a href="'.$event->siteweb.'"  target="_blank">'.$event->siteweb.'</a>' : '').'
                            <br>
                            <b><i class="fa-solid fa-map-location-dot"></i> Adresse</b>: '.$event->adresse.' '.$event->CP.' '.$event->ville.'
                        </div>
                    </div>';


                    /**
                     * Gestion des tuiles des éditions
                     * ======================================
                     */

                    $rowHtml .= '<div class="accordion" id="accordionPériode'.$event->ide.'">';
                    foreach ($listPeriode as $keyP => $periode) {
                        $iconResp 			= '<br><i class="fa-solid fa-people-roof"></i> Responsable '.getSecteurName($event->ide);
                        // récupere la liste des secteurs
                        // dans la boucle controler son etat de notif 
                        $rqt = "SELECT distinct s.id sect_id, s.name secteur_name , rs.notif_inscrit
                                FROM responsables_secteurs rs, secteurs_periodes sp, secteurs s
                                WHERE  rs.user_id = $current_user_ID
                                AND rs.secteur_id = s.id
                                AND rs.date_delete IS NULL
                                AND rs.date_unaffect IS NULL
                                -- AND sp.is_visible = 1
                                AND sp.date_delete IS NULL 
                                AND rs.event_id = $event->ide
                                AND rs.event_periode_id= $periode->id";
                        $liste = $wpdb->get_results($rqt);
                        $switchNotifRes = "";
                        foreach ($liste as $resp) {
                            $switchNotifRes	.= '<div class="form-check form-switch">
                                                    <input type="checkbox" role="switch" class="form-check-input" 
                                                        id="csNotifRespNewBeneAgenda'.$event->ide.'-'.$periode->id.'-'.$resp->sect_id.'"
                                                        '.( $resp->notif_inscrit ? 'checked' : '').'
                                                        onclick="notifRespNewBene('.$event->ide.', '.$periode->id.', '.$resp->sect_id.', Number(jQuery(this).is(\':checked\'))  )" >
                                                    <label class="form-check-label" for="csNotifRespNewBeneAgenda'.$event->ide.'-'.$periode->id.'-'.$resp->sect_id.'">
                                                        Notification nouvelle inscription sur : <b>'.$resp->secteur_name.'</b>.
                                                    </label>
                                                </div>';
                        }
                        $iconAdmin 			= '<br><i class="fas fa-user-shield"></i> Adminsitrateur';
                        $iconCreator 		='<br><i class="fa-solid fa-crown"></i> Créateur de l\'évènement';
                        $dateStart 			= new DateTime($periode->date_start);
                        $dateEnd 			= new DateTime($periode->date_end);
                        $interval 			= $dateStart->diff($dateEnd);
                        $isInscritOfPeriode = isInscritOfPeriodeEvent($current_user_ID, $event->ide, $periode->id);
                        $isClosed 			=  isPeriodeOfEventClose($event->ide, $periode->id);

                        //$nbJours = intval($interval->format('%a'))+1;
                        $nbJours = $periode->nb_jour_prep;

                        $isResponsableSecteur 	=  isResponsableSecteur( $current_user_ID, $event->ide, $periode->id);
                        if(!$isResponsableSecteur){
                            $iconResp = '';
                        }
                        if(!$isAdminEvent){
                            $iconAdmin = '';
                        }
                        if(!$isCreator){
                            $iconCreator = '';
                        }
                        $rowHtml .= '
                            <div class="collapse '.($keyP == 0 ? 'show' : '').' card border-info" id="collapsePeriode'.$periode->id.'"
                                style="padding:0px; max-width: 100%; border-bottom: 1px solid;"  data-bs-parent="#accordionPériode'.$event->ide.'" >
                                <div class="card-header">
                                    <div class="row">
                                        <div class="col-md-12">'
                                            .($isClosed ? '<span class="badge rounded-pill text-bg-dark">Cloturé</span>' : '')
                                            .'&nbsp;'.$periode->name_periode
                                            .($isInscritOfPeriode && !$isClosed && !$__is_public
                                            ? '<div class="float-end">
                                                    <a href="#" class="btn btn-sm btn-info" onclick="showModalCertification('.$event->ide.', '.$periode->id.'); ">
                                                        <i class="fa-solid fa-graduation-cap"></i> Certification
                                                    </a>
                                                    <button type="button" class="btn btn-warning btn-sm" onclick="deleteInscription('.$event->ide.', '.$periode->id.')">
                                                        <i class="fa-solid fa-trash-can"></i> Supprimer
                                                    </button>
                                                </div>' 
                                            : '')
                                        .'</div>
                                    </div>
                                </div>
                                <div class="card-body text-info">';
                        if ($nbJours > 0){
                            $datePrepMin = new DateTime($periode->date_prep_min);
                            $datePrepMax = new DateTime($periode->date_prep_max);
                            $rowHtml .='<b>'.$nbJours.' jour'.($nbJours > 1 ? 's' : '').' de préparatif : </b>';
                            if($datePrepMax == $datePrepMin){
                                $rowHtml .='le '.ft_dateToFrench($periode->date_prep_min, "l d F Y");
                            }if($datePrepMax > $datePrepMin){
                                $rowHtml .='du '.ft_dateToFrench($periode->date_prep_min, "l d F Y").' au '.ft_dateToFrench($periode->date_prep_max, "l d F Y");
                            }
                            $rowHtml .='</br>';
                        }
                        $rowHtml .='<b>Ouvert au public : </b>';
                        if($dateEnd == $dateStart){
                            $rowHtml .='le '.ft_dateToFrench($periode->date_start, "l d F Y");
                        }if($dateEnd > $dateStart){
                            $rowHtml .='du '.ft_dateToFrench($periode->date_start, "l d F Y").' au '.ft_dateToFrench($periode->date_end, "l d F Y");
                        }
                        //$rowHtml .='<p class="mb-1">'.nl2br_html($periode->comment).'</p>';
                        if ($isInscritOfPeriode){
                            if ($periode->date_update){
                                if ( is_object($periode) && $periode->date_update != null ){
                                    $agandaDate = new DateTime($periode->date_update);
                                    $agandaDate = $agandaDate->format("d-m-Y");
                                    $rowHtml .= "<br><span>Soumis le <b>".$agandaDate."</b></span>";
                                } 
                            }
                            // ==> on recupere si son agenda est validé
                            // --------------------------------------------------
                            if ( is_object($periode) && $periode->date_validate != null /*&& get_class($dateValidate) == 'DateTime' */){
                                $dateValidate = new DateTime($periode->date_validate);
                                $dateValidate = $dateValidate->format("d-m-Y");
                                $rowHtml .= " <span class='badge text-bg-success'>Validé le <b>".$dateValidate."</b></span>";
                            } 
                            else {
                                $isValidate = ""; // la meta donne n'existe pas 
                                if (!$__is_public){
                                    $rowHtml .= " <span class='badge text-bg-warning'>En attente de validation</span>";
                                }
                            }
                            // --------------------------------------------------
                            $rowHtml .='<hr><b>Rôles: </b>';
                            if(empty($iconResp) && empty($iconAdmin) && empty($iconCreator) ){
                                $rowHtml .= ' Bénévoles';
                            }
                            else{
                                $rowHtml .= $iconCreator.$iconAdmin.$iconResp;
                                if($isResponsableSecteur && !$__is_public){
                                    $rowHtml .= $switchNotifRes;
                                }
                            }
                            // remonté automatique
                            // -------------------------------------------
                            $dataVolumHoraire = getVolumeHoraire($current_user_ID, $event->ide, $periode->id);
                            $rowHtml .= "<hr><b>Nature des fonctions exercées pendant l'événement: </b>";
                            $totalH = 0;
                            $totalMin = 0;

                            $rowHtml .= '<table class="table table-striped">
                                        <thead>
                                            <tr>
                                            <th scope="col">Date</th>
                                            <th scope="col">durée</th>
                                            <th scope="col">Mission</th>
                                            <th scope="col">Points</th>
                                            </tr>
                                        </thead>
                                        <tbody>';
                            $total_point = 0;
                            foreach ($dataVolumHoraire as $fonction) {
                                $dateJourEvent = (new Datetime($fonction->dateDay))->format("d-m-Y");
                                $totalH += intval( $fonction->hours_diff); 
                                $totalMin += intval( $fonction->minutes_diff); 
                                //$rowHtml .= "<li>$dateJourEvent - $fonction->hours_diff h $fonction->minutes_diff:    $fonction->name.</li>";
                                $rowHtml .= "
                                        <tr>
                                            <td>$dateJourEvent</td>
                                            <td>$fonction->hours_diff h $fonction->minutes_diff</td>
                                            <td style='color:$fonction->mission_color'><i class='fa-solid $fonction->mission_icon'></i> $fonction->name</td>
                                            <td style='color:$fonction->mission_color'>$fonction->nb_points</td>
                                        </tr>";
                                $total_point += $fonction->nb_points;
                            }
                            if ($event->moderateur_bloc_jeton){
                                $total_point = "Désactivé par les modérateurs";
                            }
                            $totalH += floor( $totalMin / 60);
                            $totalMin = $totalMin % 60;
                            $rowHtml .= "<tr>
                                            <td colspan='4'>
                                                <div class='float-end'>
                                                <strong>Total points :</strong>  
                                                <div class='badge rounded-pill text-bg-success me-2'>$total_point</div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                            </table>
                            <hr><b>Nombre total d’heures effectuées:</b> $totalH"." h "."$totalMin
                            <hr><b>". ($__is_public == false ? 'Mes ' : '') ."Compétences / Badges: </b>";
                            
                            $rowHtml .= pe_badges_full(3, $current_user_ID, $periode->id);

                        }
                        else{
                            $rowHtml .='<div class="badge text-bg-dark">Vous n\'etes pas inscrit sur cette édition</div>';
                        }
                        $rowHtml .='</div>
                            </div>';
                    }
                    $rowHtml .= "</div>
                            </div>"; // accordeon periode
                    if (!$__is_public){
                        $rowHtml .='
                            <div class="card-footer">
                                <a href="'.admin_url( 'admin.php?page=event_'.$event->ide).'" class="btn btn-info btn-sm">
                                <i class="fa-regular fa-folder-open"></i> Consulter
                                </a>'.($isInscritOfPeriode && !$isClosed && !$__is_public ?
                                '<button type="button" class="btn btn-warning btn-sm float-end" onclick="deleteInscription('.$event->ide.')">
                                    <i class="fa-solid fa-trash-can"></i> Supprimer
                                </button>' : '').
                            '</div>
                        ';
                    }
                    $rowHtml .= "</div>"; // 

                }

                $is_first_to_show = false;
            }
            $rowHtml .='</div>'; // accordeon event

            echo $rowHtml;
            ?>

    </div>
</div>

<?php
endif; 
?>
