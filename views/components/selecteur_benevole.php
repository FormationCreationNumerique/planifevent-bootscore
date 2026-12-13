<?php 

?>

<h4>Liste de tous les bénévoles</h4>
<div id="alertLoaderListeBenevole" class="hidden alert alert-primary hide">
    <i class="fa fa-refresh fa-spin"></i> Chargement des bénévoles...
</div>
<!-- tri par fullname -->
<div id="barTriFiltreSelecteurBenevole">
    <img id="btnTriFullnameA" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/asc_alpha_sort_icon.png'; ?>" 
        class="btn btn-outline-info" onclick="triSelecteurBenevole('#listBenevole', '#btnTriFullnameA', '#btnTriFullnameD', 1, 'fullname')"/>
    <img id="btnTriFullnameD" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/desc_alpha_sort_icon.png'; ?>"
        class="btn btn-outline-info d-none" onclick="triSelecteurBenevole('#listBenevole', '#btnTriFullnameA', '#btnTriFullnameD', -1, 'fullname')"/>
    
    <input type="text" class="list-group-item-primary" placeholder="Nom prénom du bénévole" oninput="findFullNameSelecteurBenevole(this, '#listBenevole')" />
    <div class=" float-end">
        <!-- tri par ceux selectionné -->
        <img id="btnIsSelectA" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/asc_select_sort_icon.png'; ?>" 
            class="btn btn-outline-info d-none" onclick="triSelecteurBenevole('#listBenevole', '#btnIsSelectD', '#btnIsSelectA', -1, 'isSelect')"/>
        <img id="btnIsSelectD" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/desc_select_sort_icon.png'; ?>" 
            class="btn btn-outline-info d-none" onclick="triSelecteurBenevole('#listBenevole', '#btnIsSelectD', '#btnIsSelectA', 1, 'isSelect')"/>
    
        <!-- tri par nb secteur -->
        <img id="btnTriNbSecteurA" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/desc_numeric_sort_icon.png'; ?>" 
            class="btn btn-outline-info" onclick="triSelecteurBenevole('#listBenevole', '#btnTriNbSecteurA', '#btnTriNbSecteurD', 1, 'nbSect')"/>
        <img id="btnTriNbSecteurD" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/asc_numeric_sort_icon.png'; ?>" 
            class="btn btn-outline-info d-none" onclick="triSelecteurBenevole('#listBenevole', '#btnTriNbSecteurA', '#btnTriNbSecteurD', -1, 'nbSect')"/>
    
        <!-- tri par validation -->
        <img id="btnTriValidationA" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/asc_check_sort_icon.png'; ?>" 
            class="btn btn-outline-info" onclick="triSelecteurBenevole('#listBenevole', '#btnTriValidationA', '#btnTriValidationD', 1, 'isOk')"/>
        <img id="btnTriValidationD" src="<?php echo get_stylesheet_directory_uri(). '/assets/images/desc_check_sort_icon.png'; ?>" 
            class="btn btn-outline-info d-none" onclick="triSelecteurBenevole('#listBenevole', '#btnTriValidationA', '#btnTriValidationD', -1, 'isOk')"/>
    </div>
</div>
<ul id="listBenevole" class="list-group sortable-list displayScroll">
</ul>