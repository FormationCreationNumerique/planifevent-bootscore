<?php 
//phpinfo();
/*
<!-- 
=============================================================================
                    Mise à jour des données perso du benevole
=============================================================================
-->
*/


global $current_user;
wp_get_current_user();
$email = $current_user->user_email; 

$idEvent = getURLEventID();
$___event = getEvent(getURLEventID($idEvent));

?>


    
<div class="modal fade" tabindex="-1" role="dialog" id="modalSendEmail">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
		  	<div class="modal-header">
				<h5 class="modal-title">Envoyer un email</h5>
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
							<div class="row">
								<label for="listEmailA" class="col-md-12 col-form-label">
									<span class='badge text-bg-primary'>Requis </span>
									Destinataire(s) (A): <span class='border border-info  rounded ps-1 pe-1'>Séparer les emails par des virgules </span>
								</label>
							</div>
							<div class="mb-3 row">
								<div class="col-md-12">
									<input type="text" class="form-control" name="listEmailA" id="listEmailA"
										aria-describedby="listEmailAHelp" placeholder="Saisir le(s) email(s) séparés par des virgules ">
								</div>
							</div>
							<div class="row">
								<label for="listEmailCC" class="col-md-12 col-form-label">
									En copie(s) (CC): <span class='border border-info  rounded ps-1 pe-1'>Séparer les emails par des virgules </span>
								</label>
							</div>
							<div class="mb-3 row">
								<div class="col-md-12">
									<input type="text" class="form-control" name="listEmailCC" id="listEmailCC" value="<?php echo $email; ?>"
										aria-describedby="listEmailAHelp" placeholder="Saisir le(s) email(s) séparés par des virgules ">
								</div>
							</div>
							<div class="row">
								<label for="objet" class="col-md-12 col-form-label fw-bold">
									<span class='badge text-bg-primary'>Requis</span>
									Objet: 
								</label>
							</div>
							<div class="mb-3 row">
								<div class="col-md-12">
									<label for="subject" class="col-form-label" id="labelObject">
										<?php echo $___event->name; ?> :
									</label>
									<input type="text" class="form-control" name="subject" id="subject"
										Value="Planning de votre participation"
										aria-describedby="subjectHelp" placeholder="Saisir l'objet">
								</div>
							</div>
							<div class="mb-3 row ms-1 " id="">
								<div class="form-check form-switch">
									<input id="csPJisOk" type="checkbox" role="switch" class="form-check-input" checked="checked">
									<label class="form-check-label" for="csPJisOk">
										<div class="hidden" id="PJBenevole">
											<div class="col-md-12">
												<span class='badge text-bg-info'>En PJ le PDF de l'agenda du bénévole</span>
											</div>
										</div>
										<div class="hidden" id="PJResponsable">
											<div class="col-md-12">
												<span class='badge text-bg-info'>En PJ le PDF <?php echo  getSecteurName($idEvent);?></span>
											</div>
										</div>
									</label>
								</div>

							</div>

							<div class="row">
								<label for="msg" class="col-md-12 col-form-label fw-bold">
									<span class='badge text-bg-primary'>Requis </span>
									Message: 
								</label>
							</div>
							<div class="mb-3 row alert alert-secondary  m-1">
								<table>
								<tr>
									<td>
									<img alt="Logo Planif Event" src="data:image/png;base64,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"/>
									</td>
									<td>
										<H4 style=""><?php echo $___event->name; ?></H4>
										<H4 style="color: #FFB412;" id="headerEmail">Bonjour </H4>
									</td>
								</tr>
								</table>
								<div class="col-md-12">
									<textarea class='form-control' name='msg' id='msg' rows='4' class="col-md-12" 
										aria-describedby="msgHelp"  placeholder="Message du mail">
									</textarea>
									À bientôt,
									<br>
									<p style="color: #FFB412;font-size:24px !important;"><b>Planif Event</b></p>
									</i>Planifier les agendas des bénévoles et des intervenants de votre évènement, sans frais.</i>
									<br>
									<b>Site web : <a href="https://planifevent.fr/">planifevent.fr</a></b>
									</span>
								</div>
							</div>
                </form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
				<button type="button" class="btn btn-primary" id="btnSendEmail">Envoyer</button>
			</div>
		</div>
	</div>
</div>