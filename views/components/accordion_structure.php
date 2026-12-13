<?php

if (!isset($__SHOW_DAY)){
	$__SHOW_DAY = False;
}


?>


<div id="collapseForm" class="collapse show" aria-labelledby="ongletFormEdition" data-bs-parent="#accordionConfigEdition">
	<div class="accordion" id="accordionStructFormEdition">
		<?php
		/*
				---------------- Description ---------------
				[V2] text-white sur les titres des accordéons : btn-link est bleu nuit comme le fond bg-dark, on ne lisait rien
		*/
		?>
		<div class="card m-0 p-0" style="max-width: none;">
			<div class="card-header text-white bg-dark m-0 p-0"  id="headingDesc">
				<a class="btn btn-link text-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDesc"
					aria-expanded="true" aria-controls="collapseDesc" onclick="resetZoneVisuForm('#txtwelcome');">
				Texte d'accueil
				</a>
			</div>

			<div id="collapseDesc" class="collapse show" aria-labelledby="headingDesc" data-bs-parent="#accordionStructFormEdition">
				<div class="card-body">
					<button id="btnShowModalUpdateDesc" class="btn btn-sm btn-info mb-3" type="button" onclick="ModalUpdateDescEdition()">
						<i class="fas fa-edit"></i> Modifier
					</button>
					<div id="descEdition" class="" >
					</div>
					<div id="loaderDesc" class="hidden alert alert-primary">
						<div ><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
					</div>
				</div>
			</div>
		</div>

		<?php
		/*
				---------------- Image ---------------
		*/
		?>
		<div class="card m-0 p-0" style="max-width: none;">
			<div class="card-header text-white bg-dark m-0 p-0"  id="headingPicture">
				<a class="btn btn-link text-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePicture"
					aria-expanded="true" aria-controls="collapsePicture" >
				Image
				</a>
			</div>

			<div id="collapsePicture" class="collapse" aria-labelledby="headingPicture" data-bs-parent="#accordionStructFormEdition">
				<div class="card-body">
					
					<div class="row">
						<div class="col-md-12">
							<label for="edition_pic" class="col-md-3 col-form-label">Image :</label>
							<input type="file" name="edition_pic" id="edition_pic" accept=".jpg,.jpeg,.png" onchange="loadFile(event, 'img_edition_pic')">
							<div class="hidden alert alert-warning" id="alertImage" role="alert"></div>
						</div>
					</div>
					<div class="mb-3">
						<div class="d-flex justify-content-center">
							(5 Mo max, JPEG, JPG, PNG)
							<div id="loaderImageErreur" class="hidden alert alert-warning">
								<div > Erreur sur l'envoie du document, veuillez vérifier l'état du fichier.</div>
							</div>
						</div>
					</div>
					<div class="mb-3">
						<div class="d-flex justify-content-center">
							<img id="img_edition_pic" width="200" src="" />
						</div>
					</div>
					<button id="btnSavePicture" class="btn btn-sm btn-info mb-3" type="button" onclick="savePicture()">
						<i class="fas fa-save"></i> Enregistrer
					</button>

					<button id="" class="btn btn-sm btn-danger mb-3" type="button" onclick="savePicture(-1)">
						<i class="fas fa-save"></i> Supprimer
					</button>
				
					<div id="loaderImage" class="hidden alert alert-primary">
						<div ><i class="fa fa-refresh fa-spin"></i> Traitement ...</div>
					</div>
				</div>
			</div>
		</div>

		<?php
		/*
				---------------- liste doc ---------------
		*/
		?>
		<div class="card m-0 p-0" style="max-width: none;">
			<div class="card-header text-white bg-dark m-0 p-0"  id="headingDoc">
				<a class="btn btn-link text-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDoc"
					aria-expanded="true" aria-controls="collapseDoc" onclick="resetZoneVisuForm('#doc');">
				Documents PDF, Tableur, ...
				</a>
			</div>
			<div id="collapseDoc" class="collapse" aria-labelledby="headingDoc" data-bs-parent="#accordionStructFormEdition">
				<div class="card-body">
					<div class="mb-3 row">
						<div class="col-md-12">
							Vous pouvez ajouter des fichiers sur le formulaire, tels que la charte du bénévole, les flyers, ...
							<br>
							(5 Mo max, PDF, DOC, DOCX, XLS, XLSX)
							<div id="loaderDocErreur" class="hidden alert alert-warning">
								<div > Erreur sur l'envoie du document, veuillez vérifier l'état du fichier.</div>
							</div>
						</div>
					</div>
					<div class="mb-3 row">
						<div class="col-md-9">
							<input type="file" name="docperiode" id="docperiode"  accept=".pdf,.doc,.docx,.odt,.xls,.xlsx,.ods" >
							<div class="hidden alert alert-warning" id="alertImage" role="alert"></div>
						</div>
						<div class="col-md-3">
							<button id="btnShowModalAddDoc" class="btn btn-sm btn-info float-end" type="button" onclick="uploadFile()">
								<i class="fa fa-file"></i> Envoyer
							</button>
						</div>
					</div>
					<div class="mb-3 row">
						<div class="col-md-12">
							<ul id="listDoc" class="list-group sortable-list">
							</ul>
							<div id="loaderDoc" class="hidden alert alert-primary">
								<div ><i class="fa fa-refresh fa-spin"></i> Chargement des documents ...</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php
		/*
				---------------- liste des questions ---------------
		*/
		?>
		<div class="card m-0 p-0" style="max-width: none;">
			<div class="card-header text-white bg-dark m-0 p-0"  id="headingQuery">
				<a class="btn btn-link text-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseQuery" 
				aria-expanded="true" aria-controls="collapseQuery" onclick="resetZoneVisuForm('#query');">
				Questions personalisées
				</a>
			</div>
			<div id="collapseQuery" class="collapse" aria-labelledby="headingQuery" data-bs-parent="#accordionStructFormEdition">
				<div class="card-body">
					<button id="btnShowModalAddQuery" class="btn btn-sm btn-info" type="button" onclick="editAddQuestion()">
						<i class="fa fa-question"></i> Ajouter
					</button>
					<div>Vous pouvez adapter, les questions nécessaires à vos intervenants.</div>
					<ul id="listQuery" class="list-group sortable-list">
					</ul>
					<div id="loaderQuery" class="hidden alert alert-primary">
						<div ><i class="fa fa-refresh fa-spin"></i> Chargement des questions ...</div>
					</div>
				</div>
			</div>
		</div>

		<?php
		/*
				---------------- liste des jours ---------------
		*/
		if ($__SHOW_DAY) :
		?>
		<div class="card m-0 p-0" style="max-width: none;">
			<div class="card-header text-white bg-dark m-0 p-0"  id="headinDay">
				<a class="btn btn-link text-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDay"
					aria-expanded="true" aria-controls="collapseDay" onclick="resetZoneVisuForm('#calendar');">
				Jours d'organisation
				</a>
			</div>
			<div id="collapseDay" class="collapse" aria-labelledby="headinDay" data-bs-parent="#accordionStructFormEdition">
				<div class="card-body">
					<div class="row" id="">
						<div class="col-md-2">
							<button id="btnShowModalAddDay" class="btn btn-sm btn-info" type="button" onclick="displayModalEditAddDay()">
								<i class="fa fa-calendar-plus"></i> Ajouter
							</button>
						</div>
					</div>
					<div>Vous pouvez adapter, les noms des jours nécessaires à vos intervenants.</div>
					<div>Il est possible d'ajouter plusieurs fois le même jour avec une couleur différente pour chacun.</div>
					<div>Pour supprimer un jour, aucun(e) "<?php echo getSecteurName(getURLEventID()); ?>" ne doit être affecté(e).</div>
					<ul id="listDay" class="list-group sortable-list">
					</ul>
					<div id="loaderDay" class="hidden alert alert-primary">
						<div ><i class="fa fa-refresh fa-spin"></i> Chargement des jours ...</div>
					</div>
				</div>
			</div>
		</div>
		<?php endif; ?>
	</div><!-- accordeon structure -->
</div><!-- collapse structure -->