<?php 

global $wpdb;


if (isset($idEvent) && isset($event_periode_id) && isset($listeOfSelect) ):
    
    $varFiltreChamps    =  $listeOfSelect."filtreChamps";
    $varFiltreOperateur =  $listeOfSelect."filtreOperateur";
    $varFiltreValeur    =  $listeOfSelect."filtreValeur";
    $varCollapseFiltreValeur = $listeOfSelect."collapseFiltreValeur";
    $varFiltreOrAND     =  $listeOfSelect."filtreOrAND";

    if ( !isset($nameFctCallBackFiltre)) {
        $nameFctCallBackFiltre= ""; 
    }

    $htmlSelectQueryValue = "";
?>

<?php //include __DIR__ . '/EnCoursDev.php'; ?>


<?php // ---------------------------------------- FILTRE ----------------------------------------?>

<div data-row="1">
<div class="row">
    <?php // ---------------------------------------- CHAMPS de comparaison ----------------------------------------?>
    <div class="col-md-2">
        <select id="<?php echo $listeOfSelect; ?>filtrAndOr-R1" class="text-start hidden" name='<?php echo $varFiltreOrAND.'[]'; ?>' style="max-width: 100%;" onchange="" >
            <option class='text-start' value="ou">Ou</option>
            <option class='text-start' value="et">Et</option>
        </select>
    </div>
    <div class="col-md-4">
        <select id="<?php echo $listeOfSelect; ?>filtreChamps-R1" name="<?php echo $varFiltreChamps.'[]'; ?>" class="text-start text-truncate"  style="max-width: 100%;" onchange="changeSelectFiltreValue(this, '-R1', '#<?php echo $listeOfSelect;?>')">
            <option class='text-start text-truncate' value="secteur"
                data-bs-toggle="collapse" data-aria-controls="<?php echo $listeOfSelect; ?>collapseSecteur-R1" data-mod-op=3>Secteur</option>
            <option class='text-start text-truncate' value="droitImage"
                data-bs-toggle="collapse" data-aria-controls="<?php echo $listeOfSelect; ?>collapseYN-R1" data-mod-op=3>Droit image</option>
            <option class='text-start text-truncate' value="responsable"
                data-bs-toggle="collapse" data-aria-controls="<?php echo $listeOfSelect; ?>collapseYN-R1" data-mod-op=3>Responsable secteur</option>
        <?php
        // ajout des questions
        // ---------------------------------------------------------------
        /* RAPPEL type
        1 => Zone libre une ligne
        2 => Zone libre multi-lignes
        3 => Liste déroulante
        4 => Case à option
        5 => Case à cocher
        6 => Date
        7 => Nombre
        */
        $rqt = "SELECT  q.id, q.label, q.label_sumup, q.type, q.list_value
                FROM query q
                WHERE q.statut = 0
                AND q.event_id = $idEvent
                and q.event_periode_id = $event_periode_id
                ORDER BY rang";
        $tabCustomQuery = $wpdb->get_results($rqt);
        $isFirst = true;
        foreach ($tabCustomQuery as $keyQ => $currQ) {
            $label = $currQ->label_sumup;
            if (!empty($currQ->list_value)){
                $list_value = explode("\\n", (string) $currQ->list_value);
            }
            if (empty($label)){
                $label = $currQ->label;
            }
            echo "<option class='text-start  text-truncate' value='$currQ->id' data-bs-toggle='collapse'
                    data-aria-controls='collapseQuery$currQ->id-R1' data-mod-op=$currQ->type >$label</option>";
                    
            $htmlSelectQueryValue .= "<div class='collapse' name='".$varCollapseFiltreValeur."[]' id='collapseQuery$currQ->id-R1' data-bs-parent='#".$listeOfSelect."accordionvalueFiltre-R1'>";
            if ($currQ->type <= 2 ){
                $htmlSelectQueryValue .= "<input type='text' name='".$varFiltreValeur."[]' style='max-width: 100%;' />";
            }
            elseif ($currQ->type >= 3 && $currQ->type < 6 ){
                $htmlSelectQueryValue .= "<select id='selectQuery$currQ->id-R1' name='".$varFiltreValeur."[]' class='text-start  text-truncate' style='max-width: 100%;'>";
                foreach ($list_value as $key => $value) {
                    $htmlSelectQueryValue .= "<option class='text-start  text-truncate' value='$key'>$value</option>";
                }
                $htmlSelectQueryValue .= "</select>";
            }
            elseif ($currQ->type == 6 ){
                $htmlSelectQueryValue .= "<input type='date' name='".$varFiltreValeur."[]' style='max-width: 100%;'/>";
            }
            elseif ($currQ->type == 7 ){
                $htmlSelectQueryValue .= "<input type='number' name='".$varFiltreValeur."[]' style='max-width: 100%;'/>";
            }
            $htmlSelectQueryValue .= "</div>";
        }
        ?>
        </select>
    </div>
    
    <?php // ---------------------------------------- operteur de comparaison ----------------------------------------?>
    <div class="col-md-3">
        <select id="<?php echo $listeOfSelect; ?>filtreOperateur-R1" name="<?php echo $varFiltreOperateur.'[]'; ?>"  class="text-start  text-truncate"  style="max-width: 100%;" onchange="" >
            
            <option class='text-start  text-truncate' value="eq">=</option>
            <option class='text-start  text-truncate' value="neq">non égal</option>
            <?php /*<option class='text-start  text-truncate' value="inf"><</option>
            <option class='text-start  text-truncate' value="sup">></option>
            <option class='text-start  text-truncate' value="infeq"><=</option>
            <option class='text-start  text-truncate' value="supeq"><=</option>
            <option class='text-start  text-truncate' value="contient">contient</option>
            <option class='text-start  text-truncate' value="commence">commence</option>
            <option class='text-start  text-truncate' value="fini">fini</option>
            */?>
        </select>
    </div>

    <?php // ---------------------------------------- VALEUR de comparaison ----------------------------------------?>
    <div class="col-md-3">
		<div class="accordion accordion-flush" id="<?php echo $listeOfSelect;?>accordionvalueFiltre-R1">
            <div class="collapse show" id="<?php echo $listeOfSelect;?>collapseSecteur-R1" name='<?php echo $varCollapseFiltreValeur.'[]'; ?>' data-bs-parent="#<?php echo $listeOfSelect;?>accordionvalueFiltre-R1">
                <select id="<?php echo $listeOfSelect;?>filtreValSecteur-R1" name="<?php echo $varFiltreValeur.'[]'; ?>" class="text-start  text-truncate"  style="max-width: 100%;" >
                    <?php echo(ft_createHTMLSelectListSecteur($idEvent));?>
                </select>
            </div>

            <div class="collapse" id="<?php echo $listeOfSelect;?>collapseYN-R1" name='<?php echo $varCollapseFiltreValeur.'[]'; ?>' data-bs-parent="#<?php echo $listeOfSelect;?>accordionvalueFiltre-R1">
                <select id="<?php echo $listeOfSelect;?>filtreValYN-R1" name="<?php echo $varFiltreValeur.'[]'; ?>" class="text-start  text-truncate"  style="max-width: 100%;" >
                    <option class='text-start  text-truncate' value="oui">oui</option>
                </select>
            </div>
            
            <?php echo $htmlSelectQueryValue;?>
        </div>

    </div><!-- col 6 -->
</div><!-- row -->

<div class="row">
    <div class="col-md-12 text-start">
        <button class="btn btn-sm btn-outline-info" onclick="addRowfiltre(this, '#<?php echo $listeOfSelect; ?>')" title="Ajouter une nouvelle condition de filtre">+</button>
        <button class="btn btn-sm btn-outline-info hidden" id="<?php echo $listeOfSelect;?>btnRemoveRow-R1" onclick="removeRowfiltre(this)" title="Retirer une condition de filtre">-</button>
    </div>
</div>
</div><!-- id="rowF1" -->


<div class="row">
    <div class="col-md-12 text-center">
        <button class="btn btn-sm btn-info m-2" id="<?php echo $listeOfSelect; ?>SendFiltre" onclick="sendfiltre('<?php echo $listeOfSelect; ?>', <?php echo $nameFctCallBackFiltre;?>)">Filtrer</button>
    </div>
</div>


<?php
endif;
?>
