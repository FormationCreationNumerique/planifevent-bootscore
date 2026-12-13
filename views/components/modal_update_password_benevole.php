<?php 
//phpinfo();

/*
=============================================================================
                    Mise à jour des données perso du benevole
=============================================================================
*/?>
    
	<div class="modal fade" tabindex="-1" role="dialog" id="modalUpdatePasswordBenevole">
	  <div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  <div class="modal-header">
			<h5 class="modal-title">Mise à jour de votre mot de passe</h5>
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
			</button>
		  </div>
		  <div class="modal-body">
				<div class="hidden loaderData alert alert-primary" role="alert">
                    <i class="fa fa-refresh fa-spin"></i> Chargement en cours ...
                </div>
				<div class="hidden warningData alert alert-warning" role="alert">
                   <h4>Erreur sur le changement du mot de passe</h4>
                    <br>Veuillez vérifier que :
                    <br>- vous avez bien saisi le mot de passe actuel.
                    <br>- le nouveau soit saisi à l'identique 2 fois. 
                </div>
                <form method="post"  enctype="multipart/form-data" >

                    <div class="row">
                        <div class="col-md-8 offset-md-2 ">
                            
                            <div class="mb-3 row">
                                <label for="passBenevoleOld" class="col-sm-4 col-form-label">Mot de passe acutel:</label>
                                <div class="col-sm-8">
                                    <div class="input-group-prepend">
                                        <input type="password" class="form-control" name="passBenevoleOld" id="passBenevoleOld"
                                        aria-describedby="passBenevoleOldHelp" placeholder="Saisir le mot de passe acutel" required>
                                        <button id="btnEyePass" class="btn btn-sm btn-secondary" type="button" onclick="ft_showPass('passBenevoleOld', 'eyeold')">
                                            <i class="fas fa-eye-slash" id="eyeold"></i>
                                        </button>
                                    </div>
                                    <span class='badge text-bg-warning'>Requis</span>
                                </div>
                            </div>

                        </div><!-- col-md-8 offset-md-2  -->
                    </div><!--row pass old -->
                    <div class="row">
                        <div class="col-md-8 offset-md-2 ">

                            <div class="mb-3 row">
                                <label for="passBenevoleN1" class="col-sm-4 col-form-label">Nouveau Mot de passe:</label>
                                <div class="col-sm-8">
                                    <div class="input-group-prepend">
                                        <input type="password" class="form-control" name="passBenevoleN1" id="passBenevoleN1"
                                        aria-describedby="passBenevoleN1Help" placeholder="Saisir le nouveau mot de passe" required>
                                        <button id="btnEyePass" class="btn btn-sm btn-secondary" type="button" onclick="ft_showPass('passBenevoleN1', 'eyen1')">
                                            <i class="fas fa-eye-slash" id="eyen1"></i>
                                        </button>
                                    </div>
                                    <span class='badge text-bg-warning'>Requis</span>
                                </div>

                            </div>
                        </div><!-- col-md-8 offset-md-2  -->
                    </div><!--row pass1 -->

                    <div class="row">
                        <div class="col-md-8 offset-md-2 ">
                            <div class="mb-3 row">
                                <label for="passBenevoleN2" class="col-sm-4 col-form-label">Nouveau Mot de passe:</label>
                                <div class="col-sm-8">
                                    <div class="input-group-prepend">
                                        <input type="password" class="form-control" name="passBenevoleN2" id="passBenevoleN2"
                                        aria-describedby="passBenevoleN2Help" placeholder="Re-saisir le nouveau mot de passe" required>
                                        <button id="btnEyePass" class="btn btn-sm btn-secondary" type="button" onclick="ft_showPass('passBenevoleN2', 'eyen2')">
                                            <i class="fas fa-eye-slash" id="eyen2"></i>
                                        </button>
                                    </div>
                                    <span class='badge text-bg-warning'>Requis</span>
                                </div>
                            </div>	
                        </div><!-- col-md-8 offset-md-2  -->
                    </div><!--row pass2 -->
                    
                </form>
			</div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
			<button type="button" class="btn btn-primary" id="btnValidateUpdatePassword">Enregistrer</button>
		  </div>
		</div>
	  </div>
	</div>