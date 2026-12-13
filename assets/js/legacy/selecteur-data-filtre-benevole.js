/*
======================================================================
                                FILTRE
======================================================================
*/

function getFiltreSelecteur(nameListe, namActionAjax, namFctCallBack){
    jQuery('#'+nameListe+'collapseFiltre').empty();
    jQuery('#'+nameListe+'AlertLoaderFiltre').show();
    jQuery('#'+nameListe+'FiltreA').hide();
    jQuery('#'+nameListe+'FiltreB').removeClass("d-none");
    let idPeriode = jQuery('#'+nameListe+'SelecterPeriode').val();
    if (idPeriode != null){
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action            : namActionAjax,
                idEvent           : ft_getURLIdEvent(),
                idPeriode         : idPeriode,
                namelisteOfSelect : nameListe,
                namFctCallBack    : namFctCallBack,
            },
            // Now you should be able to do this:
            //dataType: 'json',
            success: function(output){
                jQuery('#'+nameListe+'collapseFiltre').empty();
                if (!jQuery('#'+nameListe+'FiltreB').hasClass('d-none')){
                    jQuery('#'+nameListe+'collapseFiltre').append(output);
                    jQuery('#'+nameListe+'collapseFiltre').collapse("show");
                    jQuery('#'+nameListe+'AlertLoaderFiltre').hide();
                    jQuery('#'+nameListe+'SendFiltre').click(sendfiltre(nameListe, namFctCallBack));
                }
            },
            error: function(errorThrown){
                console.log(errorThrown.statusText);
            } 
        });
    }
}




/**
 * ferme la zone du filtre
 * @param {*} nameListe 
 */
function closeFiltreSelecteur(nameListe){
    jQuery(nameListe+'collapseFiltre').removeClass('show');
    jQuery(nameListe+'AlertLoaderFiltre').hide();
    jQuery(nameListe+'FiltreA').show();
    jQuery(nameListe+'FiltreB').addClass('d-none');
}



/**
 * affiche le bon selecteur ou input relatif au champs du filtre
 * @param {*} elt  l'id du selecteur
 */
function changeSelectFiltreValue(elt, strNum, nameListe){
    if (elt != null && strNum != null && nameListe != null){
        let opt = jQuery("option:selected", elt)[0];
        let cible = jQuery(opt).data("ariaControls");
        let modOperateur = jQuery(opt).data("modOp");
        jQuery(nameListe+'filtreOperateur'+strNum).empty();
        if (modOperateur == 1 || modOperateur == 2 ){
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='contient'>contient</option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='commence'>commence</option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='fini'>fini</option>");
        }
        else if (modOperateur == 3 || modOperateur == 4 || modOperateur == 5 ){
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='eq'>=</option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='neq'>non égal</option>");
        }
        else{
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='eq'>=</option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='neq'>non égal</option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='inf'><</option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='sup'>></option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='infeq'><=</option>");
            jQuery(nameListe+'filtreOperateur'+strNum).append("<option class='text-start  text-truncate' value='supeq'>>=</option>");
        }
    
    
        jQuery(nameListe+'accordionvalueFiltre'+strNum).children().each(function () {
            jQuery(this).removeClass("show");
        });
        jQuery('#'+cible).addClass("show");
    }
}

/**
 * ajouter une ligne de filtre
 * @param {*} e : element ki click
 * @param {*} nameListe nom de la liste fournit en php
 */
function addRowfiltre(e, nameListe){
    let copieRow = jQuery(e).parent().parent().parent().clone()[0];
    // update du numero de ligne
    let oldNumRow = parseInt(jQuery(copieRow).data("row"));
    let newNumRow = oldNumRow+1;
    let oldHTML = jQuery(copieRow).html();
    let newHTML = oldHTML.replaceAll("-R"+oldNumRow, "-R"+newNumRow);
    jQuery(e).parent().parent().parent().after("<div data-row='"+newNumRow+"'>"+newHTML+"</div>");
    // reset du selecteur des op
    jQuery(nameListe+'filtreOperateur-R'+newNumRow).empty();
    jQuery(nameListe+'filtreOperateur-R'+newNumRow).append("<option class='text-start  text-truncate' value='eq'>=</option>");
    jQuery(nameListe+'filtreOperateur-R'+newNumRow).append("<option class='text-start  text-truncate' value='neq'>non égale</option>");
    // reset du collapse
    jQuery(nameListe+'accordionvalueFiltre-R'+newNumRow).children().each(function () {
        jQuery(this).removeClass("show");
    });
    jQuery(nameListe+'filtrAndOr-R'+newNumRow).removeClass("hidden");
    jQuery(nameListe+'btnRemoveRow-R'+newNumRow).removeClass("hidden");
    jQuery(nameListe+'accordionvalueFiltre-R'+newNumRow+' :first-child').addClass("show");
}


/**
 * supprime une ligne de filtre
 * @param {*} e : element ki click
 */
function removeRowfiltre(e){
    jQuery(e).parent().parent().parent().remove();
}


/**
 * envoie les datas pour le filtre
 * @param {*} nameListe nom de la liste fournit en php
 */
function sendfiltre(nameListe, namFctCallBack){
    if (nameListe != null && namFctCallBack!= null){
        let tabFiltreChamps = [];
        let filtreChamps = jQuery("[name='"+nameListe+"filtreChamps[]']");
        let tabFiltreOperateur = [];
        let filtreOperateur = jQuery("[name='"+nameListe+"filtreOperateur[]']");
        let tabFiltreValeur = [];
        let filtreValeur = jQuery(".collapse.show[name='"+nameListe+"collapseFiltreValeur[]']").find("[name='"+nameListe+"filtreValeur[]']");
        let tabFiltreOrAND = [];
        let filtreOrAND = jQuery("[name='"+nameListe+"filtreOrAND[]']");
        // conversion en tableau pur
        filtreChamps.each(function ()    { tabFiltreChamps.push(jQuery(this).val());  });
        filtreOperateur.each(function () { tabFiltreOperateur.push(jQuery(this).val());  });
        filtreValeur.each(function ()    { tabFiltreValeur.push(jQuery(this).val());  });
        filtreOrAND.each(function ()     { tabFiltreOrAND.push(jQuery(this).val());  });
        // TODO AJAX
        namFctCallBack(tabFiltreChamps, tabFiltreOperateur, tabFiltreValeur , tabFiltreOrAND);
    }
}

