





/**
 * reset la page avec possibilité d'affiche un retour DB
 * @param {*} updateStatut  pour afficher une "alert" indiquant le retour del a DB
 */
function reset_admin_ficheBenevole(idPeriode = null, idBenevole = -1/*updateStatut = 0*/
                                    , filtreChamps= null, filtreOperateur= null, filtreValeur= null, filtreOrAND= null){
    jQuery('#mainContainer').empty(); 
    jQuery('#mainContainer').append($defaultMainContainer.html());
    selecteurInLoader('#listBenevole', false, false);
    // cas ou on donne un id benevole en parametre

    // cas ou on donne un id benevole en URL
    let idBenevoleURL = 0;
    let urlParams = new URLSearchParams(window.location.search);
    idBenevoleURL = parseInt(urlParams.get('id'));
    if (idBenevoleURL > 0){ // PRIORITAIRE
        idBenevole = idBenevoleURL;
    }

    //alert(jQuery("#listBenevoleSelecterPeriode option:first").val());
    if (idPeriode == null){
        idPeriode = jQuery("#listBenevoleSelecterPeriode").val();
    }
    else{
        jQuery("#listBenevoleSelecterPeriode").val(idPeriode);
    }
    
    jQuery.post(ajaxurl,{
            'action'    : 'getListSelecteurBenevole',
            idEvent     : ft_getURLIdEvent(),
            idPeriode   : idPeriode,
            filtreChamps: filtreChamps,
            filtreOperateur: filtreOperateur,
            filtreValeur: filtreValeur,
            filtreOrAND : filtreOrAND,
        },
        function(output){
            selecteurInUnloader('#listBenevole', output, false,  (filtreChamps != null && filtreChamps.length >0));
            //findPeriodeSelecteur(jQuery("#listBenevoleSelecterPeriode"), "#listBenevole");
            if (idBenevole != null && idBenevole > 2){
                /*let container = jQuery('#listBenevole');
                let scrollTo =  container.find("li[data-id="+idBenevole+"]");
                // Calculating new position of scrollbar
                let position = scrollTo.offset().top - container.offset().top + container.scrollTop();
                // Setting the value of scrollbar
                container.scrollTop(position);
                // on lance le clik pour afficher les elements (tableaus, btn de save, fiche)
                scrollTo.click();
                */
               selectAndClickOnItem('#listBenevole', idBenevole);
            }
        }
    );
}


function reset_by_filtre(filtreChamps, filtreOperateur, filtreValeur, filtreOrAND){
    reset_admin_ficheBenevole(null, -1, filtreChamps, filtreOperateur, filtreValeur , filtreOrAND);
}





/**
 * reset le selecteur des bénévoles pour les actions groupées
 */
function callBackSelecteurBeneActGrp(idPeriode = null, idBenevole = -1
                                    , filtreChamps= null, filtreOperateur= null, filtreValeur= null, filtreOrAND= null){
    selecteurInLoader('#listBenevoleActGrp', false, false);
    //alert(jQuery("#listBenevoleSelecterPeriode option:first").val());
    
    jQuery.post(ajaxurl,{
            'action'    : 'getListSelecteurBenevole',
            idEvent     : ft_getURLIdEvent(),
            idPeriode   : idPeriode,
            isMutliSelect: 1,
            filtreChamps: filtreChamps,
            filtreOperateur: filtreOperateur,
            filtreValeur: filtreValeur,
            filtreOrAND : filtreOrAND,
        },
        function(output){
            selecteurInUnloader('#listBenevoleActGrp', output, false,  !filtreChamps);
            //findPeriodeSelecteur(jQuery("#listBenevoleSelecterPeriode"), "#listBenevole");
        }
    );
}






/**
 * met a jour l'objet HTML Select, 
 * tous les param son transmis à la requete AJAX
 * agendaId: l'agenda du user
 * newPlanningId: le nouvelle id
 * planningIdOld: pour le garder en mémoire et l'affecter au currplanningIdOld
 * btn : le bouton d'édition du dom HTML qui a appelé la fonction, pour ainsi le mettre à jour
 * OBSOLETE
 *
function updateSelectAgenda(agendaId, beforOrAfterTime, planningIdOld, btn){
    //console.log("updateSelectAgenda ---- agendaId="+agendaId+" planningIdOld="+planningIdOld);
    jQuery("#btnSaveAffect").unbind( "click" );		// reset du click pour la persistence
    if(agendaId !=null && beforOrAfterTime !=null ){
        jQuery('#modalUpdateAffectation').modal('toggle');
        jQuery('.loaderSelect').removeClass('invisible');
        jQuery('#selectAgenda').addClass('invisible');
        
        jQuery.post(
            ajaxurl,
            {
                'action': 'getListSecteur',
                agendaId: agendaId,
                beforOrAfterTime: beforOrAfterTime
            },
            function(output){
                jQuery('#selectAgenda').empty(); 
                jQuery('#selectAgenda').append(output);
                jQuery('.loaderSelect').addClass('invisible');
                jQuery('#selectAgenda').removeClass('invisible');
                jQuery("#btnSaveAffect").click(function() {
                    //console.log("btnSaveAffect click -- agendaId="+agendaId+" planningIdOld="+planningIdOld);
                    updatePlanningUser(agendaId, planningIdOld, btn);
                });
            }
        );
    }
}*/



/**
 * met a jour le planning
 * agendaId: l'agenda du user
 * newPlanningId: le nouvelle id
 * planningIdOld: pour le garder en mémoire et l'affecter au currplanningIdOld
 * btn : le bouton d'édition du dom HTML qui a appelé la fonction, pour ainsi le mettre à jour
 *
function updatePlanningUser(agendaId, planningIdOld, btn){
    if(agendaId !=null && planningIdOld !=null ){
        jQuery('.loaderSelect').removeClass('invisible');
        jQuery('#selectAgenda').addClass('invisible');
        
        jQuery.post(
            ajaxurl,
            {
                'action': 'updateUserAffectedOnSecteurByDay',
                agendaId: agendaId,
                newPlanningId: jQuery("#selectAgenda").val(),
                planningIdOld: planningIdOld
            },
            function(output){
                //console.log("updatePlanningUser "+output);
                jQuery('#modalUpdateAffectation').modal('hide');
                jQuery("#btnSaveAffect").unbind( "click" );		// reset du click pour la persistence
                jQuery('#selectAgenda').removeClass('invisible');
                jQuery('.loaderSelect').addClass('invisible');
                var currHTMLBtn = jQuery(btn).parent().html();
                //currHTMLBtn = currHTMLBtn.replace('</i>', '</i>'+jQuery("#selectAgenda option:selected").text());
                var i = currHTMLBtn.indexOf('</i>');
                currHTMLBtn = currHTMLBtn.substr(0, i+4);
                //console.log(currHTMLBtn);
                jQuery(btn).parent().html(currHTMLBtn + jQuery("#selectAgenda option:selected").text());
            }
        );
        
    }
}*/


/**
 * appeler dans le fichier planning.php et admin_ficheBenevole.php
 * son appelle est généré dans la fonction ajax getUser
 * @param {*} idBenevole id benevole
 * @param {*} idEvent id benevole
 */
 function getFicheBenevoleForManager(idBenevole, idEvent, idPeriode){	// on consulte
	jQuery('#dataUser').empty(); 
	jQuery('.loaderDataUser').removeClass('invisible');
	if(idBenevole !=null && idEvent !=null){
		jQuery.post(ajaxurl,{
				action: 'getHTMLFicheBenevoleForManager',
                idBenevole : idBenevole,
                idPeriode : idPeriode,
                idEvent : idEvent
			},
			function(output){
				jQuery('.loaderDataUser').addClass('invisible');
				jQuery('#dataUser').empty(); 
				jQuery('#dataUser').append(output);
                selecteurOnEnable("#listBenevole");
			});
	}
}





/**
 * affiche la bar du titre + boutons de sauvegarde de toutes les affectations de l'agenda du benevole
 */
function updateToolbarAgenda(idbenevole, idEvent){
    jQuery('#rowTitleName').empty(); 
    jQuery('#rowTitleBtnSave').empty(); 
    jQuery('#containerTable').empty(); 
    jQuery('#rowTitlePeriode').addClass("hidden"); 
    jQuery('#containerTable').append($defaultContainerTable.html());
    jQuery('#loaderToolbarUser').removeClass("invisible hidden"); 
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : 'DISPLAY__ToolbarAgendaBenevole',
            idbenevole: idbenevole,
            idEvent: idEvent

        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            jQuery('#rowTitlePeriode').removeClass("hidden"); 
            jQuery("#selectPeriode").val(jQuery("#selectPeriode option:first").val());
            jQuery('#rowTitleName').removeClass("hidden"); 
            jQuery('#loaderToolbarUser').addClass("invisible hidden"); 
            let ret = parseInt(output);
            if (ret < 0){
                console.log("erreur SQL output < 0"); 
            }
            else{
                jQuery('#rowTitleName').append(output);
            }
        },
        error: function(errorThrown){
            jQuery('#loaderToolbarUser').addClass("invisible hidden"); 
            console.log(errorThrown.statusText);
        } 
    });
}

function changePeriodeOnBenevole(nameSelector, idBenevole){
    let idEvent = ft_getURLIdEvent();
    let eltOption = null;
    let newidP = null;
    if (idBenevole == null ){
        idBenevole = jQuery("#linkPDFbenevole").data("idb");
        eltOption = jQuery(nameSelector).find(":selected")[0];
    }
    else{
        eltOption = jQuery(nameSelector).find("option:first")[0];
    }
    if (idBenevole != null ){
        //let idEvent = jQuery(eltOption).data("ide");
        newidP = jQuery(eltOption).val();
        //let idBenevole=jQuery("#linkPDFbenevole").data("idb");

        updateToolbarAgendaParPeriode(idBenevole, idEvent, newidP, true);
        findDataById('editCalendarByUser', idBenevole, idEvent, newidP);
        getFicheBenevoleForManager(idBenevole, idEvent, newidP);
    }
}



/**
 * affiche la bar du titre + boutons de sauvegarde de toutes les affectations de l'agenda du benevole
 * en double chez admin_agenda_benevole.js
 function updateToolbarAgendaParPeriode(idbenevole, idEvent, idEventPeriode, emptyTable=null){
    if (emptyTable == null){
        jQuery('#containerTable').empty(); 
        jQuery('#containerTable').append($defaultContainerTable.html());
    }
    jQuery('#rowTitleBtnSave').empty(); 
    jQuery('#loaderToolbarUser').removeClass("invisible hidden"); 
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : 'DISPLAY__ToolbarAgendaBenevoleParPeriode',
            idbenevole: idbenevole,
            idEvent: idEvent,
            idEventPeriode : idEventPeriode,
            mode : 1,
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            jQuery('#rowTitleBtnSave').empty(); 
            jQuery('#loaderToolbarUser').addClass("invisible hidden"); 
            let ret = parseInt(output);
            if (ret < 0){
                console.log("erreur SQL output < 0"); 
            }
            else{
                jQuery('#rowTitleBtnSave').append(output);
            }
        },
        error: function(errorThrown){
            jQuery('#loaderToolbarUser').addClass("invisible hidden"); 
            console.log(errorThrown.statusText);
        }
    });
}

 */

/**
 * appeler dans le fichier admin_ficheBenevole.php
 * met a jour le planning
 * @param userId: l'agenda du user
 * @param idEvent: de l'event
 * @param en JQuery : newListPlanningId: le nouvelle id
 *
 function updatePlanningBenevole(userId, idEvent, idPeriode){
    waitingToUpdateDB();
    if(userId !=null){
        var newListPlanningId =  jQuery('input[name="selectDispo[]"]').map(function () {   // get de tout les valeurs input hidden
                                        return this.value; // $(this).val()
                                    }).get();
        jQuery.post(
            ajaxurl,
            {
                action: 'BDD_updateAgenda',
                idbenevole: userId,
                idEvent: idEvent,
                idPeriode: idPeriode,
                newListPlanningId: newListPlanningId
            },
            function(output){
                //updateToolbarAgenda(userId, idEvent);
                returnToUpdateDB(output);
            }
        );
    }
}
*/

/**
 * 
 * @param {*} userId 
 */
function updateImgPrint(userId){
    if (userId != null ){
        var img = jQuery('img[id="imgPrint-'+userId+'"]');
        var currentSrc = jQuery(img).attr("src");
        var path = currentSrc.substring(0, currentSrc.lastIndexOf("/"));
        //console.log(" "+path);
        jQuery(img).attr("src", path+"/ok_icon.png").fadeIn(400);
    }
}


function resetToTable() {
    jQuery('#excel_data').val('');
    jQuery('#collapseCopy').collapse('show');
    jQuery('#collapsePast').collapse('hide');
    jQuery('#excel_table_thead').empty();
    jQuery('#excel_table tbody').empty();
    jQuery('#btnImportOk').attr("disabled", "true");
    jQuery('#errorImport').addClass('hidden');
    jQuery('#errorImport').empty();

}


function showModalImport(){
    resetToTable();
    jQuery('.loaderImport').addClass('hidden');
    jQuery('#errorImport').addClass('hidden');
    jQuery('#errorImport').empty();
    jQuery('#modalImport').find('.modal-footer').show();
    jQuery('#modalImport').modal('toggle');
}


function tableurToTable() {
    // Get the value of copy/pasted cells from excel to textarea
    let data = jQuery('#excel_data').val();
    let excel_table_thead = jQuery('#excel_table_thead');
    let table_body = jQuery('#excel_table tbody');
    window.optionSelected = new Array();
    optionSelected["lastname"] = false; 
    optionSelected["firstname"] = false; 
    optionSelected["email"] = false; 
    optionSelected["phoneMobile"] = false; 
    optionSelected["phoneFixe"] = false; 
    optionSelected["adresse"] = false; 
    optionSelected["cp"] = false; 
    optionSelected["ville"] = false;

    window.optionAndVal = new Array();


    if (data && table_body && excel_table_thead){
        // Empty destination html-table body
        table_body.html('');
        excel_table_thead.html('');
        // split data into JS-table
        let rows = data.split("\n");
        let nbColMax = 0;
        for (let y in rows) {                                   // Check if row is not empty
            if (rows[y].length > 0) {                           // Check if row is not empty
                let cells = rows[y].split("\t");                // split the row into JS-table as cells using tabs as separator
                let rowTr = jQuery('<tr />');                     // create an empty "tr"
                //for (let x in cells) {                          // iterate the splitted row
                let minCol = (cells.length > 8 ? 8 : cells.length);
                nbColMax = (nbColMax < minCol ? minCol : nbColMax);
                for (let index = 0; index < minCol; index++) {
                    rowTr.append('<td>' + cells[index] + '</td>');    // add cell value to a new "td" then add it to the new "tr"
                    // DATA VARIABLE Pour l'AJAXE
                    // ---------------------------
                }
                table_body.append(rowTr);                         // append the new "tr" to table body
            }
        }
        let rowTrSelect = jQuery('<tr />');                     // create an empty "tr"
        for (let index = 0; index < nbColMax; index++) {
            let select = "<td><Select id='selectImpot"+index+"' class='selectImport' style='width:100%' onchange='updateSelectImport(this)' >"
                +"<option>--</option>"
                +"<option value='lastname'>Nom</option>"
                +"<option value='firstname'>Prénom</option>"
                +"<option value='email'>Email</option>"
                +"<option value='phoneMobile'>Téléphone mobile</option>"
                +"<option value='phoneFixe'>Téléphone fixe</option>"
                +"<option value='adresse'>Adresse</option>"
                +"<option value='cp'>Code postal</option>"
                +"<option value='ville'>Ville</option>"
            +"</select></td>";
            rowTrSelect.append(select);
        }
        excel_table_thead.append(rowTrSelect);
        jQuery('#collapsePast').collapse('show');
        jQuery('#collapseCopy').collapse('hide');
        jQuery('#btnImportOk').removeAttr("disabled");
    }
}

function sendImportBenevole(idEvent){
    waitingToUpdateDB();
    jQuery('#modalImport').find('.modal-footer').hide();
    jQuery('.loaderImport').removeClass('hidden');
    jQuery('#collapsePast').collapse('hide');
    jQuery('#collapseCopy').collapse('hide');
    jQuery('#errorImport').empty();
    jQuery('#errorImport').addClass('hidden');
    
    // transformation des données
    // ---------------------------------------
    let dataImport = new Array();
    let attributs = new Array();
    jQuery(".selectImport").each((indexFind, objFind) => {
        attributs.push(jQuery(objFind).val());
    });
    let data = jQuery('#excel_data').val();
    let rows = data.split("\n");
    for (let y in rows) {                                   // Check if row is not empty
        let data = new Object();
        if (rows[y].length > 0) {                           // Check if row is not empty
            let cells = rows[y].split("\t");                // split the row into JS-table as cells using tabs as separator
            for (let i = 0; i < cells.length; i++) {
                data[attributs[i]] = cells[i];
            }
        }
        dataImport.push(data);
    }

    jQuery.post(
        ajaxurl,
        {
            action          : 'BDD_importBenevole',
            idEvent         : idEvent,
            idPeriode       : jQuery("#selectPeriodeImport").val(),
            listAttributs   : attributs,
            dataImport      : dataImport,
            activeAccount   : jQuery("#activeAccount").is(':checked') == true ? 1 : 0,
        },
        function(output){
            let ret = parseInt(output);
            if (jQuery.type( output ) === "string"){
                jQuery('#modalImport').modal('show');
                jQuery('#modalImport').find('.modal-footer').show();
                jQuery('.loaderImport').removeClass('hidden');
                jQuery('#errorImport').empty();
                jQuery('#errorImport').append(output);
                jQuery('#errorImport').removeClass('hidden');
                jQuery('#collapsePast').collapse('show');
            }
            if (ret == 0){
                jQuery('#modalImport').modal('hide');
                reset_admin_ficheBenevole();
            }
            jQuery('.loaderImport').addClass('hidden');
            returnToUpdateDB(output);
        }
    );
}



function updateSelectImport(elt){
    if (window.optionSelected && window.optionAndVal && elt){
        let valSelected = jQuery(elt).val();

        // cas ou on libere l'option
        // ---------------------------------------
        if ( optionAndVal.hasOwnProperty(elt.id) ){
            let val = window.optionAndVal[elt.id];
            delete window.optionAndVal[elt.id] ;
            window.optionSelected[val] = !Boolean(optionSelected[val]); 
        }
        if (valSelected != "--"){
            window.optionAndVal[elt.id] = valSelected;
            window.optionSelected[valSelected] = !Boolean(optionSelected[valSelected]); 
        }
        else{
            let val = window.optionAndVal[elt.id];
            delete window.optionAndVal[elt.id] ;
            window.optionSelected[val] = !Boolean(optionSelected[val]); 
        }

        // cas ou on dev/verrouille toutes les options
        // ---------------------------------------
        let listOpt = jQuery(elt).find("option:not(:first)");
        //if ( optionSelected.hasOwnProperty(valSelected) ){ //jQuery.inArray( valSelected, optionSelected )){
            jQuery(".selectImport").each((indexFind, objFind) => {
                if ( elt != objFind ){
                    //jQuery(objFind).find('option[value="'+valSelected+'"]').addClass("hidden");
                    //jQuery(objFind).find('option').removeClass("hidden");
                    let curVal = jQuery(objFind).val();
                    for (let key in window.optionSelected) {
                        if ( Boolean(window.optionSelected[key]) == true && curVal != key ){
                            jQuery(objFind).find('option[value="'+key+'"]').addClass("hidden");
                        }
                        else{
                            jQuery(objFind).find('option[value="'+key+'"]').removeClass("hidden");
                        }
                    }
                }
            });
        //}
    }
}






function deleteBenevole(idbenevole, idEvent){
    jQuery('.loaderDelete').addClass('invisible');
    jQuery('#modalDeleteBenevole').modal('toggle');
    jQuery("#btnDeleteBenevole").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnDeleteBenevole").click(function() {
        waitingToUpdateDB();
		jQuery('.loaderDelete').removeClass('invisible');
        let idP = null;
        if ( jQuery('#deleteForAllPeriode').val() == 1 ){
            idP = jQuery('#selectPeriode').val();
        }
        jQuery.post(
            ajaxurl,
            {
                'action': 'BDD_deteleBenevoleByOrga',
                idBenevole : idbenevole,
                idEvent : idEvent,
                idEventPeriode : idP,
            },
            function(output){
                let ret = parseInt(output);
                jQuery('.loaderDelete').addClass('invisible');
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                }
                else{
                    jQuery('#modalDeleteBenevole').modal('hide');
                    reset_admin_ficheBenevole();
                }
                returnToUpdateDB(output);
            }
        );
    });
}







/**
 * envoie la certif en BDD 
 * @param {*} idEventPeriode 
 */
function validerCertif(idEventPeriode, iduser){
    jQuery('#alertFixBDDError').hide();
    jQuery('#loaderSendCertif').removeClass('hidden');
    jQuery('#certif_date').addClass('hidden');
    jQuery('#zoneBtnEdit').addClass('hidden');
    jQuery('#csEdit').click();
    
    // récupere données sur l'organisme
    //-----------------------------------------------------------------------------
    let orga_name 	= jQuery('#certif_name_orga').val();
    let orga_statu 	= jQuery('#certif_stat_orga').val();
    let orga_is_update = (jQuery('#rowEditOrga').attr('class') == '' ? 1 :0); // si vide alors pas hidden donc affichere
    
    // récupere données sur du resp certif
    //-----------------------------------------------------------------------------
    let certif_civilite = jQuery('#certif_civilite').val();
    let certif_prenom = jQuery('#certif_prenom').val();
    let certif_nom = jQuery('#certif_nom').val();
    let certif_statu = jQuery('#certif_statu').val();
    let certif_rep_is_update = (jQuery('#rowEditPresident').attr('class') == '' ? 1 :0); // si vide alors pas hidden donc affichere

    let radio_date_end = parseInt(jQuery('input[name="radio_date_end"]:checked').val());
    let date_start = "";
    let date_end = "";
    if (radio_date_end == 0){
        date_start = jQuery('#date_start1').val();
        date_end   = "";
    }
    else{
        date_start = jQuery('#date_start2').val();
        date_end   = jQuery('#date_end').val();
    }
    let supplement 	= jQuery('#supplement').val();
    let qt_hebdo 	= jQuery('#qt_hebdo').val();
    let qt_tt 	    = jQuery('#qt_tt').val();
    //let time_sign   = new Date().toISOString();
    let time_valid  = ft_getTime();

    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : "BDD_Certification_valider",
            idEvent     : ft_getURLIdEvent(),
            idPeriode   : idEventPeriode,
            idu         : iduser,

            orga_is_update : orga_is_update,
            orga_name  : orga_name,
            orga_stat  : orga_statu,

            certif_rep_is_update : certif_rep_is_update,
            civilite    : certif_civilite,
            prenom      : certif_prenom,
            nom         : certif_nom,
            statu       : certif_statu,

            date_start  : date_start,
            date_end    : date_end,
            supplement  : supplement,
            qt_hebdo    : qt_hebdo,
            qt_tt       : qt_tt,
            time_valid  : time_valid,
        },
        success: function(output){
            let ret = parseInt(output);
            jQuery('#loaderSendCertif').addClass('hidden');
            jQuery('#certif_date').removeClass('hidden');
            if( ret < 0 ){
                jQuery('#zoneBtnEdit').removeClass('hidden');
            }
            else{
                jQuery('#certif_date').html("Validée");
                jQuery('#certif_code').removeClass();
                jQuery('#certif_code').addClass("badge text-bg-success");
                jQuery('#linkPDFCertifPerso').html('<a href="admin-ajax.php?action=pdf_attestation_perso&id='+iduser
                                                    +'&ide='+ft_getURLIdEvent()
                                                    +'&idp='+idEventPeriode+'"><span><i class="fas fa-file-pdf"></i> Personnalisée</span></a>');
            }
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1, 'modalDroitImage_');
        }
    });
}



/*
 ================================================ 
 les BADGES SKILL
 ================================================ 
 */


 function displayModalBadgeBenevole(idBenevole, idPeriode) {
    if (idBenevole != null && idPeriode != null){
        
        // Nettoyage du modal
        jQuery('#modalUpdateBadgeBenevol').find('.loaderBadge').hide();
        jQuery('#modalUpdateBadgeBenevol').find('.warningBadge').hide();
        jQuery('#modalUpdateBadgeBenevol').find('.warningBadge').empty();
        jQuery('#modalUpdateBadgeBenevol').find('.warningBadge').html("Erreur");
        jQuery('#modalUpdateBadgeBenevol').find('#formUpdateBadgeBenevol').hide();
        jQuery('#modalUpdateBadgeBenevol').find('.modal-footer').hide();
        jQuery('#modalUpdateBadgeBenevol').find('#badges').val([]); // reset sélection
        
        editBadge_reset();

        // Remplissage de l'ID bénévole
        jQuery('#badge_idBenevole').val(idBenevole);
        
        // Affiche le modal
        jQuery('#modalUpdateBadgeBenevol').modal('show');
        jQuery('#modalUpdateBadgeBenevol').find('.loaderBadge').fadeIn();
        
        // Récupération des badges existants pour ce bénévole
        jQuery.post(
            ajaxurl,
            {
                action: 'getBadgesBenevole',
                idBenevole: idBenevole,
                idPeriode: idPeriode,
            },
            function(response) {
                if (response.data.statu > 0) {
                    response.data.badges.forEach(badge => {
                        addRowTableBadge(badge.id, badge.label, badge.palier_id);
                    });
                }
                jQuery('#modalUpdateBadgeBenevol').find('.loaderBadge').fadeOut();
                jQuery('#modalUpdateBadgeBenevol').find('#formUpdateBadgeBenevol').fadeIn();
                jQuery('#modalUpdateBadgeBenevol').find('.modal-footer').fadeIn();
            }
        );
        
        // Envoi des données lors du clic sur "Enregistrer"
        jQuery('#modalUpdateBadgeBenevol').find("#btnValidateUpdateBadge").unbind("click");
        jQuery('#modalUpdateBadgeBenevol').find("#btnValidateUpdateBadge").click(function() {
            jQuery('#modalUpdateBadgeBenevol').find('.warningBadge').hide();
            jQuery('#modalUpdateBadgeBenevol').find('.loaderBadge').show();
            jQuery('#modalUpdateBadgeBenevol').find('#formUpdateBadgeBenevol').fadeOut();
            jQuery('#modalUpdateBadgeBenevol').find('.modal-footer').fadeOut();
            
            // on recupere les badgeId de selectionné
            var badges_id =  jQuery('input[name="input_badges_id[]"]').map(function () {   // get de tout les valeurs input hidden
                                            return this.value; // $(this).val()
                                        }).get();
            var paliers_id =  jQuery('input[name="input_paliers_id[]"]').map(function () {   // get de tout les valeurs input hidden
                                            return this.value; // $(this).val()
                                        }).get();
            let data = {
                action: "BDD_updateBadgeBenevole",
                idBenevole: jQuery('#badge_idBenevole').val(),
                idPeriode: idPeriode,
                badges_id: badges_id,
                paliers_id: paliers_id,
            };
            
            jQuery.post(ajaxurl, data, function(response) {
                if (response.data.statu >= 0) {
                    jQuery('#modalUpdateBadgeBenevol').modal('hide');
                    //window.location.reload();
                    returnToUpdateDB(0);
                } else {
                    jQuery('#modalUpdateBadgeBenevol').find('.loaderBadge').hide();
                    jQuery('#modalUpdateBadgeBenevol').find('.warningBadge').show();
                    jQuery('#modalUpdateBadgeBenevol').find('#formUpdateBadgeBenevol').fadeIn();
                    jQuery('#modalUpdateBadgeBenevol').find('.modal-footer').fadeIn();
                    returnToUpdateDB(-1);
                }
            }).fail(function(response, msg) {
                jQuery('#modalUpdateBadgeBenevol').find('.loaderBadge').hide();
                jQuery('#modalUpdateBadgeBenevol').find('.warningBadge').show();
                jQuery('#modalUpdateBadgeBenevol').find('#formUpdateBadgeBenevol').show();
                jQuery('#modalUpdateBadgeBenevol').find('.modal-footer').show();
                returnToUpdateDB(-1);
            });
        });
    } //if
}

function editBadge_reset(){
    jQuery('#modalUpdateBadgeBenevol').find('.tab-pane').removeClass('show active');
    //jQuery('#selectBadgeContainer').hide();
    jQuery('#zoneSumUpBadge').show();
    jQuery('#zoneEditBadge').hide();
    jQuery('#selectBadge').val(-1);
    jQuery('#select_palier').val('');
    jQuery('#badges_id').val('');
    jQuery('#paliers_id').val('');
    // Supprime toutes les lignes sauf la première (l'en-tête)
    jQuery("#table_badges_benevole tr:not(:first)").remove();
}

function editerBadge(badgeId) {
    // Afficher le select pour choisir un badge
    jQuery('#zoneSumUpBadge').slideUp();
    jQuery('#zoneEditBadge').slideDown();
    if (badgeId != null){
        jQuery('#selectBadge').val(badgeId);
        // udpate du selecteru palier
        let selectPalierOfBadge = jQuery('#palier-'+badgeId);
        if (selectPalierOfBadge){
            selectPalierOfBadge.val( jQuery(`#input_paliers_id_${badgeId}`).val() );
        }
        jQuery(".btnAddBadgeToTable").html('<i class="fa fa-plus"></i> Modifier ce badge');
    }
    else{
        jQuery('#selectBadge').val(-1);
        jQuery(".btnAddBadgeToTable").html('<i class="fa fa-plus"></i> Ajouter ce badge');
    }
    jQuery('#selectBadge').change();
}

function editBadge_changeSelectBadge(e){
    // Quand on sélectionne un badge → afficher sa div descriptive
    let badgeId = jQuery(e).val();
    jQuery('#modalUpdateBadgeBenevol').find('.tab-pane').removeClass('show active');
    if (badgeId) {
       jQuery('#badge-' + badgeId).addClass('show active');
    }
}


function btnAddBadgeToTable(e){
    // Ajouter le badge sélectionné dans le tableau
    let badgeId = parseInt(jQuery(e).data('badge-id'));
    let badgeLabel = jQuery(e).data('badge-label');
    let palierId = parseInt(jQuery('#palier-' + badgeId).val());

    // Vérifie si le badge est déjà dans le tableau
    if (jQuery('#row-badge-' + badgeId).length) {
        jQuery(`#row-badge-${badgeId}`).find("td:eq(1)").html(palierId);// update en HTML
        jQuery(`#input_paliers_id_${badgeId}`).val(palierId); // update du input hidden
    }
    else{
        addRowTableBadge(badgeId, badgeLabel, palierId);
    }

    // Réinitialiser le select et la div
    jQuery('#selectBadge').val('');
    jQuery('#modalUpdateBadgeBenevol').find('.tab-pane').removeClass('show active');
    retourZoneSumUpBadge();
}

function retourZoneSumUpBadge(){
    jQuery('#zoneSumUpBadge').slideDown();
    jQuery('#zoneEditBadge').slideUp();
}


function addRowTableBadge(badgeId, badgeLabel, palierId){
    if (badgeId != null && badgeLabel != null){
        // Ajouter une ligne dans le tableau
        let row = `
            <tr id="row-badge-${badgeId}">
                <td>${badgeLabel}</td>
                <td>${palierId ? palierId : "aucun palier"}</td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm btnRemoveBadge" data-badge-id="${badgeId}" onclick="btnSuppBadgeToTable(this)">
                        <i class="fa fa-trash"></i> Supprimer
                    </button>
                    <button type="button" class="btn btn-info btn-sm btnRemoveBadge" data-badge-id="${badgeId}" onclick="editerBadge(${badgeId}, true)">
                        <i class="fa fa-edit"></i> Modifier
                    </button>
                    <input type="hidden" name="input_badges_id[]" id="input_badges_id" value="${badgeId}">
                    <input type="hidden" name="input_paliers_id[]" id="input_paliers_id_${badgeId}" value="${palierId ? palierId : 0}">
                </td>
            </tr>
        `;
        jQuery('#table_badges_benevole tbody').append(row);
    }
}


function btnSuppBadgeToTable(e){
    // Supprimer un badge du tableau
    let badgeId = jQuery(e).data('badge-id');
    jQuery('#row-badge-' + badgeId).remove();
}

