

jQuery(document).ready(function() {
    // varaible global 
    // ------------------------------------------
    // pour récuperer le tableau du calendar en mode "reset"
    $defaultContainerTable = jQuery('#containerTable').clone();
    $defaultMainContainer = jQuery('#mainContainer').clone();
    // cas ou on donne un id secteur en URL
    let idSecteur = 0;
    let urlParams = new URLSearchParams(window.location.search);
    idSecteur = parseInt(urlParams.get('id'));
    reset_admin_ficheSecteur(null, idSecteur);
});



function reset_admin_ficheSecteur(idPeriode = null, idSecteur = 0){
    jQuery('#mainContainer').empty(); 
    jQuery('#mainContainer').append($defaultMainContainer.html());
    selecteurInLoader('#lSecteurs');

    if (idPeriode == null){
        idPeriode = jQuery("#lSecteursSelecterPeriode").val();
    }
    else{
        jQuery("#lSecteursSelecterPeriode").val(idPeriode);
    }

    jQuery.post(ajaxurl,{
            'action': 'getListSelecteurSecteur',
            idEvent : ft_getURLIdEvent(),
            idPeriode   : idPeriode,
        },
        function(output){
            selecteurInUnloader('#lSecteurs', output);
            // FAIL ! jQuery("#lSecteursSelecterPeriode").trigger( "click" );
            //findPeriodeSelecteur(jQuery("#lSecteursSelecterPeriode"),"#lSecteurs");

            // penser au scroll
            if (idSecteur > 0){
                // re position le scoll du selecteur et clique sur l'element pour afficher les datas
                //--------------------------------------------------
                /*
                let container = jQuery('#lSecteurs');
                let scrollTo =  jQuery('#lSecteurs').find("li[data-id="+idSecteur+"]");
                // Calculating new position of scrollbar
                let position = scrollTo.offset().top - container.offset().top + container.scrollTop();
                // Setting the value of scrollbar
                container.scrollTop(position);
                // on lance le clik pour afficher les elements (tableaus, btn de save, fiche)
                scrollTo.click();
                */
                selectAndClickOnItem('#lSecteurs', idSecteur);
            }
        }
    );
}




/**
 * appeler dans le fichier admin-ficheSecteur.php 
 * son appelle est généré dans la fonction ajax getUser
 * @param {*} idSecteur 
 */
 function getFicheSecteur(idSecteur, idEvent, idPeriode){	// on consulte
	jQuery('#ficheSecteur').empty(); 
	jQuery('.loaderDataSecteur').removeClass('invisible');
    //let lu = jQuery("#lSecteurs").find('li[data-id='+idSecteur+']');
    let e = getElementActivePure("#lSecteurs", false);
    let selectedOption = e[0];

	if(idSecteur !=null ){
		jQuery.post(ajaxurl,{
				action   : 'getHTMLFicheSecteur',
				idSecteur: idSecteur,
				idEvent: idEvent,
				idPeriode: idPeriode,
                rowHtml  : 1
			},
			function(output){
				jQuery('.loaderDataSecteur').addClass('invisible');
				jQuery('#ficheSecteur').empty(); 
				jQuery('#ficheSecteur').append(output.replaceAll('\\', ''));
				//jQuery('#ficheSecteur').append(output);
                selecteurOnEnable("#lSecteurs");
                displayMapByDataInLi(selectedOption);
			});
	}
}

/*https://www.section.io/engineering-education/how-to-build-a-real-time-location-tracker-using-leaflet-js/
    // geolocation
    
    if (!navigator.geolocation) {
        console.log("Your browser doesn't support geolocation feature!")
    } else {
        setInterval(() => {
            navigator.geolocation.getCurrentPosition(getPosition)
        }, 5000);
    };
    var marker, circle, lat, long, accuracy;
function getPosition(position) {
    // console.log(position)
    lat = position.coords.latitude
    long = position.coords.longitude
    accuracy = position.coords.accuracy

    if (marker) {
        map.removeLayer(marker)
    }

    if (circle) {
        map.removeLayer(circle)
    }

    marker = L.marker([lat, long])
    circle = L.circle([lat, long], { radius: accuracy })

    var featureGroup = L.featureGroup([marker, circle]).addTo(map)

    map.fitBounds(featureGroup.getBounds())

    console.log("Your coordinate is: Lat: " + lat + " Long: " + long + " Accuracy: " + accuracy)
}
*/




function setRenameSecteur(idEvent){
    let sectLab = jQuery('input[name="secteurLabelle"]').val();
    waitingToUpdateDB();
    jQuery.post(
        ajaxurl,
        {
            action     : 'BDD_renameSecteurLabelle',
            idEvent    : idEvent,
            secteurLabelle: sectLab,
        },
        function(output){
            if (output > 0){
                location.reload(true);
            }
            returnToUpdateDB(output);
        }
    );
}


function addPlanningUI(idDay){
    let time     = jQuery('#valHDebIdDay-'+idDay).html();
    let time_end = jQuery('#valHFinIdDay-'+idDay).html();
    let qMin     = jQuery('#qMin-'+idDay).val() ;
    let qMax     = jQuery('#qMax-'+idDay).val() ;
    let autoLock = (jQuery('#autoLock-'+idDay).is(":checked") == true ? 1 : 0);

    if ( qMin == "") qMin = 0;
    if ( qMax == "") qMax = 0;

    let data = " data-id-day="+idDay+" data-nb=0 data-is-empty=\"true\" data-time-end=\""+time_end+"\" data-qmin="+qMin+" data-qmax="+qMax+" data-auto-lock="+autoLock;
    ft_addOptionOnSelect('#lpHDebIdDay-'+idDay, -1, time, data, "desableBtnDeletePlanningUI(this)");
}

function updatePlanningUI(idDay){
    jQuery('#lpHDebIdDay-'+idDay).find('option:selected').each((index, obj) => {
        // on ne change pas la valeur
        let time     = jQuery('#valHDebIdDay-'+idDay).html();
        let time_end = jQuery('#valHFinIdDay-'+idDay).html();
        let timeSplit = jQuery(obj).html().split("-");
        jQuery(obj).data("time",  time );
        jQuery(obj).html( time + "-" +timeSplit[1] );
        jQuery(obj).data("timeEnd", time_end );
        jQuery(obj).data("qmin",  jQuery('#qMin-'+idDay).val() );
        jQuery(obj).data("qmax",  jQuery('#qMax-'+idDay).val() );
        jQuery(obj).data("autoLock",  (jQuery('#autoLock-'+idDay).is(":checked") == true ? 1 : 0) );
        jQuery(obj).data("locked",  (jQuery('#locked-'+idDay).is(":checked") == true ? 1 : 0) );
        
        // data(" != attr("     plus sécure d'agire sur le cache JQuery que sur le dom HTML
        /*jQuery(obj).attr("data-qmin",  jQuery('#qMin-'+idDay).val() );
        jQuery(obj).attr("data-qmax",  jQuery('#qMax-'+idDay).val() );
        jQuery(obj).attr("data-auto-lock",  (jQuery('#autoLock-'+idDay).is(":checked") == true ? 1 : 0) );*/
    });
}



function desableBtnDeletePlanningUI(elt){
    if(elt != null){
        //let time    = jQuery(elt).html();
        let time    = jQuery(elt).data("time");
        let time_end= jQuery(elt).data("timeEnd");
        let nbInscri= parseInt(jQuery(elt).data("nb"));
        let idDay   = jQuery(elt).data("idDay");
        let qMin    = jQuery(elt).data("qmin");
        let qMax    = jQuery(elt).data("qmax");
        let autoLock= jQuery(elt).data("autoLock");
        let locked  = jQuery(elt).data("locked");

        // clean
        jQuery('#autoLock-'+idDay).attr("checked", false);
        jQuery('#autoLock-'+idDay).prop("checked", false);
        jQuery('#locked-'+idDay).attr("checked", false);
        jQuery('#locked-'+idDay).prop("checked", false);


        if(nbInscri == 0 ){ // true : donc vide
            jQuery('#btnDeletePlanningIdDay-'+idDay).prop('disabled', false);
        }
        else{
            jQuery('#btnDeletePlanningIdDay-'+idDay).prop('disabled', true);
        }
        jQuery('#p1HDebIdDay-'+idDay).val(ft_timeToDecimal(time));
        jQuery('#valHDebIdDay-'+idDay).html(time);
        jQuery('#p1HFinIdDay-'+idDay).val(ft_timeToDecimal(time_end));
        jQuery('#valHFinIdDay-'+idDay).html(time_end);
        jQuery('#qMin-'+idDay).val(qMin);
        jQuery('#qMax-'+idDay).val(qMax);
        jQuery('#autoLock-'+idDay).attr("checked", (autoLock == 1 ? true : false ) );
        jQuery('#autoLock-'+idDay).prop("checked", (autoLock == 1 ? true : false ) );
        jQuery('#autoLock-'+idDay).attr("disabled", (qMax > 0 ? false : true ) );
        jQuery('#autoLock-'+idDay).prop("disabled", (qMax > 0 ? false : true ) );
        jQuery('#locked-'+idDay).attr("checked", (locked == 1 ? true : false ) );
        jQuery('#locked-'+idDay).prop("checked", (locked == 1 ? true : false ) );
    }
}


/**
 * modifie ou ajoute un secteur
 * btn : le bouton du dom HTML qui a appelé la fonction, pour ainsi le mettre à jour=
 * @param {*} idEvent 
 * @param {*} idSecteur 
 * @param {*} loc 
 * @param {*} zoom 
 * @param {*} prefix_editeur_map : nom du id JS pour la map
 */
 function editAddSecteur(idEvent, idPeriode, idSecteur=null, loc, zoom, prefix_editeur_map=""){
    // clean champs de saisi
    jQuery('#modalAddUpdateSecteur').find('input[type="text"]').val('');
    jQuery('#modalAddUpdateSecteur').find('input[type="number"]').val('');
    jQuery('#modalAddUpdateSecteur').find('textarea').val('');
    jQuery('#modalAddUpdateSecteur').find('input[type="range"]').val('8');
    jQuery('#modalAddUpdateSecteur').find('.timeRange').html('8:00');
    jQuery('#modalAddUpdateSecteur').find('.timeRangeSelect').empty();
    jQuery('#modalAddUpdateSecteur').find('input[type="checkbox"]').attr('checked',false);
    // [V2] on remet les points par défaut, sinon on gardait ceux du dernier secteur modifié
    jQuery('#modalAddUpdateSecteur').find('select[name="selectDifficulty"]').prop('selectedIndex', 0);
    // [V2] à la création on prend l'édition affichée, sinon le secteur allait toujours dans la dernière édition
    if (idPeriode == null){
        let idPeriodeSelect = parseInt(jQuery("#lSecteursSelecterPeriode").val());
        if (idPeriodeSelect > 0) idPeriode = idPeriodeSelect;
    }
    //appel de la fenetre + bind
    jQuery('#formAddUpdateSecteur').hide();
    jQuery('#modalAddUpdateSecteur').find('.loaderData').hide();
    jQuery('#modalAddUpdateSecteur').find('.modal-title').html("Ajout");
    jQuery('#modalAddUpdateSecteur').modal('toggle');

    let e = getElementActivePure("#lSecteurs", false);
    let lu = e[0];
    let e_nameSecteur = jQuery("#modalAddUpdateSecteur").find('input[name="nameSecteur"]');
    let e_descSecteur = jQuery("#modalAddUpdateSecteur").find('textarea[name="descSecteur"]');
    let e_locZoom = jQuery("#modalAddUpdateSecteur").find('input[name="locZoom"]');
    let e_selectDifficulty = jQuery("#modalAddUpdateSecteur").find('select[name="selectDifficulty"]');

    // chargement des données pour un update
    // --------------------------------------------
    if (idSecteur > 0 && lu){
        jQuery('#modalAddUpdateSecteur').find('.modal-title').html("Mise à jour - "+lu.data("name"));
        jQuery('#modalAddUpdateSecteur').find('.loaderData').fadeIn();
        
        e_nameSecteur.val(lu.data("name"));
        e_descSecteur.val(lu.data("desc"));
        e_locZoom.val(lu.data("zoom"));
        // e_selectDifficulty.find('option[value='+lu.data("difficulty")+']').attr('selected','selected');
        e_selectDifficulty.find('option').removeAttr('selected');
        let d = lu.data("difficulty");
        e_selectDifficulty.find('option').each(function() {
            if(jQuery(this).val() == lu.data("difficulty")) {
                jQuery(this).prop("selected", true);
            }
        });
        //visible
        if ( parseInt(lu.data("isVisible")) == 0){ // non
            document.getElementById("cbIsVisibleSecteur").checked = false;
        }
        else{
            document.getElementById("cbIsVisibleSecteur").checked = true;
        }
        jQuery('#modalAddUpdateSecteur').find('.loaderData').fadeOut();
        jQuery('#formAddUpdateSecteur').fadeIn();
        // lancer l'affichage de la carte
        let z = (lu.data("zoom") ? lu.data("zoom") : zoom);
        setTimeout( displayMap, 200, prefix_editeur_map, 400, loc, lu.data("loc"), z, "<b>"+e_nameSecteur.val()+"</b>", 1, 1, 0, 1);
    }
    else{
        jQuery('#formAddUpdateSecteur').fadeIn();
        // lancer l'affichage de la carte
        setTimeout( displayMap, 200, prefix_editeur_map, 400, loc, [], zoom, "<b>Nouveau</b>", 1, 1, 0, 1);
    }
    
    // Envoie des données
    // --------------------------------------------
    jQuery("#btnAddSecteur").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnAddSecteur").click(function() {
        waitingToUpdateDB();
        jQuery('#modalAddUpdateSecteur').modal('hide');

        let isVisible = Number(jQuery('#cbIsVisibleSecteur').is(':checked'));
        let locLat  = jQuery('#modalAddUpdateSecteur').find('input[name="locLat"]').val();
        let locLong = jQuery('#modalAddUpdateSecteur').find('input[name="locLong"]').val();
        let strPosition = "["+locLat+", "+locLong+"]";
        let difficulty  = e_selectDifficulty.val();

        // Si ancien secteur
        if (idSecteur > 0){
            jQuery.post(
                ajaxurl,
                {
                    action     : 'BDD_updateSecteur',
                    idEvent    : idEvent,
                    idPeriode  : idPeriode,
                    idSecteur  : idSecteur,
                    nameSecteur: e_nameSecteur.val(),
                    descSecteur: e_descSecteur.val(),
                    locSecteur : strPosition,
                    locZoom    : e_locZoom.val(),
                    isVisible  : isVisible,
                    difficulty : difficulty,
                },
                function(output){
                    reset_admin_ficheSecteur(null, idSecteur);
                    returnToUpdateDB(output);
                }
            );
        }
        // Si nouveau secteur
        else{
            jQuery.post(
                ajaxurl,
                {
                    'action'    : 'BDD_addSecteur',
                    idEvent     : idEvent,
                    idPeriode   : idPeriode,
                    nameSecteur : e_nameSecteur.val(),
                    descSecteur : e_descSecteur.val(),
                    locSecteur  : strPosition,
                    locZoom     : e_locZoom.val(),
                    isVisible   : isVisible,
                    difficulty  : difficulty,
                },
                function(output){
                    reset_admin_ficheSecteur();
                    returnToUpdateDB(output);
                }
            );
        }

    });
}





/**
 * upodate du planning d'un secteur
 */
function showModalUpdatePlanningSecteur(){
    // clean champs de saisi
    jQuery('#modalUpdatePlanningSecteur').find('#NoDay').hide();
    jQuery('#modalUpdatePlanningSecteur').find('input[type="text"]').val('');
    jQuery('#modalUpdatePlanningSecteur').find('input[type="number"]').val('');
    jQuery('#modalUpdatePlanningSecteur').find('input[type="range"]').val('8');
    jQuery('#modalUpdatePlanningSecteur').find('.timeRange').html('8:00');
    jQuery('#modalUpdatePlanningSecteur').find('.timeRangeSelect').empty();
    jQuery('#modalUpdatePlanningSecteur').find('input[type="checkbox"]').attr('checked',false);
    //appel de la fenetre + bind
    jQuery('#formAddUpdatePlanningSecteur').hide();
    jQuery('#modalUpdatePlanningSecteur').find('.loaderData').hide();
    jQuery('#modalUpdatePlanningSecteur').modal('toggle');

    let e           = getElementActivePure("#lSecteurs", false);
    let lu          = e[0];
    let idSecteur   = lu.data("id");
    let idEvent     = ft_getURLIdEvent();
    let idPeriode   = jQuery("#selectPeriode").val();

    // chargement des données pour un update
    // --------------------------------------------
    if (idSecteur > 0){
        jQuery('#modalUpdatePlanningSecteur').find('.loaderData').fadeIn();
        
        jQuery.post(
            ajaxurl,
            {
                'action'    : 'getHTMLFormPlanningOfSecteur',
                idEvent     : idEvent,
                idPeriode   : idPeriode,
                idSecteur   : idSecteur,
            },
            function(output){
                jQuery('#modalUpdatePlanningSecteur').find('#containerArrayPlanning').empty();
                jQuery('#modalUpdatePlanningSecteur').find('#containerArrayPlanning').append(output);
                if (output && output.length >0 ){
                /*
                let planning = JSON.parse(output);
                if (planning && planning.length >0 ){
                    planning.forEach(jour => {
                        let aHoraire    = jour.time.split(",");
                        let aPlanningID = jour.planning_id.split(",");
                        let qMin        = jour.qMin.split(",");
                        let qMax        = jour.qMax.split(",");
                        let autoLock    = jour.autoLock.split(",");
                        let locked      = jour.locked.split(",");
                        let tabPlanningIdNoEmpty = null;
                        if (jour.isEmptyBenevole != null){
                            tabPlanningIdNoEmpty = jour.isEmptyBenevole.split(",");
                            tabPlanningIdNoEmpty = jQuery.map( tabPlanningIdNoEmpty, function( a ) {
                                let temp = a.split(":");
                                return temp[0];
                                // on créer un tableau asso avec en clés l'id planning
                                /*
                                Object.keys(obj);
                                if (temp.length == 2){
                                    return {
                                        [temp[0]]: temp[1]
                                      };
                                }
                                else{
                                    return a;
                                } --- *
                            });
                        }
                        for (let i = 0; i < aHoraire.length; i++) {
                            let isEmpty = (jQuery.inArray( aPlanningID[i], tabPlanningIdNoEmpty ) == -1 ? true : false );
                            //ft_addOptionOnSelect('#lpHDebIdDay-'+jour.jour_id, aPlanningID[i], aHoraire[i], 'Impossible à supprimer, il y a des bénévoles', isEmpty );
                            
                            let data = " data-id-day="+jour.jour_id
                                    +  " data-is-empty="+isEmpty
                                    +  " data-qmin="+qMin[i]
                                    +  " data-qmax="+qMax[i]
                                    +  " data-auto-lock="+autoLock[i]
                                    +  " data-locked="+locked[i];
                            ft_addOptionOnSelect('#lpHDebIdDay-'+jour.jour_id, aPlanningID[i], aHoraire[i], data, "desableBtnDeletePlanningUI(this)");
                        }
                    });*/
                }
                else{
                    jQuery('#modalUpdatePlanningSecteur').find('#NoDay').show();
                    
                }
                jQuery('#modalUpdatePlanningSecteur').find('.loaderData').fadeOut();
                jQuery('#formAddUpdatePlanningSecteur').fadeIn();
            }
        );


        // Envoie des données
        // --------------------------------------------
        jQuery("#btnSavePlanningSecteur").unbind( "click" );		// reset du click pour la persistence
        jQuery("#btnSavePlanningSecteur").click(function() {
            waitingToUpdateDB();
            viderCalendar();
            jQuery('#modalUpdatePlanningSecteur').modal('hide');

            // on recupere les planning des secteurs
            let tabPlanning = [];
            let listSelect = jQuery('.timeRangeSelect');
            let nbJour = listSelect.length;

            // le foreach ou le each du jquery faild  !!!!!
            //for(let a in arr){
            for(let i=0; i<nbJour; i++){
                let jourId    = parseInt(jQuery(listSelect[i]).data("jour-id"));
                jQuery('#lpHDebIdDay-'+jourId).find('option').each((index, obj) => {
                    let isDelete = jQuery(obj).is(":hidden");
                    let planningId = jQuery(obj).val();
                    let jour     = jourId;
                    let horaire  = jQuery(obj).data("time");//jQuery(obj).html();
                    let hFin     = jQuery(obj).data("timeEnd");//jQuery(obj).html();
                    let qmin     = jQuery(obj).data("qmin");
                    let qmax     = jQuery(obj).data("qmax");
                    let autoLock = jQuery(obj).data("autoLock");
                    let locked   = jQuery(obj).data("locked");
                    // on n'insert pas des plannings nouveaux qui sont supprimés sur l'UI
                    if (isDelete == true && planningId < 0){
                    }
                    else{
                        tabPlanning.push({'planningId':planningId
                                        , 'jour': jour
                                        , 'horaire': horaire
                                        , 'hFin':hFin
                                        , 'qmin':qmin
                                        , 'qmax':qmax
                                        , 'autoLock':autoLock
                                        , 'locked':locked
                                        , 'isDelete':isDelete});
                    }
                });
            }
            
            jQuery.post(
                ajaxurl,
                {
                    action     : 'BDD_updatePlanningSecteur',
                    idEvent    : idEvent,
                    idPeriode  : idPeriode,
                    idSecteur  : idSecteur,
                    planning   : tabPlanning
                },
                function(output){
                    //reset_admin_ficheSecteur(idSecteur);
                    findDataById('editCalendarBySecteur', idSecteur, idEvent, idPeriode);
                    returnToUpdateDB(output);
                }
            );

        });
    }
}



/**
 * upodate du planning d'un secteur
 * @param {*} dayOrPlanning entier 0 ou 1 pour BDD_CRUD_Secteur_GPS
 * @param {*} idGPS id planning ou id planning config
 * @param {*} tabGPS_p table de 2 elements (lat et long)
 * @param {*} zoom_p entier
 * @param {*} change_lieu 0 : lieux identique au 1er 1: différent srt pour hide/show le boutons de supp
 */
function showModalCRUDSecteurGPS(dayOrPlanning, idGPS, tabGPS_p, zoom_p, change_lieu, prefixIdContainerMap){
    // clean champs de saisi
    jQuery('#modalCRUDSecteurGPS').find('#NoDay').hide();
    jQuery('#modalCRUDSecteurGPS').find('input[type="text"]').val('');
    jQuery('#modalCRUDSecteurGPS').find('input[type="number"]').val('');
    jQuery('#modalCRUDSecteurGPS').find('input[type="range"]').val('8');
    jQuery('#modalCRUDSecteurGPS').find('.timeRange').html('8:00');
    jQuery('#modalCRUDSecteurGPS').find('.timeRangeSelect').empty();
    jQuery('#modalCRUDSecteurGPS').find('input[type="checkbox"]').attr('checked',false);
    //appel de la fenetre + bind
    jQuery('#formCRUDSecteurGPS').hide();
    jQuery('#modalCRUDSecteurGPS').find('.loaderData').hide();
    jQuery('#modalCRUDSecteurGPS').modal('toggle');
    // gestion du bouton de suppression
    if (change_lieu == 1){
        //on affiche le bouton de suppression
        jQuery('#modalCRUDSecteurGPS').find("#btnSuppSecteurGPS").show();
    }
    else{
        //on cache le bouton de suppression
        jQuery('#modalCRUDSecteurGPS').find('#btnSuppSecteurGPS').hide();
    }


    let e           = getElementActivePure("#lSecteurs", false);
    let lu          = e[0];
    let idSecteur   = lu.data("id");
    let idEvent     = ft_getURLIdEvent();
    let idPeriode   = jQuery("#selectPeriode").val();

    let zoom_s    = lu.data("zoom");
    let tabGPS_s  = lu.data("loc");

    // msie a jour des champs de saisi
    // --------------------------------------
    if (tabGPS_p != null && tabGPS_p.length == 2){
        jQuery("#locLatSecteurGPS").val(tabGPS_p[0]);
        jQuery("#locLongSecteurGPS").val(tabGPS_p[1]);
        if (tabGPS_s == null || tabGPS_s.length != 2){
            tabGPS_s = tabGPS_p;
        }
    }
    else if (tabGPS_s != null && tabGPS_s.length== 2){
        jQuery("#locLatSecteurGPS").val(tabGPS_s[0]);
        jQuery("#locLongSecteurGPS").val(tabGPS_s[1]);
    }
    if (zoom_p != null && zoom_p > 0){
        jQuery("#locZoomSecteurGPS").val(zoom_p);
    }
    else if (zoom_s != null && zoom_s > 0){
        jQuery("#locZoomSecteurGPS").val(zoom_s);
    }


    // chargement des données MAP pour un update
    // --------------------------------------------
    jQuery('#modalCRUDSecteurGPS').find('.loaderData').fadeOut();
    jQuery('#formCRUDSecteurGPS').fadeIn();
    setTimeout( displayMap, 300, prefixIdContainerMap, 250, tabGPS_s, tabGPS_p, (zoom_p != null ? zoom_p: zoom_s), "<b>"+lu.data("name")+"</b>", 1, 0);
    
    // Envoie des données
    // --------------------------------------------
    jQuery("#btnSaveSecteurGPS").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnSaveSecteurGPS").click(function() {
        waitingToUpdateDB();
        jQuery('#formCRUDSecteurGPS').hide();
        jQuery('#modalCRUDSecteurGPS').find('.loaderData').show();

        let locLat  = jQuery('#modalCRUDSecteurGPS').find('input[name="locLat"]').val();
        let locLong = jQuery('#modalCRUDSecteurGPS').find('input[name="locLong"]').val();
        let strPosition = "["+locLat+", "+locLong+"]";
        let zoom = jQuery('#modalCRUDSecteurGPS').find('input[name="locZoom"]').val();

        jQuery.post(
            ajaxurl,
            {
                'action'    : 'BDD_CRUD_Secteur_GPS',
                idEvent     : idEvent,
                idSecteur   : idSecteur,
                mode        : dayOrPlanning,
                idp         : idGPS,
                localisation: strPosition,
                zoom        : zoom,
            },
            function(output){
                jQuery('#modalCRUDSecteurGPS').modal('toggle');
                reset_admin_ficheSecteur(null, idSecteur);
                returnToUpdateDB(output);
            }
        );
    });
    
    
    // suppression
    // --------------------------------------------
    jQuery("#btnSuppSecteurGPS").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnSuppSecteurGPS").click(function() {
        waitingToUpdateDB();
        jQuery('#formCRUDSecteurGPS').hide();
        jQuery('#modalCRUDSecteurGPS').find('.loaderData').show();
        jQuery.post(
            ajaxurl,
            {
                'action'    : 'BDD_CRUD_Secteur_GPS',
                idEvent     : idEvent,
                idSecteur   : idSecteur,
                mode        : dayOrPlanning,
                idp         : idGPS*-1,
            },
            function(output){
                jQuery('#modalCRUDSecteurGPS').modal('toggle');
                reset_admin_ficheSecteur(null, idSecteur);
                returnToUpdateDB(output);
            }
        );
    });

}







/**
 * upodate Data question du planning d'un secteur sur un jour et/ou heure précis
 * @param {*} dayOrPlanning entier 0 ou 1 pour BDD_CRUD_Secteur_GPS
 * @param {*} idGPS id planning ou id planning config
 * @param {*} tabGPS_p table de 2 elements (lat et long)
 * @param {*} zoom_p entier
 * @param {*} change_lieu 0 : lieux identique au 1er 1: différent srt pour hide/show le boutons de supp
 */
function showModalCRUDSecteurDataTimeDay(dayOrPlanning, change_lieu, prefixIdContainerMap){
    // clean champs de saisi
    jQuery('#modalCRUDSecteurDataTimeDay').find('#NoDay').hide();
    jQuery('#modalCRUDSecteurDataTimeDay').find('input[type="text"]').val('');
    jQuery('#modalCRUDSecteurDataTimeDay').find('input[type="number"]').val('');
    jQuery('#modalCRUDSecteurDataTimeDay').find('input[type="range"]').val('8');
    jQuery('#modalCRUDSecteurDataTimeDay').find('.timeRange').html('8:00');
    jQuery('#modalCRUDSecteurDataTimeDay').find('.timeRangeSelect').empty();
    jQuery('#modalCRUDSecteurDataTimeDay').find('input[type="checkbox"]').attr('checked',false);
    //appel de la fenetre + bind
    jQuery('#formCRUDSecteurDataTimDay').hide();
    jQuery('#modalCRUDSecteurDataTimeDay').find('.loaderData').hide();
    jQuery('#modalCRUDSecteurDataTimeDay').modal('toggle');
    // gestion du bouton de suppression
    if (change_lieu == 1){
        //on affiche le bouton de suppression
        jQuery('#modalCRUDSecteurDataTimeDay').find("#btnSuppSecteurDataTimeDay").show();
    }
    else{
        //on cache le bouton de suppression
        jQuery('#modalCRUDSecteurDataTimeDay').find('#btnSuppSecteurDataTimeDay').hide();
    }


    let e           = getElementActivePure("#lSecteurs", false);
    let lu          = e[0];
    let idSecteur   = lu.data("id");
    let idEvent     = ft_getURLIdEvent();
    let idPeriode   = jQuery("#selectPeriode").val();

    // chargement des données MAP pour un update
    // --------------------------------------------
    jQuery('#modalCRUDSecteurDataTimeDay').find('.loaderData').fadeOut();
    jQuery('#formCRUDSecteurDataTimeDay').fadeIn();

    resetAccordionStructure();


    // Envoie des données
    // --------------------------------------------
    jQuery("#btnSaveSecteurDataTimeDay").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnSaveSecteurDataTimeDay").click(function() {
        waitingToUpdateDB();
        jQuery('#formCRUDSecteurDataTimeDay').hide();
        jQuery('#modalCRUDSecteurDataTimeDay').find('.loaderData').show();

        let locLat  = jQuery('#modalCRUDSecteurDataTimeDay').find('input[name="locLat"]').val();
        let locLong = jQuery('#modalCRUDSecteurDataTimeDay').find('input[name="locLong"]').val();
        let strPosition = "["+locLat+", "+locLong+"]";
        let zoom = jQuery('#modalCRUDSecteurDataTimeDay').find('input[name="locZoom"]').val();

        jQuery.post(
            ajaxurl,
            {
                'action'    : 'BDD_CRUD_Secteur_DataTimeDay',
                idEvent     : idEvent,
                idSecteur   : idSecteur,
                mode        : dayOrPlanning,
                idp         : idGPS,
            },
            function(output){
                jQuery('#modalCRUDSecteurDataTimeDay').modal('toggle');
                reset_admin_ficheSecteur(null, idSecteur);
                returnToUpdateDB(output);
            }
        );
    });
    
    
    // suppression
    // --------------------------------------------
    jQuery("#btnSuppSecteurDataTimeDay").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnSuppSecteurDataTimeDay").click(function() {
        waitingToUpdateDB();
        jQuery('#formCRUDSecteurDataTimeDay').hide();
        jQuery('#modalCRUDSecteurDataTimeDay').find('.loaderData').show();
        jQuery.post(
            ajaxurl,
            {
                'action'    : 'BDD_CRUD_Secteur_DataTimeDay',
                idEvent     : idEvent,
                idSecteur   : idSecteur,
                mode        : dayOrPlanning,
                idp         : idGPS*-1,
            },
            function(output){
                jQuery('#modalCRUDSecteurDataTimeDay').modal('toggle');
                reset_admin_ficheSecteur(null, idSecteur);
                returnToUpdateDB(output);
            }
        );
    });

}




/**
 * ajout d'un secteur
 * @param : idSecteur
 */
function confirmeDeleteSecteur(idEvent, idSecteur){
    //appel de la fenete + bind
    jQuery('#modalDeleteSecteur').modal('toggle');
    jQuery('#modalDeleteSecteur').find('.loaderData').hide();
    jQuery('#modalDeleteSecteur').find('.modal-footer').show();
    // on regarde combien s'il y a la ligne du tableau indiquant si le secteur est vide
    if (jQuery('#secteur-vide').val() == null ){  // ligne presente => vide de benevoles
        jQuery('#modalDeleteSecteur').find('.text-center').empty();
        jQuery('#modalDeleteSecteur').find('.text-center').append("Des bénévoles sont affectés sur ce secteur.");
        jQuery('#modalDeleteSecteur').find('.text-center').append("Veuillez les sortir de ce secteur pour supprimer ce dernier.");
        // gestion des bouttons
        jQuery('#btnDeleteSecteur').hide();
        jQuery('#btnDeleteSecteurOk').show();
        jQuery("#btnDeleteSecteurOk").click(function() {
            jQuery('#modalDeleteSecteur').modal('hide');
        });
    }
    else{
        jQuery('#modalDeleteSecteur').find('.text-center').empty();
        jQuery('#modalDeleteSecteur').find('.text-center').append("Confirmez-vous la suppréssion du secteur ?");
        // gestion des bouttons
        jQuery('#btnDeleteSecteurOk').hide();
        jQuery('#btnDeleteSecteur').show();
        // Envoie des données
        jQuery("#btnDeleteSecteur").unbind( "click" );		// reset du click pour la persistence
        jQuery("#btnDeleteSecteur").click(function() {
            waitingToUpdateDB();
            jQuery('#modalDeleteSecteur').modal('hide');
            let idPeriode = null;
            let radio =  parseInt(jQuery('input[name="deleteForAllPeriode"]:checked').val());
            if ( radio == 1 ){
                idPeriode = jQuery('#selectPeriodeForDeleteSecteur').val();
            }
            jQuery.post(
                ajaxurl,
                {
                    'action': 'BDD_deleteSecteur',
                    idEvent    : idEvent,
                    idPeriode  : idPeriode,
                    idSecteur   : idSecteur,
                },
                function(output){
                    reset_admin_ficheSecteur();
                    returnToUpdateDB(output);
                }
            );
        });
    }
}


/**
 * affiche la modal et bind le "selecteur periode" sur change à la fonction addBenevole
 * @param {*} titleModal 
 * @param {*} idSecteur 
 * @param {*} idEvent 
 * @param {*} idPeriode 
 * @param {*} listBenevoleId 
 */
function showModalAddResponsableSecteur(titleModal, idSecteur, idEvent, listBenevoleId) {
    if (idSecteur != null && idEvent != null ) {
        //appel de la feneter 
        jQuery('#modalAddBenevole .modal-title').html(titleModal);
        jQuery('#modalAddBenevole').modal('toggle');
        jQuery('#modalAddBenevole').find('.modal-footer').hide();
        // clean champs de saisi
        selecteurInLoader("#listBenevole", true, true);
        //jQuery('#cbEdition').hide();
        //bind le "selecteur periode" sur change 
        jQuery("#listBenevoleSelecterPeriode").off('change');
        jQuery("#listBenevoleSelecterPeriode").change(function () {
            // clean champs de saisi sauf le selecteur des periodes
            selecteurInLoader("#listBenevole", true, false);
            addResponsableSecteur(idSecteur, idEvent, listBenevoleId);
        });
        //jQuery("#listBenevoleSelecterPeriode").change();
        addResponsableSecteur(idSecteur, idEvent, listBenevoleId);
    }
}

/**
 * appeler dans le fichier admin-ficheSecteur.php
 * son appelle est généré dans la fonction JS getFicheSecteur
 * @param idSecteur
 * @param idEvent
 */
function addResponsableSecteur(idSecteur, idEvent, listBenevoleId) {
    if (idSecteur != null && idEvent != null ) {
        // chargement des données on prende la periode du seleceur data
        // ------------------------------------------------------------------------
        jQuery('#modalAddBenevole').find('.loaderData').fadeIn();
        // ATTENTION : on prend l'IDPeriode sur selecteur de benevole
        let idPeriode = getSelecteurPeriode("#listBenevole");
        // on ajoute les info sur le bouton HTML DU filtre
        jQuery("#listBenevoleFiltreA").data("ids", idSecteur);
        jQuery("#listBenevoleFiltreA").data("ide", idEvent);
        jQuery("#listBenevoleFiltreA").data("idp", idPeriode);
        jQuery("#listBenevoleFiltreA").data("lidb", listBenevoleId);
        jQuery.post(ajaxurl, {
                action: 'getListSelecteurBenevole', //'getListResponsableSecteur'
                idEvent: idEvent,
                idPeriode: idPeriode,
                isMutliSelect: 1,
                listBenevoleId : listBenevoleId,
                idSecteur : idSecteur,
            },
            function (output) {
                //jQuery('#cbEdition').show();
                jQuery('#modalAddBenevole').find('.modal-footer').show();
                selecteurInUnloader("#listBenevole", output, true);
                //findPeriodeSelecteur(jQuery("#listBenevoleSelecterPeriode"), "#listBenevole");
            }
        );

        // Envoie des données on prend la periode dans le canvas/EDT
        // ------------------------------------------------------------------------
        jQuery("#btnAddBenevoleOk").unbind("click"); // reset du click pour la persistence
        jQuery("#btnAddBenevoleOk").click(function () {
            jQuery('#modalAddBenevole').modal('hide');
            waitingToUpdateDB();
            // on recherche tous les check
            let listResp = getElementActive("#listBenevole");
            // ATTENTION : on prend l'IDPeriode sur lequel on travail dans le canvas/EDT
            let idPeriode = jQuery("#selectPeriode").val();
            jQuery.post(
                ajaxurl,
                {
                    action: 'BDD_updateResponsableSecteur',
                    idSecteur: idSecteur,
                    idEvent: idEvent,
                    idPeriode: idPeriode,
                    //idPeriode: jQuery("#lSecteursSelecterPeriode").val(),
                    listRespId: listResp,
                },
                function (output) {
                    //location.reload();
                    getFicheSecteur(idSecteur, idEvent, idPeriode);
                    returnToUpdateDB(output);
                }
            );


        });

    }
}

function reset_selecteur_benevole_by_filtre(filtreChamps, filtreOperateur, filtreValeur, filtreOrAND){
    // on recupere les données
    let idSecteur = jQuery("#listBenevoleFiltreA").data("ids");
    let idEvent = jQuery("#listBenevoleFiltreA").data("ide");
    let idPeriode = jQuery("#listBenevoleFiltreA").data("idp");
    let listBenevoleId = jQuery("#listBenevoleFiltreA").data("lidb");
    if (idSecteur != null && idEvent != null ) {
        // clean champs de saisi
        selecteurInLoader("#listBenevole", true, true);
        //jQuery('#cbEdition').hide();
        // chargement des données
        // ------------------------------------------------------------------------
        jQuery('#modalAddBenevole').find('.loaderData').fadeIn();
        jQuery.post(ajaxurl, {
                action: 'getListSelecteurBenevole', //'getListResponsableSecteur'
                idEvent: idEvent,
                idPeriode: idPeriode,
                isMutliSelect: 1,
                listBenevoleId : listBenevoleId,
                idSecteur : idSecteur,
                filtreChamps: filtreChamps,
                filtreOperateur: filtreOperateur,
                filtreValeur: filtreValeur,
                filtreOrAND : filtreOrAND,
            },
            function (output) {
                //jQuery('#cbEdition').show();
                jQuery('#modalAddBenevole').find('.modal-footer').show();
                selecteurInUnloader("#listBenevole", output, true);
                //findPeriodeSelecteur(jQuery("#listBenevoleSelecterPeriode"), "#listBenevole");
            }
        );
    }
}



/**
 * affiche la modal et bind le "selecteur periode" sur change à la fonction addBenevole
 * @param {*} currClic : this
 * @param {*} idEvent 
 * @param {*} idPlanning 
 * @param {*} titleModal : titre pour ma fenetre
 * @param {*} idSecteur 
 * @param {*} tempo  : matin aprem soir
 */
function showModalAddBenevole(currClic, idEvent, idPlanning, titleModal, idSecteur=null, tempo=null) {
    if (idPlanning != null) {
        //appel de la feneter
        jQuery('#modalAddBenevole .modal-title').html(titleModal);
        jQuery('#modalAddBenevole').modal('toggle');
        jQuery('#modalAddBenevole').find('.modal-footer').hide();
        //bind le "selecteur periode" sur change 
        //jQuery('#cbEdition').hide();
        //jQuery("#listBenevoleSelecterPeriode").unbind("change"); // reset du click pour la persistence
        jQuery("#listBenevoleSelecterPeriode").off('change');
        jQuery("#listBenevoleSelecterPeriode").change(function () {
                let idPeriode = jQuery("#listBenevoleSelecterPeriode").val();
                // on ajoute les info sur le bouton HTML DU filtre
                let listBenevoleId = [];
                jQuery('input[name="benevoleDispo[]"][data-planning-id='+idPlanning+']').map(function () {
                    //listE.push(jQuery(this).attr("data-id-benevole"));
                    listBenevoleId.push(this.value);
                });
                //let istFirstCall = (typeof $("#listBenevoleFiltreA").data('ids') === 'undefined');
                jQuery("#listBenevoleFiltreA").data("ids", idSecteur);
                jQuery("#listBenevoleFiltreA").data("ide", idEvent);
                jQuery("#listBenevoleFiltreA").data("idp", idPeriode);
                jQuery("#listBenevoleFiltreA").data("lidb", listBenevoleId);
                addBenevole(currClic, idEvent, idPeriode, idPlanning, idSecteur, tempo, false, listBenevoleId);
            }
        );
        jQuery("#listBenevoleSelecterPeriode").change();
    }
}

/**
 * appeler dans le fichier admin_ficheBenevole.php  et inscription.php
 * appel un modal et affiche une liste des secteur du jour 
 * retourne la liste des secteurs du jour et de la journée(timeDay: matin/aprem)
 * @param currClic obj qui à appelé la fonction
 * @param idEvent id event
 * @param idPlanning id Planning
 * @param idSecteur id secteur
 * @param tempo 1 : matin, 2 : aprem, 3 : Soir
 */
function addBenevole(currClic, idEvent, idPeriode, idPlanning, idSecteur=null, tempo=null, istFirstCall=true, listBenevoleId=[]) {
    if (idPlanning != null) {
        // clean champs de saisi
        selecteurInLoader("#listBenevole", true, istFirstCall);
        // chargement des données
        // ------------------------------------------------------------------------
        //let listBenevoleId = [];
        if ( listBenevoleId.length == 0 ){
            jQuery('input[name="benevoleDispo[]"][data-planning-id='+idPlanning+']').map(function () {
                //listE.push(jQuery(this).attr("data-id-benevole"));
                listBenevoleId.push(this.value);
            });
        }
        jQuery('#modalAddBenevole').find('.loaderData').fadeIn();
        jQuery.post(ajaxurl, {
                action: 'getListSelecteurBenevole', //'getListResponsableSecteur'
                isMutliSelect: 1,
                idEvent : idEvent,
                idPeriode: idPeriode,
                listBenevoleId : listBenevoleId,
                idSecteur : idSecteur,
                idPlanning : idPlanning,
                tempo : tempo,
            },
            function (output) {
                jQuery('#modalAddBenevole').find('.modal-footer').show();
                selecteurInUnloader("#listBenevole", output, true);
                //findPeriodeSelecteur(jQuery("#listBenevoleSelecterPeriode"), "#listBenevole");
            }
        );

        // Envoie des données sur le DOM pas en DATA BASE 
        // ------------------------------------------------------------------------
        jQuery("#btnAddBenevoleOk").unbind("click"); // reset du click pour la persistence
        jQuery("#btnAddBenevoleOk").click(function () {
            jQuery('#modalAddBenevole').modal('hide');
            // 1/ recherche les selections
            // ------------------------------------------------------------------------
            let listNewBenevoleId = getElementActive("#listBenevole", false);
            let copieListInput = "";
            if (listNewBenevoleId == null || listNewBenevoleId.length == 0){ 
                //copieListInput = '<input type="hidden" name="benevoleDispo[]" data-planning-id='+idPlanning+' value="" >';
            }
            else{
                listNewBenevoleId.forEach(element => {
                    copieListInput +='<div data-id='+element.id+'>'
                                        +'<a href="admin.php?page=benevole_'+idEvent+'&id='+element.id+'" >' 
                                        + element.name
                                        +'</a><br>'
                                        +'<input type="hidden" name="benevoleDispo[]" data-planning-id='+idPlanning+' value="'+element.id+'" >'
                                    +'</div>';
                });
            }
            // 2/ On copie les selections
            // ------------------------------------------------------------------------
            //jQuery(copieSelect).find(":checkbox").attr("disabled", true);
            jQuery(currClic).parent().next().empty(); 
            jQuery(currClic).parent().next().append(copieListInput);
            
            // 3) Mise à jour du verrou via l'autoverrou sur le DOM pas en DATA BASE : 
            // ------------------------------------------------------------------------
            let objIconVerrou = jQuery('#iconAutoLock-'+idPlanning);
            let quotaMax = parseInt(objIconVerrou.data("quotaMax"));
            let autoLock = parseInt(objIconVerrou.data("autoLock"));
            let islocked = parseInt(objIconVerrou.data("locked"));
            if (islocked != 1){
                if (autoLock == 1 && quotaMax <= listNewBenevoleId.length ){
                    objIconVerrou.removeClass('invisible');
                }
                else{
                    objIconVerrou.addClass('invisible');
                }
            }
        });
    }
}

/**
 * appeler dans le fichier admin_ficheSecteur
 * efface le contenu du tableau de l'agenda d'un secteur
 * @param {*} idPlanning pour garder en mémoire qu'il faut faire un reset en DataBase
 * @param {*} currClic 
 */
function eraseBenevole(idPlanning, currClic){
    jQuery(currClic).parent().next().empty(); 
    jQuery(currClic).parent().next().append('<div><input type="hidden" name="benevoleDispo[]" data-planning-id='+idPlanning+' value="" ></div>');
    jQuery(currClic).parent().next().append('<!-- pour contenir les a --> ');
    // 3) Mise à jour du verrou via l'autoverrou sur le DOM pas en DATA BASE : 
    // ------------------------------------------------------------------------
    jQuery('#iconAutoLock-'+idPlanning).addClass('invisible');
}




/**
 * copy en mémoire les missions admin_ficheBenevole.php  et inscription.php
 */
 function copyBenevole(currClic){
    let listElt = jQuery(currClic).parent().parent().next();
    window.globalVariableListeBenevole = jQuery(listElt).clone();
}

/**
 * copy en mémoire les missions admin_ficheBenevole.php  et inscription.php
 */
function pasteBenevole(currClic, currPlanningId){
    if (window.globalVariableListeBenevole){
        let listIdRef = [];
        let container = jQuery(currClic).parent().parent().next();
        jQuery(container).children().each(function () {
            listIdRef.push(jQuery(this).data("id"));
        });

        jQuery(window.globalVariableListeBenevole).find("input").attr("data-planning-id", currPlanningId);
        if( listIdRef.length > 0 ){
            jQuery(window.globalVariableListeBenevole).clone().children().each(function () {
                if ( jQuery.inArray( jQuery(this).data("id"), listIdRef ) == -1 ){
                //if ( jQuery(this).data("user-id") == null && jQuery(this) && jQuery(container).find("*[data-user-id!="+jQuery(this).data("user-id")+"]") == null ){
                    jQuery(container).append(jQuery(this));
                }
            })
        }
        else{
            jQuery(container).append( jQuery(window.globalVariableListeBenevole).clone().children());
        }
        //window.globalVariableListeBenevole = null;
    }
}

/**
 * affiche la bar du titre
 * @param {*} nameSecteur du beneboles
 */

function updateToolbarSecteur(nameSecteur){
    let newRow = "";
    if (nameSecteur != null){
        newRow += "<div class=\"col-md-12\">"
                    +"<h4  class=\"text-start \" ><b class=\"text-start text-break\">"+nameSecteur.replace('\\','')+" </b></h4>"
                +"</div>";
        jQuery("#selectPeriode").val(jQuery("#selectPeriode option:first").val());
        jQuery('#rowTitlePeriode').removeClass("hidden"); 
        jQuery('#rowTitleName').removeClass("hidden"); 
        jQuery('#rowTitleName').empty(); 
        jQuery('#rowTitleName').append(newRow);
    }
}


/**
 * affiche la bar du titre + boutons de sauvegarde de toutes les affectations de l'agenda du benevole
 * @param {*} idEvent 
 * @param {*} idPeriode 
 * @param {*} idSecteur 
 */
function updateToolbarSecteurParPeriode(idSecteur, idEvent, idPeriode, secteurName){
    jQuery('#rowTitleBtnSave').empty(); 
    jQuery('#loaderToolbar').removeClass("invisible hidden"); 
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : 'DISPLAY__ToolbarAgendaSecteurParPeriode',
            idSecteur: idSecteur,
            idEvent: idEvent,
            idEventPeriode : idPeriode,
            secteurName : secteurName,
            mode : 1,
        },
        // Now you should be able to do this:
        //dataType: 'json',
        success: function(output){
            jQuery('#rowTitleBtnSave').empty(); 
            jQuery('#loaderToolbar').addClass("invisible hidden"); 
            let ret = parseInt(output);
            if (ret < 0){
                console.log("erreur SQL output < 0"); 
            }
            else{
                jQuery('#rowTitleBtnSave').append(output);
            }
        },
        error: function(errorThrown){
            jQuery('#loaderToolbar').addClass("invisible hidden"); 
            console.log(errorThrown.statusText);
        }
    });
    jQuery("#selectPeriode").data("sect", idSecteur);
    //waitingToUpdateDB(1); // en fin de fonction pour saible le bouton de sauvegard
}


function changePeriodeOnSecteur(eltOption){
    if (eltOption != null ){
        let ide = jQuery(eltOption).data("ide");
        let secteurName = jQuery(eltOption).data("name");
        let newidP = jQuery(eltOption).val();
        let idSecteur = jQuery(eltOption).data("sect");
        updateToolbarSecteurParPeriode(idSecteur, ide, newidP, secteurName)
        findDataById('editCalendarBySecteur', idSecteur, ide, newidP);
        getFicheSecteur(idSecteur,ide, newidP);                         // mise a jour des boutons de modif/ responable, validation
    }
}



/**
 * appeler dans le fichier admin_ficheBenevole.php
 * met a jour le planning newListAgenda: le nouvelle id
 * @param {*} idEvent 
 * @param {*} idPeriode 
 */
 function updateAffecationBenevoleOnSecteur(elt){
    waitingToUpdateDB();
    let idEvent = null;
    let idPeriode = null;
    // on genere un objet qui par id planning contient un tableau des id user
    let newListAgenda = new Object();
    // on recupere les ids
    if( elt != null ){
        idEvent = jQuery(elt).data("ide");
        idPeriode = jQuery(elt).data("idp");
        idSecteur = jQuery(elt).data("ids");

        jQuery('input[name="benevoleDispo[]"]').each(function () {   // get de tout les valeurs input hidden
            let planningId = jQuery(this).data("planningId");
            if (newListAgenda[planningId] == undefined){
                newListAgenda[planningId] = new Array();
            }
            newListAgenda[planningId].push(parseInt(jQuery(this).val()));
        });
        // on envoie
        jQuery.post(
            ajaxurl,
            {
                action: 'BDD_updateAffectationSecteur',
                idEvent : idEvent,
                idPeriode : idPeriode,
                idSecteur : idSecteur,
                listIdUserByIdplannning: newListAgenda
            },
            function(output){
                returnToUpdateDB(output);
                controleSecteurIsVide();
            }
        );
    }
}

function controleSecteurIsVide(){
    let estVide = true;
    let divSecteurVide = "<div id='secteur-vide' class='d-none'></div>";
    
    jQuery('input[name="benevoleDispo[]"]').each(function () {
        if (estVide == true)
            estVide = (jQuery.trim(jQuery(this).val()).length != 0 ? false : true);
    });

    if (estVide == true){
        jQuery('#mainContainer').append(divSecteurVide);
    }
    else{
        jQuery('#secteur-vide').remove();
    }
}



/**
 * verifie si le quota max est > à ALORS on active la checkbox
 * sinon, on la desactive et on la decoche
 * @param dayConfigId : id du jour à configuré
 * @param quotaMin : quota min
 * @param quotaMax : quota max
 */
function controleCheckboxAutoLock(dayConfigId, quotaMin, elt){
    let quotaMax = jQuery(elt).val();
    if ( quotaMax.length > 0 && parseInt(quotaMax) > 0){
        jQuery('#autoLock-'+dayConfigId).attr('disabled', false );
    }
    else{
        jQuery('#autoLock-'+dayConfigId).attr('disabled', true );
        jQuery('#autoLock-'+dayConfigId).attr('checked', false );
    }
    if ( quotaMin.length > 0 && parseInt(quotaMin) > 0 && parseInt(quotaMin) > parseInt(quotaMax)){
        jQuery('#autoLock-'+dayConfigId).attr('disabled', true );
        jQuery('#autoLock-'+dayConfigId).attr('checked', false );
    }
}




/**
 * ancien fonction qui changer d'icone pour valider / pas valider
 * et aussi met à jour la validier d'un benevole dans la BDD
 * <img style="cursor:pointer" src="'.get_stylesheet_directory_uri() . '/assets/images/noPrint.png" onclick="updateIsValidate(%s, this);"/>
 * @param {*} id secteur id 
 * @param {*} v_isValidate 
 */
 function updateSecteurIsValidate(id, idPeriode, v_isValidate){
    if (id != null && v_isValidate != null){
        const todayFR = new Date().toLocaleDateString('fr-FR').replace(/\//g, '-');
        // Exemple : "28-08-2025"

        let currIcon   = jQuery("#imgValidate-"+id);
        let currentSrc = currIcon.attr("src");
        let currTxt = jQuery("#txt_valid_sect_"+id);
        jQuery.post(
            ajaxurl,
            {
                'action': 'BDD_updateSecteurIsValidate',
                'idSecteur': id,
                'idPeriode': idPeriode,
                'isValidate': v_isValidate
            },
            function(output){
                 var path = currentSrc.substring(0, currentSrc.lastIndexOf("/"));
                //console.log(v_isValidate+" "+path);
                currTxt.removeClass();
                if (v_isValidate == 1){		// on a imprimer
                    currIcon.attr("src", path+"/ok_icon.png").fadeIn(400);
                    //MAJ du text
                    currTxt.html("Validé le <b>"+todayFR+"</b>");
                    currTxt.addClass("text-success");
                }
                else{
                    currIcon.attr("src", path+"/nok_icon.png").fadeIn(400);
                    //MAJ du text
                    currTxt.html("En attente de validation");
                    currTxt.addClass("text-warning fw-bold");
                }
            }
        );
    }
}
