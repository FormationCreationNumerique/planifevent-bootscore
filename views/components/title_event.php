

<?php 
global $wpdb;
global $current_user;

if ( !isset($idEvent) ){
    $idEvent = isset($_GET['id']) ? (int) esc_sql($_GET['id']) : null;
}

if (empty($idEvent)){
    $idEvent = getURLEventID();
}

//$event = getEventCurentUser(); //$strFullNameResp ;

if ( !isset($idPeriode) && isset($_GET['pe'])  ){
    $idPeriode 	= isset($_GET['pe'])  ? (int) esc_sql($_GET['pe'])  : null;
}
else {
    $idPeriode = getLastPeriodeOfEvent($idEvent)->id;
}


$event = getEvent($idEvent);
$prefixIdContainerMap = "MapFullSecteur_";
$idNameMap = $prefixIdContainerMap.Config_planif_event::__MAP_SUFFIX;

if (!empty($event)){


    // recherche des points GSP des Secteurs
    $resSQL_SecteurGPS = getAllPointGPSMainSecteur($idEvent, $idPeriode);

    // carte
    $card = '
    <div class="card" style="max-width: none; padding:0px">
        <div class="card-header">
        <div class="row">';

        if (!empty($event->logo_url)){
            $card .= "
            <div class='col-md-1 text-center m-0 p-0'>
                <img title='$event->name' src='$event->logo_url' 
                    style=\"max-width:40px;max-height:40px;\" />
                </div>
            <div class='col-md-11'>";
        }
        else{
            $card .= "<div class='col-md-12'>";
        }

        $card .= '<h5 class=""> '
                    .($event->is_visible == 1 
                        ?  '<i class="fa-solid fa-eye"></i> ' 
                        : '<i class="fa-solid fa-eye-slash"></i> ')
                    .'&nbsp;'.$event->name.' 
                    </h5>
                </div>
            </div><!-- row -->
            </div><!-- car header -->
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <b><i class="fa fa-globe"></i> Site web</b>: '. ($event->siteweb ? '<a href="'.$event->siteweb.'"  target="_blank">'.$event->siteweb.'</a>' : '').'
                    <br>
                    <b><i class="fa-solid fa-map-location-dot"></i> Adresse</b>: '.$event->adresse.' '.$event->CP.' '.$event->ville.'
                    <br>
                    <b><i class="fa-solid fa-welcom"></i> Présentation</b>:
                </div>
            </div>
            <div class="row g-2" style=" max-height: 200px;overflow-y: auto;  overflow-x: hidden;">
                <div class="col-md-12 lead m-1 p-2">
                '.nl2br_html($event->descriptif).'
                </div>
            </div>
    ';

    // recherche des périodes
    //---------------------------------------------
    /* rquete des pereiode des insrits
    $rqt = "SELECT * 
            FROM `event_periode` e, events_inscrit ei
            WHERE e.date_delete IS NULL 
            AND  e.`event_id` = $event->ide
            AND ei.event_id = $event->ide
            AND ei.event_periode_id = e.id
            AND ei.user_id = $current_user->ID
            ORDER BY date_start DESC";*/
    $rqt = "SELECT * 
            FROM `event_periode` e
            WHERE e.date_delete IS NULL 
            AND  e.`event_id` = $event->ide
            ORDER BY date_start DESC";
    $sqlPeriode = $wpdb->get_results($rqt);
    $listPeriode = '
            <br>
            <div class="row">
                <div class="col-sm-12 text-start " >
                <h5>Périodes de manifestation :</h5>
                </div>
            </div>
            <div class="row">
                <ul id="" class="list-group sortable-list col-md-12">';
    foreach ($sqlPeriode as $currPeriode) {
        $listPeriode .= '
                    <li class="list-group-item " >'
                        .'<h5 class="mb-1">'.($currPeriode->is_visible == 1 ?  '<i class="fa-solid fa-eye"></i> ' : '<i class="fa-solid fa-eye-slash"></i> ').$currPeriode->name_periode
                        .'</h5>
                        <p class="mb-1"> du '.ft_dateToFrench($currPeriode->date_start, "l d F Y").' au '.ft_dateToFrench($currPeriode->date_end, "l d F Y")
                        .'</p> 
                        <p class="mb-1">'./*nl2br_html($currPeriode->comment)*/"".'</p> '
                    .'</li>
            ';
    }
    $listPeriode .= '</ul>
                    </div> <!-- row -->
                    </div> <!-- card-body -->
                </div><!-- card -->
                ';

    ?>


    <?php echo $card; ?>


    <ul class="nav nav-tabs">
        <li class="nav-item">
            <a class="nav-link active" id="tabMap" data-bs-toggle="collapse" href="#collapseMap" role="button" aria-expanded="false" aria-controls="collapseMap"
            onclick="jQuery('#tabDesc').removeClass('active');jQuery('#tabMap').addClass('active');">
            Carte
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tabDesc" data-bs-toggle="collapse" href="#collapseDesc" role="button" aria-expanded="false" aria-controls="collapseDesc"
            onclick="jQuery('#tabMap').removeClass('active');jQuery('#tabDesc').addClass('active');">
                Les éditions
            </a>
        </li>
    </ul>


    <div class="accordion accordion-flush" id="accordTitleEvent">
        <div class="" style="max-width: none;">
            <div id="collapseMap" class="collapse show" data-bs-parent="#accordTitleEvent">
            <?php 
                if ( empty($event) || empty($event->CP) 
                && (isAdminEvent( $current_user->ID, $event->ide) || isCreatorEvent($current_user->ID, $event->ide) ) 
                ){
                    echo('<div id="noAdresse" class="alert alert-warning">Il faut définir un code postal à l\'évènement pour afficher les points GPS de(s) '.$event->secteur_name.'(s)</div>');
                }
            ?>
                <div id='<?= $idNameMap ?>' class="col-sm-12">
                </div> 
            </div> 
            <script>
                // A $( document ).ready() block.
                jQuery( document ).ready(function() {
                    // setTimeout(displayMap, 200, "MapFullSecteur_", 300, [44.52363, 3.48984], [], 0, '<b>Semi Marathon Marvejols Menden---</b>', 0, 1, 0, 1);
                    
                    <?php 
                    //$loc = $event->adresse.' '.$event->CP.' '.$event->ville;
                    echo "setTimeout(displayMap, 200, \"$prefixIdContainerMap\", 300
                                , {$event->localisation}
                                , ".(json_encode($resSQL_SecteurGPS))."
                                , $event->zoom
                                , '<b>$event->name</b>', 0, 1, 0, 1);
                                ";
                    // echo "setTimeout(poc, 500);";
                    ?>
                });

            </script>
            <div id="collapseDesc" class="collapse" data-bs-parent="#accordTitleEvent">
                <?php echo $listPeriode; ?>
            </div>
        </div>
    </div>

    <?php   
} // if !empty($event) 
?>