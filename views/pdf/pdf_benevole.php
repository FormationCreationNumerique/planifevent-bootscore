<?php
// [V2] htmlToText(), hex2dec(), px2mm(), txtentities() : définies une seule fois dans inc/legacy/compat.php
// [V2] l'ancien fpdf.php copié dans le thème générait des deprecated en PHP 8 et cassait les PDF
pe_require_composer_library('FPDF'); // [V2] FPDF 1.86 installé par Composer (setasign/fpdf)
require_once ABSPATH . 'wp-admin/includes/file.php';




class PDFBenevole extends FPDF
{
	// En-tête
	function Header()
	{
		$this->SetFont('Arial','I',8);
		$this->SetX(0);
		$this->Cell(0,0,'PlanifEvent.fr',0,0,'C');
		$this->SetFont('');
        $this->Ln(2);						// Saut de ligne
		// Logo
		//$this->Image(get_stylesheet_directory_uri().'/assets/images/logo.png',10,6,15);
        // ERREUR  : Uncaught Exception: FPDF error: Can't open image file: h*
        $urimg = get_stylesheet_directory().'/assets/images/logo.png';
        if ( is_file( $urimg) ){
            $this->Image( $urimg, 186,6,15);
        }

		//$this->Ln(20);
		//$this->Ln(20);
		//$this->Cell(0,10,\PlanifEvent\Support\Encoding::utf8Decode(get_stylesheet_directory_uri()));
	}

	// Pied de page
	function Footer()
	{
		// Positionnement à 1,5 cm du bas
		$this->SetY(-15);
		// Police Arial italique 8
		$this->SetFont('Arial','I',8);
		// Numéro de page
		$this->Cell(0,10,'Page '.$this->PageNo().' - PlanifEvent.fr',0,0,'C');
	}
	
	
	
	function addTitre($user_info, $dataEvent, $dataPeriode){
		// Couleurs du cadre, du fond et du texte
		$this->SetFillColor(255,255,255);
		//$this->SetTextColor(255,255,255);
        $this->SetDrawColor(23,162,184); // couleur bleu 
		$this->SetFont('Arial','B',16);
		if ($user_info != null){
            $firstname = ucwords((string) $user_info->first_name);
            $lastname = strtoupper((string) $user_info->last_name);
            if ( isDeleteOrDesinscrit($user_info->ID, $dataEvent->ide) ){
                $firstname = substr($firstname, 0, 2)."...";
                $lastname = substr($lastname, 0, 2)."...";
            }
            // Police Arial gras 15
            $this->SetFont('Arial','B',15);
            // Titre
            $this->MultiCell(180,5, htmlToText($firstname." ".$lastname),0, 'C',false);
		}
        $this->Ln();						// Saut de ligne
		$this->SetFont('Arial','B',14);
        $this->MultiCell(190, 8, htmlToText('Evènement : '.ucfirst((string) $dataEvent->name)),'LRTB','L',false);
        //$this->Line(10, 42, $this->GetPageWidth()-10, 42);  //Set the line
		$this->SetFont('Arial','',11);
        $this->SetTextColor(128);
		if ($dataPeriode != null){
            $this->SetFont('');                 // pas gras
            $this->Cell(10);					// Décalage à droite
			$this->MultiCell(0,5, htmlToText(ucfirst((string) $dataPeriode->name_periode)),0, 'L',false);
            $this->Cell(10);					// Décalage à droite
			$this->MultiCell(0,5, htmlToText("Dates : ".ft_dateToFrench($dataPeriode->date_start, "l d F Y")
                                        ." au ".ft_dateToFrench($dataPeriode->date_end, "l d F Y")),0, 'L',false);
		}
        if (!empty($dataEvent)){
            $urimg = (string) parse_url((string) ($dataEvent->logo_url ?? ''), PHP_URL_PATH) /* [V2] pas de logo -> pas d'erreur PHP 8 */;
            // version dev : pas le nom du dossier
            // $pathThemeChild = dirname(get_home_path()); //getcwd(); //get_theme_root() dirname(__DIR__);
            //$this->MultiCell(180,8, $pathLogoEvent,'T','C',false);
            // version prod serveur : il faut le WWW
            $pathThemeChild = get_home_path(); //getcwd(); //get_theme_root() dirname(__DIR__);
            $pathLogoEvent = $pathThemeChild.$urimg;
            if ( is_file( $pathLogoEvent) ){
                $this->Image( $pathLogoEvent,10,6,12,12);
            }
        }
	}
	
	function addContact($data, $email){
		// Restauration des couleurs et de la police
		$this->SetFillColor(224,235,255);
		$this->SetTextColor(0);
		$this->SetFont('Arial','',11);
        $this->Ln();						// Saut de ligne
		$this->SetFont('Arial','B',14);
        $this->Cell(190, 8, htmlToText('Contact : '),1, 0, 'L');
		$this->SetFont('Arial','',11);
        $this->SetTextColor(128);
		if ($data != null){
			$this->Ln();						// Saut de ligne
            $this->Cell(10);					// Décalage à droite
			$this->Cell(40,5, htmlToText('Adresse : ') );
            $this->SetFont('','B');
			$this->MultiCell(0,5, htmlToText($data->Adresse." ". $data->CodePostal." ".strtoupper((string) $data->Ville)),0, 'L',false);

            $this->SetFont('');
            $this->Cell(10);					// Décalage à droite
			$this->Cell(40,5, htmlToText('Téléphone(s) : '));
            $this->SetFont('','B');
			$this->Cell(0,5, htmlToText(pe_format_telephones($data->phoneMobile, $data->phoneFixe, ' ou '))); // [V2] pas de doublon ni de "ou" orphelin
            $this->SetFont('');

			$this->Ln();						// Saut de ligne
            $this->Cell(10);					// Décalage à droite
			$this->Cell(40,5, htmlToText('Email : '));
            $this->SetFont('','B');
			$this->MultiCell(0,5, htmlToText($email),0, 'L',false);
            $this->SetFont('');
		}
        else{
			$this->Ln();						// Saut de ligne
            $this->Cell(10);					// Décalage à droite
			$this->Cell(40,5, htmlToText('Le bénévole a supprimé son compte ou s\'est désinscrit de l\'évènement') );
			$this->Ln();						// Saut de ligne
        }
	}

	function addCustomQuery( $tabCustomQuery){
		if ($tabCustomQuery != null){
            // Restauration des couleurs et de la police
            $this->SetFillColor(224,235,255);
            $this->SetTextColor(0);
            $this->SetFont('Arial','',11);
            $this->Ln();						// Saut de ligne
            $this->SetFont('Arial','B',14);
            $this->Cell(190, 8, htmlToText('Renseignements complémentaires : '),1, 0, 'L');
            $this->SetFont('Arial','',11);
            $this->SetTextColor(128);
			foreach ($tabCustomQuery as $keyQ => $currQ) {
                $this->Ln();						// Saut de ligne
                $question_reponse = "";
                if ($currQ->label_sumup != null){
                    $question_reponse = htmlToText($currQ->label_sumup) . ": ";
                }
                else{
                    $question_reponse = htmlToText($currQ->label) . ": ";
                }
                
                // cas des questions apres création des comptes benevoles
                if ( $currQ->query_value != null ){
                    switch ($currQ->type) {
                        case 1: // Zone libre 1 ligne
                            $question_reponse .= htmlToText($currQ->query_value);
                            break;
                        case 2: // Zone libre multi ligne
                            //$this->MultiCell(0,5, htmlToText($currQ->query_value),0, 'L',false);
                            $question_reponse .= htmlToText($currQ->query_value);
                            break;
                        case 3: // select*
                            $list_value = explode("\\n", (string) $currQ->list_value);
                            // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                            if ( count($list_value) > intval($currQ->query_value) ){
                                //$this->MultiCell(0,5, htmlToText($list_value[intval($currQ->query_value)] ),0, 'L',false);
                                $question_reponse .= htmlToText($list_value[intval($currQ->query_value)] );
                            }
                            break;
                        case 4: // radio
                            $list_value = explode("\\n", (string) $currQ->list_value);
                            // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                            if ( count($list_value) > intval($currQ->query_value) ){
                                //$this->MultiCell(0,5, htmlToText($list_value[intval($currQ->query_value)] ),0, 'L',false);
                                $question_reponse .= htmlToText($list_value[intval($currQ->query_value)] );
                            }
                            break;
                        case 5: // Case à cocher
                            if (strlen((string) $currQ->query_value) > 0 ){
                                $list_value = explode("\\n", (string) $currQ->list_value);
                                $list_value_checked = explode(",", (string) $currQ->query_value);
                                $nb_cb = count($list_value);
                                $nb_cb_select = count($list_value_checked);
                                foreach ($list_value_checked as $key => $value) {
                                    // CAS ou le gestionnaire modifie la liste des valeurs apres la saisis des réponses
                                    if ( $nb_cb > intval($value) ){
                                        if ($nb_cb_select > 1) $question_reponse .= "\n";//$this->Ln();
                                        //$this->MultiCell(0,5, htmlToText($list_value[intval($currQ->query_value)] ),0, 'L',false);
                                        $question_reponse .= htmlToText($list_value[intval($value)] );
                                    }
                                }
                            }
                            break;
                        case 6: // Date
                            $question_reponse .= ft_dateToFrench($currQ->query_value, "l d F Y");
                            break;
						case 7: // number
                            $question_reponse .= intval($currQ->query_value);
							break;
                        default:
                            break;
                    }
                }
                $this->Cell(10);					// Décalage à droite
                $this->MultiCell(0,5, $question_reponse,0, 'L',false);
                $this->SetFont('');
            }
        }
    }

    // Tableau amélioré
    function addPagDescSecteur($data, $idEvent, $idPeriode)
    {
        $this->AddPage();
        $this->SetTextColor(0);
        $this->SetFont('Arial','B',14);
        $this->Cell(190, 8, htmlToText('Se rendre sur : '),1, 0, 'L');
        if (!empty($data) && !empty($idEvent) && !empty($idPeriode) ){
            $this->Ln(5);						// Saut de ligne
            foreach ($data as $key => $secteur) {
                $largeurQRCode = 25;
                $largeurCadre = $this->GetPageWidth()-$largeurQRCode-10;
                $this->Ln(4);						// Saut de ligne
                //if (!empty($secteur->localisation) ){
                    $urlSecteurPub  = home_url( '/index.php/equipe?id='.$idEvent.'&pe='.$idPeriode.'&ids='.$secteur->id);
                    $qrcodeImg      = genere_qrcode($urlSecteurPub, $idEvent, $idPeriode);
                    //$qrcodeImg = genere_qrcode_gmap($secteur->localisation);
                    $this->Image($qrcodeImg, $this->GetX(), $this->GetY()+5,$largeurQRCode);
                    $this->SetFont('Arial','',8);
                    $this->SetTextColor(128);
                    $this->MultiCell(0,5,htmlToText("Flasher pour se géolocaliser."),0, 'L',false, $urlSecteurPub);
                    $this->SetTextColor(0, 0, 255);
                    $this->Cell(0,1,'Ou cliquer ici', '','','',false, $urlSecteurPub);
                    $this->Cell(-180);
                //}
                $this->Cell($largeurQRCode);					// Décalage à droite
                $this->SetFont('Arial','B',14);
                $this->SetTextColor(255, 180, 18);
                $this->MultiCell(0,5,htmlToText($secteur->name),0, 'L',false);
                $this->SetFont('Arial','',10);
                $this->SetTextColor(128);
                $this->Cell($largeurQRCode);					// Décalage à droite
                $this->MultiCell(0,5,htmlToText("Lat, Long : ".$secteur->localisation),0, 'L',false);
                $this->Cell($largeurQRCode);					// Décalage à droite
                $adresss= getAddressFromGPS(json_decode($secteur->localisation)[0], json_decode($secteur->localisation)[1], false);
                if (empty($adresss) || sizeof($adresss) < 3 ){
                    $this->MultiCell(0,5,htmlToText("Adresse principale : "),0, 'L',false);
                }
                else{
                    $this->MultiCell(0,5,htmlToText("Adresse principale : ".$adresss[0].$adresss[1].$adresss[2]),0, 'L',false);
                }
                
                $this->Cell($largeurQRCode);					// Décalage à droite
                // truc BUG bizar avec les \n
                $desc = "";
                if (!empty($secteur->descriptif) ){ // && sizeof($secteur->descriptif) >0
                    foreach (explode("\\n", (string) $secteur->descriptif) as $key => $d) {
                        $desc .=  htmlToText( str_replace("\\", "", $d) ). "\n";
                    }
                }
                $this->MultiCell(0,5,"Descriptif :",0, 'L',false);
                $this->Cell($largeurQRCode);					// Décalage à droite
                if (!empty($desc) ){
                    $this->Cell(10);					            // Décalage à droite
                    $this->MultiCell(0,5, $desc,0, 'L',false);
                    $this->Cell($largeurQRCode);					// Décalage à droite
                }

                if ( empty($secteur->list_resp_id) ){
                    $this->MultiCell(0,5, htmlToText("Responsable(s) : non renseigné"),0, 'L',false);
                }
                else{
                    $this->MultiCell(0,5, htmlToText("Responsable(s) : "),0, 'L',false);
                    $listRespId = explode(",", (string) $secteur->list_resp_id);
                    $phoneFixe = explode(",", (string) $secteur->list_resp_phone_fixe);
                    $phoneMobile = explode(",", (string) $secteur->list_resp_phone_mobile);
                    $__nbResp 	= sizeof($listRespId);
                    $this->SetTextColor(0);
                    for($i=0; $i < $__nbResp; $i++){
                        $idResp = $listRespId[$i];
                        $user_info = get_userdata( $idResp );
                        // [V2] compte supprimé : get_userdata() renvoie false
                        // [V2] sans ce test, $user->display_name sur false = fatal error en PHP 8
                        $firstname = $user_info ? ucwords((string) $user_info->first_name) : '';
                        $lastname = $user_info ? strtoupper((string) $user_info->last_name) : '';
                        // [V2] avant le mobile et le fixe pouvaient sortir 2 fois et pas en face du bon nom (voir pe_telephones_utilisateur)
                        $telephones = pe_telephones_utilisateur($idResp); // [V2] une seule fois chaque numéro, toujours le bon responsable

                        // gestion du email et traceur "Import"
                        // -----------------------------------
                        $email = getEmailBenevoleImportOrNot($idResp);
                        $this->Cell($largeurQRCode+10);					// Décalage à droite
                        $this->MultiCell(0,5, htmlToText($firstname." ".$lastname." \t ".$telephones." \t ".$email  ),0, 'L',false);
                    }
                    $this->SetTextColor(128);
                }

            }
        }
    }


    /**
     * @param colonne : tableau de la taille du tableau PDF
     * @param datat les données
     */
    function addVoeux($wColonne, $data)
    {
        if (!empty($data)){
            $this->Ln();						// Saut de ligne
            $this->SetTextColor(0);
            $this->SetFont('Arial','B',14);
            $this->Cell(190, 8, htmlToText('Voeux : '),1, 0, 'L');
            $this->SetFont('Arial','',11);
            // Couleurs, épaisseur du trait et police grasse
            //$this->SetFillColor(255,0,0);
            $this->SetTextColor(128);
            //$this->SetLineWidth(.3);
            $this->SetFont('','B');
            
            // Restauration des couleurs et de la police
            // couleur fond bleu : $this->SetFillColor(224,235,255);
            $this->SetFillColor(255,255,255);
            $this->SetTextColor(0);
            $this->SetFont('');
            

            // Données
            $faireSautLigne = true;
            $sautLigneManuel = true;
            $nbSautLignePrec = 0;

            
            
            // la page fait 177 de largeur
            $tailleTablePDF = array(58, 58, 58);
            $fill = false;
            $this->SetWidths($tailleTablePDF);

            $content = "";
            $this->Ln();						// Saut de ligne
            $this->SetFont('','B');
            $this->Row(array(htmlToText("Matin"), htmlToText("Après-midi"), htmlToText("Soir")), 30, false, false);
            $this->SetFillColor(255, 255, 255);
            foreach($data as $row){
                $this->SetFont('','');
                $this->SetTextColor(128);
                $this->Cell(40,5, htmlToText($row->jour));
                // draw line
                //$this->Ln();
                //$this->Cell(190,0,'','T');

                $this->Ln();
                $this->SetFont('');

                $this->SetTextColor(255, 180, 18);
                $this->Row(array( htmlToText($row->matin), htmlToText($row->aprem), htmlToText($row->soir) ), 10, false, $fill);
                $fill = !$fill;
            }
            $this->SetTextColor(128);
            // Trait de terminaison - pas besoin
            // $this->Cell(190,0,'','T');
        }
    }



    /**
     * @param colonne : tableau de la taille du tableau PDF
     * @param datat les données
     */
    function addAgenda($wColonne, $data)
    {
        $this->Ln();						// Saut de ligne
        $this->SetTextColor(0);
        $this->SetFont('Arial','B',14);
        $this->Cell(190, 8, htmlToText('Agenda : '),1, 0, 'L');
        $this->SetFont('Arial','',11);
        // Couleurs, épaisseur du trait et police grasse
        //$this->SetFillColor(255,0,0);
        $this->SetTextColor(128);
        //$this->SetLineWidth(.3);
        $this->SetFont('','B');
        
        // Restauration des couleurs et de la police
        // couleur fond bleu : $this->SetFillColor(224,235,255);
        $this->SetFillColor(255,255,255);
        $this->SetTextColor(0);
        $this->SetFont('');
        

        $tailleTablePDF = array(58, 58, 58);
        $this->SetWidths($tailleTablePDF);
        
        // Données
        $faireSautLigne = true;
        $sautLigneManuel = true;
        $nbSautLignePrec = 0;
        
        $content = "";
        $this->Ln();						// Saut de ligne
        $this->SetFont('','B');
        $this->Row(array("Matin", htmlToText("Après-midi"), htmlToText("Soir")), 30, false, false);
        if (!empty($data)){
            foreach($data as $row){
                $this->SetFont('','');
                $this->SetTextColor(128);
                $this->Cell(40,5, htmlToText($row->jour));
                $this->SetFont('');
                $this->Ln();

                /*$content = $row->matin . "\n" . $row->aprem ;
                $this->Cell(10);					// Décalage à droite
                $this->MultiCell(180,5, htmlToText($content),0, 'L',false);*/

                $this->SetTextColor(255, 180, 18);
                $this->Row(array( htmlToText($row->matin), htmlToText($row->aprem), htmlToText($row->soir) ), 10, false, false);
            }
            // Trait de terminaison - pas besoin
            // $this->Cell(190,0,'','T');
        }
        else{
            $this->Cell(10);					// Décalage à droite
            $this->SetTextColor(255, 180, 18);
            $this->MultiCell(180,5, htmlToText("En cours de validation"),0, 'L',false);
        }
        $this->SetTextColor(128);
    }




    // Tableau amélioré
    function ImprovedTable2($wColonne, $header, $data)
    {
        // Largeurs des colonnes
        //$w = 160; // taille en largeur d'un page (en mm)
        //$wCol = $w/count($header);
        
        // Couleurs, épaisseur du trait et police grasse
        //$this->SetFillColor(255,0,0);
        $this->SetTextColor(128);
        //$this->SetLineWidth(.3);
        $this->SetFont('','B');
        // En-tête
        for($i=0;$i<count($header);$i++)
            $this->Cell($wColonne[$i],7, htmlToText($header[$i]),1,0,'C');
        $this->Ln();
        // Restauration des couleurs et de la police
        $this->SetFillColor(224,235,255);
        $this->SetTextColor(0);
        $this->SetFont('');
        

        // Données
        $faireSautLigne = true;
        $sautLigneManuel = true;
        $nbSautLignePrec = 0;
        
    foreach($data as $row){
            $i=0;
            foreach($row as $col){
                if ($sautLigneManuel == true){
                    $current_y = $this->GetY();
                    $current_x = $this->GetX();
                    //$this->SetXY($current_x, $current_y - 6 * $nbSautLigne);
                    $sautLigneManuel = false;
                }
                
                if ($i == 0){ // pour les jours de la semaine pas de susbtring et aligné a droite
                    $this->Cell($wColonne[$i],6, htmlToText($col),1, 0, 'R');
                }
                else{
                    $nbSautLigne = substr_count($col, "\n");
                    if ($nbSautLigne > 0){
                        $current_y = $this->GetY();
                        $current_x = $this->GetX();
                        $this->MultiCell($wColonne[$i],6, substr(htmlToText($col),0,55)."...",1);
                        //$this->SetXY($current_x+$wColonne[$i], $current_y+ 6 * $nbSautLigne);
                        $sautLigneManuel = true;
                        $nbSautLignePrec = $nbSautLigne;
                        if ($i == 1)// on est sur la 3eme colonne donc oui
                            $faireSautLigne = false;
                        else 
                            $this->Ln();
                    }
                    else{
                        $this->Cell($wColonne[$i],6, substr(htmlToText($col),0,55)."..." ,1);
                        $faireSautLigne = true;
                    }
                }
                $i++;
            }
            if ($faireSautLigne == true){
                $this->Ln();
            }
        }
        // Trait de terminaison
        $this->Cell(190,0,'','T');
    }


    // Tableau coloré
    

    //////////////////////////////////////
    // TABLE PDF avec retour de ligne dans les cellules
    // http://www.fpdf.org/en/script/script3.php
    //////////////////////////////////////

    protected $widths;
    protected $aligns;

    function SetWidths($w)
    {
        // Set the array of column widths
        $this->widths = $w;
    }

    function SetAligns($a)
    {
        // Set the array of column alignments
        $this->aligns = $a;
    }

    function Row($data, $deacalage, $drawLine, $isFondColo)
    {
        // Calculate the height of the row
        $nb = 0;
        for($i=0;$i<count($data);$i++)
            $nb = max($nb,$this->NbLines($this->widths[$i],$data[$i]));
        $h = 5*$nb;
        // Issue a page break first if needed
        $this->CheckPageBreak($h);
        $this->Cell($deacalage);					// Décalage à droite ou a gaiche si negatif
        // colonne
        for($i=0;$i<count($data);$i++)
        {
            $w = $this->widths[$i];
            $a = isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
            // Save the current position
            $x = $this->GetX();
            $y = $this->GetY();
            // Draw the border
            if ($drawLine)  $this->Rect($x,$y,$w,$h);
            // Print the text
            $this->MultiCell($w,5,$data[$i],0,$a, $isFondColo);
            // Put the position to the right of the cell
            $this->SetXY($x+$w,$y);
        }
        // Go to the next line
        $this->Ln($h);
    }

    function CheckPageBreak($h)
    {
        // If the height h would cause an overflow, add a new page immediately
        if($this->GetY()+$h>$this->PageBreakTrigger){
            $this->AddPage($this->CurOrientation);
        }
    }
    
    function NbLines($w, $txt)
    {
        // Compute the number of lines a MultiCell of width w will take
        if(!isset($this->CurrentFont))
            $this->Error('No font has been set');
        $cw = $this->CurrentFont['cw'];
        if($w==0)
            $w = $this->w-$this->rMargin-$this->x;
        $wmax = ($w-2*$this->cMargin)*1000/$this->FontSize;
        $s = str_replace("\r",'',(string)$txt);
        $nb = strlen($s);
        if($nb>0 && $s[$nb-1]=="\n")
            $nb--;
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while($i<$nb)
        {
            $c = $s[$i];
            if($c=="\n")
            {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if($c==' ')
                $sep = $i;
            $l += $cw[$c];
            if($l>$wmax)
            {
                if($sep==-1)
                {
                    if($i==$j)
                        $i++;
                }
                else
                    $i = $sep+1;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            }
            else
                $i++;
        }
        return $nl;
    }
    

}