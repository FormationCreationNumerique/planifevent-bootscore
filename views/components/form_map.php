<?php 

if ( !isset($__prefix_composant_form_map)) {
    $__prefix_composant_form_map = ""; 
    $__prefix_composant_form_map = Config_planif_event::__PREFIX_COMPOSANT_FORM_MAP_EDIT_GPS; 
}
$composant_form_map_idContainerMap = $__prefix_composant_form_map."containerMap";
$composant_form_map_idLocLat       = $__prefix_composant_form_map."locLat";
$composant_form_map_idLocLong      = $__prefix_composant_form_map."locLong";
$composant_form_map_idLocZoom      = $__prefix_composant_form_map."locZoom";
$composant_form_map_inputAdr       = $__prefix_composant_form_map."inputAdressFull";
$composant_form_map_idAdr          = $__prefix_composant_form_map."adresseEvent";
$composant_form_map_idCP           = $__prefix_composant_form_map."CPEvent";
$composant_form_map_idVille        = $__prefix_composant_form_map."villeEvent";
$composant_form_map_loader_adrr    = "alertFindAdresse";

$idEvent = getURLEventID();
if ( !isset($__event)) {
    $__event = getEvent($idEvent);
}

$adresseEvent = "";
$CPEvent = "";
$villeEvent = "";
$lat = "";
$long = "";
$zoom = "";
if ( isset($__event)) {
    $adresseEvent = htmlspecialchars((string) $__event->adresse);
    $CPEvent = htmlspecialchars((string) $__event->CP);
    $villeEvent = htmlspecialchars((string) $__event->ville);
    $lat = json_decode(htmlspecialchars((string) $__event->localisation))[0] ;
    $long = json_decode(htmlspecialchars((string) $__event->localisation))[1] ;
    $zoom = htmlspecialchars((string) $__event->zoom) ;
}

if ( empty($__event) || empty($__event->CP) ){
    echo('
    <div class="mb-3 row">
        <div class="col-md-12 ">
            <div id="noAdresse" class="alert alert-warning">En définissant un code postal à l\'évènement, vous aurez des points GPS plus précis</div>
        </div>
    </div>');
}
?>
<div class="mb-3 row">
    <!--div class="col-md-12 "><div id="zonelabelAdressFull"></div></div-->
    <div class="col-md-3 text-end">
        <b><label for="" class="col-form-label">Localisation: </label></b>
        <button type="button" class="btn btn-primary" onclick="displayMapAdresse('<?= $__prefix_composant_form_map; ?>')" >
        Afficher sur la carte
        </button>
    </div>
    <div class="col-sm-8" id="<?= $composant_form_map_inputAdr; ?>">
        <div class="mb-3 row">
            <div class="col-sm-12">
                <input type="text" class="form-control" name="adresseEvent"  value="<?= $adresseEvent?>"
                    placeholder="Votre adresse">
            </div>
        </div>
        <div class="row">
            <div class="col-sm-3">
                <input type="text" name="CPEvent" class="form-control bfh-phone" value="<?= $CPEvent?>"
                    data-format="ddddd" size=5 placeholder="Le code postal">
            </div>
            <div class="col-sm-9">
                <input type="text" class="form-control" name="villeEvent"  value="<?= $villeEvent?>"
                    placeholder="La ville">
            </div>
        </div>
        <div class="row">
            <div class="col-sm-12">
                <div id="<?= $composant_form_map_loader_adrr; ?>" class="alert alert-primary hidden" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Recherche de l'adresse ...
                </div>
            </div>
        </div>
			<!--div class="mb-3 row">
				<div class="col-sm-3">
				</div>
				<div class="col-sm-8">
					<select id="listAddrFind" ></select>
				</div>
			</div-->
        <div class="row">
            <b><label for="" class="col-form-label">
                Le marqueur bleu sur la carte est déplaçable pour plus de précision.
            </label></b>
        </div>
    </div>
</div>
<div class="mb-3 row">
    <div class="col-md-2 ">
        <label class="col-form-label text-end fw-bold">Localisation</label>
        Latitude:<br>
        <input id="<?= $composant_form_map_idLocLat; ?>" name="locLat" value="<?= $lat?>"
            type="number" step="0.00001" class="form-control" aria-describedby="locHelp" placeholder="" >
        Longitude:<br>
        <input id="<?= $composant_form_map_idLocLong; ?>" name="locLong" value="<?= $long?>"
            type="number" step="0.00001" class="form-control" aria-describedby="locHelp" placeholder="" >
        Zoom:<br>
        <input id="<?= $composant_form_map_idLocZoom; ?>" name="locZoom" value="<?= $zoom?>"
            type="number" step="1" class="form-control" aria-describedby="locHelp" placeholder="" >
    </div>
    <div id="<?= $composant_form_map_idContainerMap; ?>" class="col-md-9"></div>
</div>