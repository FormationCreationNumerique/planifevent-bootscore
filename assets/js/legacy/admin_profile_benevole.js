

function activatePagePublic(statparam){
    jQuery("#zonePagePub").hide();
    jQuery("#loaderPagePublicUser").show();

    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action : "BDD_activatePagePublic",
            pe_public_profile : statparam,
        },
        success: function(output){
            let etat = output.data.statu;
            if (etat ==1){
                let url = "";
                if (statparam == true){
                    url = output.data.message;
                    jQuery("#urlPagePublic").show();
                    jQuery("#linkCopyUrlPagePublic").show();
                    jQuery("#txtEmptyUrlPagePublic").hide();
                }
                else{
                    jQuery("#urlPagePublic").hide();
                    jQuery("#linkCopyUrlPagePublic").hide();
                    jQuery("#txtEmptyUrlPagePublic").show();
                }
                jQuery("#urlPagePublic").html('<code>'+url+'</code>');
                jQuery("#urlPagePublic").attr('href', url);
                jQuery("#linkCopyUrlPagePublic").attr('onclick', "navigator.clipboard.writeText('"+url+"');");
            }
            returnToUpdateDB(output);
            jQuery("#zonePagePub").show();
            jQuery("#loaderPagePublicUser").hide();
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
            jQuery("#zonePagePub").show();
            jQuery("#loaderPagePublicUser").hide();
        }
    });
}



/**
 * appeler dans le fichier admin_profile_benevole.php 
 * met à jour les infos perso du benevoles
 */
 function displayModalUserPassToUpdate(){
    // clean des chargeurs
    jQuery('#modalUpdatePasswordBenevole').find('.loaderData').hide();
    jQuery('#modalUpdatePasswordBenevole').find('.warningData').hide();
    // clean champs de saisi
    jQuery('#modalUpdatePasswordBenevole').find('input[type=password]').val('');
    jQuery('#modalUpdatePasswordBenevole').modal('toggle');
    jQuery('#modalUpdatePasswordBenevole').find('form').show();
    jQuery('#modalUpdatePasswordBenevole').find('.modal-footer').show();

    // Envoie des données
    jQuery('#modalUpdatePasswordBenevole').find("#btnValidateUpdatePassword").unbind( "click" );		// reset du click pour la persistence
    jQuery('#modalUpdatePasswordBenevole').find("#btnValidateUpdatePassword").click(function() {
        jQuery('#modalUpdatePasswordBenevole').find('.warningData').hide();
        jQuery('#modalUpdatePasswordBenevole').find('.loaderData').show();
        jQuery('#modalUpdatePasswordBenevole').find('form').fadeOut();
        jQuery('#modalUpdatePasswordBenevole').find('.modal-footer').fadeOut();
        jQuery.post(
            ajaxurl,
            {
                action      : 'BDD_updatePassword',
                passOld     : jQuery('input[name="passBenevoleOld"]').val(),
                passNew1    : jQuery('input[name="passBenevoleN1"]').val(),
                passNew2    : jQuery('input[name="passBenevoleN2"]').val(),
            },
            function(output){
                let ret = parseInt(output);
                if (ret >=0 ){
                    jQuery('#modalUpdatePasswordBenevole').modal('hide');
                    returnToUpdateDB(ret);
                }
                else{
                    jQuery('#modalUpdatePasswordBenevole').find('.loaderData').hide();
                    jQuery('#modalUpdatePasswordBenevole').find('.warningData').show();
                    jQuery('#modalUpdatePasswordBenevole').find('form').fadeIn();
                    jQuery('#modalUpdatePasswordBenevole').find('.modal-footer').fadeIn();
                }
            }
        );
        
    });
 }


/**
 * 
 * @param {*} idBenevole 0 c'est pour le user courant, -1 pour l'ajout d'un user importé non actif
 * @param {*} idEvent 
 * @param {*} isFicheManager TRUE affiche la fiche manager
 */
function displayModalUserDataToUpdate(idBenevole=0, idEvent=0, idPeriode, isFicheManager=false){
    // clean des chargeurs
    jQuery('#modalUpdateDataBenevol').find('.loaderData').hide();
    jQuery('#modalUpdateDataBenevol').find('.warningData').hide();
    jQuery('#modalUpdateDataBenevol').find('#zoneSelecteurEdition').addClass("hidden");
    jQuery("#alertImage").addClass("hidden");
    jQuery("#alertImage").empty();
    // clean champs de saisi
    jQuery('#modalUpdateDataBenevol').find('input[type=text]').val('');
    jQuery('#modalUpdateDataBenevol').find('input[type=email]').val('');
    jQuery('#modalUpdateDataBenevol').find('input[name=userpic]').val('');
    jQuery('#modalUpdateDataBenevol').find('#output').prop("src", "");
    jQuery('#modalUpdateDataBenevol').find('#commentUser').html('');
    //jQuery('#modalUpdateDataBenevol').find('textarea').attr("cols");
    jQuery('#modalUpdateDataBenevol').find('input:radio').prop("checked", false);
    jQuery('#modalUpdateDataBenevol').find('input:checkbox').prop("checked", false);
    // jQuery('#modalUpdateDataBenevol').find('select').val(''); // il y a le selecteur "periode" pour l'ajoute manuel
    //appel de la fenete + bind
    jQuery('#modalUpdateDataBenevol').modal('toggle');
    jQuery('#modalUpdateDataBenevol').find('#formUpdateDataBenevole').hide();
    jQuery('#modalUpdateDataBenevol').find('.modal-footer').hide();
    
    // si ancien chargement des données
    //-----------------------------------------
    if (idBenevole >= 0){ // 0 cas du benevoles qui modifie ses infos perso
        jQuery('#modalUpdateDataBenevol').find('.modal-title').html("Mise à jour du bénévole");
        jQuery('#modalUpdateDataBenevol').find('.loaderData').fadeIn();
        jQuery.post(
            ajaxurl,
            {
                action: 'getDataBenevole',
                idEvent : idEvent,
                idbenevole : idBenevole,
                isFicheManager : isFicheManager ? 1 : 0,
            },
            function(output){
                data = JSON.parse(output);
                // identification
                //-------------------------------------------------------
                if (!isFicheManager){
                    jQuery('#modalUpdateDataBenevol').find('input[name="lastname"]').val(data.lastName );
                    jQuery('#modalUpdateDataBenevol').find('input[name="firstname"]').val(data.firstName);
                    jQuery('#modalUpdateDataBenevol').find('#zoneNomPrenom').show();
                    //jQuery('#modalUpdateDataBenevol').find('#zoneComment').hide();
                }
                else{
                    jQuery('#modalUpdateDataBenevol').find('#zoneNomPrenom').hide();
                    //jQuery('#modalUpdateDataBenevol').find('#zoneComment').show();
                }
                //jQuery('input[name="loginBenevole"]').val(data.login );
                //ft_creatLogin();
                //jQuery('input[name="passBenevole"]').val(data.pass);
    
                // contact
                //-------------------------------------------------------
                jQuery('#modalUpdateDataBenevol').find('input[name="email"]').val(data.email);
                jQuery('#modalUpdateDataBenevol').find('input[name="phoneFixe"]').val(data.phoneFixe);
                jQuery('#modalUpdateDataBenevol').find('input[name="phoneMobile"]').val(data.phoneMobile);
                jQuery('#modalUpdateDataBenevol').find('input[name="adresse"]').val(data.adresse);
                jQuery('#modalUpdateDataBenevol').find('input[name="cp"]').val(data.codePostal);
                jQuery('#modalUpdateDataBenevol').find('input[name="ville"]').val(data.ville);
                jQuery('#modalUpdateDataBenevol').find('#commentUser').html(data.commentaire);
    
                jQuery('#modalUpdateDataBenevol').find('.loaderData').fadeOut();
                jQuery('#modalUpdateDataBenevol').find('#formUpdateDataBenevole').fadeIn();
                jQuery('#modalUpdateDataBenevol').find('.modal-footer').fadeIn();
            }
        );
    }
    // sinon nouveau
    //-----------------------------------------
    else{
        jQuery('#modalUpdateDataBenevol').find('.modal-title').html("Ajout d'un bénévole inactif");
        jQuery('#modalUpdateDataBenevol').find('#zoneNomPrenom').show();
        jQuery('#modalUpdateDataBenevol').find('#formUpdateDataBenevole').fadeIn();
        jQuery('#modalUpdateDataBenevol').find('.modal-footer').fadeIn();
        jQuery('#modalUpdateDataBenevol').find('#zoneSelecteurEdition').removeClass("hidden");
    }
    
    // Envoie des données
    jQuery('#modalUpdateDataBenevol').find("#btnValidateUpdateData").unbind( "click" );		// reset du click pour la persistence
    jQuery('#modalUpdateDataBenevol').find("#btnValidateUpdateData").click(function() {
        jQuery('#modalUpdateDataBenevol').find('.warningData').hide();
        jQuery('#modalUpdateDataBenevol').find('.loaderData').show();
        jQuery('#modalUpdateDataBenevol').find('#formUpdateDataBenevole').fadeOut();
        jQuery('#modalUpdateDataBenevol').find('.modal-footer').fadeOut();

        // envoie des données
        //-------------------------------------------------------
        let data = new FormData();
        if (idBenevole == -1){
            data.append('action',"BDD_updateDataBenevoleNoActif");
            
            data.append('idEvent', idEvent);
            data.append('idPeriode', jQuery("#selectPeriodeAddBeneInactif").val());
        }
        else{
            data.append('action',"BDD_updateDataBenevole");
            data.append('idBenevole', idBenevole);
            data.append('idEvent', idEvent);
            data.append('idPeriode', idPeriode);
        }
        
        if (!isFicheManager){
            data.append('firstname', jQuery('#modalUpdateDataBenevol').find('input[name="firstname"]').val());
            data.append('lastname',  jQuery('#modalUpdateDataBenevol').find('input[name="lastname"]').val());
            //data.append('login',     jQuery('#login_ui').val());
        }
        // contact
        //-------------------------------------------------------
        data.append('adresse',   jQuery('#modalUpdateDataBenevol').find('input[name="adresse"]').val());
        data.append('cp',        jQuery('#modalUpdateDataBenevol').find('input[name="cp"]').val());
        data.append('ville',     jQuery('#modalUpdateDataBenevol').find('input[name="ville"]').val());
        data.append('phoneMobile', jQuery('#modalUpdateDataBenevol').find('input[name="phoneMobile"]').val());
        data.append('phoneFixe', jQuery('#modalUpdateDataBenevol').find('input[name="phoneFixe"]').val());
        data.append('email',     jQuery('#modalUpdateDataBenevol').find('input[name="email"]').val());
        data.append('commentUser', jQuery('#modalUpdateDataBenevol').find('textarea[name="commentUser"]').val());
        data.append('isFicheManager', isFicheManager ? 1 : 0);
        
        if (!isFicheManager){
            let userpic = jQuery('#userpic');
            //if( Array.isArray(userpic) ){
            if( userpic[0] ){
                let file = userpic[0].files[0];
                //var userpic = new FormData(jQuery("#userpic")[0]);
                data.append('userpic',file);
            }
        }
        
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
                let ret = parseInt(output);
                if (ret >=0 ){
                    jQuery('#modalUpdateDataBenevol').modal('hide');
                    if (isFicheManager){
                        getFicheBenevoleForManager(idBenevole, idEvent, idPeriode);
                    }
                    else{
                        //getFicheBenevole();
                        window.location.reload();
                    }
                    returnToUpdateDB(ret);
                }
                else{
                    jQuery('#modalUpdateDataBenevol').find('.loaderData').hide();
                    jQuery('#modalUpdateDataBenevol').find('.warningData').show();
                    jQuery('#modalUpdateDataBenevol').find('#formUpdateDataBenevole').fadeIn();
                    jQuery('#modalUpdateDataBenevol').find('.modal-footer').fadeIn();
                }
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
            } 
        });
    });
}





/**
 * supprime le user
 * mode: 0 : gestionnaire, sinon c'est le user courant
 * btn : le bouton du dom HTML qui a appelé la fonction, pour ainsi le mettre à jour
 */
 function deleteUserConfirmer(){
    jQuery('#modalDeleteBenevole').modal('toggle');
    jQuery("#btnDeleteBenevole").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnDeleteBenevole").click(function() {
        waitingToUpdateDB();
        jQuery('#modalDeleteBenevole').modal('hide');
        jQuery.post(
            ajaxurl,
            {
                'action': 'BDD_deteleBenevole',
            },
            function(output){
                // [V2] on redirige seulement si le compte est supprimé, avant l'erreur ne se voyait pas
                output = jQuery.trim(output);
                if (output.indexOf('http') === 0){
                    window.location = output;
                }
                else{
                    returnToUpdateDB(-1);
                    window.alert("Votre compte n'a pas pu être supprimé. Réessayez ou contactez l'organisateur.");
                }
            }
        ).fail(function(){
            returnToUpdateDB(-1); // [V2] erreur serveur : on rend la main
        });
    });
}




/**
 * supprime le user
 * mode: 0 : gestionnaire, sinon c'est le user courant
 * btn : le bouton du dom HTML qui a appelé la fonction, pour ainsi le mettre à jour
 */
 function deleteInscription(idEvent, idPeriode = null){
    jQuery('#titleAllEdition').addClass('hidden');
    jQuery('#titleSingleEdition').addClass('hidden');
    jQuery('#descSingleEdition').addClass('hidden');
    if (idPeriode){
        jQuery('#titleSingleEdition').removeClass('hidden');
    }
    else{
        jQuery('#titleAllEdition').removeClass('hidden');
        jQuery('#descSingleEdition').removeClass('hidden');
    }
    jQuery('#modalDeleteInscription').modal('toggle');
    jQuery("#btnDeleteInscription").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnDeleteInscription").click(function() {
        waitingToUpdateDB();
        jQuery('#modalDeleteInscription').modal('hide');
        jQuery.post(
            ajaxurl,
            {
                'action': 'BDD_deteleBenevoleInscriptionByCurrentUser',
                idEvent : idEvent,
                idPeriode : idPeriode,
            },
            function(output){
                //window.location = output;
                window.location.reload();
            }
        );
    });
}




function notifNewBene(idEvent, mode, stat){
    //waitingToUpdateDB();
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : 'BDD_notifNewBene',
            idEvent : idEvent,
            mode : mode,
            stat : stat,
        },
        success: function(output){
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        }
    });
}



function notifRespNewBene(idEvent, idPeriode, idSecteur, stat){
    //waitingToUpdateDB();
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : 'BDD_notifRespNewBene',
            idEvent : idEvent,
            idPeriode : idPeriode,
            idSecteur : idSecteur,
            stat : stat,
        },
        success: function(output){
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        }
    });
}
