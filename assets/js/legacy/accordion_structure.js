jQuery(document).ready(function($) {
    jQuery("#accordionStructFormEdition").addClass("hidden");
    
    jQuery('#modalUpdateDescEdition').on('hide.bs.modal', function () {
    // on sauvegarde dans la textarea et on détruit l'éditeur
        removeDescEditor('periodeDesc');
    });
});


function resetAccordionStructure(){
    resetDescEdition();
    resetSelecteurDay();
    resetSelecteurQuery();
    resetPictureEdition();
    resetDocEdition();
    resetConfigEdition();
    jQuery("#accordionStructFormEdition").removeClass("hidden");
}



function resetDescEdition(){
    jQuery('#loaderDesc').removeClass('hidden');
    jQuery('#descEdition').empty();
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action    : 'getDescPeriode',
            idEvent   : ft_getURLIdEvent(),
            idPeriode : getElementActive("#lEditions")[0],
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            resetZoneVisuForm("#txtwelcome");
            if ( output ){
                jQuery('#descEdition').append(output);
                removeDescEditor('periodeDesc');
            }
            // dans tous les cas on cache le loader
            jQuery('#loaderDesc').addClass('hidden');
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            jQuery('#loaderDesc').addClass('hidden');
            returnToUpdateDB(-1);
        } 
    });
}


function resetSelecteurDay(){
    jQuery("#btnShowModalAddDay").attr("disabled", true);
    jQuery("#listDay").empty();
    jQuery('#loaderDay').removeClass('hidden');
    jQuery.post(
        ajaxurl,
        {
            action  : 'getDayConfig',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
        },
        function(output){
            resetZoneVisuForm("#calendar");
            selecteurOnEnable("#lEditions");
            let ret = parseInt(output);
            jQuery('#loaderDay').addClass('hidden');
            if (output != ''){
                jQuery("#listDay").empty();
                jQuery("#listDay").append(output);
            }
            if (getElementActive("#lEditions", false)[0].closed  == ""){
                jQuery("#btnShowModalAddDay").attr("disabled", false);
            }
            returnToUpdateDB(ret);
        }
    );
}


function resetSelecteurQuery(){
    jQuery("#btnShowModalAddQuery").attr("disabled", true);
    jQuery("#listQuery").empty();
    jQuery('#loaderQuery').removeClass('hidden');
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : 'BDD_R_getQueryConfig',
            idEvent : ft_getURLIdEvent(),
            idPeriode : getElementActive("#lEditions")[0],
        },
        // Now you should be able to do this:
        //dataType: 'json',w
        success: function(output){
            resetZoneVisuForm("#query");
            jQuery('#loaderQuery').addClass('hidden');
            let ret = parseInt(output);
            if (output != ''){
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                }
                else{
                    jQuery("#listQuery").empty();
                    jQuery("#listQuery").append(output);
                }
            }
            if (getElementActive("#lEditions", false)[0].closed == ""){
                jQuery("#btnShowModalAddQuery").attr("disabled", false);
            }
            returnToUpdateDB(ret);
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            jQuery('#loaderQuery').addClass('hidden');
            if (getElementActive("#lEditions", false)[0].closed == ""){
                jQuery("#btnShowModalAddQuery").attr("disabled", false);
            }
            returnToUpdateDB(-1);
        } 
    });
}





 /**
  * mise a jour de la desc juste pour une édition
  * @param {*} idP : periode
  */
 function ModalUpdateDescEdition(){
    jQuery('#modalUpdateDescEdition').find('.loaderData').removeClass('hidden');
    jQuery('#modalUpdateDescEdition').find('.warningData').hide();
    jQuery('#modalUpdateDescEdition').find('.modal-footer').hide();
    jQuery('#formUpdateDescEdition').hide();
    jQuery('#formUpdateDescEdition').find('#periodeDesc').html("");
    jQuery('#modalUpdateDescEdition').modal('toggle');

    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action    : 'getDescPeriode',
            idEvent   : ft_getURLIdEvent(),
            idPeriode : getElementActive("#lEditions")[0],
            forTextare : true,
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            if ( output != -1 ){
                jQuery('#formUpdateDescEdition').find('#periodeDesc').html(output);
                initDescEditor("periodeDesc");
                jQuery('#formUpdateDescEdition').show();
                jQuery('#modalUpdateDescEdition').find('.modal-footer').show();
            }
            else{
                jQuery('#modalUpdateDescEdition').find('.warningData').show();
            }
            // dans tous les cas on cache le loader
            jQuery('#modalUpdateDescEdition').find('.loaderData').addClass('hidden');
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            jQuery('#modalUpdateDescEdition').find('.loaderData').addClass('hidden');
            jQuery('#modalEditEdition').find('.warningData').show();
            returnToUpdateDB(-1);
        } 
    });

    // BOUTON VALIDER
    //-----------------------------------------
    jQuery("#btnUpdateDescEditionConfirm").unbind( "click" );		// reset du click pour la persistence
    jQuery('#btnUpdateDescEditionConfirm').click(function() {
        waitingToUpdateDB();
        jQuery('#modalUpdateDescEdition').find('.loaderData').removeClass('hidden');
        jQuery('#modalUpdateDescEdition').find('.warningData').hide();
        jQuery('#modalUpdateDescEdition').find('.modal-footer').hide();
        jQuery('#formUpdateDescEdition').hide();
        let periodeDesc = jQuery('#formUpdateDescEdition').find('textarea[name="periodeDesc"]').val();
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action    : 'BDD_updateDescPeriode',
                idEvent   : ft_getURLIdEvent(),
                idPeriode : getElementActive("#lEditions")[0],
                periodeDesc : periodeDesc,
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                if ( output ){ 
                    resetDescEdition();
                    jQuery('#modalUpdateDescEdition').modal('toggle');
                }
                else{
                    jQuery('#modalUpdateDescEdition').find('.warningData').show();
                    jQuery('#formUpdateDescEdition').show();
                }
                // dans tous les cas on cache le loader
                jQuery('#modalUpdateDescEdition').find('.loaderData').addClass('hidden');
                returnToUpdateDB(output);
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#modalUpdateDescEdition').find('.loaderData').addClass('hidden');
                jQuery('#modalEditEdition').find('.warningData').show();
                returnToUpdateDB(-1);
            } 
        });
    });
 }



// Fonction pour envoyer l'image via AJAX
function savePicture(idDoc=null) {
    jQuery('#loaderImageErreur').addClass("hidden");
    jQuery('#loaderImage').removeClass('hidden');
    jQuery("#btnSavePicture").attr("disabled", true);

    // envoie des données
    //-------------------------------------------------------
    let data = new FormData();
    data.append('action', 'BDD_CUD_Document');
    data.append('id', idDoc);
    data.append('idEvent', ft_getURLIdEvent());
    data.append('idPeriode', getElementActive("#lEditions")[0]);
    data.append('picture_display', 1);
    // Si nouveau fichier ==> on import
    if (idDoc == null){
        const fileInput = document.getElementById('edition_pic');
        const file = fileInput.files[0];

        if (!file) {
            document.getElementById('alertImage').classList.remove('hidden');
            document.getElementById('alertImage').innerText = 'Veuillez sélectionner une image.';
            return;
        }

        // Vérification de la taille du fichier (5 Mo max)
        if (file.size > 5 * 1024 * 1024) {
            document.getElementById('alertImage').classList.remove('hidden');
            document.getElementById('alertImage').innerText = 'La taille de l\'image ne doit pas dépasser 5 Mo.';
            return;
        }

        let edition_pic = jQuery('#edition_pic');
        if( edition_pic[0] ){
            let file = edition_pic[0].files[0];
            data.append('docperiode',file);
        }
    }
    else{
        jQuery("#img_edition_pic").attr("src", '');
    }
    // lajax
    jQuery.ajax({
        url: ajaxurl,
        contentType: false,
        processData: false,
        mimeType: 'multipart/form-data',    //Property added in 1.5.1
        type: 'POST',
        data: data,
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            // resetZoneVisuForm("#doc");
            let ret = parseInt(jQuery.parseJSON(output).data.statu);
            if (ret >=0 ){
            }
            else{
                jQuery('#loaderImageErreur').removeClass("hidden");
            }
            returnToUpdateDB(ret);
            resetPictureEdition();
            jQuery('#edition_pic').val(null);
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
            jQuery("#edition_pic").val();
            resetPictureEdition();
        }
    });
}

function resetPictureEdition(){
    jQuery('#loaderImageErreur').addClass("hidden");
    jQuery('#loaderImage').removeClass('hidden');
    jQuery("#btnSavePicture").attr("disabled", true);
    resetZoneVisuForm();
    
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_R_getDocConfig',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            get_picture : 1,
        },
        function(output){
            jQuery('#loaderImage').addClass("hidden");
            let ret = parseInt(output.data.statu);
            if (output != ''){
                jQuery("#img_edition_pic").attr("src", output.data.message);
            }
            if (getElementActive("#lEditions", false)[0].closed == ""){
                jQuery("#btnSavePicture").attr("disabled", false);
            }
            returnToUpdateDB(ret);
        }
    );
}


 

/**
 * envoie un fichier pour l'edition
 */
function uploadFile(idDoc=null){
    jQuery('#loaderDocErreur').addClass("hidden");
    jQuery('#loaderDoc').removeClass('hidden');
    jQuery("#btnShowModalAddDoc").attr("disabled", true);
    

    // envoie des données
    //-------------------------------------------------------
    let data = new FormData();
    data.append('action', 'BDD_CUD_Document');
    data.append('id', idDoc);
    data.append('idEvent', ft_getURLIdEvent());
    data.append('idPeriode', getElementActive("#lEditions")[0]);
    // Si nouveau fichier ==> on import
    if (idDoc == null){
        let docperiode = jQuery('#docperiode');
        if( docperiode[0] ){
            let file = docperiode[0].files[0];
            // Vérification du fichier
            if (!file) {
                document.getElementById('alertImage').classList.remove('hidden');
                document.getElementById('alertImage').innerText = 'Veuillez sélectionner un fichier.';
                return;
            }

            // Vérification de la taille du fichier (5 Mo max)
            if (file.size > 5 * 1024 * 1024) {
                document.getElementById('alertImage').classList.remove('hidden');
                document.getElementById('alertImage').innerText = 'La taille de l\'image ne doit pas dépasser 5 Mo.';
                return;
            }
            data.append('docperiode',file);
        }
    }
    // Si nouveau fichier ==> on supprime
    else if (idDoc < 0){
        jQuery("#listDoc").empty();
    }
    // lajax
    jQuery.ajax({
        url: ajaxurl,
        contentType: false,
        processData: false,
        mimeType: 'multipart/form-data',    //Property added in 1.5.1
        type: 'POST',
        data: data,
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            resetZoneVisuForm("#doc");
            let ret = parseInt(output.data.statu);
            /*if (ret >=0 ){
            }
            else{
                jQuery('#loaderDocErreur').removeClass("hidden");
            }*/
            jQuery('#loaderDoc').addClass('hidden');
            returnToUpdateDB(ret);
            resetDocEdition();
            jQuery('#docperiode').val(null);
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
            jQuery("#docperiode").val();
            jQuery('#loaderDocErreur').removeClass("hidden");
            jQuery('#loaderDoc').addClass('hidden');
            resetDocEdition();
        } 
    });
}



function resetDocEdition(){
    jQuery('#loaderDocErreur').addClass("hidden");
    jQuery("#btnShowModalAddDoc").attr("disabled", true);
    jQuery('#docperiode').val(null);
    jQuery("#listDoc").empty();
    resetZoneVisuForm();
    
    jQuery('#loaderDoc').removeClass('hidden');
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_R_getDocConfig',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
        },
        function(output){
            let ret = parseInt(output.data.statu);
            jQuery('#loaderDoc').addClass('hidden');
            if (output.data != ''){
                jQuery("#listDoc").empty();
                jQuery("#listDoc").append(output.data.message);
            }
            if (getElementActive("#lEditions", false)[0].closed == ""){
                jQuery("#btnShowModalAddDoc").attr("disabled", false);
            }
            returnToUpdateDB(ret);
        }
    );
}


/*
=============================================================================
                    fct traitement sur les Day
=============================================================================
*/




/**
 * 
 * @param {*} stat 
 */
function changeNameDay(stat){
    if (stat == true){
        //jQuery('#nameDay').removeClass('disabled');
        jQuery('#nameDay').attr("disabled", false);
        jQuery('#nameDay').prop('disabled', false);
    }
    else{
        //jQuery('#nameDay').addClass('disabled');
        jQuery('#nameDay').attr("disabled", true);
        jQuery('#nameDay').prop('disabled', true);
    }
}



/**
 * modifie ou ajoute un jour
 * @param : idDay
 */
function  displayModalEditAddDay(idDay=null){
    // clean champs de saisi
    jQuery('#modalAddUpdateDay').find('input').val('');
    let now = new Date();
    let day = ("0" + now.getDate()).slice(-2);
    let month = ("0" + (now.getMonth() + 1)).slice(-2);
    let today = now.getFullYear()+"-"+(month)+"-"+(day) ;
    jQuery('#modalAddUpdateDay').find('input[name="dateDay"]').val(today);
    jQuery('#nameDay').val( today );
    jQuery('#cp-component').colorpicker('setValue', "#269faf");
    //jQuery('#yesIsRace').parent().removeClass("active fw-bold");
    //jQuery('#noIsRace').parent().addClass("active fw-bold");
    //jQuery('#isNoVisibleDay').parent().removeClass("active fw-bold");
    //jQuery('#isVisibleDay').parent().addClass("active fw-bold");
    jQuery('#isVisibleDay').attr('checked', '');


    jQuery('#cbCustomName').attr("checked", false);
    jQuery('#nameDay').attr("disabled", true);
    jQuery('#nameDay').prop('disabled', true);
    //appel de la fenetre + bind
    jQuery('#modalAddUpdateDay .modal-title').html("Ajout d'un jour");
    jQuery('#modalAddUpdateDay').modal('toggle');


    // chargement des données pour un update
    // --------------------------------------------
    if (idDay > 0){
        jQuery('#modalAddUpdateDay .modal-title').html("Mise à jour d'un jour");
        let lu = jQuery('#listDay').find("li[data-id="+idDay+"]");
        jQuery('#modalAddUpdateDay').find('input[name="id"]').val(lu.data("id"));
        jQuery('#modalAddUpdateDay').find('input[name="nameDay"]').val(lu.data("name"));
        jQuery('#modalAddUpdateDay').find('input[name="colorDay"]').val(lu.data("colorDay"));
        jQuery('#cp-component').colorpicker('setValue', lu.data("colorDay"));
        jQuery('#modalAddUpdateDay').find('input[name="dateDay"]').val(lu.data("dateDay"));
        
        /*jQuery('#modalAddUpdateDay').find('input[name="isRace"]').val(lu.data("event"));
        if (lu.data("event") == 0){ //non  
            //jQuery('#NoRunWalk').attr('checked',true); Ne fonctionne pas
            jQuery('#yesIsRace').parent().removeClass("active fw-bold");
            jQuery('#noIsRace').parent().addClass("active fw-bold");
        }
        else{
            jQuery('#yesIsRace').parent().addClass("active fw-bold");
            jQuery('#noIsRace').parent().removeClass("active fw-bold");
        }*/
        //visible
        if (lu.data("isVisible") == 0){ /*non*/  
            //jQuery('#isVisibleDay').parent().removeClass("active fw-bold");
            //jQuery('#isNoVisibleDay').parent().addClass("active fw-bold");
            jQuery('#isVisibleDay').removeAttr('checked');
        }
        else{
            //jQuery('#isVisibleDay').parent().addClass("active fw-bold");
            //jQuery('#isNoVisibleDay').parent().removeClass("active fw-bold");
            jQuery('#isVisibleDay').attr('checked', '');
        }
        
    }
    
    // Envoie des données
    // --------------------------------------------
    jQuery("#btnValidateDay").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnValidateDay").click(function() {
        jQuery('#modalAddUpdateDay').modal('hide');
        jQuery("#listDay").empty();
        jQuery('#loaderDay').removeClass('hidden');

        //let isRace = (jQuery('#noIsRace').parent().hasClass("active") ? "0" : "1");
        let isVisible = Number(jQuery('#isVisibleDay').is(':checked')); //(jQuery('#isNoVisibleDay').parent().hasClass("active") ? "0" : "1");
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action  : 'BDD_CUD_DayConfig',
                idEvent : ft_getURLIdEvent(),
                idPeriode : getElementActive("#lEditions")[0],
                id      : idDay,
                name    : jQuery('#modalAddUpdateDay').find('input[name="nameDay"]').val(),
                dateDay : jQuery('#modalAddUpdateDay').find('input[name="dateDay"]').val(),
                //isEvent : isRace,
                colorDay: jQuery('#modalAddUpdateDay').find('input[name="colorDay"]').val(),
                isVisible : isVisible,
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                let ret = parseInt(output);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                }
                resetSelecteurDay();
                returnToUpdateDB(ret);
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                returnToUpdateDB(-1);
            } 
        });

    });
}


/**
 * modifie ou ajoute un jour
 * @param : idDay
 */
 function deleteDay(idDay){
    jQuery('#modalDeleteDay').modal('toggle');
    jQuery("#btnDeleteDayConfirm").unbind( "click" );		// reset du click pour la persistence
    jQuery('#btnDeleteDayConfirm').click(function() {
        jQuery('#modalDeleteDay').modal('hide');
        jQuery("#listDay").empty();
        jQuery('#loaderDay').removeClass('hidden');
        jQuery.post(
            ajaxurl,
            {
                action  : 'BDD_CUD_DayConfig',
                idEvent : ft_getURLIdEvent(),
                id      : idDay*-1
            },
            function(output){
                resetSelecteurDay();
                returnToUpdateDB(output);
            }
        );
    });
 }

 
	
/*
=============================================================================
                    fct traitement sur les  QUESTION
=============================================================================
*/

/**
 * modifie ou ajoute une question
 * @param {*} btn 
 * @param {*} idQ 
 */
function editAddQuestion(btn, idQ=null){
    // clean champs de saisi
    // --------------------------------------------
    jQuery('#modalAddUpdateQuestion').find('input').val('');
    jQuery('#modalAddUpdateQuestion').find('[name="comment"]').val('');
    jQuery('#typeQuestion').val(1);
    jQuery('#listValue').val("Valeur 1\nValeur2\n...");
    jQuery('#zoneValues').addClass("invisible");
    jQuery('#zoneVisu').empty();
    // bouton ACTIF
    //jQuery('#isActif').parent().addClass("active fw-bold");
    //jQuery('#isNoActif').parent().removeClass("active fw-bold");
    jQuery('#isActif').attr('checked', '');
    // bouton REQUIS
    //jQuery('#isRequis').parent().removeClass("active fw-bold");
    //jQuery('#isNoRequis').parent().addClass("active fw-bold");
    jQuery('#isRequis').removeAttr('checked');

    //appel de la fenetre + bind
    jQuery('#modalAddUpdateQuestion .modal-title').html("Ajout d'une question");
    jQuery('#modalAddUpdateQuestion').modal('toggle');


    // chargement des données pour un update
    // --------------------------------------------
    if (idQ > 0){
        jQuery('#modalAddUpdateQuestion .modal-title').html("Mise à jour d'une question");
        let lu = jQuery(btn).parent().parent();
        jQuery('#modalAddUpdateQuestion').find('[name="labelQ"]').val(lu.data("label"));
        jQuery('#modalAddUpdateQuestion').find('[name="labelQ_sumup"]').val(lu.data("label-sumup"));
        jQuery('#modalAddUpdateQuestion').find('[name="comment"]').val(lu.data("comment"));
        jQuery('#typeQuestion').val(lu.data("type"));
        let vals = lu.data("list-value");
        if (vals){
            vals = vals.replaceAll("\\n", "\n");
        }
        jQuery('#listValue').val(vals);
        
        // gestion du bouton ACTIF
        if (lu.data("statut") == "0"){ // est actif
            //jQuery('#NoRunWalk').attr('checked',true); Ne fonctionne pas
            //jQuery('#isActif').parent().addClass("active fw-bold");
            //jQuery('#isNoActif').parent().removeClass("active fw-bold");
            jQuery('#isActif').attr('checked', '');
        }
        else{
            //jQuery('#isActif').parent().removeClass("active fw-bold");
            //jQuery('#isNoActif').parent().addClass("active fw-bold");
            jQuery('#isActif').removeAttr('checked');
        }

        // gestion du bouton REQUIS
        if (lu.data("requis") == "1"){ // est requis
            //jQuery('#isRequis').parent().addClass("active fw-bold");
            //jQuery('#isNoRequis').parent().removeClass("active fw-bold");
            jQuery('#isRequis').attr('checked', '');
        }
        else{
            //jQuery('#isRequis').parent().removeClass("active fw-bold");
            //jQuery('#isNoRequis').parent().addClass("active fw-bold");
            jQuery('#isRequis').removeAttr('checked');
        }

        displayQuestionValues( lu.data("type") );
        displayQuestion();
    }
    

    // Envoie des données
    // --------------------------------------------
    jQuery("#btnValidateQuestion").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnValidateQuestion").click(function() {
        jQuery('#modalAddUpdateQuestion').modal('hide');
        jQuery("#listQuery").empty();
        jQuery('#loaderQuery').removeClass('hidden');

        let isActif = Number(!jQuery('#isActif').is(':checked'));  //(jQuery('#isActif').parent().hasClass("active") ? 0 : 1);
        let requis  = Number(jQuery('#isRequis').is(':checked')); //(jQuery('#isRequis').parent().hasClass("active") ? 1 : 0);

        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action      : 'BDD_CUD_Query',
                idEvent     : ft_getURLIdEvent(),
                idPeriode   : getElementActive("#lEditions")[0],
                id          : idQ,
                label       : jQuery('#modalAddUpdateQuestion').find('[name="labelQ"]').val(),
                label_sumup : jQuery('#modalAddUpdateQuestion').find('[name="labelQ_sumup"]').val(),
                comment     : jQuery('#modalAddUpdateQuestion').find('[name="comment"]').val(),
                type        : jQuery('#typeQuestion').val(),
                listValue   : jQuery('#listValue').val(),
                statut      : isActif,
                requis      : requis
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                let ret = parseInt(output);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                }
                else{
                    resetSelecteurQuery();
                }
                returnToUpdateDB(ret);
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                returnToUpdateDB(-1);
            } 
        });
    });
 }


 /**
  * @param {*} mode  : 1 day, 2, query
  * @param {*} id  id de l'element en base
  * @param {*} rang son rang actuelle
  * @param {*} newrang le nouveau rang
  */
function moveList(mode, id, rang, newrang){
    if ( mode ==1 ){
        jQuery("#listDay").empty();
        jQuery('#loaderDay').removeClass('hidden');
    }
    else{
        jQuery("#listQuery").empty();
        jQuery('#loaderQuery').removeClass('hidden');
    }
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : mode ==1 ? 'BDD_CUD_DayConfig': 'BDD_CUD_Query',
            idEvent : ft_getURLIdEvent(),
            idPeriode : getElementActive("#lEditions")[0],
            id      : id,
            newRang: newrang,
            oldRang: rang
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            let ret = parseInt(output);
            if (ret < 0){
                console.log("erreur SQL output < 0"); 
            }
            else{
                if ( mode ==1 ){
                    resetSelecteurDay();
                }else{
                    resetSelecteurQuery();
                }
            }
            returnToUpdateDB(ret);
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            if ( mode ==1 ){
                resetSelecteurDay();
            }else{
                resetSelecteurQuery();
            }
            returnToUpdateDB(-1);
        }
    });
 }

 
function deleteQuery(idQ){
    jQuery('#modalDeleteQuery').modal('toggle');
    jQuery("#btnDeleteQueryConfirm").unbind( "click" );		// reset du click pour la persistence
    jQuery('#btnDeleteQueryConfirm').click(function() {
        jQuery('#modalDeleteQuery').modal('hide');
        jQuery("#listQuery").empty();
        jQuery('#loaderQuery').removeClass('hidden');
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action  : 'BDD_CUD_Query',
                idEvent : ft_getURLIdEvent(),
                id      : idQ*-1
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                let ret = parseInt(output);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                }
                else{
                    resetSelecteurQuery();
                }
                returnToUpdateDB(ret);
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                resetSelecteurQuery();
                returnToUpdateDB(-1);
            } 
        });
    });
 }


function nl2br (str, is_xhtml) {
    if (typeof str === 'undefined' || str === null) {
        return '';
    }
    var breakTag = (is_xhtml || typeof is_xhtml === 'undefined') ? '<br />' : '<br>';
    return (str + '').replace(/([^>\r\n]?)(\r\n|\n\r|\r|\n)/g, '$1' + breakTag + '$2');
}

function encodeHTMLEntities(text) {
    return jQuery("<textarea/>").text(text).html();
}
/**/

/**
  * affiche les questions
  */
function displayQuestion(){
    //reset
    let zoneVisu = jQuery('#zoneVisu').empty();
    zoneVisu.removeClass();
    // label
    let labelQ = jQuery('#labelQ').val();
    let divLabelQ = document.createElement("div");
    let pQuestion = document.createElement("label");
    pQuestion.innerHTML = labelQ;
    divLabelQ.append(pQuestion);
    zoneVisu.append(divLabelQ);
    // commentaire
    let divLabelcomment = document.createElement("p");
    let commentQ = jQuery('#comment').val();
    divLabelcomment.innerHTML = nl2br(encodeHTMLEntities(commentQ));
    zoneVisu.append(divLabelcomment);
    // type
    let val = parseInt(jQuery('#typeQuestion').val());
    let lValue = jQuery('#listValue').val().split("\n");
    displayQuestionValues(val);
    switch (val) {
        case 1: // Zone libre 1 ligne
            let input = document.createElement("input");
            zoneVisu.append(input);
            break;
        case 2: // Zone libre multi ligne
            let textarea = document.createElement("textarea");
            zoneVisu.append(textarea);
            break;
        case 3: // select
            let select = document.createElement("select");
            lValue.forEach(element => {
                let opt = document.createElement("option");
                opt.innerHTML = element;
                select.append(opt);
            });
            zoneVisu.append(select);
            //zoneVisu.addClass("mb-3 row");
            break;
        case 4: // select
            let i=0; 
            lValue.forEach(element => {
                let divRB = document.createElement("div");
                let cb = document.createElement("input");
                cb.type = "radio";
                cb.name = "q1";
                // on met la 1er coché
                if(i == 0) cb.checked = "true";
                i++;
                divRB.append(cb);
                let labCb = document.createElement("label");
                labCb.innerHTML = nl2br(encodeHTMLEntities(element));
                divRB.append(labCb);
                zoneVisu.append(divRB);
            });
            break;
        case 5: // Case à cocher
            lValue.forEach(element => {
                let divCB = document.createElement("div");
                let rb = document.createElement("input");
                rb.type = "checkbox";
                divCB.append(rb);
                let labCb = document.createElement("label");
                labCb.innerHTML = nl2br(encodeHTMLEntities(element));
                divCB.append(labCb);
                zoneVisu.append(divCB);
            });
            break;
            
        case 6: // Date
            let inputDate = document.createElement("input");
            inputDate.type = "date";
            zoneVisu.append(inputDate);
            break;
            
        case 7: // Number
            let inputNum = document.createElement("input");
            inputNum.type = "number";
            zoneVisu.append(inputNum);
            break;
    
        default:
            let input2 = document.createElement("input");
            zoneVisu.append(input);
            break;
    }

 }


 
 /**
  * si val > 2 => on affiche le textArea sinon non
  * @param {*} val type du selecteur
  */
function displayQuestionValues(val){
    if (val < 3 || val > 5 || isNaN(val) || val == null ){
        jQuery('#zoneValues').addClass("invisible");
    }
    else{
        jQuery('#zoneValues').removeClass("invisible");
    }
}
  