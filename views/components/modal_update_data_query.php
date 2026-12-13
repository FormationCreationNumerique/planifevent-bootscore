<?php 
//phpinfo();
/*
<!-- 
=============================================================================
                    Mise à jour des données perso du benevole
=============================================================================
-->


$idEvent = getURLEventID();
$idPeriode = null;
if( !isset($idPeriode) || empty($idPeriode) ){
    $idPeriode = getLastPeriodeOfEvent($idEvent)->id;
}
*/

?>
    
	<div class="modal fade" tabindex="-1" role="dialog" id="modalUpdateDataQueryBenevol">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Mise à jour des données</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
                </div>
				<div class="hidden warningData alert alert-warning" role="alert">
                   <h4>Il manque des informations ou elles sont mal renseignées.</h4>
                    <br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>
                </div>
                <form id="formUpdateDataBenevole" class="hidden" method="post"  enctype="multipart/form-data" >
                    <div class="mb-3 row">
                        <div class="col-md-12 ">
                            <h4 class="subtitle">Renseignements complémentaires</h4>
                        </div>
                    </div>
                    <div class="zoneQuery">
                    	<?php //echo ft_get_inputCustomQuestion($idEvent, $idPeriode);?>
                    </div>
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnValidateUpdateData">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>