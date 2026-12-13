<?php
/* 
=============================================================================
    Modal pour sélectionner le secteur dans le planning 
=============================================================================
*/

?>
<div class="modal fade" id="modalAddMission" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAddMissionTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                </button>
            </div>
            <div class="modal-body">
                    <div class='row' id="rowFiltreHDeb">
                        <div class='col-md-4 justify-content-end'>
                            Qui commence à <span class='timeRange' id='labFiltreHDeb'>8:00</span>
                        </div>
                        <div class='col-md-8'>
                            <input type='range' class='form-control-range' id='filtreHDeb' min='0' max='24' step='0.5' value='8'
                            onInput="jQuery('#labFiltreHDeb').html(ft_decimalToTime(jQuery(this).val()) ); findAffectationByTime(this, '#listAffectation');">
                        </div>
                    </div>

                    <div class='row'>
                        <div class='col-md-12'>
                            <div class="invisible loaderModalAdd  alert alert-primary"><i class="fa fa-refresh fa-spin"></i> Chargement ...</div>
                        </div>
                    </div>

                    <div class='row'>
                        <?php // liste des secteurs ?>
                        <div class="container" id="modalAddMissionContainer">
                        </div>

                        <?php // onglet carte et desc des secteurs ?>
                        <div class="hidden col-md-5" id="containerDetailSecteur">
                            <ul class="nav nav-tabs">
                                <li class="nav-item">
                                    <a class="nav-link active" id="ongletMap" data-bs-toggle="collapse" href="#collapseMap" role="button" aria-expanded="false" aria-controls="collapseMap"
                                    onclick="jQuery('#ongletDesc').removeClass('active');jQuery('#ongletMap').addClass('active');">
                                        Carte
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link " id="ongletDesc" data-bs-toggle="collapse" href="#collapseDesc" role="button" aria-expanded="false" aria-controls="collapseDesc"
                                    onclick="jQuery('#ongletMap').removeClass('active');jQuery('#ongletDesc').addClass('active');">
                                        Descriptif
                                    </a>
                                </li>
                            </ul>
                            <div class="accordion accordion-flush" id="accordionSecteurSelecteur">
                                
                                <div class="" style="max-width: none;">
                                    <div id="collapseMap" class="collapse show" aria-labelledby="Map" data-bs-parent="#accordionSecteurSelecteur">
                                        <div id="<?php echo Config_planif_event::__PREFIX_COMPOSANT_MODAL_ADD_MISSION . Config_planif_event::__MAP_SUFFIX; ?>" class="col-md-12" ></div>
                                    </div>
                                </div>

                                <div class="" style="max-width: none;">
                                    <div id="collapseDesc" class="collapse" aria-labelledby="Desc" data-bs-parent="#accordionSecteurSelecteur">
                                        <div id="descSecteurSelecteur"  class="col-md-12"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="btnSaveAffect">Ajouter</button>
            </div>
        </div>
    </div>
</div>