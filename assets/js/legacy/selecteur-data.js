
/**
 * au démarrage on appelle les données dans la DB via AJAX
 
 jQuery(document).ready(function($) {
    // apple AJAX
    jQuery.post(ajaxurl,{
        'action': 'getListSelecteur'
    },
    function(output){
        jQuery('#alertLoaderListe').fadeOut();
        jQuery('#listeOfSelect').empty(); 
        jQuery('#listeOfSelect').append(output);
    });
});
*/

function getSelecteurPeriode(nameListe){
    let ret=-1;
    // reste du selecteur de periode
    if (nameListe != null){
        ret = jQuery(nameListe+"SelecterPeriode").val();
    }
    return ret;
}



/**
 * affiche le trie par multi selection
 * @param {*} isMutliSelect 
 */
function selecteurInLoader(nameListe, isMutliSelect = false, resetSelecteurPeriode = true, filtre_Is_actif = false){
    jQuery(nameListe).empty();
    // reste du selecteur de periode
    if (resetSelecteurPeriode == true){
        if ( jQuery(nameListe+"SelecterPeriode option").length > 1 ){
            jQuery(nameListe+"SelecterPeriode option:eq(1)").prop('selected', true);
        }
        else{
            jQuery(nameListe+"SelecterPeriode option:eq(0)").prop('selected', true);
        }
    }
    jQuery(nameListe+'AlertLoader').fadeIn();
    jQuery(nameListe+'AlertLoaderFiltre').hide();
    jQuery(nameListe+'InputFind').val(''); 
    jQuery(nameListe+'IsSelectA').addClass('d-none'); 
    jQuery(nameListe+'IsSelectB').addClass('d-none'); 
    if (!filtre_Is_actif){
        jQuery(nameListe+'FiltreA').show(); 
        jQuery(nameListe+'FiltreB').addClass('d-none'); 
        jQuery(nameListe+'collapseFiltre').removeClass('show'); 
        jQuery(nameListe+'BarTriFiltre').hide();
    }
    if (isMutliSelect == true)    jQuery(nameListe+'IsSelectA').removeClass('d-none'); // show
    jQuery(nameListe).hide();
}

/**
 * 
 * @param {affiche les elements du selecteur} output 
 */
function selecteurInUnloader(nameListe, output, showFirstWish = false, filtre_Is_actif = false){
    jQuery(nameListe+'AlertLoader').hide();
    jQuery(nameListe+'BarTriFiltre').fadeIn();
    jQuery(nameListe).fadeIn();
    jQuery(nameListe).empty();
    jQuery(nameListe).append(output);
    jQuery(nameListe+"badgeNbInscrit").empty();
    
    // Compte le nombre d'éléments qui n'ont pas la classe "vide" '<li class="list-group-item vide">Aucun(e) 
    const elementCount = jQuery(output).not('.vide').length;

    // Met à jour le badge avec le nombre d'éléments
    jQuery(`${nameListe}badgeNbInscrit`).text(`Nombre d'élément: ${elementCount}`);
    showTriVoeux(nameListe, showFirstWish);

    
    if (filtre_Is_actif){
    }
}

/**
 * positionne le selecteur/scroll sur l'element dont l'id est en param
 * re position le scroll du selecteur et clique sur l'element pour afficher les datas
 * @param {*} idItem  id de l'item à faire cliquer, si == -1 alors prendre le 1er
 */
function selectAndClickOnItem(nameListe, idItem){
    let container = jQuery(nameListe);
    if (idItem != null && idItem > -1){
        let scrollTo =  container.find("li[data-id="+idItem+"]");
        // Calculating new position of scrollbar
        let position = scrollTo.offset().top - container.offset().top + container.scrollTop();
        // Setting the value of scrollbar
        container.scrollTop(position);
        // on lance le clik pour afficher les elements (tableaus, btn de save, fiche)
        scrollTo.click();
    }
    // on prend le 1er de la liste
    else if (idItem == -1){
        container.find("li:first").click();
    }
}



function selecteurOnDisabled(nameListe){
    // on desactive les elements de la liste
    // jQuery(btn).parent().find('li').prop('disabled', true); // ==> la prop ne marche pas sur les "li"
    jQuery(nameListe).find('li').addClass('disabled');
    jQuery(nameListe).find('li').removeClass('active');
    //jQuery(nameListe).find('li').removeClass('list-group-item-primary');
    //jQuery('#listeOfSelect').find('li').addClass('list-group-item-secondary');
    // on desactive la bar de filtre / tri
    jQuery(nameListe+'BarTriFiltre').find('*').addClass('disabled');
    jQuery(nameListe+'BarTriFiltre').find('*').prop('disabled', true);
}


function selecteurOnEnable(nameListe){
    // on active les elements de la liste
    //jQuery(btn).parent().find('li').prop('disabled', true);
    jQuery(nameListe).find('li').removeClass('disabled');
    jQuery(nameListe).find('li').prop('disabled', false);
    // on active la bar de filtre / tri
    jQuery(nameListe+'BarTriFiltre').find('*').removeClass('disabled');
    jQuery(nameListe+'BarTriFiltre').find('*').prop('disabled', false);
}

/**
 * ajoute une classe d'activation ou desactivation
 * en mode mutli selection, il ne desactive pas les autres de selectionner
 * @param {*} e 
 */
function activeToggleElement(e){
    if (e != null){
        if (jQuery(e).hasClass('list-group-item-primary') ){
            jQuery(e).removeClass('list-group-item-primary');
            jQuery(e).attr('data-is-select', 0);
        }
        else{
            jQuery(e).addClass('list-group-item-primary');
            jQuery(e).attr('data-is-select', 1);
        }
    }
    //jQuery(e).addClass('active');
}

/** 
 * ajoute une classe d'activation ou desactivation
 * en mode single selection, il desactive les autres de selectionne
 * === ATTENTION ==== utiliser dans le selecteur de secteur => admin_ficheSecteur.php via la fonction AJAX
* @param {*} e 
*/
function activeElementOnlySelect(e){
   if (e != null){
        // on desactive les elements de la liste
        // jQuery(e).parent().find('li').prop('disabled', true); // ==> la prop ne marche pas sur les "li"
        jQuery(e).parent().find('li').removeClass('active');
        jQuery(e).parent().find('li').removeAttr('data-is-select');
        jQuery(e).parent().find('li').removeClass('list-group-item-primary');
        if (!jQuery(e).hasClass('list-group-item-primary') ){
            jQuery(e).addClass('list-group-item-primary');
            jQuery(e).attr('data-is-select', 1);
        }
   }
}


/**
 * la liste des id Secteurs sélectionnés
 * @param {*} idOnly  si true alors que les id
 * @returns la liste sélectionné des id Secteurs avec le name si idOnly == true
 */
function getElementActive(nameListe, idOnly= true){
    let listE = [];
    if (idOnly){
        jQuery(nameListe).find('.list-group-item-primary').each(function () {
            //listE.push(jQuery(this).attr("data-id"));
            listE.push(jQuery(this).data("id"));
        });
    }
    else {
        jQuery(nameListe).find('.list-group-item-primary').each(function () {
            //listE.push(jQuery(this).attr("data-id"));
            //listE.push({id:jQuery(this).data("id"), name:jQuery(this).data("name")});
            /*jQuery.each(   jQuery(this).data(),   function(key, value) {
                alert(key + "=" + value);
                listE.push({key:jvalue, name:jQuery(this).data("name")});
            });*/
            let data =  jQuery(this).data();
            listE.push( data );
        });
    }
    return listE;
}


function getElementActivePure(nameListe){
    let listE = [];
    jQuery(nameListe).find('.list-group-item-primary').each(function () {
        listE.push(jQuery(this));
    });
    return listE;
}


/**
 * @returns la liste des éléments sélectionnés
 */
 function getActive(nameListe){
    let listE = [];
    jQuery(nameListe).find('.list-group-item-primary').each(function () {
        //listE.push(jQuery(this).attr("data-id"));
        listE.push(jQuery(this).data("id"));
    });
    return listE;
}



/*
======================================================================
                                TRI
======================================================================
*/

/**
 * tri le selecteur de Secteurs par nombre de secteur
 * @param {*} idJsLi identifiant JS de l'élement LI
 * @param {*} idJsbtnA  identifiant JS de l'élement qui prend le click du tri Asc
 * @param {*} idJsbtnD  identifiant JS de l'élement qui prend le click du tri Desc
 * @param {*} mode mode du trie : default 1 => asc, -1 => desc
 * @param {*} nameDataAttr name, nbSect, isOk
 * @param {*} multiperiode si les données sont sur un tableau pour identifier chaque periode
 * @param {*} idSelectPeriode il faut que multiperiode soit à true, pour aller rechercher l'id du selecteur
 */
function triSelecteur(idJsLi, idJsbtnA, idJsbtnD, mode=1, nameDataAttr, multiperiode=false, idSelectPeriode=null){
    if (idJsLi != null && idJsLi.indexOf("#") == 0
        && idJsbtnA != null && idJsbtnA.indexOf("#") == 0
        && idJsbtnD != null && idJsbtnD.indexOf("#") == 0
        && mode != null
        && nameDataAttr != null){
        jQuery(idJsLi).each(function(){
            jQuery(this).html(jQuery(this).children('li').sort(function(a, b){
                //console.log("a "+jQuery().data('nbSect')); // attention Jquery gere les attribut composé, un Majust indique un - devant
                //console.log("b "+jQuery(b).data('nbSect'));// nbSect => data-nb-sect
                if (mode == 1){
                    // le cas de la mono periode
                    if (multiperiode ){
                        let idpIndex = jQuery(idSelectPeriode+" option:selected").index();
                         // attention au cas du "tout"
                        if (jQuery(idSelectPeriode).children().length > 1 ){
                            idpIndex--;
                        }
                        let arrayA = jQuery(a).data(nameDataAttr);
                        let arrayB = jQuery(b).data(nameDataAttr);
                        if (idpIndex > -1 && arrayA.length > idpIndex && arrayB.length > idpIndex){ // le "tout"
                            let valA = arrayA[idpIndex];
                            let valB = arrayB[idpIndex];
                            return valB < valA ? 1 : -1;
                        }
                        else{
                            return (jQuery(b).data("nbPeriode")) < (jQuery(a).data("nbPeriode")) ? 1 : -1;
                        }
                    }
                    else{
                        return (jQuery(b).data(nameDataAttr)) < (jQuery(a).data(nameDataAttr)) ? 1 : -1;
                    }
                }
                else{
                    // le cas de la mono periode
                    if (multiperiode){
                        let idpIndex = jQuery(idSelectPeriode+" option:selected").index();
                        // attention au cas du "tout"
                        if (jQuery(idSelectPeriode).children().length > 1 ){
                            idpIndex--;
                        }
                        let arrayA = jQuery(a).data(nameDataAttr);
                        let arrayB = jQuery(b).data(nameDataAttr);
                        if (idpIndex > -1 && arrayA.length > idpIndex && arrayB.length > idpIndex){ // le "tout"
                            let valA = arrayA[idpIndex];
                            let valB = arrayB[idpIndex];
                            return valB > valA ? 1 : -1;
                        }
                        else{
                            return (jQuery(b).data("nbPeriode")) > (jQuery(a).data("nbPeriode")) ? 1 : -1;
                        }
                    }
                    else{
                        return (jQuery(b).data(nameDataAttr)) > (jQuery(a).data(nameDataAttr)) ? 1 : -1;
                    }
                }
            }));
        });
        // on change d'icone, la class hidden ne marche pas avec les fonctions hide et show
        if (mode == 1){
            jQuery(idJsbtnA).addClass('d-none');    // hide
            jQuery(idJsbtnD).removeClass('d-none'); // show
            jQuery(idJsbtnD).css({"display": ""});
        }
        else{
            jQuery(idJsbtnA).removeClass('d-none'); // show
            jQuery(idJsbtnA).css({"display": ""});
            jQuery(idJsbtnD).addClass('d-none');    // hide
        }
    }
}

/**
 * filtre le selecteur de Secteurs par leur nom
 * @param {*} input input de type texte quui appelle la fonction
 * @param {*} idJsUl identifiant JS de l'élement UL
 */
function findNameSelecteur(input, idJsLi){
    let valRech = jQuery(input).val();
    if (valRech == null || valRech.length == 0){
        jQuery(idJsLi).find('li').show();
    }
    else{
        if (idJsLi != null && idJsLi.indexOf("#") == 0 ){
            jQuery(idJsLi).find('li').filter(function( index ) {
                return jQuery(this).data('name').toLowerCase().indexOf(valRech.toLowerCase()) == -1;
            }).hide();
            jQuery(idJsLi).find('li').filter(function( index ) {
                return jQuery(this).data('name').toLowerCase().indexOf(valRech.toLowerCase()) !== -1;
            }).show();
        }
    }
}


/***
 *  @deprecated
 * ne sert plus
 */
function findPeriodeSelecteur(eltOption, idJsLi){
    let idPeriode = parseInt(jQuery(eltOption).val());
    
    jQuery(idJsLi).find('[class^="bagdeP"]').addClass("hidden");
    jQuery(idJsLi).find('.bagdeNbEvent').addClass("hidden");

    if (idPeriode == 0){
        jQuery(idJsLi).find('li').show();
        jQuery(idJsLi).find('.bagdeNbEvent').removeClass("hidden");
    }
    else if (idJsLi != null && idJsLi.indexOf("#") == 0 ){
        jQuery(idJsLi).find('li').filter(function( index ) {
            let tabPeriode = jQuery(this).data('lidp');
            return jQuery.inArray(idPeriode, tabPeriode) == -1;
        }).hide();
        jQuery(idJsLi).find('li').filter(function( index ) {
            jQuery(this).find('.bagdeP'+idPeriode).removeClass("hidden");
            let tabPeriode = jQuery(this).data('lidp');
            return jQuery.inArray(idPeriode, tabPeriode) > -1;
        }).show();
    }
    showTriVoeux(idJsLi);
}




/**
 * @param {*} nomListe nom de  liste 
 * @returns vrai s'il y a des vieux pour l'edition en cours ==> nameListe+"SelecterPeriode"
 */
function ilyaDesVoeux(nameListe){
    let thereAreVOeux = false;
    let idpIndex = jQuery(nameListe+"SelecterPeriode option:selected").index();
     // attention au cas du "tout"
    if (jQuery(nameListe+"SelecterPeriode").children().length > 1 ){
        idpIndex--;
    }
    jQuery(nameListe).find('li').each(function (index, element) {
        let arrayVoeux = jQuery(element).data("hasVoeux");
        if (arrayVoeux && arrayVoeux[idpIndex] > 0){
            thereAreVOeux = true;
            return thereAreVOeux;
        }
    });
    return thereAreVOeux;

}

function showTriVoeux(nameListe, showFirstWish=false){
    if (ilyaDesVoeux(nameListe)){
        jQuery(nameListe+'hasVoeuxA').show();
        if (showFirstWish){
            jQuery(nameListe+'hasVoeuxA').trigger("click");
        }
    }
    else{
        jQuery(nameListe+'hasVoeuxA').hide();
    }
}