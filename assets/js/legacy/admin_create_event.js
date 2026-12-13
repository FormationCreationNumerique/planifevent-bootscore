jQuery(document).ready(function($) {
    window.globalVariableCptPeriode = -1;
    
    // [V2] préfixe du composant form_map : sans lui la carte ne s'affichait pas à la création
    displayMap("EditSecteurGPSOnly_"
                , 400
                , [45.7713547044504, 3.0844277264462]   // centre de la france : cltferrand
                , []
                , 5                                     // zoom
                , "<b>Adresse de l\'évènement</b>"
                , 1                                     // is editable
                , 1);                                   // show pt de reference
});

/*
=============================================================================
                    fct traitement sur l'event
=============================================================================
*/



/*
function addPeriodeForm(){
    //let newPeriode = jQuery('#liP_NEW').clone();
    let currentDate = new Date();
    let day = currentDate.getDate();
    let month = currentDate.getMonth() + 1;
    let year = currentDate.getFullYear();
    // This arrangement can be altered based on how we want the date's format to appear.
    let date = `${year}-${month < 10 ? "0"+month : month }-${day < 10 ? "0"+day : day}`;
    let newPeriode = 
    "<li class=\" btn list-group-item justify-content-between align-items-center\" id=\"liP_NEW\" >"
	+"<div class=\"mb-3 row\">"
        +"<div class=\"col-md-4\">"
            +"<div class=\"mb-3 row\">"
                +"<div class=\"col-md-2 offset-md-1\">"
                    +"<b><label for=\"namePeriode\" class=\"col-form-label\">Nom de l'édition</label></b>"
                +"</div>"
                +"<div class=\"col-md-12 form-inline\">"
                    +"<input type=\"text\" class=\"form-control\" name=\"namePeriode[]\" id=\"namePeriode_NEW\" aria-describedby=\"namePeriodeHelp\" size=\"26\" value="+year+">"
                    +"&nbsp;<span class=\"badge text-bg-warning\">Requis</span>"
                    +"<input type=\"hidden\" name=\"periodeId[]\" value=\""+window.globalVariableCptPeriode+"\">"
                +"</div>"
            +"</div>"
            +"<div class=\"row\">"
            +"<div class=\"col-md-12\">"
                +"<b><label for=\"statut\" class=\" col-form-label\">Publier:</label></b>"
                +"<div class=\"btn-group btn-group-toggle\" data-bs-toggle=\"buttons\">"
                    +"<label class=\"btn btn-info active\">"
                        +"<input type=\"radio\" name=\"visible[]\" id=\"isNoVisible\" value=\"0\"  > Non"
                    +"</label>"
                    +"<label class=\"btn btn-info \">"
                        +"<input type=\"radio\" name=\"visible[]\" id=\"isVisible\" value=\"1\" selected> Oui"
                    +"</label>"
                    +"</div>"
                +"</div>"
            +"</div>"
        +"</div>"
        +"<div class=\"col-md-3\">"
            +"<div>"
                +"<b><label for=\"dateStart\" class=\"col-form-label\">Dates de l'édition</label></b>"
            +"</div>"
            +"<div class=\"row\">"
                +"<div class=\"col-md-12 form-inline\">"
                    +"Du :&nbsp;<input type=\"date\" class=\"form-control\" name=\"dateStart[]\" id=\"dateStart_NEW\" aria-describedby=\"dateStartHelp\" "
                    +" onChange=\"ft_inputDateStartEnd(\'#dateStart_NEW\', \'#dateEnd_NEW\');\" value=\""+date+"\">"
                    +"<span class=\"badge text-bg-warning\">Requis</span>"
                +"</div>"
            +" </div>"
            +"<div class=\"row\">"
            +"<div class=\"col-md-12 form-inline\">"
                +"Au :&nbsp;<input type=\"date\" class=\"form-control\" name=\"dateEnd[]\" id=\"dateEnd_NEW\" aria-describedby=\"dateEndHelp\"  value=\""+date+"\" min=\""+date+"\">"
                +"<span class=\"badge text-bg-warning\">Requis</span>"
            +"</div>"
            +"</div>"
        +"</div>"
        +"<div class=\"col-md-4\">"
            +"<div>"
                +"<b><label for=\"comment\" class=\" col-form-label\">Descriptif</label></b>"
            +"</div>"
            +"<textarea class=\"form-control\" name=\"comment[]\" id=\"desc_NEW\" rows=\"4\" class=\"col-md-12\" "
            +"aria-describedby=\"descHelp\"  placeholder=\"Saisir les explications nécéssaires\"></textarea>"
            +"</div>"
        +"<i class=\" float-start fas fa-trash-alt \" onclick=\"jQuery(\'#liP_NEW\').remove();\"></i>"
    +"</div>"
    +"</li>";

    /*
    newPeriode.removeClass("invisible");
    console.log(jQuery(newPeriode).find("[id$='NEW']").id);//').replace("NEW", "AAA");
    
     jQuery(newPeriode).find("[id$='NEW']").map(function () {
        return this.value; // $(this).val()
    }).get();
    *
    newPeriode = newPeriode.replace(/NEW/gi, window.globalVariableCptPeriode);
    window.globalVariableCptPeriode--
    jQuery("#containerPeriode").append(newPeriode);
}

*/


/*
function createNewEvent(){
    waitingToUpdateDB();
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : 'BDD_createUser',
            firstname   : jQuery('input[name="firstname"]').val(),
            lastname    : jQuery('input[name="lastname"]').val(),
            password    : jQuery('textarea[name="password"]').val(),
            email       : jQuery('textarea[name="email"]').val(),
            phoneFixe   : jQuery('textarea[name="phoneFixe"]').val(),
            phoneMobile : jQuery('textarea[name="phoneMobile"]').val(),
            adresse     : jQuery('textarea[name="adresse"]').val(),
            CP          : jQuery('textarea[name="CP"]').val(),
            ville       : jQuery('textarea[name="ville"]').val(),
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            if(output == 0){
                createNewEventUserConnected();
            }
            else{
                returnToUpdateDB(-1);
                jQuery('#h1ModalIscription').append('$messageModalIscription');
                jQuery('#modalInscription').modal('toggle');
                jQuery('.warningData').show();
            }
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        } 
    });
}
*/


/**
 * modifie ou ajoute un event
 * @param {*} edit si true alors c'est un update sinon c'est un create
 */
 function createNewEventUserConnected(idContainterShowAdresse){
    waitingToUpdateDB();

    //jQuery('#formAddUpdateEvent').hide();
    jQuery('.warningData').hide();
    //jQuery('.loaderData').show();
    let isVisible = (jQuery('#isVisible').parent().hasClass("active") ? "1" : "0");
    let newListPeriodeName =  jQuery('input[name="namePeriode[]"]').map(function () {   // get de tout les valeurs input hidden
        return this.value; // $(this).val()
    }).get();
    let newListPeriodeDateS =  jQuery('input[name="dateStart[]"]').map(function () {   // get de tout les valeurs input hidden
        return this.value; // $(this).val()
    }).get();
    let newListPeriodeDateE =  jQuery('input[name="dateEnd[]"]').map(function () {   // get de tout les valeurs input hidden
        return this.value; // $(this).val()
    }).get();
    let newListPeriodeVisible =  jQuery('input[name="visible[]"]').map(function () { 
        if( jQuery(this).parent().hasClass("active") )
            return this.value;
    }).get();
    let newListPeriodeDesc =  jQuery('textarea[name="comment[]"]').map(function () {
        return this.value; // $(this).val()
    }).get();
    let newListPeriodeId =  jQuery('input[name="periodeId[]"]').map(function () {
        return this.value; // $(this).val()
    }).get();

    
    // envoie des données
    //-------------------------------------------------------
    let data = new FormData();
    
    data.append('action', 'BDD_CUD_EventConfig');
    data.append('idEvent', null);
    data.append('name', jQuery('input[name="nameEvent"]').val());
    data.append('siteweb', jQuery('input[name="siteweb"]').val());
    data.append('adresseEvent', jQuery('input[name="adresseEvent"]').val());
    data.append('CPEvent', jQuery('input[name="CPEvent"]').val());
    data.append('villeEvent', jQuery('input[name="villeEvent"]').val());
    data.append('localisation', [jQuery('input[name="locLat"]').val(), jQuery('input[name="locLong"]').val()],);
    data.append('zoom', jQuery('input[name="locZoom"]').val());
    if (typeof tinymce !== 'undefined' && tinymce.get('desc')) {
        tinymce.get('desc').save(); // met à jour la textarea[name="desc"]
    }
    data.append('descriptif', jQuery('textarea[name="desc"]').val());
    data.append('isVisible', isVisible);

    let eventpic = jQuery('#eventpic');
    //if( Array.isArray(eventpic) ){
    if( eventpic[0] ){
        let file = eventpic[0].files[0];
        data.append('eventpic',file);
    }

    
    data.append('periodeId', newListPeriodeId);
    data.append('periodeName', newListPeriodeName);
    data.append('periodeDateS', newListPeriodeDateS);
    data.append('periodeDateE', newListPeriodeDateE);
    data.append('periodeVisible', newListPeriodeVisible);
    data.append('periodeDesc', newListPeriodeDesc);
    
    jQuery.ajax({
        url: ajaxurl,
        contentType: false,
        processData: false,
        mimeType: 'multipart/form-data',    //Property added in 1.5.1
        type: 'POST',
        data: data/*{
            action      : 'BDD_CUD_EventConfig',
            idEvent     : null,
            name        : jQuery('input[name="nameEvent"]').val(),
            siteweb     : jQuery('input[name="siteweb"]').val(),
            adresseEvent: jQuery('input[name="adresseEvent"]').val(),
            CPEvent     : jQuery('input[name="CPEvent"]').val(),
            villeEvent  : jQuery('input[name="villeEvent"]').val(),
            localisation: [jQuery("#locLat").val(), jQuery("#locLong").val()],
            zoom        : jQuery('input[name="locZoom"]').val(),
            descriptif  : jQuery('textarea[name="desc"]').val(),
            isVisible   : isVisible,
            periodeId   : newListPeriodeId,
            periodeName : newListPeriodeName,
            periodeDateS : newListPeriodeDateS,
            periodeDateE : newListPeriodeDateE,
            periodeVisible : newListPeriodeVisible,
            periodeDesc : newListPeriodeDesc,
        }*/,
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            let ret = parseInt(output);
            if(output != "" && (ret > -1 || isNaN(ret) ) ){
                document.location.href=  output; 
            }
            returnToUpdateDB(output);
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        } 
    });
}