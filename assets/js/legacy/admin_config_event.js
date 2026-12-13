jQuery(document).ready(function($) {
    //resetAllConfigEdition();
    window.globalVarToolbardEditionEmptyHTML = jQuery("#zoneToobarEdition").clone();
    reloadSelecteurEdition();
    
    /*
    a louverure l'ajaxs na pas envoyr le textare
    jQuery('#modalAddUpdateEvent').on('shown.bs.modal', function () {
        initDescEditor();
    });
    */

    jQuery('#modalAddUpdateEvent').on('hide.bs.modal', function () {
    // on sauvegarde dans la textarea et on détruit l'éditeur
        removeDescEditor('desc');
    });

});



function resetAllConfigEdition(){
    window.globalVariableCptPeriode = -1;
    resetToolbarEdition();
    resetZoneVisuForm();
    resetAccordionStructure();
    waitingToUpdateDB(1);
}

function resetTitelEvent(){
    jQuery("#zoneFicheEvent").empty();
    jQuery('#loaderEvent').removeClass('invisible');
    resetZoneVisuForm();
    jQuery.post(
        ajaxurl,
        {
            action  : 'getHTMLFicheEvent',
            idEvent : ft_getURLIdEvent()
        },
        function(output){
            jQuery('#loaderEvent').addClass('invisible');
            jQuery("#zoneFicheEvent").append(output);
        }
    );
}


function resetZoneVisuForm(href=""){
    let edition = getElementActive("#lEditions");
    if (edition !=null && edition.length > 0){
        let idEvent = ft_getURLIdEvent();
        let idPeriode = edition[0];
        jQuery("#zoneVisuFormAgenda").attr("src", "../index.php/inscription?id="+idEvent+"&pe="+idPeriode+href);
        jQuery("#zoneVisuFormVoeux").attr("src", "../index.php/inscription-voeux?id="+idEvent+"&pe="+idPeriode+href);
    }
}



function resetToolbarEdition(){
    jQuery("#zoneToobarEdition").empty();
    jQuery('#zoneToobarEdition').append(window.globalVarToolbardEditionEmptyHTML);
    jQuery('#loaderZoneToobarEdition').removeClass('hidden');
    resetZoneVisuForm();
    jQuery.post(
        ajaxurl,
        {
            action  : 'DISPLAY__ToolbarEdition',
            idEvent : ft_getURLIdEvent(),
            idPeriode : getElementActive("#lEditions")[0],
        },
        function(output){
            jQuery('#loaderZoneToobarEdition').addClass('hidden');
            jQuery("#zoneToobarEdition").empty();
            jQuery("#zoneToobarEdition").append(output);
        }
    );
}



/**
 * @param id de la periode à faire cliquer
 */
function reloadSelecteurEdition(id=null){
    selecteurInLoader('#lEditions');
    //jQuery("#zoneStrucFormEdition").addClass("hidden");
    jQuery.post(ajaxurl,{
            'action': 'getListSelecteurEdition',
            idEvent : ft_getURLIdEvent()
        },
        function(output){
            selecteurInUnloader('#lEditions', output);
            if (id != null){
                selectAndClickOnItem('#lEditions', id);
            }
            // 1er de la liste
            else{
                selectAndClickOnItem('#lEditions', -1);
                //jQuery("#zoneStrucFormEdition").removeClass("hidden");
            }
            //findPeriodeSelecteur(jQuery("#lEditionsSelecterPeriode"), "#lEditions");
        }
    );
}

/*
=============================================================
Droit à l'mage
=============================================================
 */


/**
 * activer le bouton de signature droit image
 * @param {*} stat 
 */
function activeBtnSigne(stat){
    if ( stat ){
        jQuery('#btnSaveConfigDroitImage').removeAttr('disabled');
    }
    else{
        jQuery('#btnSaveConfigDroitImage').attr('disabled', true);
    }
}


function resetNbAtt(){
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_R_getNbAtt',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
        },
        function(output){
            let ret = parseInt(output);
            let str = " Attestation(s) de droit à l'image déjà singée(s)";
            jQuery('#diNbAtte').html('<span class="badge text-bg-success">'+ret+'</span>' + str);
            if ( ret<=0 ){
                jQuery('#rowNbAtt').addClass("hidden");
                activeBtnSigne(1);
            }
            else{
                jQuery('#rowNbAtt').removeClass("hidden");
                activeBtnSigne(0);
            }
            jQuery('#customSwitchAlowUpdateDroitImage').removeAttr('checked');
        }
    );
}




function resetConfigEdition(){
    jQuery('#loaderAllow').removeClass('hidden');
    jQuery('#loaderOptDisplay').removeClass('hidden');
    jQuery('#zoneOptiAllow').addClass('hidden');
    jQuery('#zoneOptiDisplay').addClass('hidden');
    jQuery('#loaderDroitImage').removeClass('hidden');
    jQuery('#loaderCertif').removeClass('hidden');
    jQuery('#zoneDroitImage').addClass('hidden');
    jQuery('#zoneCertif').addClass('hidden');
    resetZoneVisuForm();
    resetNbAtt();
    jQuery.post(
        ajaxurl,
        {
            action  : 'getObjectEdition',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
        },
        function(output){
            // Attention : on le met en 1er car il reactive tout les CB 
            let data = JSON.parse(output);
            returnToUpdateDB(data);
            if (data){
                if('is_multi_time' in data && data.is_multi_time == "1"){
                    jQuery('#customSwitchIsMultiTime').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchIsMultiTime').removeAttr('checked');
                }

                if('allow_agenda_calendar_empty' in data && data.allow_agenda_calendar_empty == "1"){
                    jQuery('#customSwitchAllowAgendaCalendarEmpty').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchAllowAgendaCalendarEmpty').removeAttr('checked');
                }

                if('allow_wish_calendar_empty' in data && data.allow_wish_calendar_empty == "1"){
                    jQuery('#customSwitchAllowWishCalendarEmpty').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchAllowWishCalendarEmpty').removeAttr('checked');
                }

                if('allow_update_benevole' in data && data.allow_update_benevole == "1"){
                    jQuery('#customSwitchIsAllowEditBenevole').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchIsAllowEditBenevole').removeAttr('checked');
                }

                if('allow_update_responsable' in data && data.allow_update_responsable == "1"){
                    jQuery('#customSwitchIsAllowEditResponsable').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchIsAllowEditResponsable').removeAttr('checked');
                }

                // onglet affichage
                //---------------------------------------
                if('is_display_bene_adress' in data && data.is_display_bene_adress == "1"){
                    jQuery('#csIsDisplayBeneAdresse').attr('checked', '');
                }
                else{
                    jQuery('#csIsDisplayBeneAdresse').removeAttr('checked');
                }
                if('is_display_bene_phone_mob' in data && data.is_display_bene_phone_mob == "1"){
                    jQuery('#csIsDisplayBenePhoneMob').attr('checked', '');
                }
                else{
                    jQuery('#csIsDisplayBenePhoneMob').removeAttr('checked');
                }
                if('is_display_bene_phone_fix' in data && data.is_display_bene_phone_fix == "1"){
                    jQuery('#csIsDisplayBenePhoneFix').attr('checked', '');
                }
                else{
                    jQuery('#csIsDisplayBenePhoneFix').removeAttr('checked');
                }

                if('is_display_calendar' in data && data.is_display_calendar == "1"){
                    jQuery('#customSwitchIsDisplayCalendar').attr('checked', '');
                    jQuery('#customSwitchIsDisplayFinderCalendar').attr('disabled',  true); 
                }
                else{
                    jQuery('#customSwitchIsDisplayCalendar').removeAttr('checked');
                    jQuery('#customSwitchIsDisplayFinderCalendar').removeAttr('disabled');
                }

                if('is_display_finder_calendar' in data && data.is_display_finder_calendar == "1"){
                    jQuery('#customSwitchIsDisplayFinderCalendar').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchIsDisplayFinderCalendar').removeAttr('checked');
                }

                
                if('wish_is_display_calendar' in data && data.wish_is_display_calendar == "1"){
                    jQuery('#customSwitchIsDisplayCalendarOnWish').attr('checked', '');
                    jQuery('#customSwitchIsDisplayFinderCalendarOnWish').attr('disabled',  true); 
                }
                else{
                    jQuery('#customSwitchIsDisplayCalendarOnWish').removeAttr('checked');
                    jQuery('#customSwitchIsDisplayFinderCalendarOnWish').removeAttr('disabled');
                }

                if('wish_is_display_finder_calendar' in data && data.wish_is_display_finder_calendar == "1"){
                    jQuery('#customSwitchIsDisplayFinderCalendarOnWish').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchIsDisplayFinderCalendarOnWish').removeAttr('checked');
                }

                if('allow_acces_page_secteur' in data && data.allow_acces_page_secteur == "1"){
                    jQuery('#customSwitchAllow_acces_page_secteur').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchAllow_acces_page_secteur').removeAttr('checked');
                }
                if ( data.date_closed == null || data.date_closed == "" ){
                    jQuery('#customSwitchIsMultiTime').removeAttr('disabled');
                    jQuery('#customSwitchAllowAgendaCalendarEmpty').removeAttr('disabled');
                    jQuery('#customSwitchAllowWishCalendarEmpty').removeAttr('disabled');
                    jQuery('#customSwitchIsAllowEditBenevole').removeAttr('disabled');
                    jQuery('#customSwitchIsAllowEditResponsable').removeAttr('disabled');
                    jQuery('#csIsDisplayBeneAdresse').removeAttr('disabled');
                    jQuery('#csIsDisplayBenePhoneMob').removeAttr('disabled');
                    jQuery('#csIsDisplayBenePhoneFix').removeAttr('disabled');
                    jQuery('#customSwitchIsDisplayCalendar').removeAttr('disabled');
                    jQuery('#customSwitchIsDisplayFinderCalendar').removeAttr('disabled');
                    jQuery('#customSwitchIsDisplayCalendarOnWish').removeAttr('disabled');
                    jQuery('#customSwitchIsDisplayFinderCalendarOnWish').removeAttr('disabled');
                    jQuery('#customSwitchAllow_acces_page_secteur').removeAttr('disabled');
                }
                else{
                    jQuery('#customSwitchIsMultiTime').attr("disabled", true);
                    jQuery('#customSwitchAllowAgendaCalendarEmpty').attr("disabled", true);
                    jQuery('#customSwitchAllowWishCalendarEmpty').attr("disabled", true);
                    jQuery('#customSwitchIsAllowEditBenevole').attr("disabled", true);
                    jQuery('#customSwitchIsAllowEditResponsable').attr("disabled", true);
                    jQuery('#csIsDisplayBeneAdresse').attr("disabled", true);
                    jQuery('#csIsDisplayBenePhoneMob').attr("disabled", true);
                    jQuery('#csIsDisplayBenePhoneFix').attr("disabled", true);
                    jQuery('#customSwitchIsDisplayCalendar').attr("disabled", true);
                    jQuery('#customSwitchIsDisplayFinderCalendar').attr("disabled", true);
                    jQuery('#customSwitchIsDisplayCalendarOnWish').attr("disabled", true);
                    jQuery('#customSwitchIsDisplayFinderCalendarOnWish').attr("disabled", true);
                    jQuery('#customSwitchAllow_acces_page_secteur').attr("disabled", true);
                }


                // ORGANISME
                // -----------------------------------------------
                if('droit_image_popup' in data && data.droit_image_popup  == "1"){
                    jQuery('#customSwitchDiHasPopup').attr('checked', '');
                }
                else{
                    jQuery('#customSwitchDiHasPopup').removeAttr('checked');
                }
                if('droit_image_name_orga' in data ){
                    jQuery('#di_name_orga').val(data.droit_image_name_orga );
                    jQuery('#certif_name_orga').val(data.droit_image_name_orga );
                }
                else{
                    jQuery('#di_name_orga').val('');
                    jQuery('#certif_name_orga').val('');
                }
                if('droit_image_statu_orga' in data ){
                    jQuery('#di_stat_orga').val(data.droit_image_statu_orga );
                    jQuery('#certif_stat_orga').val(data.droit_image_statu_orga );
                }
                else{
                    jQuery('#di_stat_orga').val('');
                    jQuery('#certif_stat_orga').val('');
                }
                if('orga_adresse' in data ){
                    jQuery('#di_orga_adresse').val(data.orga_adresse );
                    jQuery('#certif_orga_adresse').val(data.orga_adresse );
                }
                else{
                    jQuery('#di_orga_adresse').val('');
                    jQuery('#certif_orga_adresse').val('');
                }
                if('orga_cp' in data ){
                    jQuery('#di_orga_cp').val(data.orga_cp );
                    jQuery('#certif_orga_cp').val(data.orga_cp );
                }
                else{
                    jQuery('#di_orga_cp').val('');
                    jQuery('#certif_orga_cp').val('');
                }
                if('orga_ville' in data ){
                    jQuery('#di_orga_ville').val(data.orga_ville );
                    jQuery('#certif_orga_ville').val(data.orga_ville );
                }
                else{
                    jQuery('#di_orga_ville').val('');
                    jQuery('#certif_orga_ville').val('');
                }


                // droit image
                // -----------------------------------------------                
                if('droit_image_duree' in data ){
                    jQuery('#di_duree').val(data.droit_image_duree  );
                }
                else{
                    jQuery('#di_duree').val('');
                }
                if('droit_image_territoire' in data ){
                    jQuery('#di_territoire').val(data.droit_image_territoire );
                }
                else{
                    jQuery('#di_territoire').val('');
                }

                // CERTIF
                // -----------------------------------------------
                if('certif_civilite' in data ){ jQuery('#certif_civilite').val(data.certif_civilite ); }
                else{ jQuery('#certif_civilite').val(''); }
                if('certif_nom' in data ){ jQuery('#certif_nom').val(data.certif_nom ); }
                else{ jQuery('#certif_nom').val(''); }
                if('certif_prenom' in data ){ jQuery('#certif_prenom').val(data.certif_prenom ); }
                else{ jQuery('#certif_prenom').val(''); }
                if('certif_statu' in data ){ jQuery('#certif_statu').val(data.certif_statu ); }
                else{ jQuery('#certif_statu').val(''); }


                // gestion du bts save du Droit image
                activeBtnSigne( jQuery('#rowNbAtt').hasClass('hidden')  );
                
                /*
                code opérationnelt mais abondnnée
                // Gestion des points
                // -----------------------------------------
                if ( data.custom_bareme_point != null ){
                    data.custom_bareme_point.forEach(customLevel => {
                        jQuery("pointsInput_level_"+customLevel["id"]).val(customLevel["points"])
                    });
                }
                */
            }
            jQuery('#loaderAllow').addClass('hidden');
            jQuery('#loaderOptDisplay').addClass('hidden');
            jQuery('#zoneOptiAllow').removeClass('hidden');
            jQuery('#zoneOptiDisplay').removeClass('hidden');
            jQuery('#loaderDroitImage').addClass('hidden');
            jQuery('#loaderCertif').addClass('hidden');
            jQuery('#zoneDroitImage').removeClass('hidden');
            jQuery('#zoneCertif').removeClass('hidden');
        }
    );
}




/*
=============================================================================
                    fct traitement sur l'event
=============================================================================
*/



function setIsVisibleHomePage(stat, numLink){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_setVisibleHomePage',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            numLink : numLink,
            stat : stat,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
            }
        }
    );
}

function setIsBlocked(stat, numLink){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_setIsBlocked',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            numLink : numLink,
            stat : stat,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
            }
        }
    );
}




function isMultiTime(stat){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_isMultiTimeEvent',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            stat : stat,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
                resetZoneVisuForm();
            }
        }
    );
}




function allowAgendaCalendarEmpty(stat){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_allowAgendaCalendarEmpty',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            stat : stat,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
                resetZoneVisuForm();
            }
        }
    );
}


function allowWishCalendarEmpty(stat){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_allowWishCalendarEmpty',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            stat : stat,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
                resetZoneVisuForm();
            }
        }
    );
}





function optionIsDisplayPeriode(nameAtt, stat, cbToDisable = ""){
    waitingToUpdateDB();
    // if(stat == true){
    //     jQuery('#csIsDisplayBenePhoneMob').attr('checked', '');
    // }
    // else{
    //     jQuery('#csIsDisplayBenePhoneMob').removeAttr('checked');
    // }
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_optionIsDisplayPeriode',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            name_att : nameAtt,
            stat : stat,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
                resetZoneVisuForm();
                
                if (cbToDisable ){
                    if (Number(stat) == 1 ){
                        jQuery('#'+cbToDisable).prop('checked', true).removeAttr('disabled');
                    }
                    else {
                        jQuery('#'+cbToDisable).prop('checked', false).attr('disabled', true); 
                    }
                }
            }
        }
    );
}



function toggleCheckBox(isCBChild, stat){
    if (Number(stat) == 1 ){
        jQuery('#'+isCBChild).prop('checked', true).removeAttr('disabled');
    }
    else {
        jQuery('#'+isCBChild).prop('checked', false).attr('disabled', true); 
    }
}


function allowEditBenevole(isAllow){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_isAllowEditBenevole',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            isAllow : isAllow,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
            }
        }
    );
}


function allowEditResponsable(isAllow){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_isAllowEditResponsable',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            isAllow : isAllow,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
            }
        }
    );
}


function allowAccesPageSecteur(isAllow){
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action  : 'BDD_isAllowAccesPageSecteur',
            idEvent : ft_getURLIdEvent() ,
            idPeriode : getElementActive("#lEditions")[0],
            isAllow : isAllow,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
            }
        }
    );
}

function displayModalDeleteEvent(idEvent){
    jQuery('#modalDeleteEvent').modal('toggle');
    jQuery("#btnDeleteEventConfirm").unbind( "click" );		// reset du click pour la persistence
    jQuery('#btnDeleteEventConfirm').click(function() {
        jQuery('#modalDeleteEvent').find('.loaderDeleteEvent').removeClass('hidden');
        jQuery('#modalDeleteEvent').find('.modal-footer').hide();
        jQuery.post(
            ajaxurl,
            {
                action  : 'BDD_deleteEvent',
                idEvent : idEvent,
            },
            function(output){
                if(output != ""){
                    document.location.href=  output; 
                }
            }
        );
    });
}


function displayPopupDroitImage(isDisplay){
    waitingToUpdateDB();
    jQuery('#loaderDroitImage').removeClass('hidden');
    jQuery('#zoneDroitImage').addClass('hidden');
    jQuery.post(
        ajaxurl,
        {
            action      : 'BDD_displayPopupDroitImage',
            idEvent     : ft_getURLIdEvent() ,
            idPeriode   : getElementActive("#lEditions")[0],
            popup       : isDisplay,
        },
        function(output){
            if(output != ""){
                //location.reload(true);
                returnToUpdateDB(output);
                jQuery('#loaderDroitImage').addClass('hidden');
                jQuery('#zoneDroitImage').removeClass('hidden');
            }
        }
    );
}


function saveOrganismeDI(){
    jQuery('#loaderDroitImage').removeClass('hidden');
    jQuery('#zoneDroitImage').addClass('hidden');
    jQuery('#AlertFormNotEmptyOrgaDI').addClass('hidden');

    let name_orga = jQuery('#di_name_orga').val();
    let stat_orga = jQuery('#di_stat_orga').val();
    let orga_adrs = jQuery('#di_orga_adresse').val(); // [V2] faute de frappe dans l'id : l'adresse n'était jamais envoyée
    let orga_cp   = jQuery('#di_orga_cp').val();
    let orga_ville= jQuery('#di_orga_ville').val();
    // !! => signifie undefined ou "" ...
    if (!!name_orga && !!stat_orga ){
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action      : 'BDD_saveOrganisme',
                idEvent     : ft_getURLIdEvent() ,
                idPeriode   : getElementActive("#lEditions")[0],
                name_orga   : name_orga,
                stat_orga   : stat_orga,
                orga_adrs   : orga_adrs,
                orga_cp     : orga_cp,
                orga_ville  : orga_ville,
            },
            success: function(output){
                let ret = parseInt(output);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                    jQuery('#AlertFormNotEmptyOrgaDI').removeClass('hidden');
                }
                // on met a jour sur les champs organisation de la certif pour leffet miroire
                else{
                    jQuery('#certif_name_orga').val(name_orga);
                    jQuery('#certif_stat_orga').val(stat_orga);
                    jQuery('#certif_orga_adresse').val(orga_adrs);
                    jQuery('#certif_orga_cp').val(orga_cp);
                    jQuery('#certif_orga_ville').val(orga_ville);
                }
                jQuery('#zoneDroitImage').removeClass('hidden');
                jQuery('#loaderDroitImage').addClass('hidden');
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#zoneDroitImage').removeClass('hidden');
                jQuery('#AlertFormNotEmptyOrgaDI').removeClass('hidden');
            }
        });
    }
    else{
        jQuery('#AlertFormNotEmptyOrgaDI').removeClass('hidden');
        jQuery('#loaderDroitImage').addClass('hidden');
        jQuery('#zoneDroitImage').removeClass('hidden');
    }
}

function saveOrganismeCertif(){
    jQuery('#loaderCertif').removeClass('hidden');
    jQuery('#zoneCertif').addClass('hidden');
    jQuery('#AlertFormNotEmptyOrgaCertif').addClass('hidden');

    let name_orga = jQuery('#certif_name_orga').val();
    let stat_orga = jQuery('#certif_stat_orga').val();
    let orga_adrs = jQuery('#certif_orga_adresse').val();
    let orga_cp   = jQuery('#certif_orga_cp').val();
    let orga_ville= jQuery('#certif_orga_ville').val();
    // !! => signifie undefined ou "" ...
    if (!!name_orga && !!stat_orga ){
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action      : 'BDD_saveOrganisme',
                idEvent     : ft_getURLIdEvent() ,
                idPeriode   : getElementActive("#lEditions")[0],
                name_orga   : name_orga,
                stat_orga   : stat_orga,
                orga_adrs   : orga_adrs,
                orga_cp     : orga_cp,
                orga_ville  : orga_ville,
            },
            success: function(output){
                let ret = parseInt(output);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                    jQuery('#AlertFormNotEmptyOrgaCertif').removeClass('hidden');
                }
                // on met a jour sur les champs organisation de la DI pour leffet miroire
                else{
                    jQuery('#di_name_orga').val(name_orga);
                    jQuery('#di_stat_orga').val(stat_orga);
                    jQuery('#di_orga_adresse').val(orga_adrs);
                    jQuery('#di_orga_cp').val(orga_cp);
                    jQuery('#di_orga_ville').val(orga_ville);
                }
                jQuery('#zoneCertif').removeClass('hidden');
                jQuery('#loaderCertif').addClass('hidden');
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#zoneCertif').removeClass('hidden');
                jQuery('#AlertFormNotEmptyOrgaCertif').removeClass('hidden');
            }
        });
    }
    else{
        jQuery('#notEmptyCertif').removeClass('hidden');
        jQuery('#loaderCertif').addClass('hidden');
        jQuery('#zonCertif').removeClass('hidden');
    }
}


function saveConfigDroitImage(){
    jQuery('#loaderDroitImage').removeClass('hidden');
    jQuery('#zoneDroitImage').addClass('hidden');
    jQuery('#AlertFormNotEmptyConfigDI').addClass('hidden');

    let duree       = jQuery('#di_duree').val();
    let territoire  = jQuery('#di_territoire').val();
    // !! => signifie undefined ou "" ...
    if ( !!duree && !!territoire ){
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action      : 'BDD_saveConfigDroitImage',
                idEvent     : ft_getURLIdEvent() ,
                idPeriode   : getElementActive("#lEditions")[0],
                duree       : jQuery('#di_duree').val(),
                territoire  : jQuery('#di_territoire').val(),
            },
            success: function(output){
                let ret = parseInt(output);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                    jQuery('#AlertFormNotEmptyConfigDI').removeClass('hidden');
                }
                else{
                    resetNbAtt();
                }
                jQuery('#zoneDroitImage').removeClass('hidden');
                jQuery('#loaderDroitImage').addClass('hidden');
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#zoneDroitImage').removeClass('hidden');
                jQuery('#AlertFormNotEmptyConfigDI').removeClass('hidden');
            }
        });
    }
    else{
        jQuery('#notEmptyDroitImage').removeClass('hidden');
        jQuery('#loaderDroitImage').addClass('hidden');
        jQuery('#zoneDroitImage').removeClass('hidden');
    }
}



function saveConfigCertification(){
    jQuery('#loaderCertif').removeClass('hidden');
    jQuery('#zoneCertif').addClass('hidden');
    jQuery('#AlertFormNotEmptyRespCertif').addClass('hidden');
    jQuery('#AlertFormRespCertifOK').addClass('hidden');

    let certif_civilite= jQuery('#certif_civilite').val();
    let certif_nom     = jQuery('#certif_nom').val();
    let certif_prenom  = jQuery('#certif_prenom').val();
    let certif_statu   = jQuery('#certif_statu').val();
    // !! => signifie undefined ou "" ...
    if (!!certif_civilite && !!certif_nom && !!certif_prenom && !!certif_statu ){
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action     : 'BDD_saveConfigCertification',
                idEvent    : ft_getURLIdEvent() ,
                idPeriode  : getElementActive("#lEditions")[0],
                civilite   : certif_civilite,
                nom        : certif_nom,
                prenom     : certif_prenom,
                statu      : certif_statu,
            },
            success: function(output){
                let ret = parseInt(output);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                    jQuery('#AlertFormNotEmptyRespCertif').removeClass('hidden');
                }
                else {
                    jQuery('#AlertFormRespCertifOK').removeClass('hidden');
                }
                jQuery('#zoneCertif').removeClass('hidden');
                jQuery('#loaderCertif').addClass('hidden');
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#zoneCertif').removeClass('hidden');
                jQuery('#AlertFormNotEmptyRespCertif').removeClass('hidden');
            }
        });
    }
    else{
        jQuery('#AlertFormNotEmptyRespCertif').removeClass('hidden');
        jQuery('#AlertFormRespCertifOK').addClass('hidden');
        jQuery('#loaderCertif').addClass('hidden');
        jQuery('#zoneCertif').removeClass('hidden');
    }
}



/**
 * fonctionnaltié abondonné perferance du point uniquet et du ratio
 * pas de personaliatio des points
 */
function saveConfigBaremePoint(){
    jQuery('#loaderBaremePoint').removeClass('hidden');
    jQuery('#zoneBaremePoint').addClass('hidden');

    let customBaremePt = [];
    jQuery('#tabCustomBaremePoints tbody tr').each(function(){
        customBaremePt.push({
            difficulty_id: jQuery(this).data('difficultyId'),
            points: jQuery(this).find('.inputPoint').val()
        });
    });
    if (!!customBaremePt  ){
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action     : 'BDD_saveConfigBaremePoint',
                idEvent    : ft_getURLIdEvent() ,
                idPeriode  : getElementActive("#lEditions")[0],
                baremePoint: customBaremePt,
                security_nonce: ajax_object.security
            },
            success: function(output){
                let ret = parseInt(output.data.statu);
                if (ret < 0){
                    console.log("erreur SQL output < 0"); 
                }
                jQuery('#zoneBaremePoint').removeClass('hidden');
                jQuery('#loaderBaremePoint').addClass('hidden');
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#zoneBaremePoint').removeClass('hidden');
                jQuery('#loaderBaremePoint').addClass('hidden');
            }
        });
    }
    else{
        jQuery('#loaderBaremePoint').addClass('hidden');
        jQuery('#zoneBaremePoint').removeClass('hidden');
    }
}





/**
 * modifie ou ajoute un event
 * @param {*} edit si true alors c'est un update sinon c'est un create
 */
 function displayModalEditEvent( edit = false){
    // clean champs de saisi
    jQuery('#modalAddUpdateEvent').find('input').val('');
    jQuery('#modalAddUpdateEvent').find('textarea').val('');
    
    jQuery('#isNoVisible').parent().removeClass("active fw-bold");
    jQuery('#isVisible').parent().removeClass("active fw-bold");
    //jQuery('#isVisibleDay').attr('checked', '');

    //appel de la fenetre + warning
    jQuery('#modalAddUpdateEvent').find('.loaderData').show();
    jQuery('#formAddUpdateEvent').hide();
    jQuery('#modalAddUpdateEvent').find('.warningData').hide();
    jQuery('#modalAddUpdateEvent').find('.modal-footer').hide();
    jQuery('#modalAddUpdateEvent .modal-title').html("Créer un évènement");
    jQuery('#modalAddUpdateEvent').modal('toggle');

    // chargement des données pour un update
    // --------------------------------------------
    if(edit){
        jQuery('#modalAddUpdateEvent .modal-title').html("Editer l'évènement");
    }
    
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : 'getHTMLFormEvent',
            idEvent     : edit == true ? ft_getURLIdEvent() : null,
            onlyEvent   : true,
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            if ( output ){
                jQuery('#formAddUpdateEvent').empty();
                jQuery('#formAddUpdateEvent').append(output);

                /*
                // autre solution pour avoir un texte riche
                const el = document.querySelector('#desc-editor');
                if (!el) return;

                ClassicEditor.create(el, {
                    toolbar: ['undo','redo','|','bold','italic','underline','|','bulletedList','numberedList','link','removeFormat']
                }).then(editor => {
                    // Sync sur soumission du formulaire
                    el.closest('form')?.addEventListener('submit', function () {
                        document.querySelector('#desc').value = editor.getData();
                    });
                });*/

                initDescEditor('desc');

                /*data = JSON.parse(output);
                jQuery('#modalAddUpdateEvent').find('input[name="nameEvent"]').val('name' in data ? data.name : '');
                jQuery('#modalAddUpdateEvent').find('input[name="dateStart"]').val('date_start' in data ? data.date_start : '');
                jQuery('#modalAddUpdateEvent').find('input[name="dateEnd"]').val('date_start' in data ? data.date_end : '' );
                jQuery('#modalAddUpdateEvent').find('textarea[name="desc"]').val('date_start' in data ? data.descriptif : '');
                // gestion du bouton PUBLIER
                if ( 'statut' in data &&  parseInt(data.statut) == 0){ // est actif
                    //jQuery('#NoRunWalk').attr('checked',true); Ne fonctionne pas
                    jQuery('#isVisible').parent().addClass("active fw-bold");
                    jQuery('#isNoVisible').parent().removeClass("active fw-bold");
                }
                else{
                    jQuery('#isVisible').parent().removeClass("active fw-bold");
                    jQuery('#isNoVisible').parent().addClass("active fw-bold");
                }
                */
                //affichage des elements
                jQuery('#modalAddUpdateEvent').find('.loaderData').hide();
                jQuery('#formAddUpdateEvent').show();
                jQuery('#modalAddUpdateEvent').find('.warningData').hide();
                jQuery('#modalAddUpdateEvent').find('.modal-footer').show();
                
                let locLat  = jQuery('#modalAddUpdateEvent').find('input[name="locLat"]').val();
                let locLong = jQuery('#modalAddUpdateEvent').find('input[name="locLong"]').val();
                let zoom = jQuery('#modalAddUpdateEvent').find('input[name="locZoom"]').val();
                let tabGPS = [locLat, locLong];
                
                // [V2] bootstrap 5 ne déplace plus la couleur du bouton choisi
                jQuery('#modalAddUpdateEvent').find('input[name="statut"]').on('change', function() {
                    jQuery(this).closest('.btn-group').find('label').removeClass('active');
                    jQuery(this).parent().addClass('active');
                });

                // [V2] préfixe de la carte : sans lui elle ne s'affichait pas
                displayMap("EditSecteurGPSOnly_", 400, tabGPS, [], zoom, "<b>Adresse de l\'évènement</b>"
                            , 1     // en mod editeur
                            , 0);   // on n'affiche pas la popup 
            }
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        } 
    });
    
    // Envoie des données
    // --------------------------------------------
    jQuery("#btnValidateEvent").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnValidateEvent").click(function() {
        jQuery('#modalAddUpdateEvent').find('.modal-footer').hide();
        jQuery('#formAddUpdateEvent').hide();
        jQuery('#modalAddUpdateEvent').find('.warningData').hide();
        jQuery('#modalAddUpdateEvent').find('.loaderData').show();

        // [V2] bootstrap 5 ne pose plus la classe active : on lit le bouton coché
        let isVisible = (jQuery('#modalAddUpdateEvent').find('#isVisible').is(':checked') ? "1" : "0");
        let locLat  = jQuery('#modalAddUpdateEvent').find('input[name="locLat"]').val();
        let locLong = jQuery('#modalAddUpdateEvent').find('input[name="locLong"]').val();
        let strPosition = "["+locLat+", "+locLong+"]";
        let zoom = jQuery('#modalAddUpdateEvent').find('input[name="locZoom"]').val();

        /*let newListPeriodeName =  jQuery('input[name="namePeriode[]"]').map(function () {   // get de tout les valeurs input hidden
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
        */
        

        // envoie des données
        //-------------------------------------------------------
        let data = new FormData();
        
        data.append('action', 'BDD_UpdateEventConfig');
        data.append('idEvent', ft_getURLIdEvent());
        data.append('name', jQuery('#modalAddUpdateEvent').find('input[name="nameEvent"]').val());
        data.append('isVisible', isVisible);
        data.append('siteweb', jQuery('#modalAddUpdateEvent').find('input[name="siteweb"]').val());
        data.append('adresseEvent', jQuery('#modalAddUpdateEvent').find('input[name="adresseEvent"]').val());
        data.append('CPEvent', jQuery('#modalAddUpdateEvent').find('input[name="CPEvent"]').val());
        data.append('villeEvent', jQuery('#modalAddUpdateEvent').find('input[name="villeEvent"]').val());
        data.append('localisation', strPosition);
        data.append('zoom', zoom);

        //data.append('descriptif', jQuery('#modalAddUpdateEvent').find('textarea[name="desc"]').val());
        // texte présentation
        if (typeof tinymce !== 'undefined' && tinymce.get('desc')) {
            tinymce.get('desc').save(); // met à jour la textarea[name="desc"]
        }
        // puis tu lis la textarea comme tu fais déjà
        data.append('descriptif', jQuery('#modalAddUpdateEvent').find('textarea[name="desc"]').val());
        /*
        let content = tinymce.get('desc') ? tinymce.get('desc').getContent() : jQuery('textarea[name="desc"]').val();
        data.append('descriptif', content);*/

        let eventpic = jQuery('#eventpic');
        //if( Array.isArray(eventpic) ){
        if( eventpic[0] ){
            let file = eventpic[0].files[0];
            data.append('eventpic',file);
        }



        jQuery.ajax({
            url: ajaxurl,
            contentType: false,
            processData: false,
            mimeType: 'multipart/form-data',    //Property added in 1.5.1
            type: 'POST',
            data: data ,
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                let ret = parseInt(output);
                if (ret >=0 ){
                    jQuery('#modalAddUpdateEvent').modal('hide');
                    resetTitelEvent();
                    resetToolbarEdition();
                    returnToUpdateDB(ret);
                }
                else{
                    jQuery('#modalAddUpdateEvent').find('.loaderData').hide();
                    jQuery('#modalAddUpdateEvent').find('.warningData').show();
                    jQuery('#formAddUpdateEvent').fadeIn();
                    jQuery('#modalAddUpdateEvent').find('.modal-footer').fadeIn();
                }
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                returnToUpdateDB(-1);
            } 
        });

    });
 }


 function showModalAddAdmin(idEvent, listBenevoleId) {
    if ( idEvent != null ) {
        //appel de la feneter 
        jQuery('#modalAddAdmin').find('.modal-footer').show();
        jQuery('#modalAddAdmin').find('.loaderData').fadeIn();
        jQuery('#modalAddAdmin').modal('toggle');
        //bind le "selecteur periode" sur change 
        jQuery("#listBenevoleSelecterPeriode").off('change');
        jQuery("#listBenevoleSelecterPeriode").change(function (event) {
            event.stopPropagation();  // Empêche la propagation de l'événement
            resetSelecteurDataAddAdmin(idEvent, listBenevoleId);
        });
        //jQuery("#listBenevoleSelecterPeriode").change();
        resetSelecteurDataAddAdmin(idEvent, listBenevoleId);
    }
}


function resetSelecteurDataAddAdmin(idEvent, listBenevoleId){
    let idPeriode = jQuery("#listBenevoleSelecterPeriode").val();
    addAdmin(idEvent, idPeriode, listBenevoleId);
    // on ajoute les info sur le bouton HTML DU filtre
    jQuery("#listBenevoleFiltreA").data("ide", idEvent);
    jQuery("#listBenevoleFiltreA").data("idp", idPeriode);
    jQuery("#listBenevoleFiltreA").data("lidb", listBenevoleId);
}


function reset_selecteur_benevole_by_filtre(filtreChamps, filtreOperateur, filtreValeur, filtreOrAND){
    // on recupere les données
    let idEvent = jQuery("#listBenevoleFiltreA").data("ide");
    let idPeriode = jQuery("#listBenevoleFiltreA").data("idp");
    let listBenevoleId = jQuery("#listBenevoleFiltreA").data("lidb");
    if (idEvent != null ) {
        // clean champs de saisi
        selecteurInLoader("#listBenevole", true, false, true);
        // chargement des données
        // ------------------------------------------------------------------------
        jQuery.post(ajaxurl, {
                action: 'getListSelecteurBenevole', //'getListResponsableSecteur'
                idEvent: idEvent,
                idPeriode: idPeriode,
                isMutliSelect: 1,
                listBenevoleId : listBenevoleId,
                filtreChamps: filtreChamps,
                filtreOperateur: filtreOperateur,
                filtreValeur: filtreValeur,
                filtreOrAND : filtreOrAND,
            },
            function (output) {
                selecteurInUnloader("#listBenevole", output, true, true);
            }
        );
    }
}

function addAdmin(idEvent, idPeriode, listBenevoleId){
    if (idEvent != null ) {
        // clean champs de saisi
        selecteurInLoader("#listBenevole", true, true);
        // chargement des données
        // ------------------------------------------------------------------------
        jQuery.post(ajaxurl, {
                action: 'getListSelecteurBenevole', //'getListResponsableSecteur'
                idEvent: idEvent,
                idPeriode: idPeriode,
                isMutliSelect: 1,
                listBenevoleId : listBenevoleId
            },
            function (output) {
                selecteurInUnloader("#listBenevole", output);
            }
        );

        // Envoie des données
        // ------------------------------------------------------------------------
        jQuery("#btnAddBenevoleOk").unbind("click"); // reset du click pour la persistence
        jQuery("#btnAddBenevoleOk").click(function () {
            jQuery('#modalAddAdmin').modal('hide');
            waitingToUpdateDB();
            // on recherche tous les check
            let listBenevoleId = getElementActive("#listBenevole");
            jQuery.post(
                ajaxurl,
                {
                    action: 'BDD_updateAdminEvent',
                    idEvent: idEvent,
                    listAdminId: listBenevoleId
                },
                function (output) {
                    let ret = parseInt(output);
                    if (ret >=0 ){
                        resetTitelEvent();
                    }
                    returnToUpdateDB(ret);
                }
            );


        });

    }
}




/*
=============================================================================
                    fct traitement sur les editions
=============================================================================
*/

 
 /**
  * edit une édition : Nom et dates
  * @param {*} isNew : true aors c nouveau
  */
 function ModalEditEdition(isNew = false){
    jQuery('#modalEditEdition').find('.loaderData').removeClass('hidden');
    jQuery('#modalEditEdition').find('.warningData').hide();
    jQuery('#modalEditEdition').find('.modal-footer').hide();
    jQuery('#formUpdateEdition').empty();
    if(isNew == false){
        jQuery('#modalEditEdition').find('.modal-title').html("Modification d'une édition");
    }
    else{
        jQuery('#modalEditEdition').find('.modal-title').html("Ajout d'une édition");
    }

    jQuery('#modalEditEdition').modal('toggle');
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action    : 'getHTMLFormEditPeriode',
            idEvent   : ft_getURLIdEvent(),
            idPeriode : (isNew == false ? getElementActive("#lEditions")[0]: -1) ,
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            if ( output ){
                jQuery('#formUpdateEdition').append(output);
                //affichage des elements
                jQuery('#formUpdateEdition').show();
                jQuery('#modalEditEdition').find('.warningData').hide();
                jQuery('#modalEditEdition').find('.modal-footer').show();
            }
            else{
                jQuery('#modalEditEdition').find('.warningData').show();
            }
            // dans tous les cas on cache le loader
                jQuery('#modalEditEdition').find('.loaderData').addClass('hidden');
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            jQuery('#modalEditEdition').find('.loaderData').addClass('hidden');
            jQuery('#modalEditEdition').find('.warningData').show();
            returnToUpdateDB(-1);
        } 
    });

    // BOUTON VALIDER
    //-----------------------------------------
    jQuery("#btnEditEditionConfirm").unbind( "click" );		// reset du click pour la persistence
    jQuery('#btnEditEditionConfirm').click(function() {
        waitingToUpdateDB();
        jQuery('#modalEditEdition').find('.loaderData').removeClass('hidden');
        jQuery('#modalEditEdition').find('.modal-footer').hide();
        jQuery('#formUpdateEdition').hide();
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action    : 'BDD_updatePeriode',
                idEvent   : ft_getURLIdEvent(),
                idPeriode : (isNew == false ? getElementActive("#lEditions")[0]: -1) ,
                periodeName : jQuery('#formUpdateEdition').find('input[name="periodeName"]').val(),
                periodeDateS : jQuery('#formUpdateEdition').find('input[name="periodeDateS"]').val(),
                periodeDateE : jQuery('#formUpdateEdition').find('input[name="periodeDateE"]').val(),
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                if ( output ){
                    let idP = getElementActive("#lEditions")[0];
                    reloadSelecteurEdition(idP);
                    jQuery('#modalEditEdition').find('.loaderData').addClass('hidden');
                    jQuery('#modalEditEdition').modal('toggle');
                }
                else{
                    jQuery('#modalEditEdition').find('.warningData').show();
                    jQuery('#formUpdateEdition').show();
                }
                // dans tous les cas on cache le loader
                jQuery('#modalEditEdition').find('.loaderData').addClass('hidden');
                returnToUpdateDB(output);
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#formUpdateEdition').show();
                jQuery('#modalEditEdition').find('.loaderData').addClass('hidden');
                returnToUpdateDB(-1);
            } 
        });
    });
 }



function showPeriodOfEvent(elt){
    let idEvent = jQuery(elt).val();
    jQuery("#selectImportPeriode").find('option').removeAttr("selected");
    jQuery("#selectImportPeriode").find('[class^="optP"]').addClass("hidden");
    jQuery('#selectImportPeriode').find('.optP-'+idEvent).removeClass('hidden');
    //jQuery("#selectImportPeriode").find('.optP-'+idEvent+':first').attr("selected", "selected");
    jQuery("#selectImportPeriode").val([]);
    // reset du btn valid
    jQuery('#btnImportEditionConfirm').attr("disabled", "disabled");
}

function showBtnImportValid(elt){
    let idPeriode = parseInt(jQuery(elt).val());
    if (idPeriode > 0){
        jQuery('#cbConfig').removeAttr("disabled");
        jQuery('#cbTxtWelcome').removeAttr("disabled");
        jQuery('#cbQuery').removeAttr("disabled");
        jQuery('#cbDoc').removeAttr("disabled");
        jQuery('#cbDays').removeAttr("disabled");
        jQuery('#btnImportEditionConfirm').removeAttr("disabled");
    }
    else{
        jQuery('#cbConfig').attr("disabled", "disabled");
        jQuery('#cbTxtWelcome').attr("disabled", "disabled");
        jQuery('#cbQuery').attr("disabled", "disabled");
        jQuery('#cbDoc').attr("disabled", "disabled");
        jQuery('#cbDays').attr("disabled", "disabled");
        jQuery('#btnImportEditionConfirm').attr("disabled", "disabled");
    }
}

 
 /**
  * Ferme et ouvre une periode
  * @param {*} idP : periode
  */
 function ModalImportEdition(idP){
    idP = parseInt(idP);
    // reset select
    jQuery("#selectImportEvent").val([]);
    jQuery("#selectImportPeriode").val([]);
    jQuery("#selectImportPeriode").find('[class^="optP"]').addClass("hidden");
    // reset du bouton
    jQuery('#btnImportEditionConfirm').attr("disabled", "disabled");
    // reset checkbox
    jQuery('#modalImportEdition').find('.cbAllDisabled').attr("disabled", "disabled");
    jQuery('#modalImportEdition').find('input[type="checkbox"]').removeAttr('checked');
    jQuery('#modalImportEdition').find('.loaderImport').addClass('hidden');
    jQuery('#modalImportEdition').find('.modal-footer').show();
    jQuery('#modalImportEdition').modal('toggle');
    jQuery("#btnImportEditionConfirm").unbind( "click" );		// reset du click pour la persistence
    jQuery('#btnImportEditionConfirm').click(function() {
        waitingToUpdateDB();
        jQuery('#modalImportEdition').find('.loaderImport').removeClass('hidden');
        jQuery('#modalImportEdition').find('.modal-footer').hide();
        let copyConfig = jQuery("#cbConfig").is(':checked') ? 1 : 0;
        let copyTxt = jQuery("#cbTxtWelcome").is(':checked')? 1 : 0;
        let copyDoc = jQuery("#cbDoc").is(':checked')? 1 : 0;
        let copyQ = jQuery("#cbQuery").is(':checked')? 1 : 0;
        let mode = 0;
        if (jQuery("#cbBenevoles").is(':checked')) {
            mode = parseInt(jQuery("#cbBenevoles").val());
        }
        else if (jQuery("#cbBenevolesOffLine").is(':checked')) {
            mode = parseInt(jQuery("#cbBenevolesOffLine").val());
        }
        else if (jQuery("#cbResponsable").is(':checked')) {
            mode = parseInt(jQuery("#cbResponsable").val());
        }
        else if (jQuery("#cbPlanningGPS").is(':checked')) {
            mode = parseInt(jQuery("#cbPlanningGPS").val());
        }
        else if (jQuery("#cbPlanning").is(':checked')) {
            mode = parseInt(jQuery("#cbPlanning").val());
        }
        else if (jQuery("#cbSecteur").is(':checked')) {
            mode = parseInt(jQuery("#cbSecteur").val());
        }
        else if (jQuery("#cbDays").is(':checked')) {
            mode = parseInt(jQuery("#cbDays").val());
        }
        
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action          : 'BDD_importPeriode',
                idEvent_src     : jQuery("#selectImportEvent").val(),
                idPeriode_src   : jQuery("#selectImportPeriode").val(),
                idEvent_dest    : ft_getURLIdEvent(), 
                idPeriode_dest  : idP,
                mode            : mode,
                copyConfig      : copyConfig,
                copyTxt         : copyTxt,
                copyDoc         : copyDoc,
                copyQ           : copyQ,
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                let ret = parseInt(output);
                // jQuery('#modalImportEdition').modal('hide');
                // jQuery('#modalImportEdition').find('.loaderImport').addClass('hidden');
                location.reload(true);
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#modalImportEdition').find('.loaderImport').addClass('hidden');
                returnToUpdateDB(-1);
            } 
        });
    });
 }





 /**
  * Ferme et ouvre une periode
  * @param {*} idP : periode
  */
function closeOpenPeriode(idP, confirme = false){
    // [V2] on demande confirmation avant de clôturer
    // la clôture se faisait au premier clic, sans retour possible
    if (parseInt(idP) > 0 && confirme !== true){
        PlanifEvent.confirmer({
            titre: "Clôturer l'édition",
            message: "<p>Une fois l'édition clôturée, plus personne ne peut modifier les plannings ni les affectations.</p>"
                    +"<p class='mb-0'><strong>Ce n'est pas définitif :</strong> il sera toujours possible de la rouvrir, à tout moment, avec le bouton « Ouvrir ».</p>",
            ok: "Clôturer l'édition",
            annuler: "Annuler",
            classeOk: "btn-warning"
        }).then(function(ok){
            if (ok) closeOpenPeriode(idP, true);
        });
        return;
    }
    waitingToUpdateDB();
    btnOpen = '<button id="closeOpenP-'+idP+'" class="btn btn-sm btn-success" type="button" onclick="closeOpenPeriode('+idP+')">'
                +'<i class="fa-solid fa-door-open"></i> Ouvrir'
            +'</button>';
    btnClosed = '<button id="closeOpenP-'+idP+'" class="btn btn-sm btn-warning" type="button" onclick="closeOpenPeriode('+idP*-1+')">'
                +'<i class="fa-solid fa-door-closed"></i> Cloturer'
            +'</button>';
    idP = parseInt(idP);
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action   : 'BDD_closeOpenPeriode',
            idEvent  : ft_getURLIdEvent(),
            idPeriode: idP,
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            let ret = parseInt(output);
            /*if (ret >= 0){
                if (idP < 0 ){ // si negatif alors on ouvre
                    let div = jQuery("#closeOpenP-"+idP).parent();
                    jQuery(div).empty();
                    jQuery(div).append(btnClosed);
                }
                else{
                    idP = idP*-1;
                    let div = jQuery("#closeOpenP-"+idP).parent();
                    jQuery(div).empty();
                    jQuery(div).append(btnOpen);
                }
            }
            returnToUpdateDB(ret);
            resetSelecteurDay();*/
            location.reload(true);

        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        } 
    });
 }


 
 /**
  * Ferme et ouvre une periode
  * @param {*} idP : periode
  */
 function ModalSuppEdition(idP){
    idP = parseInt(idP);
    jQuery('#modalDeleteEdition').find('.loaderData').addClass('hidden');
    jQuery('#modalDeleteEdition').find('.modal-footer').show();
    jQuery('#modalDeleteEdition').modal('toggle');
    jQuery("#btnDeleteEditionConfirm").unbind( "click" );		// reset du click pour la persistence
    jQuery('#btnDeleteEditionConfirm').click(function() {
        waitingToUpdateDB();
        jQuery('#modalDeleteEdition').find('.loaderData').removeClass('hidden');
        jQuery('#modalDeleteEdition').find('.modal-footer').hide();
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action    : 'BDD_DeletePeriode',
                idEvent   : ft_getURLIdEvent(),
                idPeriode : idP,
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                location.reload(true);
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                jQuery('#modalDeleteEdition').find('.loaderData').addClass('hidden');
                returnToUpdateDB(-1);
            } 
        });
    });
 }
