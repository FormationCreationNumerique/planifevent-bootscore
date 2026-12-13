<?php 
//phpinfo();

$idEvent = getURLEventID();
if( !isset($can_change_avatar) || empty($can_change_avatar) ){
    $can_change_avatar = false;
}
?>

<?php
/*
=============================================================================
                    Mise à jour des données perso du benevole
=============================================================================
*/
?>
    
	<div class="modal fade" tabindex="-1" role="dialog" id="modalUpdateDataBenevol">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Mise à jour du bénévole</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
                </div>
				<div class="hidden warningData alert alert-warning" role="alert">
                   <h4>Il manque des informations ou elles sont mal renseignées.</h4>
                    <br>Veuillez saisir les champs <span class="badge text-bg-warning">Requis</span>.
                    <br>Veuillez vérifier que vous avez mis au moins un moyen de contact :
                    <br>- pour le(s) numéro(s) de téléphone, qu'il y ait 10 chiffres
                    <br>- pour votre email soit bien saisie, pas déjà renseigné,  et non à usage unique
                </div>
                <form id="formUpdateDataBenevole" class="hidden" method="post"  enctype="multipart/form-data" >
                    
                    <div id="zoneSelecteurEdition" class="hidden">
                        <div class="row mb-3 ">
                            <div class="col-md-12">
                                <?php 
                                // cas du benevole qui modifie ses infos perso ==> pour tous les events
                                if (!empty($idEvent)){
                                    echo "Edition : ". getHTMLSelectPeriodPubliOfEvent($idEvent, false, "", "selectPeriodeAddBeneInactif", null, false);
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                    <div id="zoneNomPrenom">
                        <div class="row mb-3 ">
                            <div class="col-md-12 ">
                                <h4 class="subtitle">Identification</h4>
                            </div>
                        </div>
                        <?php
                        if ($can_change_avatar == true){
                            echo '
                            <div class="row">
                                <div class="col-md-6 ">
                                    <div class="row mb-3 ">
                                        <label for="userpic" class="col-md-3 col-form-label">Photo:</label>
                                        <br>
                                        (50 Mo max, JPEG, JPG, PNG)
                                        <div >
                                            <img id="output" width="200" />
                                        </div>
                                        <div class="col-md-8">
                                            <input type="file" class="form-control" name="userpic" id="userpic" accept=".jpg,.jpeg,.png" onchange="loadFile(event, \'output\')" >
                                        </div>
                                        <div class="hidden alert alert-warning" id="alertImage" role="alert"></div>
                                    </div>
                                </div>
                                <div class="col-md-6 ">
                                    <div class="row">
                                        <div class="col-md-12 ">
                                            <div class="row mb-3">
                                                <label for="lastname" class="col-md-3 col-form-label">Nom:</label>
                                                <div class="col-md-8">
                                                    <input type="text" class="form-control" name="lastname" id="lastname" 
                                                    aria-describedby="lastnameHelp" placeholder="Saisir le nom" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12 ">
                                            <div class="row mb-3">
                                                <label for="firstname" class="col-md-3 col-form-label">Prénom:</label>
                                                <div class="col-md-8">
                                                    <input type="text" class="form-control" name="firstname" id="firstname" onInput="ft_creatLogin()"
                                                    aria-describedby="firstnameHelp" placeholder="Saisir le prénom" required>
                                                </div>
                                            </div>
                                        </div> 
                                    </div>
                                </div>
                            </div>';
                        }
                        else {
                            echo '
                            <div class="row">
                                <div class="col-md-6 ">
                                    <div class="row mb-3">
                                        <label for="lastname" class="col-md-3 col-form-label">Nom:</label>
                                        <div class="col-md-8">
                                            <input type="text" class="form-control" name="lastname" id="lastname" 
                                            aria-describedby="lastnameHelp" placeholder="Saisir le nom" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 ">
                                    <div class="row mb-3">
                                        <label for="firstname" class="col-md-3 col-form-label">Prénom:</label>
                                        <div class="col-md-8">
                                            <input type="text" class="form-control" name="firstname" id="firstname" onInput="ft_creatLogin()"
                                            aria-describedby="firstnameHelp" placeholder="Saisir le prénom" required>
                                        </div>
                                    </div>
                                </div> 
                            </div>';
                        }
                        ?>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-12 ">
                            <h4 class="subtitle">Moyens de contact</h4>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 ">
                            <div class="row mb-3">
                                <label for="adresse" class="col-sm-3 col-form-label">Adresse:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control" name="adresse" id="adresse" value=""
                                    placeholder="Saisir votre adresse" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 ">
                            <div class="row mb-3">
                                <label for="email" class="col-sm-3 col-form-label">Email</label>
                                <div class="col-sm-8">
                                    <input type="email" class="form-control" name="email" id="email" value=""
                                    aria-describedby="emailHelp" placeholder="Saisir votre email">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 ">
                            <div class="row mb-3">
                                <label for="cp" class="col-sm-3 col-form-label">Code postal:</label>
                                <div class="col-sm-8">
                                    <input type="text" name="cp" class="form-control bfh-phone" value=""
                                    data-format="ddddd"  placeholder="Saisir votre code postal" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 ">
                            <div class="row mb-3">
                                <label for="phoneMobile" class="col-md-3 col-form-label">Mobile(s): </label>
                                <div class="col-md-8">
                                    <input id="phoneMobile" type="text" name="phoneMobile" class="form-control bfh-phone" value="" data-format="dd dd dd dd dd">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 ">
                            <div class="row mb-3">
                                <label for="ville" class="col-sm-3 col-form-label">Ville:</label>
                                <div class="col-sm-8">
                                    <input type="text" class="form-control" name="ville" id="ville" value=""
                                    placeholder="Saisir votre ville" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 ">
                            <div class="row mb-3">
                                <label for="phoneFixe" class="col-md-3 col-form-label">Fixe(s): </label>
                                <div class="col-md-8">
                                    <input id="phoneFixe" type="text" name="phoneFixe" class="form-control bfh-phone" value="" data-format="dd dd dd dd dd">
                                </div>
                            </div>
                        </div>
                    </div>

                        <div class="row mb-3">
                            <div class="col-md-12 ">
                                <h4 class="subtitle">Commentaire</h4>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 ">
                                <div class="row mb-3">
                                    <label for="commentUser" class="col-sm-1 me-4 col-form-label">Notes:</label>
                                    <div class="col-sm-10">
                                        <textarea class='form-control' name='commentUser' id='commentUser' rows='3' class="col-md-12"
                                            aria-describedby="commentUserHelp"  placeholder="Saisir des notes">
                                        </textarea>
                                    </div>
                                </div>
                            </div>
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