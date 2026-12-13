<?php 
//phpinfo();

/*
<!-- 
=============================================================================
                    Mise à jour des données perso du benevole
=============================================================================
-->
 */

?>

    
<div class="modal fade" tabindex="-1" role="dialog" id="modalAddUpdateEvent">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Edit un évènement</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Traitement en cours ...
                </div>
				<div class="hidden warningData alert alert-warning" role="alert">
                   <h4>Il manque des informations ou elles sont mal renseignées.</h4>
                    <br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>
                </div>
                <form id="formAddUpdateEvent" >
					
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnValidateEvent">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>