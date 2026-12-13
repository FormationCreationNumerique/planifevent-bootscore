// A $( document ).ready() block.
jQuery( document ).ready(function() {
    setTimeout(updateFirstMapOnPage, 200); // pour des histoires de temps de chargement
    console.log( "ready!" );
});



// options TinyMCE (ton config)
const TINYMCE_OPTIONS = {
  selector: 'textarea.rich-editor',
  menubar: false,
  branding: false,
  height: 400,
  plugins: 'lists link code paste autolink charmap textcolor',
  toolbar: 'undo redo | fontselect fontsizeselect | forecolor backcolor | bold italic underline | bullist numlist | link | removeformat',
  fontsize_formats: '8pt 10pt 12pt 14pt 18pt 24pt 36pt',
  font_formats: 'Arial=arial,helvetica,sans-serif; Courier New=courier new,courier,monospace; Georgia=georgia,palatino; Tahoma=tahoma,arial,helvetica; Times New Roman=times new roman,times; Verdana=verdana,geneva',
  paste_as_text: false,
  skin: 'oxide',
  content_css: 'default',
  content_style: 'body{background:#fff;color:#212529;font-size:1rem;line-height:1.5;} a{text-decoration:underline;}',
  language: 'fr_FR', // [V2] doit correspondre au pack de langue chargé (fr_FR.js)
  language_url: (window.PlanifEvent ? PlanifEvent.themeUrl : '') + '/assets/vendor/tinymce/langs/fr_FR.js' // [V2] ancien chemin erroné
};

// initialise l'éditeur (supprime d'abord s'il existe)
function initDescEditor(idTXTArea) {
  if (typeof tinymce === 'undefined') return;

  // si une instance existe, on la sauve puis on la supprime
  const existing = tinymce.get(idTXTArea);
  if (existing) {
    existing.save();   // copie le contenu dans la textarea avant de supprimer
    existing.remove();
  }

  // crée une nouvelle instance
  tinymce.init(TINYMCE_OPTIONS);
}

// supprime l'éditeur (utilisé avant de fermer un modal ou ré-injecter le DOM)
function removeDescEditor(idTXTArea) {
  if (typeof tinymce === 'undefined') return;
  const ed = tinymce.get(idTXTArea);
  if (ed) {
    ed.save();    // important : copie dans <textarea>
    ed.remove();
  }
}




/**
 * appeler dans le fichier planning.php et admin_ficheBenevole.php
 * son appelle est généré dans la fonction ajax getUser
 * @ nameActionAjax : getCalendarByUser, editCalendarBySecteur
 */
 function findDataById(nameActionAjax, idBene ,idEvent ,idPeriode, nameContainerTable="#containerTable"){
	if(idBene !=null && idEvent !=null && nameActionAjax != null){
        //if ( nameActionAjax != "getCalendarByUser") selecteurOnDisabled("#listBenevole"); // pas de selecteur pour planning.php
        // on vide la table de l'agenda et affiche les chargeurs
		jQuery(nameContainerTable).empty(); 
		jQuery(nameContainerTable).append($defaultContainerTable.html());
        // on reset aussi la zone des données perso du benevoles
            //jQuery('#dataUser').empty(); 
            //jQuery('.loaderDataUser').removeClass('invisible');
        jQuery.post(
            ajaxurl,
            {
                'action': nameActionAjax,
                id: idBene,
                idEvent : idEvent,
                idPeriode : idPeriode,
            },
            function(output){
                jQuery(nameContainerTable).empty(); 
                jQuery(nameContainerTable).append(output);
                if (output != "" ){
                    returnToUpdateDB(output);
                }
            }
        );
	}
}

function viderCalendar(nameContainerTable="#containerTable"){
    // on vide la table de l'agenda et affiche les chargeurs
    jQuery(nameContainerTable).empty(); 
    jQuery(nameContainerTable).append($defaultContainerTable.html());
}


/**
 * appeler dans le fichier planning.php et admin_ficheBenevole.php
 * son appelle est généré dans la fonction ajax getUser
 * @param {*} id id benevole
 */
function getFicheBenevole(){	// on consulte
	jQuery('#dataUser').empty(); 
	jQuery('.loaderDataUser').removeClass('invisible');
    jQuery.post(ajaxurl,{
            action: 'getHTMLDataPersoBenevole'
        },
        function(output){
            jQuery('.loaderDataUser').addClass('invisible');
            jQuery('#dataUser').empty(); 
            jQuery('#dataUser').append(output);
            selecteurOnEnable("#listBenevole");
        });
}



/**
 * appeler dans le fichier planning.php et admin_ficheBenevole.php
 * son appelle est généré dans la fonction ajax getUser
 */
 function getQueryCustomBenevole(id, idEvent, idPeriode){	// on consulte
	jQuery('#dataUserQuery').empty(); 
	jQuery('.loaderDataUserQuery').show();
	if(id !=null){
		jQuery.post(ajaxurl,{
				action: 'getHTMLQueryCustom',
				id: id,
				idEvent: idEvent,
				idPeriode: idPeriode,
			},
			function(output){
				jQuery('.loaderDataUserQuery').hide();
				jQuery('#dataUserQuery').empty(); 
				jQuery('#dataUserQuery').append(output);
                selecteurOnEnable("#listBenevole");
			});
	}
}





/**
 * appeler dans le fichier admin_ficheBenevole.php  et inscription.php
 * appel un modal et affiche une liste des secteur du jour 
 * retourne la liste des secteurs du jour et de la journée(timeDay: matin/aprem)
 * @param currClic obj qui à appelé la fonction
 * @param idEvent identifiant de l'event
 * @param nameDay nom du jour sert pour le titre du modal
 * @param idDay id du jour celui dans planning_config
 * @param timeDay 1 => matin, 2 => aprem
 */
function addMission(currClic, idEvent, idPeriode, nameDay, idDay, timeDay, modeVoeux = 0){
    jQuery('#modalAddMissionContainer').empty(); 
    jQuery("#modalAddMissionContainer").removeClass("col-md-7");

    // reset des détails + cartes
    jQuery("#containerDetailSecteur").addClass("hidden");
    jQuery("#descSecteurSelecteur").empty();
    jQuery("#containerMapSelector").empty();
    jQuery('#ongletDesc').removeClass('active');
    jQuery('#ongletMap').addClass('active');
    jQuery('#collapseMap').addClass('show');
    jQuery('#collapseDesc').removeClass('show');

    jQuery('.loaderModalAdd').removeClass('invisible');
    jQuery('#modalAddMissionContainer').addClass('invisible');
    jQuery('#modalAddMission').modal('toggle');
    if (timeDay == 1 ){
        jQuery('#modalAddMissionTitle').html(nameDay + " - Matin" );
    }
    else if (timeDay == 2){
        jQuery('#modalAddMissionTitle').html(nameDay + " - Après-midi");
    }
    else{
        jQuery('#modalAddMissionTitle').html(nameDay + " - Soir");
    }

    // on recupere les planningId de selectionné
    let newListPlanningId =  jQuery('input[name="selectDispo[]"][data-pc='+idDay+'][data-time-day='+timeDay+']').map(function () {   // get de tout les valeurs input hidden
        return this.value; // $(this).val()
    }).get();
    // reset du filtre des heures
    // ------------------------------------------------------------------------
    let startFiltreTime = 0;
    let minFiltreTime = 0;
    let maxtFiltreTime = 12;
    if (timeDay == 2){
        startFiltreTime = 12;
        minFiltreTime = 12;
        maxtFiltreTime = 19;
    }
    else if (timeDay == 3){
        startFiltreTime = 19;
        minFiltreTime = 19;
        maxtFiltreTime = 24;
    }
    jQuery('#filtreHDeb').attr("disabled", true);
    jQuery('#filtreHDeb').attr("min", minFiltreTime);
    jQuery('#filtreHDeb').attr("max", maxtFiltreTime);
    jQuery('#filtreHDeb').val(startFiltreTime);
    jQuery('#labFiltreHDeb').html(ft_decimalToTime(startFiltreTime));

    // suppression du filtre heure pour le mode voeux
    if (modeVoeux == 1){
        jQuery('#rowFiltreHDeb').addClass('d-none')
    }else{
        jQuery('#rowFiltreHDeb').removeClass('d-none')
    }

    let data = {
        action  : 'getListSecteurByDay',
        idEvent : idEvent,
        idPeriode : idPeriode,
        idDay   : idDay,
        timeDay : timeDay,
        planningIdSelected : newListPlanningId,
        modeVoeux : modeVoeux
    };
    let fitreSecteurOn = parseInt(jQuery("#filtreSecteur").val());
    if (fitreSecteurOn > -1){
        data['secteurId'] = fitreSecteurOn;
    }

    // chargement des données
    // ------------------------------------------------------------------------
    jQuery.post(
        ajaxurl,
        data,
        function(output){
            jQuery('.loaderModalAdd').addClass('invisible');
            jQuery('#modalAddMissionContainer').append(output);
            jQuery('#modalAddMissionContainer').removeClass('invisible');
            jQuery('#filtreHDeb').attr("disabled", false);

            // lancement des verroux sur les multitimes:
            // -------------------------------------------------------------
            jQuery('#modalAddMissionContainer').find("input[type='checkbox']:checked").each(function () {
                jQuery(this).trigger("change");
            });


            jQuery("#btnSaveAffect").unbind('click')
            jQuery("#btnSaveAffect").click(function() {
                //console.log("btnSaveAffect click -- agendaId="+agendaId+" planningIdOld="+planningIdOld);
                // 1/ recherche les selections
                let copieListGroupSecteur =  "";

                jQuery('#modalAddMissionContainer :checkbox:checked').each(function(index, value) {
                    copieListGroupSecteur += "<div class='list-group-item text-start  text-truncate'>"+jQuery(value).next().text()+"</div>"
                                            +'<input type="hidden" name="selectDispo[]" data-pc='+idDay
                                            +' data-time-day='+timeDay
                                            +' value="'+jQuery(value).val()+'" >'
                                            +'<input type="hidden" name="selectVoeux[]"'
                                            +' value="'+jQuery(value).val()+','+idDay+','+timeDay+'" >';
                });
                // 2/ On copie les selections
                //jQuery(copieSelect).find(":checkbox").attr("disabled", true);
                jQuery(currClic).parent().next().empty(); 
                jQuery(currClic).parent().next().append('<div class="list-group">'+copieListGroupSecteur+'</div>');
                jQuery('#modalAddMission').modal('hide');
                
            });
        }
    );
}


/**
 * filtre le selecteur de Secteurs par leur nom
 * @param {*} input input de type texte quui appelle la fonction
 * @param {*} idJsUl identifiant JS de l'élement UL
 */
 function desableInSameTime(btn){
    let time = jQuery(btn).parent().data("time");
    if(btn.checked) {
        jQuery("#listAffectation").find("[data-time=\""+time+"\"]").addClass("disabled");
        jQuery(btn).parent().removeClass("disabled");
    }
    else{
        jQuery("#listAffectation").find("[data-time=\""+time+"\"]").removeClass("disabled");
    }
 }



/**
 * filtre le selecteur de Secteurs par leur nom
 * @param {*} input input de type texte quui appelle la fonction
 * @param {*} idJsUl identifiant JS de l'élement UL
 */
function findAffectationByTime(input, idJsLi){
    if( input != null && idJsLi != null){
        let valRech = parseFloat(jQuery(input).val());
        if (valRech == null || valRech.length == 0){
            jQuery(idJsLi).find('li').show();
        }
        else{
            if (idJsLi != null && idJsLi.indexOf("#") == 0 ){
                jQuery(idJsLi).find('li').filter(function( index ) {
                    let li = jQuery(this);
                    let time = ft_timeToDecimal(jQuery(this).data('time'));
                    let etat = time < valRech ;
                    return etat;
                }).hide();
                jQuery(idJsLi).find('li').filter(function( index ) {
                    let etat = ft_timeToDecimal(jQuery(this).data('time')) >= valRech;
                    return etat;
                }).show();
            }
        }
    }
}



function findAffectationByUserName(idEvent, idPeriode){
    // varaible global 
    // ------------------------------------------
    // pour récuperer le tableau du calendar en mode "reset"
    
    if ( jQuery('#firstnametofind').val().length > 0 && jQuery('#lastnametofind').val().length > 0 ){
        jQuery('#btnFindUser').prop('disabled', false);
        jQuery('#loaderFindBenevole').removeClass("invisible");
        jQuery('#listUser').empty();
        jQuery('#containerTableFindBenevole').empty();
        // varaible global 
        // ------------------------------------------
        // pour récuperer le tableau du calendar en mode "reset"
        $defaultContainerTable = jQuery('#containerTableFindBenevole').clone();

        jQuery.post(
            ajaxurl,
            {
                action: 'getListBenevoleByUserName',
                firstname: jQuery('#firstnametofind').val(),       // prenom
                lastname: jQuery('#lastnametofind').val(),
                idEvent : idEvent,
                idPeriode : idPeriode,
            },
            function(output){
                //console.log(output);
                jQuery('#listUser li').remove();				// double remove pour la percistence
                jQuery('#loaderFindBenevole').addClass("invisible");
                //$('#loaderUser').hide();
                jQuery('#listUser').append(output);
                jQuery('#btnFindUser').prop('disabled', false);
                jQuery('#collapseExample').collapse({
                    toggle: true
                })
            }
        );
    }
}


// -----------------------------------------------------------------------
// CARTOGRAPHIE
// -----------------------------------------------------------------------

/**
 * @present dans le fichir home index
 */
function updateFirstMapOnPage(){
    let loc =  (jQuery("#containerMap").data("loc"));
    //loc     =  jQuery.parseJSON(loc);
    if (loc && loc.length) {
        let locEvent = jQuery.parseJSON(loc[0].tabGPS);//[44.51532, 3.49843];
        let name    = loc[0].name;
        let zoom    = 0; // par défaut
        displayMap("",  350, locEvent, loc, zoom, "", 0, 1, 0, 1);
    }
}


function displayMapByDataInLi(selectedOption){
    if (selectedOption != null){
        let locEvent   = jQuery(selectedOption).data("locEvent");
        let locSecteur = jQuery(selectedOption).data("loc");
        let locMore = (jQuery(selectedOption).data("locMore"));
        if (locMore != null && locMore.length > 0){
            locMore = locMore.replaceAll("'", '"');
            locMore = jQuery.parseJSON(locMore);
        }
        let zoom    = jQuery(selectedOption).data("zoom");
        let name    = jQuery(selectedOption).text();
        // les X et Y des tableau GPS sont différent (le loc event != de loc secteur)
        if ( JSON.stringify(locSecteur)!=JSON.stringify(locEvent)){
            displayMap("", 350, locSecteur, locMore, zoom, "<b>"+name+"</b>", 0, 1);
        }
        else{
            displayMap("", 350, locEvent, locMore, zoom, "<b>"+name+"</b>", 0, 1);
        }
    }
}


/**
 * @present dans le fichier inscription
 * recherche tous les jours d'un selecteur et affiche/cache les boutons d'affectation 
 * @param {option du filtre du secteur} optionSelect 
 */
function findAffectationBySecteur(select){
    let loc = null;
    jQuery("#descSect").empty();
    //jQuery("#containerMap").empty();
    jQuery("#containerQrcode").empty();
    if (select != null ){
        let selectedOption = select.options[select.selectedIndex];
        // affichage de la map
        displayMapByDataInLi(selectedOption);

        if(selectedOption.value == -1) {
            jQuery("div[data-jour-matin]").show();
            jQuery("div[data-jour-aprem]").show();
            jQuery("div[data-jour-soir]").show();
            jQuery(".NbBesoinsAll").show();
            jQuery(".NbBesoins").hide();x
        }
        else{
            jQuery(".NbBesoinsAll").hide();
            jQuery(".NbBesoins").hide();
            jQuery("div[data-jour-matin]").hide();
            jQuery("div[data-jour-aprem]").hide();
            jQuery("div[data-jour-soir]").hide();
            tabDayMatin = jQuery(selectedOption).data("jourMatin");
            tabnbCreneauMatin = jQuery(selectedOption).data("nbMatin");
            tabDayAprem = jQuery(selectedOption).data("jourAprem");
            tabNbCreneauAprem = jQuery(selectedOption).data("nbAprem");
            tabDaySoir = jQuery(selectedOption).data("jourSoir");
            tabNbCreneauSoir = jQuery(selectedOption).data("nbSoir");
            tabDayMatin.forEach(dayId => {
                displayOnlyDay(dayId, 0, tabnbCreneauMatin);
            });
            tabDayAprem.forEach(dayId => {
                displayOnlyDay(dayId, 1, tabNbCreneauAprem);
            });
            tabDaySoir.forEach(dayId => {
                displayOnlyDay(dayId, 2, tabNbCreneauSoir);
            });
            //-----------------------
            if (jQuery(selectedOption).data("desc")){
                jQuery("#descSect").append(
                    "<b>Descriptif:</b><div class='col-sm-12' >"
                    +jQuery(selectedOption).data("desc")
                    +'</div>');
            }
            else{
                jQuery("#descSect").append('<b>Descriptif:</b><div class="col-sm-12" >Aucune information renseignée</div>');
            }
            if (jQuery(selectedOption).data("urlMap")){
                jQuery("#containerQrcode").append("Flasher le QR-Code pour se géolocaliser et établir les itinéraires, ou cliquez sur ce lien: <a href='"+jQuery(selectedOption).data("urlMap")+"' target='blank'><i class='text-warning fa-solid fa-map-location-dot'></i> s'y rendre</a><br>");
            }
            if (jQuery(selectedOption).data("urlQr")){
                jQuery("#containerQrcode").append("<img src='"+jQuery(selectedOption).data("urlQr")+"' />");
            }

            // recherche des autres point GPS
            // ---------------------------------------
            jQuery("#containerQrcode").append('<div class="loaderDataGPS alert alert-primary" role="alert">'
                                                +'<i class="fa fa-refresh fa-spin"></i> Recherche s\'il y a d\'autres lieux ...'
                                            +'</div>');
            jQuery.post(
                ajaxurl,
                {
                    action: 'getHTMLSecteurGPS',
                    idEvent : jQuery(selectedOption).data("ide"),
                    idPeriode : jQuery(selectedOption).data("idp"),
                    idSecteur : jQuery(selectedOption).val(),
                },
                function(output){
                    jQuery("#containerQrcode").append(output);
                    jQuery("#containerQrcode").find(".loaderDataGPS").addClass("hidden");
                }
            );
        }
    }
    else{
        jQuery("#descSect").append('<b>Descriptif:</b><div class="col-sm-12" >Aucune information renseignée</div>');
    }
}


/**
 * affiche les détail et carte du secteur
 * préseent dans inscription et fiche secteur
 * @param {*} elt  licon ou onb clikc (2eme sous enfant du DOM)
 * @param {*} mode  0 : la carte et 1 le desc
 */
function showZoneDescMapOnSelecteurSecteur(elt, mode, prefixIdContainerMap){
    jQuery("#containerDetailSecteur").removeClass("hidden");
    jQuery("#descSecteurSelecteur").empty();
    // gestion du desc
    // --------------------------------
    let desc = jQuery(elt).parent().parent().data("desc");
    if(desc.length > 0){
        jQuery("#descSecteurSelecteur").append(desc);
    }
    else{
        jQuery("#descSecteurSelecteur").append("Aucune information renseignée");
    }

    // gestion de la MAP
    // --------------------------------
    jQuery("#"+prefixIdContainerMap).empty();
    let locEvent        = jQuery(elt).parent().parent().data("locEvent");
    let loc             = jQuery(elt).parent().parent().data("loc");
    let zoom            = jQuery(elt).parent().parent().data("zoom");
    let secteur_label   = jQuery(elt).parent().parent().data("secteur");
    displayMap(prefixIdContainerMap, 230, locEvent, loc, zoom, '<b>'+secteur_label+'</b>', 0, 0);


    jQuery("#modalAddMissionContainer").addClass("col-md-7");
    if (mode == 0){
        jQuery('#ongletMap').addClass('active');
        jQuery('#ongletDesc').removeClass('active');
        jQuery('#collapseMap').addClass('show');
        jQuery('#collapseDesc').removeClass('show');
    }
    else{
        jQuery('#ongletMap').removeClass('active');
        jQuery('#ongletDesc').addClass('active');
        jQuery('#collapseMap').removeClass('show');
        jQuery('#collapseDesc').addClass('show');
    }
}


/**
 * @param {*} $RG_Lat 
 * @param {*} $RG_Lon 
 * @param {*} idContainterShowAdresse id jquery du containeur adresse 
 * @param {*} $showAdressInInput modeString 1 :true
 * @returns 
 */
function addr_search_from_GPS(RG_Lat,RG_Lon, idContainterShowAdresse, showAdressInDiv) {
    if (idContainterShowAdresse != null && jQuery(idContainterShowAdresse) != null ){
        if (showAdressInDiv == 1){
            jQuery(idContainterShowAdresse).empty();
        }
        jQuery(idContainterShowAdresse).find("#alertFindAdresse").removeClass('hidden');
        // jQuery.post(
        //     ajaxurl,
        //     {
        //         action      : "getAddressFromGPS",
        //         RG_Lat      : RG_Lat,
        //         RG_Lon      : RG_Lon,
        //         modeString  : showAdressInDiv, // 1 :true
        //     },
        //     function(output){
        //         jQuery(idContainterShowAdresse).find("#alertFindAdresse").addClass('hidden');
        //         if (showAdressInDiv == 1){
        //             jQuery(idContainterShowAdresse).empty();
        //             jQuery(idContainterShowAdresse).append(output);
        //         }
        //         else{
        //             let adresse = JSON.parse(output);
        //             jQuery(idContainterShowAdresse).find("input[name='adresseEvent']").val(adresse[0]);
        //             jQuery(idContainterShowAdresse).find("input[name='CPEvent']").val(adresse[1]);
        //             jQuery(idContainterShowAdresse).find("input[name='villeEvent']").val(adresse[2]);
        //         }
        //     }
        // );
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action      : "getAddressFromGPS",
                RG_Lat      : RG_Lat,
                RG_Lon      : RG_Lon,
                modeString  : showAdressInDiv, // 1 :true
                security_nonce: ajax_object.security
            },
            success: function(output){
                jQuery(idContainterShowAdresse).find("#alertFindAdresse").addClass('hidden');
                if (showAdressInDiv == 1){
                    jQuery(idContainterShowAdresse).empty();
                    jQuery(idContainterShowAdresse).append(output);
                }
                else{
                    let adresse = JSON.parse(output);
                    jQuery(idContainterShowAdresse).find("input[name='adresseEvent']").val(adresse[0]);
                    jQuery(idContainterShowAdresse).find("input[name='CPEvent']").val(adresse[1]);
                    jQuery(idContainterShowAdresse).find("input[name='villeEvent']").val(adresse[2]);
                }
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
            }
        });


    }
}



/**
 * fonctionne en local pas sur le serveur
 * status = 0
 * @param {*} $RG_Lat 
 * @param {*} $RG_Lon 
 * @param {*} $modeString 
 * @returns 
 */
function addr_search_from_GPS_fail_enlocal($RG_Lat,$RG_Lon, $idContainterShowAdresse) {
    let xmlhttp = new XMLHttpRequest();
    let url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=" + $RG_Lat + "&lon=" + $RG_Lon + "&zoom=27&addressdetails=1";
    xmlhttp.onreadystatechange = function() {
        let ret = "";
        if (this.readyState == 4 && this.status == 200) {
            let $RG_array = JSON.parse(this.responseText);
            if ($RG_array instanceof Object && $RG_array.hasOwnProperty('address')){
                /*ret = $RG_array["address"]["road"] 
                        + " " + ($RG_array["address"].hasOwnProperty('neighbourhood') ? $RG_array["address"]["neighbourhood"]  : "" ) 		        // quartier
                        + " " + ($RG_array["address"].hasOwnProperty('isolated_dwelling') ? $RG_array["address"]["isolated_dwelling"]  : "" ) 		// quartier
                    + " " + $RG_array["address"]["postcode"]				// code postal
                    + " " + ($RG_array["address"].hasOwnProperty('village') ? $RG_array["address"]["village"]  : $RG_array["address"]["municipality"] );
                */
                let tabAdress = $RG_array["display_name"].split(',');
                let NBAdress = tabAdress.length;
                let indexPays = NBAdress-1; //pays: France
                let indexNMoinsCP = NBAdress-2; // CP : 48000
                let indexNMoinsSuPay = NBAdress-3; // sub pays : France métropolitaine
                let indexNMoinsRegion = NBAdress-4; // region : Occitanie
                let indexNMoinsDep = NBAdress-5; // dept  : Lozère
                let indexNMoinsPref = NBAdress-6; // ville  : Lozère
                let indexNMoinsVille = NBAdress-7; // ville  : Lozère
                for (let i=0; i<NBAdress; i++){
                    if ( i != indexPays 
                        && i != indexNMoinsCP 
                        && i != indexNMoinsSuPay 
                        && i != indexNMoinsRegion 
                        && i != indexNMoinsDep
                        && i != indexNMoinsPref
                        && i != indexNMoinsVille ){
                        ret += " " + tabAdress[i];
                    }
                }
                ret += "<br>" + tabAdress[indexNMoinsCP]+ " " + tabAdress[indexNMoinsVille];
            }
        }
        if ($idContainterShowAdresse != null && jQuery($idContainterShowAdresse) != null ){
            jQuery($idContainterShowAdresse).empty();
            jQuery($idContainterShowAdresse).append(ret);
        }
    };
    xmlhttp.open("GET", url, true);
    xmlhttp.send();
}



/**
 * afficher une carte GPS sur la div idMap qui est contenu dans la div idContainerMap
 * @param {*} idContainerMap le conteneur de la map pour mieux le remove 
 * @param {*} idMap la map
 * @param {*} height max 230px pour le modal-lg
 * @param {*} tabGPS GPS du marker
 * @param {*} texte popop du marker
 * @param {*} isEdit 1 : le marker est dragged
 * @param {*} adresse texte de la zone
 */
function addr_search(idContainerMap, idMap, height, tabGPS, zoom, texte, isEdit, adresse) {
    let xmlhttp = new XMLHttpRequest();
    let url = "https://nominatim.openstreetmap.org/search?format=json&limit=3&q=" + adresse;
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            let myArr = JSON.parse(this.responseText);
            if (myArr.length > 0){
                displayMap(idContainerMap, height, [myArr[0].lat, myArr[0].lon ], tabGPS, zoom, texte, isEdit);
            }
            else{
                displayMap(idContainerMap, height, [], tabGPS, zoom, texte, isEdit);
            }
        }
    };
    xmlhttp.open("GET", url, true);
    xmlhttp.send();
}


function addr_search2(prefixIdContainer, idMap, height, zoom, texte, isEdit, showPopupMapGPS, adresse, CP, ville) {
    jQuery("#listAddrFind").empty();
    if (CP != null && CP.length > 0 || ville != null && ville.length > 0 ){
        let query_addr = adresse+' '+CP+' '+ville;
        let tabGPS = [];
        var xmlhttp = new XMLHttpRequest();
        var url = "https://nominatim.openstreetmap.org/search?format=json&limit=3&q=" + query_addr;
        xmlhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                var myArr = JSON.parse(this.responseText);
                if (myArr.length > 0){
                    /*for(let i =0; i<myArr.length ; i++){
                        jQuery("#listAddrFind").append('<option>'+myArr[i].display_name+'</option>');
                        let element = [];
                        element["name"] = myArr[i].display_name;
                        element["tabGPS"] = [myArr[i].lat, myArr[i].lon ];
                        tabGPS.pop(element);
                    }*/
                    displayMap(prefixIdContainer, height, [myArr[0].lat, myArr[0].lon ], tabGPS, zoom, texte, isEdit, showPopupMapGPS);
                }
                // si rien trouvé on recherche juste avec le CP et ville
                else{
                    addr_search2(prefixIdContainer, height, zoom, texte, isEdit, showPopupMapGPS, "", CP, ville);
                }
            }
        };
        xmlhttp.open("GET", url, true);
        xmlhttp.send();
    }
}



function displayMapAdresse(prefixIdContainer=""){
    let adresse = jQuery('input[name="adresseEvent"]').val();
    let CP      = jQuery('input[name="CPEvent"]').val();
    let ville   = jQuery('input[name="villeEvent"]').val();
    //let addrFull = adresse+' '+CP+' '+ville;
    addr_search2(prefixIdContainer
                , "mapEvent"
                , 400
                , 16
                , "Adresse de l\'évènement"
                , 1
                , 0
                , adresse
                , CP
                , ville
            );
}



/**
 * afficher une carte GPS sur la div idMap qui est contenu dans la div idContainerMap
 * @param {*} idContainerMap le conteneur de la map pour mieux le remove 
 * @param {*} idMap la map
 * @param {*} height max 230px pour le modal-lg
 * @param {*} GPS_Center GPS pour centré la carte
 * @param {*} tabGPS GPS du marker
 * @param {*} texte popop du marker
 * @param {*} isEdit 1 : le marker est dragged
 * @param {*} showPopupMapGPS 1 : affich la popup au dessu du pointeur bleu
 * @param {*} idLocLat id jquery de input de latitude
 * @param {*} idLocLong  id jquery de input de longitude
 * @param {*} idLocZoom id jquery de input de zoom
 * @param {*} idContainterShowAdresse input ou div d'affichage de l'adresse
 * @param {*} showAdressInInput 1 input ou 0 : div d'affichage de l'adresse
 */
function displayMap(prefixIdContainer, height, GPS_Center, tabGPS, zoom, texte, isEdit, showPopupMapGPS, showAdressInDiv = 0, center_delete=0){
    let markerCenter    = null;
    let markerNew = null;
    let bounds          = []; // Pour stocker les coordonnées valides
    let latlng          = null;
    let idContainerMap  = "#"+prefixIdContainer+"containerMap";
    let idLocLat        = "#"+prefixIdContainer+"locLat";
    let idLocLong       = "#"+prefixIdContainer+"locLong";
    let idLocZoom       = "#"+prefixIdContainer+"locZoom";
    let idContainterShowAdresse = "#"+prefixIdContainer+"inputAdressFull";
    let idMap           = prefixIdContainer + "SubMap";
    jQuery(idContainerMap).empty();

    if(GPS_Center !== null && GPS_Center.length == 2){
        jQuery(idContainerMap).append('<div class="col-sm-12" id="'+idMap+'" style="height: '+height+'px;"></div>');

        // Convertir en LatLng (Leaflet utilise [lat, lng]) sert pour le zoom auto
        latlng = L.latLng(GPS_Center[0], GPS_Center[1]);
        bounds.push(latlng); // Ajouter à la liste pour fitBounds
        
        var map = L.map(idMap).setView(GPS_Center, zoom);
        var tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            //attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        jQuery(idLocZoom).val(zoom);
        map.on('zoomend', function() {
            jQuery(idLocZoom).val(map.getZoom());
        });
        jQuery(idLocZoom).on('change', function(event){
            map.setZoom(this.value);
        });

        // point de l'addresse de l'event custom icon
        var greenIcon = new L.Icon({
            iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png',
            shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
            iconSize: [25, 41],
            iconAnchor: [12, 41],
            popupAnchor: [1, -34],
            shadowSize: [41, 41]
        });
        var violetIcon = new L.Icon({
            iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-violet.png',
            shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
            iconSize: [25, 41],
            iconAnchor: [12, 41],
            popupAnchor: [1, -34],
            shadowSize: [41, 41]
        });

        // affichage du marker de reference
        let txtPopup = "Adresse principale";
        if (texte != ""){
            txtPopup = texte;
        }
        markerCenter = L.marker(GPS_Center, {icon: violetIcon}).addTo(map);
        if(showPopupMapGPS){
            markerCenter.bindPopup("<div class='text-break'>" + txtPopup + "</div>", {
                    autoClose: false,
                    closeOnClick: false
                });
            markerCenter.openPopup(); // Ceci n'en fermera pas les autres
        }
        else {
            markerCenter.bindPopup("<div class='text-break'>"+txtPopup+"</div>");
        }
        if (isEdit){
            // cas ou pas de point alors c'est l'adresse de l'event
            if(tabGPS === null || tabGPS === undefined || tabGPS.length == 0  || tabGPS == "[, ]"  || tabGPS == "[,]"  || tabGPS == "[]"  ){
                tabGPS = GPS_Center;
            }
            let marker = L.marker(tabGPS, {draggable:true}).addTo(map).bindPopup("<div class='text-break'>"+txtPopup+"</div>").openPopup();
            let position = marker.getLatLng();
            let lat = position.lat.toFixed(5);
            let long = position.lng.toFixed(5);
            jQuery(idLocLat).val(lat);
            jQuery(idLocLong).val(long);
            addr_search_from_GPS(lat, long, idContainterShowAdresse, showAdressInDiv);
            map.setView(tabGPS, zoom);
            // on change et drag
            //-----------------------------------------------
            marker.on('dragend', function(event){
                let marker = event.target;
                let position = marker.getLatLng();
                let lat = position.lat.toFixed(5);
                let long = position.lng.toFixed(5);
                jQuery(idLocLat).val(lat);
                jQuery(idLocLong).val(long);
                addr_search_from_GPS(lat, long, idContainterShowAdresse, showAdressInDiv);
                //alert(position);
                //marker.setLatLng([position],{id:uni,draggable:'true'}).bindPopup(position).update();
            });

            jQuery(idLocLat).on('change', function(event){
                let position = marker.getLatLng();
                let lat = position.lat.toFixed(5);
                let long = position.lng.toFixed(5);
                marker.setLatLng(new L.LatLng(this.value, long));
                addr_search_from_GPS(lat, long, idContainterShowAdresse, showAdressInDiv);
            });
            jQuery(idLocLong).on('change', function(event){
                let position = marker.getLatLng();
                let lat = position.lat.toFixed(5);
                let long = position.lng.toFixed(5);
                marker.setLatLng(new L.LatLng(lat, this.value));
                addr_search_from_GPS(lat, long, idContainterShowAdresse, showAdressInDiv);
            });


            /*var popup = L.popup()
                .setLatLng([51.513, -0.09])
                .setContent('Cliquez sur la carte pour modifier la localisation')
                .openOn(map);
            function onMapClick(e) {
                var lat = (e.latlng.lat);
                var lng = (e.latlng.lng);
                let strlatlng = "["+lat+", "+lng+"]";
                popup
                    .setLatLng(e.latlng)
                    //.setContent('Validez-vous cette nouvelle localisation ?<button onclick="onMapUpdateMArker('+marker+', '+[lat, lng]+')">Ok</button> ' + e.latlng.toString())
                    .setContent('Validez-vous cette nouvelle localisation ?<br><span class="btn btn-info"  onclick="onMapUpdateMArker('+strlatlng+')">Ok</span> '+ e.latlng.toString())
                    .openOn(map);
            }
            map.on('click', onMapClick);*/
        }
        else if(tabGPS.length == 2 && !tabGPS[0].hasOwnProperty("name") ){
            markerNew = L.marker(tabGPS).addTo(map);
            if (showPopupMapGPS){
                markerNew.bindPopup("<div class='text-break'>" + txtPopup + "</div>", {
                        autoClose: false,
                        closeOnClick: false
                    });
                markerNew.openPopup(); // Ceci n'en fermera pas les autres
            }
            else{
                markerNew.bindPopup("<div class='text-break'>"+txtPopup+"</div>");
            }
            map.setView(tabGPS, zoom);
        }
        // tableau associatif de point GPS [{name: ... , tabGPS: ...} , ...]
        // -----------------------------------
        else{
            for (let index = 0; index < tabGPS.length; index++) {
                const element = tabGPS[index];
                //element["tabGPS"] : c'est un string
                try {
                    let myArr = JSON.parse(element["tabGPS"]);
                    if (jQuery.isArray(myArr) && myArr.length == 2){
                        // Convertir en LatLng (Leaflet utilise [lat, lng]) sert pour le zoom auto
                        latlng = L.latLng(myArr[0], myArr[1]);
                        bounds.push(latlng); // Ajouter à la liste pour fitBounds
                        
                        if (element.url){
                            txtPopup  = "<div class='text-break'><a href='"+element.url+"'>" + element.name + "</a></div>";
                        }
                        else{
                            txtPopup  ="<div class='text-break'>" + element.name + "</div>";
                        }


                        // Ajouter le marqueur
                        if(element.isAffected == 1){
                            markerNew = L.marker(myArr, {icon: greenIcon}).addTo(map);
                        }
                        else{
                            markerNew = L.marker(myArr).addTo(map)
                        }
                        if (showPopupMapGPS){
                            markerNew.bindPopup(txtPopup, { autoClose: false, closeOnClick: false });
                            markerNew.openPopup(); // Ceci n'en fermera pas les autres
                        }
                        else{
                            markerNew.bindPopup(txtPopup);
                        }
                    }
                } catch (error) {
                }
                
            }
            // Appliquer le zoom automatique si on a au plus un point
            if (bounds.length > 1) {
                map.fitBounds(bounds, {padding: [70, 70]}); // Padding optionnel pour un peu d'espace
            }
        }
        // suppression du point central
        if (center_delete && tabGPS.length > 0 ){
            markerCenter.remove(); // ou bien monMarker.removeFrom(map);
        }
    }
    else{
        jQuery(idContainerMap).append('<div class="col-sm-12" >Aucunes coordonnées renseignées</div>');
    }
}



/**
 * affiche/cache les boutons d'affectation 
 * @param {jour id} dayId 
 * @param {0: matin, 1 : aprem, 2 : soir} modeJour 
 * @param {tabNbCreaneau} tabNbCreaneau 
 */
function displayOnlyDay(dayId, modeJour, tabNbCreaneau){
    if (dayId != null ){
        dayId = parseInt(dayId);
        if (modeJour == 0){
            jQuery("div[data-jour-matin]").each(function(index, obj) {
                let elt = jQuery(obj);
                let d = elt.data('jourMatin');
                if(elt.data('jourMatin') == -1 || elt.data('jourMatin') == dayId) {
                    elt.show();
                    elt.find(".NbBesoins").html(tabNbCreaneau[dayId]+" besoin(s)").show();
                }
            });
        }
        else if (modeJour == 1){
            jQuery("div[data-jour-aprem]").each(function(index, obj) {
                let elt = jQuery(obj);
                if(elt.data('jourAprem') == -1 || elt.data('jourAprem') == dayId) {
                    elt.show();
                    elt.find(".NbBesoins").html(tabNbCreaneau[dayId]+" besoin(s)").show();
                }
            });
        }
        else if (modeJour == 2){
            jQuery("div[data-jour-soir]").each(function(index, obj) {
                let elt = jQuery(obj);
                if(elt.data('jourSoir') == -1 || elt.data('jourSoir') == dayId) {
                    elt.show();
                    elt.find(".NbBesoins").html(tabNbCreaneau[dayId]+" besoin(s)").show();
                }
            });
        }
    }
}


/**
 * appeler dans le fichier admin_ficheBenevole.php  et inscription.php
 * efface le contenu du tableau de l'agenda d'un benevole
 */
function eraseMission(currClic){
    jQuery(currClic).parent().next().empty(); 
    jQuery(currClic).parent().next().append('<div class="list-group"><input type="hidden" name="selectDispo[]" value="" ></div>');
}



/*
==========================================================================================
==========                    Creation d'un event                                   ==========  
==========================================================================================
*/




function addPeriodeForm(){
    let idEvent = ft_getURLIdEvent();
    //let newPeriode = jQuery('#liP_NEW').clone();
    let currentDate = new Date();
    let day = currentDate.getDate();
    let month = currentDate.getMonth() + 1;
    let year = currentDate.getFullYear();
    // This arrangement can be altered based on how we want the date's format to appear.
    let date = `${year}-${month < 10 ? "0"+month : month }-${day < 10 ? "0"+day : day}`;
    let newPeriode = 
    "<div class=\"card\" style=\"max-width: none; padding:0px; margin-top: 20px;\"  id=\"liP_NEW\" >"
        +"<div class=\"card-header\">"
            +"<div class=\"row\">"
                +"<div class=\"col-sm-4\">"
                    +"<span class=\"badge text-bg-warning\">Requis</span>&nbsp;"
                    +"<b><label for=\"namePeriode\" class=\"col-form-label\">Nom de l'édition: </label></b>"
                +"</div>"
                +"<div class=\"col-sm-8\">"
                    +"<input type=\"text\" class=\"form-control\" name=\"namePeriode[]\" id=\"namePeriode_NEW\" aria-describedby=\"namePeriodeHelp\" value="+year+">"
                    +"<input type=\"hidden\" name=\"periodeId[]\" value=\""+window.globalVariableCptPeriode+"\">"
                +"</div>"
            +"</div>"
        +"</div>"
        +"<div class=\"card-body\" style=\"padding:0px\">"
            +"<div class=\"mb-3 row\">"
                +"<div class=\"col-md-4 offset-md-1\">"
                    +"<div>"
                        +"<span class=\"badge text-bg-warning\">Requis</span>&nbsp;"
                        +"<b><label for=\"dateStart\" class=\"col-form-label\">Dates:</label></b>"
                    +"</div>"
                    +"<div class=\"row\">"
                        +"<div class=\"col-md-12 form-inline\">"
                            +"Du :&nbsp;<input type=\"date\" class=\"form-control\" name=\"dateStart[]\" id=\"dateStart_NEW\" aria-describedby=\"dateStartHelp\" "
                            +" onChange=\"ft_inputDateStartEnd(\'#dateStart_NEW\', \'#dateEnd_NEW\');\" value=\""+date+"\">"
                        +"</div>"
                    +"</div>"
                    +"<div class=\"row\">"
                        +"<div class=\"col-md-12 form-inline\">"
                            +"Au :&nbsp;<input type=\"date\" class=\"form-control\" name=\"dateEnd[]\" id=\"dateEnd_NEW\" aria-describedby=\"dateEndHelp\"  value=\""+date+"\" min=\""+date+"\">"
                        +"</div>"
                    +"</div>"
                +"</div>"
                +"<div class=\"col-md-6\">"
                    +"<div>"
                        +"<b><label for=\"comment\" class=\" col-form-label\">Descriptif</label></b>"
                    +"</div>"
                    +"<textarea class=\"form-control\" name=\"comment[]\" id=\"desc_NEW\" rows=\"4\" class=\"col-md-12\" "
                    +"aria-describedby=\"descHelp\"  placeholder=\"Saisir les explications nécéssaires\"></textarea>"
                +"</div>"
            +"</div>"
        +"</div>"
        +"<div class=\"card-footer\" style=\"padding:5px\">"
            +"<div class=\"mb-3 row\">"
                +"<div class=\"col-md-4 text-center\" onclick=\"jQuery(\'#liP_NEW\').remove();\">"
                    +"<button type=\"button\" class=\"btn btn-secondary\" >"
                        +"<i class=\"fas fa-trash-alt \" ></i>&nbsp;supprimer l'édition"
                    +"</button>"
                +"</div>"
                +"<div class=\"col-md-4 text-center\">"
                +"</div>";
            if (idEvent != null){
    newPeriode += "<div class=\"col-md-4 text-center\">"
                    +"<b><label for=\"statut\" class=\" col-form-label\">Publier:&nbsp;</label></b>"
                    +"<div class=\"btn-group btn-group-toggle\" data-bs-toggle=\"buttons\">"
                        +"<label class=\"btn btn-info active\">"
                            +"<input type=\"radio\" name=\"visible[]\" id=\"isNoVisible\" value=\"0\"  > Non"
                        +"</label>"
                        +"<label class=\"btn btn-info \">"
                            +"<input type=\"radio\" name=\"visible[]\" id=\"isVisible\" value=\"1\" selected> Oui"
                        +"</label>"
                    +"</div>"
                +"</div>";
            }
    newPeriode += "</div>"
        +"</div>"
    +"</div>";

    /*
    newPeriode.removeClass("invisible");
    console.log(jQuery(newPeriode).find("[id$='NEW']").id);//').replace("NEW", "AAA");
    
     jQuery(newPeriode).find("[id$='NEW']").map(function () {
        return this.value; // $(this).val()
    }).get();
    */
    newPeriode = newPeriode.replace(/NEW/gi, window.globalVariableCptPeriode);
    window.globalVariableCptPeriode--;
    jQuery("#containerPeriode").append(newPeriode);
}




/*
==========================================================================================
==========                    fonction tools                                    ==========  
==========================================================================================
*/


/**
 * 
 * @param {*} event 
 * @param {*} nameImg nom de l'html img
 */
 function ft_getURLIdEvent() {
    let idEvent = null;
    let queryString = window.location.search;
    let urlParams = new URLSearchParams(queryString);
    if (urlParams.has('page')) {
        page = urlParams.get('page').split('_');
        if (page.length == 2){
            idEvent = parseInt(page[1]);
        }
    }
    return idEvent;
 }

 
/**
 * impose une date min et remet a Zero la date end
 * @param {*} inputStart 
 * @param {*} inputEnd 
 */
 function ft_inputDateStartEnd(inputStart, inputEnd) {
    if (inputStart != null && inputEnd != null) {
        jQuery(inputEnd).attr('min',jQuery(inputStart).val());
        jQuery(inputEnd).val(jQuery(inputStart).val());
    }
 }



/**
 * 
 * @param {*} event 
 * @param {*} nameImg nom de l'html img
 */
function loadFile(event, nameImg) {
    jQuery("#alertImage").addClass("hidden");
    jQuery("#alertImage").empty();
	var image = document.getElementById(nameImg);
    if (event.target.files[0]){
        var fileName = event.target.files[0].name;
        var fileSize = event.target.files[0].size;
        var idxDot = fileName.lastIndexOf(".") + 1;
        var extFile = fileName.substr(idxDot, fileName.length).toLowerCase();
        if (fileSize <= 5000000000 && (extFile =="jpg" || extFile =="jpeg" || extFile =="png")){
            image.src = URL.createObjectURL(event.target.files[0]);
            jQuery(image).removeClass("hidden");
        }  
        else{
            jQuery("#alertImage").append("Veuillez selectionner une image au format JPEG ou PNG d'une taille de moins de 5Mo. <br>Pour compresser, vous pouvez utiliser <a href='compressjpeg.com'>compressjpeg.com</a> ");
            jQuery("#alertImage").removeClass("hidden");
            jQuery(image).addClass("hidden");
            event.target.value = null;
            event.target.files = null;
            image.src = "";
        }
    }
};


/**
 * ft_ : fonction tools
 * appeler dans le fichier admin_ficheSecteur.php
 * convertir un nombre decimal en heure
 * @return 3:30 pour 3.5 ou -3:30 pour -3.5
 */
 function ft_decimalToTime(minutes){
    let sign = minutes < 0 ? "-" : "";
    let min = Math.floor(Math.abs(minutes))
    let sec = Math.floor((Math.abs(minutes) * 60) % 60);
    return sign + (min < 10 ? "0" : "") + min + ":" + (sec < 10 ? "0" : "") + sec;
 }

 
/**
 * ft_ : fonction tools
 * appeler dans le fichier admin_ficheSecteur.php
 * convertir un heure en decimal
 * @return 3:30 pour 3.5 ou -3:30 pour -3.5
 */
 function ft_timeToDecimal(time){
    let val = 0;
     if (time != null){
        val = time.split(":")[0]+"."+(time.split(":")[1] == "03" ? "5" : "0");
        val = parseFloat(val);
    }
    return val;
 }

 /**
 * retourne la date en fr en lettre
 * @param {*} date str y-m-d
 * @returns 
 */
function ft_changNomLettreDuJour(date){
    let d = "";
    let str = "Saisir le nom du jour";
    if (date != undefined && date != NaN && date != ""){
        d = new Date(date);
        const months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        let month = months[d.getMonth()];
        const days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        let dd = d.getDay();
        let day = days[dd];//d.getDay()-1];
        str = day + " " + d.getDate() + " " + month + " " + d.getFullYear();
    }
    return str;
}
 
/**
 * ft_ : fonction tools
 * appeler dans le fichier admin_ficheSecteur.php
 * ajoute une option dans un select HTML donnée en param
 * @param selecteur HTML
 * @param val de l'option
 * @param text de l'option
 * @param isSelected  1 : true, 0 : false
 */
function ft_addOptionOnSelect(selecteur, val, text, data, fct, titleNoSelected, isSelected=true) {
    let option = jQuery("<option "+data+"  data-time=\""+text+"\" onclick='"+fct+"'  value="+val+" >"+text + "- Nouveau</option>");
    if ( isSelected == false)
        option = jQuery("<option "+data+" data-time=\""+text+"\" onclick='"+fct+"' value="+val+" disabled='true' title='"+titleNoSelected+"'>"+text + "- Nouveau</option>");
    //option.html(text + "- Nouveau");
    //option.val(val);
    jQuery(selecteur).append(option);
}

/**
 * ft_ : fonction tools
 * appeler dans le fichier admin_ficheSecteur.php
 * retire l'option selectionné d'un select HTML
 * @param selecteur HTML
 * @return l'option selectionnée et supprimée
 */
 function ft_removeOptionOnSelect(selecteur) {
    let option = jQuery(selecteur).find(":selected").remove().end();
    return option;
}

/**
 * ft_ : fonction tools
 * appeler dans le fichier admin_ficheSecteur.php
 * cache l'option selectionné d'un select HTML
 * @param selecteur HTML
 * @return l'option selectionnée et supprimée
 */
 function ft_hideOptionOnSelect(selecteur) {
    let option = jQuery(selecteur).find(":selected").hide().end();
    return option;
}

/**
 * remplace les accents et remplace les caracteres spéciaux par le '-'
 * @param {*} a chaine à épurer
 * @returns chaine épurée
 */
function ft_suppr_acc_car_spec(a) {
    if(typeof a === 'string'){
        var str = a ; 
        var tab_accent_brut = "ÀÁÂÃÄÅàáâãäåÒÓÔÕÖØòóôõöøÈÉÊËèéêëÇçÌÍÎÏìíîïÙÚÛÜùúûüÿÑñ";
        var tab_sansAccent_brut = "aaaaaaaaaaaaooooooooooooeeeeeeeecciiiiiiiiuuuuuuuuynn";
        var tab_accent = tab_accent_brut.split('');
        var tab_sansAccent = tab_sansAccent_brut.split('');
        tabCorrAcc = new Array();
        var i = -1;
        while (tab_accent[++i]) {
            tabCorrAcc[tab_accent[i]] = tab_sansAccent[i]
        }
        tabCorrAcc['Œ'] = 'OE';
        tabCorrAcc['œ'] = 'oe';
        str = str.replace(/./g, function($0) {
            return (tabCorrAcc[$0]) ? tabCorrAcc[$0] : $0
        })
        str = str.replace(/&amp;/g, '-');
        str = str.replace(/_amp;/g, '');
        str = str.replace(/&lt;/g, '-');
        str = str.replace(/_lt;/g, '-');
        str = str.replace(/&gt;/g, '-');
        str = str.replace(/_gt;/g, '-');
        str = str.replace(/(-| |#|&|"|\(|\)|\||\<|\>|@|:|\.|,|;|'|%|!|²|=|÷|\+|\?|\/|\[|\]|\{|\}|\*|\^|\$|\\|`|"|'|¨|€|£|¤|µ|§|~|ƒ|„|©|°)/g, '-')
        return str;
    }
}

/**
 * met a jour l'element HTML login_ui pour afficher le  "firstname.lastname"
 */
function ft_creatLogin(){
    let fn = jQuery('#firstname').val().toLowerCase();
    let ln = jQuery('#lastname').val().toLowerCase();
    let login = ft_suppr_acc_car_spec(fn)+"."+ ft_suppr_acc_car_spec(ln);
    jQuery('#login_ui').empty();
    jQuery('#login_ui').append(login);
    //jQuery('#login').val(login);
}


function ft_showPass(inputId, eyeId) {
    const input = document.getElementById(inputId);
    const eye = document.getElementById(eyeId);
    if (eye.classList.contains('fa-eye-slash')) {
        eye.classList.remove('fa-eye-slash');
        eye.classList.add('fa-eye');
        input.type = 'text';
    } else {
        eye.classList.remove('fa-eye');
        eye.classList.add('fa-eye-slash');
        input.type = 'password';
    }
}



function ft_validateEmail($email) {
    var emailReg = /^([\w-\.]+@([\w-]+\.)+[\w-]{2,4})?$/;
    return emailReg.test( $email );
  }

/**
 * appeler dans le fichier admin_ficheBenevole.php
 * affiche les messages d'attentes de la BDD
 */
 function waitingToUpdateDB(load=0){
    // on desactive tous les boutons 
    jQuery("button").attr("disabled", true);
    jQuery("a").attr("disabled", true);
    jQuery("input").attr("disabled", true);
    jQuery("textarea").attr("disabled", true);
    jQuery("select").attr("disabled", true);
    if (load == 0){
        if (jQuery('#alertUpdateRunning')) {
            jQuery('#alertUpdateRunning').fadeIn();
            //jQuery('#alertUpdateRunning').removeClass("invisible");
        }
    }
    else{
        if (jQuery('#alertLoadRunning')) jQuery('#alertLoadRunning').fadeIn();
    }
    if (jQuery('#alertUpdateError')) jQuery('#alertUpdateError').hide();
    if (jQuery('#alertUpdateSuccess')) jQuery('#alertUpdateSuccess').hide();
}




/**
 * appeler dans le fichier admin_ficheBenevole.php et admin_ficheBenevole.php
 * affiche les messages retour de la BDD
 $ @param output : switche l'alert à afficher selon la valeur output > 0 => succe,  output == 0 => nothing, sinon error
 */
function returnToUpdateDB(output, prefix=""){
    // on les créer car, si close ils sont remove du DOM donc fadeIn est fail
    /*
    var alertUpdateError = '<div id="alertUpdateError" class="alert alert-danger alert-dismissible ">'
                                +'<a href="#" class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>'
                                +'<strong>Erreur :</strong> Mise à jour du bénévole avec erreur - Reessayez ou contactez votre administrateur'
                            +'</div>';
    var alertUpdateSuccess = '<div id="alertUpdateSuccess" class="alert alert-success alert-dismissible ">'
                                +'<a href="#" class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>'
                                +'<strong>Valider :</strong> Mise à jour du bénévole réussi'
                            +'</div>';
    */
    if (jQuery('#'+prefix+'alertUpdateRunning').is(":visible")) jQuery('#'+prefix+'alertUpdateRunning').fadeOut('fast');
    if (jQuery('#'+prefix+'alertLoadRunning').is(":visible")) jQuery('#'+prefix+'alertLoadRunning').fadeOut('fast');
    if (output >= 0 ){
        if (!jQuery('#'+prefix+'alertUpdateSuccess').is(":visible")) {
            jQuery('#'+prefix+'alertUpdateSuccess').fadeIn();
            jQuery('#'+prefix+'alertUpdateSuccess').delay(2000).fadeOut();
        } 
    }
    else if (output < 0 || output == false ){
        if (!jQuery('#'+prefix+'alertUpdateError').is(":visible")) {
            jQuery('#'+prefix+'alertUpdateError').fadeIn();
            jQuery('#'+prefix+'alertUpdateError').delay(2000).fadeOut();
        }
    }
    // on reactive tous les boutons 
    jQuery("button").attr("disabled", false);
    jQuery("a").attr("disabled", false);
    jQuery("input").attr("disabled", false);
    jQuery("textarea").attr("disabled", false);
    jQuery("select").attr("disabled", false);
}





/**
 * affiche la bar du titre + boutons de sauvegarde de toutes les affectations de l'agenda du benevole
 * en double chez Admin_ficheBenevole.js
 */
function updateToolbarAgendaParPeriode(idbenevole, idEvent, idEventPeriode, isList = false, emptyTable=null){
    if (emptyTable == null){
        jQuery('#containerTable').empty(); 
        jQuery('#containerTable').append($defaultContainerTable.html());
    }
    jQuery('#rowTitleBtnSave').empty(); 
    jQuery('#loaderToolbarUser').removeClass("invisible hidden"); 
    // suppression du gras pour indiquer la Lecture de la fiche d'inscription
    let elt1 = jQuery("li[data-id='" + idbenevole + "']");
    elt1.removeClass("fw-bold");

    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action  : 'DISPLAY__ToolbarAgendaBenevoleParPeriode',
            idbenevole: idbenevole,
            idEvent: idEvent,
            idEventPeriode : idEventPeriode,
            mode : isList ? 1 : 0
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



function showModalSenEmail(fn="", ln="", emailDest="", idbenevole=null, idEvent, idEventPeriode, idSeteur=null, secteurName=""){
    jQuery('#modalSendEmail').find('.modal-footer').hide();
    jQuery('#modalSendEmail').find('.warningData').hide();
    jQuery('#modalSendEmail').find('.loaderImport').show();
    jQuery('.loaderImport').removeClass('hidden');
    jQuery("#PJBenevole").removeClass("hidden");
    jQuery("#PJResponsable").addClass("hidden");
    if (idbenevole != null){
        jQuery("#listEmailA").val(emailDest);
        jQuery("#listEmailA").show();
        jQuery("#msg").val("Veuillez trouver en PJ votre planning pour votre participation.");
        //jQuery("#labelObject").html("Planif Event : ");
        jQuery("label[for='listEmailA']").html("<span class='badge text-bg-primary'>Requis </span> Destinataire(s) (A): <span class='border border-info  rounded ps-1 pe-1'>Séparer les emails par des virgules </span>");
    }
    if (idSeteur != null){
        jQuery("#listEmailA").val('');
        jQuery("#listEmailA").hide();
        jQuery("#msg").val("Veuillez trouver en PJ votre planning pour votre participation sur "+secteurName);
        jQuery("#labelObject").html( jQuery("#labelObject").html()+" - "+secteurName+" : ");
        jQuery("label[for='listEmailA']").html("Destinataire(s) (A): liste des emails des intervenants de <b>"+secteurName+"</b>");
        fn = "Prénom ";
        ln = "Nom de l'intervenant";
    }
    jQuery("#headerEmail").html("Bonjour "+fn+" "+ln+",");

    jQuery('#modalSendEmail').find('.modal-footer').show();
    jQuery('#modalSendEmail').find('.loaderData').hide();
    jQuery('#modalSendEmail').modal('show');
    
    // transformation des données
    // ---------------------------------------
    jQuery("#btnSendEmail").unbind( "click" );		// reset du click pour la persistence
    jQuery("#btnSendEmail").click(function() {
        waitingToUpdateDB();
        jQuery('#modalSendEmail').find('.modal-footer').hide();
        jQuery('#modalSendEmail').find('.warningData').hide();
        jQuery('#modalSendEmail').find('.loaderData').show();

        let nameAction = "sendEmail";
        if(idbenevole == null && idSeteur != null){
            nameAction = "sendEmailBySecteur";
        }

        jQuery.post(
            ajaxurl,
            {
                action  : nameAction,
                idb     : idbenevole,
                ids     : idSeteur,
                ide     : idEvent,
                idp     : idEventPeriode,
                a       : jQuery("#listEmailA").val(),
                cc      : jQuery("#listEmailCC").val(),
                subject : jQuery("#subject").val(),
                message : jQuery("#msg").val(),
                pj      : Number(jQuery("#csPJisOk").is(':checked')),
            },
            function(output){
                let ret = parseInt(output);
                returnToUpdateDB(output);
                if (ret == 0){
                    jQuery('#modalSendEmail').modal('hide');
                }
                //if (jQuery.type( output ) === "string"){
                else {
                    jQuery('#modalSendEmail').find('.warningData').show();
                    jQuery('#modalSendEmail').modal('show');
                }
                jQuery('#modalSendEmail').find('.modal-footer').show();
                jQuery('#modalSendEmail').find('.loaderData').hide();
            }
        );
    });
}






function showModalSenEmailResp(idEvent, idEventPeriode, idSeteur=null, secteurName=""){
    jQuery('#modalSendEmail').find('.modal-footer').hide();
    jQuery('#modalSendEmail').find('.warningData').hide();
    jQuery('#modalSendEmail').find('.loaderImport').show();
    jQuery('.loaderImport').removeClass('hidden');
    jQuery("#PJBenevole").addClass("hidden");
    jQuery("#PJResponsable").removeClass("hidden");
    if (idEvent != null && idEventPeriode != null && idSeteur != null ){
        jQuery("#listEmailA").val("");
        jQuery("#listEmailA").show();
        jQuery("#msg").val("Veuillez trouver en PJ le planning \"responsable\".");
        //jQuery("#labelObject").html("Planif Event : ");
        jQuery("label[for='listEmailA']").html("Destinataire(s) (A): les emails des responsables de <b>"+secteurName+"</b>, seront ajoutés automatiquement à l'envoie.");

        let fn = "<Prénom> ";
        let ln = "<Nom> de l'intervenant";
        jQuery("#headerEmail").html("Bonjour "+fn+" "+ln+",");

        jQuery('#modalSendEmail').find('.modal-footer').show();
        jQuery('#modalSendEmail').find('.loaderData').hide();
        jQuery('#modalSendEmail').modal('show');
        
        // transformation des données
        // ---------------------------------------
        jQuery("#btnSendEmail").unbind( "click" );		// reset du click pour la persistence
        jQuery("#btnSendEmail").click(function() {
            waitingToUpdateDB();
            jQuery('#modalSendEmail').find('.modal-footer').hide();
            jQuery('#modalSendEmail').find('.warningData').hide();
            jQuery('#modalSendEmail').find('.loaderData').show();

            jQuery.post(
                ajaxurl,
                {
                    action  : "sendEmailResponsable",
                    ids     : idSeteur,
                    ide     : idEvent,
                    idp     : idEventPeriode,
                    a       : jQuery("#listEmailA").val(),
                    cc      : jQuery("#listEmailCC").val(),
                    subject : jQuery("#subject").val(),
                    message : jQuery("#msg").val(),
                    pj      : Number(jQuery("#csPJisOk").is(':checked')),
                },
                function(output){
                    let ret = parseInt(output);
                    returnToUpdateDB(output);
                    if (ret == 0){
                        jQuery('#modalSendEmail').modal('hide');
                    }
                    //if (jQuery.type( output ) === "string"){
                    else {
                        jQuery('#modalSendEmail').find('.warningData').show();
                        jQuery('#modalSendEmail').modal('show');
                    }
                    jQuery('#modalSendEmail').find('.modal-footer').show();
                    jQuery('#modalSendEmail').find('.loaderData').hide();
                }
            );
        });
    }
}



function checkControleSaisi(){
    user_adresse= jQuery('#user_adresse').val();
    user_cp 	= jQuery('#user_cp').val();
    user_ville 	= jQuery('#user_ville').val();
    date_naiss 	= jQuery('#date_naiss').val();
    ville_naiss = jQuery('#ville_naiss').val();
    nationalite = jQuery('#nationalite').val();
    ville_sign 	= jQuery('#ville_sign').val();
    user_email_sign= jQuery('#user_email_sign').val();
    
    if(user_adresse !== undefined && user_adresse !== null && user_adresse !== ''
    && user_cp !== undefined && user_cp !== null && user_cp !== ''
    && user_ville !== undefined && user_ville !== null && user_ville !== ''
    && date_naiss !== undefined && date_naiss !== null && date_naiss !== ''
    && nationalite !== undefined && nationalite !== null && nationalite !== ''
    && ville_sign !== undefined && ville_sign !== null && ville_sign !== ''
    && user_email_sign !== undefined && user_email_sign !== null && user_email_sign !== ''
    ){
        jQuery('#btnSendCodeDroitImage').removeClass("disabled");
    }
    else{
        jQuery('#btnSendCodeDroitImage').addClass("disabled");
    }
}

function ft_getTime(mode){
    const dt = new Date();
    const padL = (nr, len = 2, chr = `0`) => `${nr}`.padStart(2, chr);
    let strDate = '';
    if (mode == 'fr'){
        strDate = `${
            padL(dt.getDate())}-${
            padL(dt.getMonth()+1 )}-${
            dt.getFullYear()} à ${
            padL(dt.getHours())}:${
            padL(dt.getMinutes())}:${
            padL(dt.getSeconds())}`;
    }
    else{
       strDate = `${
        padL(dt.getFullYear())}-${
        padL(dt.getMonth()+1 )}-${
        dt.getDate()} ${
        padL(dt.getHours())}:${
        padL(dt.getMinutes())}:${
        padL(dt.getSeconds())}`; 
    } 
    return strDate;
}


/**
 * envoie un email
 */
function sendCodeSign(idEventPeriode){
    jQuery('#alertFixSendCodeSign').hide();
    jQuery('#alertFixBDDError').hide();
    jQuery('#alertFixEmailError').hide();
    jQuery("#emailTXT").html("");
    jQuery('#alertFixSendCodeOK').hide();
    jQuery("#user_email_sign").hide();
    jQuery("#btnSendCodeDroitImage").hide();

    jQuery("#btnValiderDroitImage").hide();
    jQuery("#btnValiderDroitImage").removeClass("invisible");
    jQuery("#input_code").hide();
    jQuery("#input_code").removeClass("invisible");
    jQuery('.countdown').html('');
    

    let user_email = jQuery("#user_email_sign").val();
    if( !ft_validateEmail(user_email) || idEventPeriode == undefined || idEventPeriode < 1) {
        jQuery("#alertEmailError").show();
        jQuery("#alertEmailErrorFix").show();
    }
    else{
        // envoie des données
        // ---------------------------------------
        jQuery('#alertFixSendCodeSign').fadeIn();
        let strDate = ft_getTime();
        //let strDate2   = new Date().toISOString();
        //alert( strDate2 );

        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action      : "sendCodeSign",
                user_email  : user_email,
                idp         : idEventPeriode,
                timeU       : strDate,
            },
            success: function(output){
                /**
                 * output  -1 : erreur BDD,
                 * 		   -2 : erreur faux email, 
                 * 		   0  : code envoyé
                 */
                let ret = parseInt(output);
                jQuery('#alertFixSendCodeSign').fadeOut();
                if (ret == -1){
                    jQuery('#alertFixBDDError').fadeIn();
                    jQuery("#user_email_sign").show();
                    jQuery("#btnSendCodeDroitImage").show();
                }
                else if (ret == -2){
                    jQuery('#alertFixEmailError').fadeIn();
                    jQuery("#user_email_sign").show();
                    jQuery("#btnSendCodeDroitImage").show();
                }
                else if (ret == 0){
                    jQuery("#emailTXT").html(user_email);
                    jQuery('#alertFixSendCodeOK').fadeIn();
                    jQuery("#btnValiderDroitImage").show();
                    jQuery("#input_code").show();
                    // minuteur
                    let timer = 330000; // 5,50 min poru les delais de "exe du code"
                    jQuery( "#input_code" ).delay( timer ).fadeOut();
                    jQuery( "#btnValiderDroitImage" ).delay( timer ).fadeOut();
                    jQuery( "#alertFixSendCodeOK" ).delay( timer ).fadeOut();
                    jQuery( "#user_email_sign" ).delay( timer ).fadeIn();
                    jQuery( "#btnSendCodeDroitImage" ).delay( timer ).fadeIn();
                    ft_countDown();
                }
                //jQuery('#modalSendEmail').find('.modal-footer').show();
                //jQuery('#modalSendEmail').find('.loaderData').hide();
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
                returnToUpdateDB(-1);
            }
        });
    }
}


function ft_countDown(){
    var timer2 = "5:00";
    var interval = setInterval(function() {
        var timer = timer2.split(':');
        //by parsing integer, I avoid all extra string processing
        var minutes = parseInt(timer[0], 10);
        var seconds = parseInt(timer[1], 10);
        --seconds;
        minutes = (seconds < 0) ? --minutes : minutes;
        if (minutes < 0) clearInterval(interval);
        seconds = (seconds < 0) ? 59 : seconds;
        seconds = (seconds < 10) ? '0' + seconds : seconds;
        //minutes = (minutes < 10) ?  minutes : minutes;
        jQuery('.countdown').html(minutes + ':' + seconds);
        timer2 = minutes + ':' + seconds;
    }, 1000);
}


function validerDroitImage(idEventPeriode){
    jQuery('#notEmptyDroitImage').addClass("hidden");
    jQuery('#alertFixBDDError').hide();
    jQuery('#alertFixCodeSignError').hide();
    jQuery('#alertFixCodeFake').hide();
    jQuery('#alertFixCodeIsUse').hide();
    jQuery('#alertFixSignRun').removeClass("hidden");
    jQuery("#btnValiderDroitImage").hide();
    jQuery("#input_code").hide();
    
    
    let code_sign 	= jQuery('#input_code').val();
    let user_adresse= jQuery('#user_adresse').val();
    let user_cp 	= jQuery('#user_cp').val();
    let user_ville 	= jQuery('#user_ville').val();
    let date_naiss 	= jQuery('#date_naiss').val();
    let ville_naiss = jQuery('#ville_naiss').val();
    let nationalite = jQuery('#nationalite').val();
    let ville_sign 	= jQuery('#ville_sign').val();
    //let time_sign   = new Date().toISOString();
    let time_sign   = ft_getTime();

    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : "validerDroitImage",
            ide         : ft_getURLIdEvent(),
            idp         : idEventPeriode,
            code_sign   : code_sign,
            user_adresse: user_adresse,
            user_cp     : user_cp,
            user_ville  : user_ville,
            date_naiss  : date_naiss,
            ville_naiss : ville_naiss,
            nationalite : nationalite,
            ville_sign  : ville_sign,
            time_sign   : time_sign,
        },
        success: function(output){
            /**
             * @return 	-1 : erreur BDD,
            * 			-2 : code sign deja validé,
            * 			-3 : erreur saisie
            * 		   	-4 : code sign plus valide, 
            * 		   	 0 : code signe invalide
            * 		   	 1 : droit image signé
             */
            let ret = parseInt(output);
            jQuery('#alertFixSignRun').addClass("hidden");
            if (ret == 1){
                location.reload(true);
                jQuery('#modalDroitImage').modal('hide');
            }
            else {
                jQuery("#btnValiderDroitImage").show();
                jQuery("#input_code").show();
                if (ret == -1){
                    jQuery('#alertFixBDDError').fadeIn();
                }
                else if (ret == -2 ){
                    jQuery('#alertFixCodeIsUse').fadeIn();
                }
                else if (ret == -3){
                    jQuery('#notEmptyDroitImage').removeClass("hidden");
                }
                else if (ret == -4){
                    jQuery('#alertFixCodeSignError').fadeIn();
                }
                else if (ret == 0){
                    jQuery('#alertFixCodeFake').fadeIn();
                }
            }
        },
        error: function(errorThrown){
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        }
    });
}

/*
====================================================
        CERTIFICATION
====================================================
*/



/**
 * affiche la modale pour demander une certification
 * récupere la certif PlanifEvent + celle perso s'il ya
 * @param {*} idEvent 
 * @param {*} idPeriode 
 */
function showModalCertification(idEvent, idPeriode, idbenevole){
    jQuery("#modalCertification").find('.modal-body').empty();
    jQuery("#loaderCertif").removeClass('hidden');
    jQuery('#loaderSendCertif').addClass('hidden');
    jQuery('#certif_date').removeClass('hidden');
    jQuery("#modalCertification").modal('toggle');
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action      : "getHTMLCertification",
            ide         : idEvent,
            idp         : idPeriode,
            idbenevole  : idbenevole,
        },
        success: function(output){
            jQuery("#loaderCertif").addClass('hidden');
            jQuery("#modalCertification").find('.modal-body').html(output);
        },
        error: function(errorThrown){
            jQuery("#loaderCertif").addClass('hidden');
            jQuery("#modalCertification").modal('toggle');
            console.log(errorThrown.statusText);
            returnToUpdateDB(-1);
        }
    });
}

/**
 * scoll jusqua lediteur pour plus de clarete
 *  attention, il faut faire déplacer le scroll apres que le contenu soit remonté
 */
function scollEditeurCertif(btncheckbox){
    let etat = Number(jQuery(btncheckbox).is(':checked'));
    if (etat == 1){
        let container = jQuery("#modalCertification").find('.modal-body');
        let scrollTo =  jQuery('#scrollTarget');
        // Calculating new position of scrollbar
        let position = scrollTo.offset().top - container.offset().top + container.scrollTop();
        // Setting the value of scrollbars
        container.scrollTop(position);
    }
}




