<?php
/*
=============================================================================
					Modal certification
=============================================================================
*/

if (!isset($title_modal_certif)){
	$title_modal_certif = "Solliciter une attestation certifiant de mon engagement";
}
?>


<div class="modal fade" tabindex="-1" role="dialog" id="modalCertification">
	<div class="modal-dialog modal-xl" role="document">
	<div class="modal-content">
		<div class="modal-header">
		<h5 class="modal-title"><?= $title_modal_certif ?></h5>
		<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
		</button>
		</div>
		<div class="row">
			<div class="offset-md-2 col-md-8 sticky-top">
				<!-- fenetre generique -->
				<div id="loaderCertif" class="hidden alert alert-primary" role="alert">
					<i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
				</div>
			</div>
		</div>
		<div class="modal-body">
		</div>
		<div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
		</div>
	</div>
	</div>
</div>