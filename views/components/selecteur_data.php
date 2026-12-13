<?php 

$idEvent = getURLEventID();
//$__event = getEvent($idEvent);

if( !isset($listeOfSelect) || empty($listeOfSelect) ){
    $listeOfSelect = "liste1";
}


if ( !isset($isMutliSelect)) {
    $isMutliSelect = false; 
}
if ( !isset($displayFiltre)) {
    $displayFiltre= true; 
}


if ( !isset($nameFctCallBackFiltre)) {
    $nameFctCallBackFiltre = ""; 
}

$varInputFind = $listeOfSelect."InputFind";
$varFiltreA =  $listeOfSelect."FiltreA";
$varFiltreB =  $listeOfSelect."FiltreB";
$varNameA = $listeOfSelect."TriNameA";
$varNameB = $listeOfSelect."TriNameB";
$varSelectedA =  $listeOfSelect."IsSelectA";
$varSelectedB =  $listeOfSelect."IsSelectB";
$varHasVoeuxA =  $listeOfSelect."hasVoeuxA";
$varHasVoeuxB =  $listeOfSelect."hasVoeuxB";
$varNbA = $listeOfSelect."TriNbA";
$varNbB = $listeOfSelect."TriNbB";
$varNbAPeriode = $listeOfSelect."TriNbAPeriode";
$varNbBPeriode = $listeOfSelect."TriNbBPeriode";
$varValidateA = $listeOfSelect."TriValidationA";
$varValidateB = $listeOfSelect."TriValidationB";
$varcollapseFiltre = $listeOfSelect."collapseFiltre";
$varOnOffVoeux = $listeOfSelect."DisplayVoeux";
$varNbBenevole = $listeOfSelect."badgeNbInscrit";

$loader = $listeOfSelect."AlertLoader";
$loaderFiltre = $listeOfSelect."AlertLoaderFiltre";

$bar = $listeOfSelect."BarTriFiltre";
if( !isset($displaySelectPeriode) ){
    $displaySelectPeriode = true;
}
$multiperiode = "false";
$selectPeriode = $listeOfSelect."SelecterPeriode";



?>
<div class="shadow-lg p-3 bg-white rounded border border-secondary">

<div class="row">
    <div class="col-md-12">
        <div id="<?php echo $loader;?>" class="text-center alert alert-primary" style="margin-top:10px">
            <i class="fa fa-refresh fa-spin"></i> Chargement des données ...
        </div>
    </div>
</div>
<?php echo '
    <div id="'.$bar.'" class="hidden">'; 
        // tri par edition ?>
        <div class="row mb-3">
            <div class="col-md-9">
                <?php 
                if($displaySelectPeriode == true) {
                    //echo "Edition :". getHTMLSelectPeriodPubliOfEvent($idEvent, true, "findPeriodeSelecteur(this,\"#$listeOfSelect\")", $selectPeriode, null, false);
                    if ( isset($nameFctCallBackSelecteurPeriode) && !empty($nameFctCallBackSelecteurPeriode)) {
                        echo "Edition :". getHTMLSelectPeriodPubliOfEvent($idEvent, true
                                                                        , $nameFctCallBackSelecteurPeriode."(jQuery(this).val())"
                                                                        , $selectPeriode, null, false);
                    }
                    else{
                        echo "Edition :". getHTMLSelectPeriodPubliOfEvent($idEvent, true
                                                                        , null
                                                                        , $selectPeriode, null, false);
                    }
                    $multiperiode = "false"; // "true";
                } 
                ?>
            </div>
            <div class="col-md-3" style="max-width: 100%;">
                <div class="badge text-bg-primary float-end" id="<?=$varNbBenevole?>" title="Nombre d'élément">0</div>
            </div>
        </div>
        <?php // <!-- tri par name -->?> 
        <div class="row mb-3">
            <div class="col-md-12">
                <?php 
                echo '
                <img id="'.$varNameA.'" src="'. get_stylesheet_directory_uri(). '/assets/images/desc_alpha_sort_icon.png"  style="max-width:42px" '
                    .'class="btn btn-sm btn-outline-info" onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varNameA.'\', \'#'.$varNameB.'\', 1, \'name\')"/>'
                .'<img id="'.$varNameB.'" src="'. get_stylesheet_directory_uri(). '/assets/images/asc_alpha_sort_icon.png"  style="max-width:42px" '
                    .'class="btn btn-sm btn-outline-info d-none" onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varNameA.'\', \'#'.$varNameB.'\', -1, \'name\')"/>'
                
                .'&nbsp;<input id ="'.$varInputFind .'" type="text" class="list-group-item-primary align-middle" placeholder="Recherche dynamique"
                            oninput="findNameSelecteur(this, \'#'.$listeOfSelect.'\')" onchange="findNameSelecteur(this, \'#'.$listeOfSelect.'\')"  style="max-width: 100%;"  />'
                .'<div class=" float-end">';
                    //.'<!-- FILTRE -->'
                    if ($displayFiltre){
                        echo 
                        '&nbsp;
                        <a class="btn btn-sm btn-outline-info " id="'.$varFiltreA.'" data-bs-toggle="collapse"  role="button" aria-expanded="true" 
                        onclick="getFiltreSelecteur(\''.$listeOfSelect.'\', \'getFiltreSelecteurBenevole\', \''.$nameFctCallBackFiltre.'\')">
                                <i class="fa-solid fa-filter" ></i>
                        </a>
                        <a class="btn btn-sm btn-outline-info d-none" id="'.$varFiltreB.'" data-bs-toggle="collapse"  role="button" aria-expanded="true" 
                        onclick="closeFiltreSelecteur(\'#'.$listeOfSelect.'\')">
                                Annuler
                        </a>';
                    }

                    echo 
                    //.'<!-- tri par ceux ayant des voeux -->'
                    '&nbsp;<img id="'.$varHasVoeuxA.'" src="'.get_stylesheet_directory_uri(). '/assets/images/wish-red.png" style="max-width:42px" ' 
                        .'class="btn btn-sm btn-outline-info " 
                         onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varHasVoeuxB.'\', \'#'.$varHasVoeuxA.'\', -1, \'hasVoeux\', '.$multiperiode.', \'#'.$selectPeriode.'\')"/>'
                    .'<img id="'.$varHasVoeuxB.'" src="'. get_stylesheet_directory_uri(). '/assets/images/wish-green.png"  style="max-width:42px" '
                        .'class="btn btn-sm btn-outline-info d-none"
                         onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varHasVoeuxB.'\', \'#'.$varHasVoeuxA.'\', 1, \'hasVoeux\', '.$multiperiode.', \'#'.$selectPeriode.'\')"/>'

                    //.'<!-- tri par ceux selectionné -->'
                    .'&nbsp;<img id="'.$varSelectedA.'" src="'.get_stylesheet_directory_uri(). '/assets/images/asc_select_sort_icon.png"  style="max-width:42px" '
                        .'class="btn btn-sm btn-outline-info d-none" onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varSelectedB.'\', \'#'.$varSelectedA.'\', -1, \'isSelect\')"/>'
                    .'<img id="'.$varSelectedB.'" src="'. get_stylesheet_directory_uri(). '/assets/images/desc_select_sort_icon.png"  style="max-width:42px" '
                        .'class="btn btn-sm btn-outline-info d-none" onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varSelectedB.'\', \'#'.$varSelectedA.'\', 1, \'isSelect\')"/>'
                    
                    // tri par nb secteur 
                    .'&nbsp;<img id="'.$varNbA.'" src="'. get_stylesheet_directory_uri(). '/assets/images/desc_numeric_sort_icon.png"  style="max-width:42px" 
                        class="btn btn-sm btn-outline-info " 
                        onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varNbA.'\', \'#'.$varNbB.'\', 1, \'nbElt\', '.$multiperiode.', \'#'.$selectPeriode.'\')"/>'
                    .'<img id="'.$varNbB.'" src="'. get_stylesheet_directory_uri(). '/assets/images/asc_numeric_sort_icon.png"   style="max-width:42px" 
                        class="btn btn-sm btn-outline-info d-none"
                        onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varNbA.'\', \'#'.$varNbB.'\', -1, \'nbElt\', '.$multiperiode.', \'#'.$selectPeriode.'\')"/>'
                        ;
                    

                    //.'<!-- tri par validation -->'
                    echo 
                    '&nbsp;<img id="'.$varValidateA.'" src="'. get_stylesheet_directory_uri(). '/assets/images/asc_check_sort_icon.png"'
                        .'class="btn btn-sm btn-outline-info" onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varValidateA.'\', \'#'.$varValidateB.'\', 1, \'isOk\', '.$multiperiode.', \'#'.$selectPeriode.'\')"/>'
                    .'<img id="'.$varValidateB.'" src="'. get_stylesheet_directory_uri(). '/assets/images/desc_check_sort_icon.png" '
                        .'class="btn btn-sm btn-outline-info d-none" onclick="triSelecteur(\'#'.$listeOfSelect.'\', \'#'.$varValidateA.'\', \'#'.$varValidateB.'\', -1, \'isOk\', '.$multiperiode.', \'#'.$selectPeriode.'\')"/>'
                .'</div>';
                ?>
            </div>
        </div>
    </div>

<div class="row">
    <div class="col-md-12">
        <div class="" style="max-width: none;">
            <div class="row">
                <div class="col-md-12">
                    <div id="<?php echo $loaderFiltre;?>" class="text-center alert alert-primary hidden" style="margin-top:10px">
                        <i class="fa fa-refresh fa-spin"></i> Chargement des données ...
                    </div>
                </div>
            </div>
            <?php // ---------------------------------------- FILTRE ----------------------------------------?>
            <div id="<?php echo($varcollapseFiltre);?>" class="collapse show">
                <?php //include __DIR__ . '/EnCoursDev.php'; ?>
                <?php 
                /*
                <div class="row">
                    <div class="col-md-6">
                        <select id="filtreSecteur" class="text-start  text-truncate"  style="max-width: 100%;" onchange="findAffectationBySecteur(this);" >
                            <?php echo(ft_createHTMLSelectListSecteur($idEvent));?>
                        </select>
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="<?php echo($listeOfSelect."switchDI"); ?>">
                            <label class="form-check-label" for="<?php echo($listeOfSelect."switchDI"); ?>">Attestation du droit image signée</label>
                        </div>
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="<?php echo($listeOfSelect."switchResp"); ?>">
                            <label class="form-check-label" for="<?php echo($listeOfSelect."switchResp"); ?>">Responsable secteur</label>
                        </div>
                    </div><!-- col 6 -->


                    <div class="col-md-6">
                            <div class="accordion" id="accordionQuery">
                                <div class="card m-0 p-0" style="max-width: none;">
                                    <div class="card-header text-white bg-dark m-0 p-0"  id="headingDesc">
                                        <a class="btn btn-link text-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDesc"
                                        aria-expanded="true" aria-controls="collapseDesc" onclick="">
                                        Texte d'accueil
                                        </a>
                                    </div>

                                    <div id="collapseDesc" class="collapse show" aria-labelledby="headingDesc" data-bs-parent="#accordionQuery">
                                        <div class="card-body">
                                        </div>
                                    </div>
                                </div>
                                
                            </div><!-- <div class="accordion" id="accordionStructFormEdition"> -->
                    </div><!-- col 6 -->
                </div><!-- row -->

                <div class="row">
                    <div class="col-md-12">
                        <button class="btn btn-info" onclick="">Filtrer</button>
                    </div>
                </div>
                */
                ?>
            
            </div>


            <?php // ---------------------------------------- LISTE ----------------------------------------?>
            <div id="collapseSelect" class="collapse show">
                <ul id="<?php echo $listeOfSelect;?>"  
                    <?php 
                    if ( !isset($isMutliSelect) || empty($isMutliSelect) ) {
                        echo ' onclick="selecteurOnDisabled(\'#'.$listeOfSelect.'\');"';
                    } 
                    ?> 
                    class="list-group list-group-flush sortable-list col-sm-12 border border-info displayScroll hidden">
                </ul>
            </div>
        </div>

    </div>
</div>


</div><!-- shadow -->


