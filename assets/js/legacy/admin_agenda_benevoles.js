
/*
jQuery(document).ready(function($) {
    // varaible global 
    // ------------------------------------------
    // pour récuperer le tableau du calendar en mode "reset"
    $defaultContainerTable = jQuery('#containerTable').clone();
    jQuery("#selectPeriode").val(jQuery("#selectPeriode option:first").val());
    jQuery("#selectPeriode").trigger( "change" );
});
*/


/**
 * appeler dans le fichier admin_ficheBenevole.php 
 * met à jour les infos perso (queryCustom) du benevoles selon l'event
 * @param idBenevole
 * @param idEvent
 * @param idEvent
 * @param isManager true alors on appel un fonction de retour plus evolué
 */
 function displayModalQueryCustom(idBenevole, idEvent, idPeriode, isManager=false){
    let __tabCustomQuery = null; 
    if (idBenevole != null && idEvent != null){
        // chargeur
        jQuery('#modalUpdateDataQueryBenevol').find('.loaderData').hide();
        jQuery('#modalUpdateDataQueryBenevol').find('.warningData').hide();
        // clean champs de saisi
        jQuery('#modalUpdateDataQueryBenevol').find('input[type=text]').val('');
        jQuery('#modalUpdateDataQueryBenevol').find('textarea').val('');
        jQuery('#modalUpdateDataQueryBenevol').find('input:radio').prop("checked", false);
        jQuery('#modalUpdateDataQueryBenevol').find('input:checkbox').prop("checked", false);
        jQuery('#modalUpdateDataQueryBenevol').find('select').val('');
        //appel de la fenete + bind
        jQuery('#modalUpdateDataQueryBenevol').modal('toggle');
        jQuery('#formUpdateDataBenevole').hide();
        jQuery('#modalUpdateDataQueryBenevol').find('.modal-footer').hide();
        
        jQuery('#modalUpdateDataQueryBenevol').find('.zoneQuery').empty();
        // chargement des données
        jQuery('#modalUpdateDataQueryBenevol').find('.loaderData').fadeIn();
        jQuery.post(
            ajaxurl,
            {
                action: 'getHTMLInputCustomQuestion', //'getQueryCustom',
                idBenevole: idBenevole,
                idEvent: idEvent,
                idPeriode : idPeriode,
            },
            function(output){
                jQuery('#modalUpdateDataQueryBenevol').find('.zoneQuery').empty();
                if ( output!=null && output != "" ){
                    jQuery('#modalUpdateDataQueryBenevol').find('.zoneQuery').append(output);
                    /*
                    data = JSON.parse(output);

                    // Recherche des reponses aux question personnalisés
                    //-------------------------------------------------------
                    if ( data.customQuery != null){
                        __tabCustomQuery = data.customQuery;
                        data.customQuery.forEach (query => {
                            if (query.query_value != null){
                                let q = null;
                                // type
                                switch (parseInt(query.type)) {
                                    case 1: // Zone libre 1 ligne
                                        // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                        q = jQuery('[name="q_'+query.id+'"]');
                                        if ( q ){
                                            q.val(query.query_value);
                                        }
                                        break;
                                    case 2: // Zone libre multi ligne
                                        // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                        q = jQuery('[name="q_'+query.id+'"]');
                                        if ( q ){
                                            q.val(query.query_value);
                                        }
                                        break;
                                    case 3: // select
                                        // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                        q = jQuery('[name="q_'+query.id+'"]');
                                        if ( q ){
                                            q.val(query.query_value);
                                        }
                                        break;
                                    case 4: // radio
                                        let nameRadio = '#q_'+query.id+'-'+query.query_value;
                                        // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                        q = jQuery(nameRadio);
                                        if ( q ){
                                            q.prop("checked", true);
                                        }
                                        break;
                                    case 5: // Case à cocher
                                        let list_value_checked = query.query_value.split(",");
                                        list_value_checked.forEach (val => {
                                            let nameCB = '#q_'+query.id+'-'+val;
                                            // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                            q = jQuery(nameCB);
                                            if ( q ){
                                                q.prop("checked", true);
                                            }
                                        });
                                        break;
                                    case 6: // Date
                                        // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                        q = jQuery('[name="q_'+query.id+'"]');
                                        if ( q ){
                                            q.val(query.query_value);
                                        }
                                        break;
                    
                                    case 7: // Number
                                        // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                        q = jQuery('[name="q_'+query.id+'"]');
                                        if ( q ){
                                            q.val(query.query_value);
                                        }
                                        break;
                                
                                    default:
                                        break;
                                }
                            }
                        });
                    }*/
                    jQuery('#formUpdateDataBenevole').fadeIn();
                    jQuery('#modalUpdateDataQueryBenevol').find('.modal-footer').fadeIn();
                }
                
                jQuery('#modalUpdateDataQueryBenevol').find('.loaderData').fadeOut();
            }
        );


        // Envoie des données
        jQuery("#btnValidateUpdateData").unbind( "click" );		// reset du click pour la persistence
        jQuery("#btnValidateUpdateData").click(function() {
            jQuery('#modalUpdateDataQueryBenevol').find('.warningData').hide();
            jQuery('#modalUpdateDataQueryBenevol').find('.loaderData').show();
            jQuery('#formUpdateDataBenevole').fadeOut();
            jQuery('#modalUpdateDataQueryBenevol').find('.modal-footer').fadeOut();


            // chargement des données en mémoire
            jQuery.post(
                ajaxurl,
                {
                    action: 'getQueryCustom',
                    idBenevole: idBenevole,
                    idEvent: idEvent,
                    idPeriode : idPeriode,
                },
                function(output){
                    if ( output!=null && output != "" ){
                        let dataQuery = JSON.parse(output);

                        // Recherche des reponses aux question personnalisés
                        //-------------------------------------------------------
                        if ( dataQuery.customQuery != null){
                            let __tabCustomQuery = null; 
                            __tabCustomQuery = dataQuery.customQuery;

            
                            let data = new FormData();
                            data.append('action',"updateQueryCustom");
                            data.append('idBenevole', idBenevole);
                            data.append('idEvent', idEvent);
                            data.append('idPeriode', idPeriode);
                            // formatage des reponses aux question personnalisés
                            //-------------------------------------------------------
                            if ( __tabCustomQuery != null){
                                for (i = 0; i < __tabCustomQuery.length; i++) {
                                    let query = __tabCustomQuery[i];
                                    switch (parseInt(query.type)) {
                                        case 1: // Zone libre 1 ligne
                                            data.append('q_'+query.id, jQuery('[name="q_'+query.id+'"]').val());
                                            break;
                                        case 2: // Zone libre multi ligne
                                            data.append('q_'+query.id, jQuery('[name="q_'+query.id+'"]').val());
                                            break;
                                        case 3: // select
                                            data.append('q_'+query.id, jQuery('[name="q_'+query.id+'"]').val());
                                            break;
                                        case 4: // radio
                                            let vR = jQuery('[name="q_'+query.id+'"]:checked').val();
                                            if ( vR == undefined) vR = "";
                                            data.append('q_'+query.id, vR);
                                            break;
                                        case 5: // Case à cocher
                                            let v =  jQuery('[name="q_'+query.id+'[]"]:checked').map(function () {   // get de tout les valeurs input hidden
                                                return this.value; // $(this).val()
                                            }).get();
                                            data.append('q_'+query.id, v);
                                            break;
                                        case 6: // Date
                                            data.append('q_'+query.id, jQuery('[name="q_'+query.id+'"]').val());
                                            break;
                                    
                                        case 7: // Number
                                            data.append('q_'+query.id, jQuery('[name="q_'+query.id+'"]').val());
                                            break;
                                        default:
                                            break;
                                    }
                                }
                            }
                
                            // envoie des reponses aux question personnalisés
                            //-------------------------------------------------------
                            jQuery.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                contentType: false,
                                processData: false,
                                data: data,
                                mimeType: 'multipart/form-data',    //Property added in 1.5.1
                                /*contentType: 'multipart/form-data', 
                                //Before 1.5.1 you had to do this:
                                beforeSend: function (x) {
                                    if (x && x.overrideMimeType) {
                                        x.overrideMimeType("multipart/form-data");
                                    }
                                },*/
                                // Now you should be able to do this:
                                //dataType: 'json',
                                success: function(output){
                                    if (output > 0 ){
                                        jQuery('#modalUpdateDataQueryBenevol').modal('hide');
                                        if (isManager){
                                            getFicheBenevoleForManager(output, idEvent, idPeriode);
                                        }
                                        else{
                                            getQueryCustomBenevole(idBenevole, idEvent, idPeriode);
                                        }
                                        returnToUpdateDB(output);
                                    }
                                    else{
                                        jQuery('#modalUpdateDataQueryBenevol').find('.loaderData').hide();
                                        jQuery('#modalUpdateDataQueryBenevol').find('.warningData').show();
                                        jQuery('#formUpdateDataBenevole').fadeIn();
                                        jQuery('#modalUpdateDataQueryBenevol').find('.modal-footer').fadeIn();
                                    }
                                },
                                error: function(errorThrown){
                                  console.log(errorThrown.statusText);
                                } 
                            });





                        }
                    }
                }
            );

        });
    }
}




/**
 * affiche la bar du titre + boutons de sauvegarde de toutes les affectations de l'agenda du benevole
 * en double chez Admin_ficheBenevole.js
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


function changePeriodeOnMyPlanning(eltOption, idBenevole){
    //waitingToUpdateDB(); 
    let idEvent = jQuery(eltOption).data("ide");
    let idPeriode = jQuery(eltOption).val();

    findDataById('editCalendarByUser', idBenevole, idEvent, idPeriode);
    getQueryCustomBenevole(idBenevole, idEvent, idPeriode);
	updateToolbarAgendaParPeriode(idBenevole, idEvent, idPeriode);
}



/**
 * appeler dans le fichier admin_ficheBenevole.php
 * met a jour le planning
 * @param userId: l'agenda du user
 * @param idEvent: de l'event
 * @param en JQuery : newListPlanningId: le nouvelle id
 */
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
                if (output != ""){
                    //updateToolbarAgenda(userId, idEvent);
                    returnToUpdateDB(output);
                }
            }
        );
    }
}





/**
 * supprime le user
 * mode: 0 : gestionnaire, sinon c'est le user courant
 * btn : le bouton du dom HTML qui a appelé la fonction, pour ainsi le mettre à jour

function deleteUserConfirmer(mode="", userId){
    if(userId !=null ){
        jQuery('#modalDeleteBenevole').modal('toggle');
        jQuery("#btnDeleteBenevole").unbind( "click" );		// reset du click pour la persistence
        jQuery("#btnDeleteBenevole").click(function() {
            waitingToUpdateDB();
            jQuery('#modalDeleteBenevole').modal('hide');
            jQuery.post(
                ajaxurl,
                {
                    'action': 'deteleBenevole',
                    idbenevole: userId
                },
                function(output){
                    if (mode ==""){
                        returnToUpdateDB(output);
                        // si Update OK on recharge
                        reset_admin_ficheBenevole();
                    }
                    else{
                        window.location = '/';
                    }
                }
            );
        });
    }
}
 */




/**
 * ancien fonction qui changer d'icone pour valider / pas valider
 * et aussi met à jour la validier d'un benevole dans la BDD
 * <img style="cursor:pointer" src="'.get_stylesheet_directory_uri() . '/assets/images/noPrint.png" onclick="updateIsValidate(%s, this);"/>
 * @param {*} userId 
 * @param {*} idEvent 
 * @param {*} idPeriode 
 * @param {*} v_isValidate 
 */
 function updateIsValidate(userId, idEvent, idPeriode, v_isValidate){
    if (userId != null && v_isValidate != null){
        waitingToUpdateDB();
        jQuery('#rowTitleBtnSave').empty(); 
        jQuery('#loaderToolbarUser').removeClass("invisible hidden"); 
        //var v_isValidate = (jQuery("#cbIsPrint").is(':checked') ? 0 : 1); // on inverse le resultat pour la BDD
        //var v_isValidate = currentSrc.lastIndexOf("nok_icon.png") > 0 ? 1 : 0;
        jQuery.post(
            ajaxurl,
            {
                action  : 'BDD_updateBenevoleIsValidate',
                idUser  : userId,
                idEvent : idEvent,
                idPeriode : idPeriode,
                isValidate: v_isValidate,
            },
            function(output){
                updateToolbarAgendaParPeriode(userId, idEvent, idPeriode, false, false);
                if ( jQuery("#imgValidate-"+userId).length){	
                    var currentSrc = jQuery("#imgValidate-"+userId).attr("src");
                    var path = currentSrc.substring(0, currentSrc.lastIndexOf("/"));
                    //console.log(v_isValidate+" "+path);
                    if (v_isValidate == 1){		// on a imprimer
                        jQuery("#imgValidate-"+userId).attr("src", path+"/ok_icon.png").fadeIn(400);
                    }
                    else{
                        jQuery("#imgValidate-"+userId).attr("src", path+"/nok_icon.png").fadeIn(400);
                    }
                }
                //reset_admin_ficheBenevole(userId);
                returnToUpdateDB(output);
            }
        );
    }
}



/**
 * ancien fonction qui changer d'icone pour valider / pas valider
 * et aussi met à jour la validier d'un benevole dans la BDD
 * <img style="cursor:pointer" src="'.get_stylesheet_directory_uri() . '/assets/images/noPrint.png" onclick="updateIsValidate(%s, this);"/>
 * @param {*} userId 
 * @param {*} idEvent 
 * @param {*} idPeriode 
 * @param {*} v_isValidate 
 */
function updateFicheInscIsLu(userId, idEvent, idPeriode, v_isValidate){
    if (userId != null && idEvent != null && idPeriode != null && v_isValidate != null){
        waitingToUpdateDB();
        //jQuery('#rowTitleBtnSave').empty(); 
        //jQuery('#loaderToolbarUser').removeClass("invisible hidden"); 
        //var v_isValidate = (jQuery("#cbIsPrint").is(':checked') ? 0 : 1); // on inverse le resultat pour la BDD
        //var v_isValidate = currentSrc.lastIndexOf("nok_icon.png") > 0 ? 1 : 0;
        jQuery.post(
            ajaxurl,
            {
                action          : 'BDD_updateFicheInscIsLu',
                idUser          : userId,
                idEvent         : idEvent,
                idPeriode       : idPeriode,
                isValidate      : v_isValidate,
            },
            function(output){
                //updateToolbarAgendaParPeriode(userId, idEvent, idPeriode, false);
                let elt1 = jQuery("li[data-id='" + userId + "']");
                if ( elt1 ){
                    if (v_isValidate == 1){	
                        (elt1).addClass("fw-bold");
                    }
                    else{
                        (elt1).removeClass("fw-bold");
                    }
                }
                returnToUpdateDB(output);
            }
        );
    }
}



/**
 * ancien fonction qui changer d'icone pour valider / pas valider si BENEvOLe pour urssaf
 * et aussi met à jour la validier d'un benevole dans la BDD
 * @param {*} userId 
 * @param {*} idEvent 
 * @param {*} idPeriode 
 * @param {*} v_isValidate 
 */
function updateFicheInsIsBeneUrssaf(userId, idEvent, idPeriode, v_isValidate){
    if (userId != null && idEvent != null && idPeriode != null && v_isValidate != null){
        waitingToUpdateDB();
        //jQuery('#rowTitleBtnSave').empty(); 
        //jQuery('#loaderToolbarUser').removeClass("invisible hidden"); 
        //var v_isValidate = (jQuery("#cbIsPrint").is(':checked') ? 0 : 1); // on inverse le resultat pour la BDD
        //var v_isValidate = currentSrc.lastIndexOf("nok_icon.png") > 0 ? 1 : 0;
        jQuery.post(
            ajaxurl,
            {
                action          : 'BDD_updateFicheInscIsBenevoleURSSAF',
                idUser          : userId,
                idEvent         : idEvent,
                idPeriode       : idPeriode,
                isValidate      : v_isValidate,
            },
            function(output){
                returnToUpdateDB(output);
            }
        );
    }
}



/**
 * affiche la modal pour faire valider le droit à l'image
 * @param {*} idEvent 
 * @param {*} idPeriode 
 */
function showModalDroitImage(idEvent, idPeriode){
    jQuery("#loaderSendSign").removeClass('hidden');
    jQuery("#modalDroitImage").modal('toggle');
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : "getHTMLDroitImage",
            ide         : idEvent,
            idp         : idPeriode,
        },
        success: function(output){
            jQuery("#loaderSendSign").addClass('hidden');
            jQuery("#modalDroitImage").find('.modal-body').html(output);
        },
        error: function(errorThrown){
            jQuery("#loaderSendSign").addClass('hidden');
            jQuery("#modalDroitImage").modal('toggle');
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        }
    });
}



function noDisplayDIByUser(statparam){
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : "noDisplayDIByUser",
            idEvent     : ft_getURLIdEvent() ,
            idPeriode   : jQuery("#selectPeriode option:first").val(),
            stat        : statparam,
        },
        success: function(output){
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        }
    });
}





/**
 * envoie la certif en BDD 
 * @param {*} idEventPeriode 
 */
function sendCertif(idEventPeriode){
    jQuery('#alertFixBDDError').hide();
    jQuery('#loaderSendCertif').removeClass('hidden');
    jQuery('#certif_date').addClass('hidden');
    jQuery('#divCheckboxEdit').addClass('hidden');
    jQuery('#csEdit').click();
    
    let user_adresse= jQuery('#user_adresse').val();
    let user_cp 	= jQuery('#user_cp').val();
    let user_ville 	= jQuery('#user_ville').val();
    let date_naiss 	= jQuery('#date_naiss').val();
    let ville_naiss = jQuery('#ville_naiss').val();
    let nationalite = jQuery('#nationalite').val();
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
    let time_send  = ft_getTime();

    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : "BDD_Certification",
            ide         : ft_getURLIdEvent(),
            idp         : idEventPeriode,
            user_adresse: user_adresse,
            user_cp     : user_cp,
            user_ville  : user_ville,
            date_naiss  : date_naiss,
            ville_naiss : ville_naiss,
            nationalite : nationalite,
            date_start  : date_start,
            date_end    : date_end,
            supplement  : supplement,
            qt_hebdo    : qt_hebdo,
            qt_tt       : qt_tt,
            time_send   : time_send,
        },
        success: function(output){
            let ret = parseInt(output);
            jQuery('#loaderSendCertif').addClass('hidden');
            jQuery('#certif_date').removeClass('hidden');
            jQuery('#divCheckboxEdit').removeClass('hidden');
            jQuery('#certif_date').html();
            if( ret < 0 ){
            }
            else{
                jQuery('#certif_date').html("Envoyée");
                jQuery('#certif_code').html(output);
                jQuery('#certif_code').removeClass();
                jQuery('#certif_code').addClass("badge text-bg-secondary");
                jQuery('#linkPDFCertifPerso').html('<span><i class="fas fa-file-pdf"></i> Personnalisée</span>');
                
            }
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        }
    });
}
