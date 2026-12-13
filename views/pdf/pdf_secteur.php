<?php
// [V2] htmlToText(), hex2dec(), px2mm(), txtentities() : définies une seule fois dans inc/legacy/compat.php
// [V2] l'ancien fpdf.php copié dans le thème générait des deprecated en PHP 8 et cassait les PDF
pe_require_composer_library('FPDF'); // [V2] FPDF 1.86 installé par Composer (setasign/fpdf)
require_once ABSPATH . 'wp-admin/includes/file.php';

//function hex2dec
//returns an associative array (keys: R,G,B) from a hex html code (e.g. #3FE5AA)


//conversion pixel -> millimeter in 72 dpi






class PDFSecteur extends FPDF
{
    //variables of html parser
    protected $B;
    protected $I;
    protected $U;
    protected $HREF;
    protected $tableborder;
    protected $tdbegin;
    protected $tdwidth;
    protected $tdheight;
    protected $tdalign;
    protected $tdbgcolor;
    protected $oldx;
    protected $oldy;
    protected $fontlist;
    protected $issetfont;
    protected $issetcolor;
    
    function __construct($orientation='P', $unit='mm', $size='A4')
    {
        //Call parent constructor
        parent::__construct($orientation,$unit,$size);
    
        //Initialization
        $this->B=0;
        $this->I=0;
        $this->U=0;
        $this->HREF='';
        $this->tableborder=0;
        $this->tdbegin=false;
        $this->tdwidth=0;
        $this->tdheight=0;
        $this->tdalign="L";
        $this->tdbgcolor=false;
        $this->oldx=0;
        $this->oldy=0;
        $this->fontlist=array("arial","times","courier","helvetica","symbol");
        $this->issetfont=false;
        $this->issetcolor=false;
    }
	// En-tête
	function Header()
	{
		$this->SetFont('Arial','I',8);
		$this->Cell(0,0,'PlanifEvent.fr',0,0,'C');
		$this->SetFont('');
        $this->Ln();						// Saut de ligne
		// Logo
		//$this->Image(get_stylesheet_directory_uri().'/assets/images/logo.png',10,6,15);
        // ERREUR  : Uncaught Exception: FPDF error: Can't open image file: h
               
        $urimg = get_stylesheet_directory().'/assets/images/logo.png';
        if ( is_file( $urimg) ){
            $this->Image( $urimg, 186,6,15);
        }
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
	
	
	
	function addTitre($dataSecteur, $dataEvent, $dataPeriode){
		if ($dataEvent != null){
            $largeurQRCode = 10;
            // Police Arial gras 15
            $this->SetFont('Arial','',9);
            $this->SetDrawColor(23,162,184); // couleur bleu 

            $urimg = (string) parse_url((string) ($dataEvent->logo_url ?? ''), PHP_URL_PATH) /* [V2] pas de logo -> pas d'erreur PHP 8 */;
            $pathThemeChild = get_home_path(); //getcwd(); //get_theme_root() dirname(__DIR__);
            $pathLogoEvent = $pathThemeChild.$urimg;
            if ( is_file( $pathLogoEvent) ){
                $this->Image( $pathLogoEvent,50,6,12,12);
            }
            
            if (!empty($dataSecteur) ){
                $largeurQRCode  = 48;
                $largeurCadre   = $this->GetPageWidth()-$largeurQRCode-10;
                $urlSecteurPub  = home_url( '/index.php/equipe?id='.$dataEvent->ide.'&pe='.$dataPeriode->id.'&ids='.$dataSecteur->id);
                $qrcodeImg      = genere_qrcode($urlSecteurPub, $dataEvent->ide, $dataPeriode->id);
                            //genere_qrcode_gmap($dataSecteur->localisation);
                $this->Image($qrcodeImg,0,0,$largeurQRCode);
                $this->Ln();
                $this->Cell(-5);
                $this->SetTextColor(0, 0, 255);
                $this->Cell(0,75,htmlToText("Géolocaliser: flasher/cliquer"), '','','',false, $urlSecteurPub);
                //$this->MultiCell(180-$largeurQRCode,5,htmlToText("Flasher/cliquer pour se géolocaliser."),0, 'C',false);
                $this->Cell(80);        // Décalage à droite DU qrcode
                $this->SetTextColor(128);
            }

            
            // Titre
            // Police Arial gras 15
            $this->SetFont('Arial','B',15);
            $this->Ln(6);
            $this->SetX($largeurQRCode);
            $this->MultiCell(180-$largeurQRCode,5,htmlToText(ucfirst(getSecteurName($dataEvent->ide)).' - '.ucfirst(stripslashes((string) $dataSecteur->name))),0, 'C',false);
            $this->Ln(6);

            // Couleurs du cadre, du fond et du texte
            $this->SetFillColor(255,255,255);
            $this->SetFont('Arial','B',14);
            $this->SetX($largeurQRCode);
            $this->MultiCell($largeurCadre,8,htmlToText('Evènement : '.ucfirst((string) $dataEvent->name)),'LRTB','L',false);
            
            $this->SetFont('Arial','',11);
            $this->SetTextColor(128);
            if ($dataPeriode != null){
                $this->SetFont('');                 // pas gras
                $this->SetX($largeurQRCode);
                $this->MultiCell($largeurCadre,5,ucfirst(htmlToText($dataPeriode->name_periode)),0, 'L',false); 
                $this->SetX($largeurQRCode);
                $this->MultiCell($largeurCadre,5,htmlToText("Dates : ".ft_dateToFrench($dataPeriode->date_start, "l d F Y")
                                            ." au ".ft_dateToFrench($dataPeriode->date_end, "l d F Y"))
                                            ,0, 'L',false);
            }
            if ($dataSecteur != null){
                $this->Ln();						// Saut de ligne
                $this->SetTextColor(0);
                $this->SetFont('Arial','B',14);
                $this->Cell(190, 8,htmlToText(ucfirst(' Détails ').' : '),1, 0, 'L');
                //$this->Cell(190, 8,htmlToText(ucfirst(getSecteurName($dataEvent->ide).' - '.ucfirst(stripslashes((string) $dataSecteur->name))).' : '),1, 0, 'L');
                //$this->MultiCell(180,5,htmlToText(ucfirst(getSecteurName($dataEvent->ide)).' - '.ucfirst(stripslashes((string) $dataSecteur->name))),0, 'L',false);
                $this->Ln();						// Saut de ligne
                $this->SetFont('Arial','',11);
                $this->SetTextColor(128);
                $this->Cell(5);					// Décalage à droite
                // truc BUG bizar avec les \n
                $desc = "";
                $this->MultiCell(0,5,"Descriptif :",0, 'L',false);
                if (!empty($dataSecteur->descriptif)){
                    $this->Cell(10);					            // Décalage à droite
                    foreach (explode("\\n", (string) $dataSecteur->descriptif) as $key => $d) {
                        $desc .= htmlToText( str_replace("\\", "", $d) ). "\n";
                    }
                    $this->MultiCell(0,5, ($desc),0, 1, 'L',false);
                }
                $this->Cell(5);					// Décalage à droite
                $this->MultiCell(0,5,htmlToText("Lat, Long : ".$dataSecteur->localisation),0, 'L',false);
                $this->Cell(5);					// Décalage à droite
                $this->Cell(0,6,htmlToText("Responsable(s) : "));
                if ( empty($dataSecteur->list_resp_id) ){
                    $this->Ln();						// Saut de ligne
                    $this->Cell(10);					// Décalage à droite
                    $this->Cell(0,6,htmlToText("pas renseigné"));
                }
                else{
                    $listRespId = explode(",", (string) $dataSecteur->list_resp_id);
                    $phoneFixe = explode(",", (string) $dataSecteur->list_resp_phone_fixe);
                    $phoneMobile = explode(",", (string) $dataSecteur->list_resp_phone_mobile);
                    $__nbResp 	= sizeof($listRespId);
                    $this->Ln();						// Saut de ligne
                    // la page fait 200 de largeur
                    $tailleTablePDF = array(71, 35, 71);
                    $this->SetWidths($tailleTablePDF);
                    $fill = false;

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

                        $fullName = "";
                        $tootip = "";
                        if ( isDeleteOrDesinscrit($idResp, $dataEvent->ide, $dataPeriode->id) ){
                            $firstname = substr($firstname, 0, 2)."...";
                            $lastname = substr($lastname, 0, 2)."...";
                            $tootip = "(Le bénévole a supprimé son compte ou s'est désinscrit à votre évènement)";
                        }
                        
                        $fullName = "$firstname $lastname $tootip";
                        $this->Row(array($fullName, $telephones, $email), 10, false, $fill);
                        $fill = !$fill;
                    }
                }
            }
        }
	}
	

    // Tableau amélioré
    function ImprovedTable( $data, $idEvent, $idPeriode)
    {
        global $wpdb;
        $this->SetTextColor(0);
        $this->SetFont('Arial','B',14);
        $this->Cell(190, 8,htmlToText('Agenda : '),1, 0, 'L');
        $this->SetFont('Arial','',11);
        // Couleurs, épaisseur du trait et police grasse
        //$this->SetFillColor(255,0,0);
        $this->SetTextColor(128);
        $this->SetLineWidth(.5);
        $this->SetFont('','B');
        
        // Restauration des couleurs et de la police
        $this->SetFillColor(255,255,255);
        $this->SetTextColor(0);
        $this->SetFont('');

        // Données
        $faireSautLigne = true;
        $sautLigneManuel = true;
        $nbSautLignePrec = 0;
        
        $content = "";
        $this->Ln();						// Saut de ligne
        foreach($data as $row){
            $this->SetFont('','B');
            $this->Cell(40, 5, htmlToText($row->jour));
            // draw line
            $this->Ln();
            $this->Cell(190,0,'','T');
            $this->Ln();
            $this->SetFont('');
            // [V2] arrive quand un jour n'a encore aucun créneau
            $listHeures     = !empty($row->heures) ? explode(",", (string) $row->heures) : array(); // [V2] array() et non null : sizeof(null) = erreur fatale PHP 8
            $listHeuresFin  = !empty($row->heures_fin) ? explode(",", (string) $row->heures_fin) : array();
            $listQuotaMin   = !empty($row->matin_quota_min) ? explode(",", (string) $row->matin_quota_min) : array(); // [V2] la requête renvoie matin_quota_min (quotaMin n'existait pas : quotas jamais affichés)
            $listQuotaMax   = !empty($row->matin_quota_max) ? explode(",", (string) $row->matin_quota_max) : array();
            $listPlanningId = !empty($row->list_planning_id) ? explode(",", (string) $row->list_planning_id) : array();
            $__nbPlanning 	= sizeof($listHeures);
            for($i=0; $i < $__nbPlanning; $i++){
                // gestion de l'affichage des quotas
                $strQuota = "";
                if (($listQuotaMin[$i] ?? 0) > 0 && ($listQuotaMax[$i] ?? 0) > 0 ){
                    $strQuota = '['.($listQuotaMin[$i] ?? 0).'..'.($listQuotaMax[$i] ?? 0).']' ;
                }
                elseif (($listQuotaMin[$i] ?? 0) > 0 && ($listQuotaMax[$i] ?? 0) <= 0 ) {
                    $strQuota = '['.($listQuotaMin[$i] ?? 0).'..+]' ;
                }
                elseif (($listQuotaMin[$i] ?? 0) <= 0 && ($listQuotaMax[$i] ?? 0) > 0 ) {
                    $strQuota = '[-..'.($listQuotaMax[$i] ?? 0).']' ;
                }
                $this->Cell(5);					// Décalage à droite
                $this->SetFont('','B');
                $this->MultiCell(180,5,htmlToText($listHeures[$i].(!empty($listHeuresFin[$i]) ? " à $listHeuresFin[$i]" : "")." ".$strQuota),0, 'L',false);
                
                // on recherche les agendas des bénévoles
                // -------------------------------------------------
                $rqt = 'SELECT DISTINCT userId, u.user_email, LOWER(uF.meta_value) last_name, LOWER(uL.meta_value) first_name, up.phoneMobile, up.phoneFixe
                        FROM agenda a
                        INNER JOIN '.$wpdb->prefix.'users u ON u.ID = a.userId
                        INNER JOIN '.$wpdb->prefix.'usermeta uF ON uF.user_id = a.userId and uF.meta_key = \'last_name\'
                        INNER JOIN '.$wpdb->prefix.'usermeta uL ON uL.user_id = a.userId and uL.meta_key = \'first_name\' 
                        INNER JOIN user_plus up ON up.userIdWP = a.userId
                        WHERE planningId = %d
                        AND a.event_periode_id = %d
                        ORDER by last_name, first_name';
                // [V2] prepare() remplace les %d / %s par les valeurs en les échappant
                $rqt = $wpdb->prepare($rqt, (int) ($listPlanningId[$i] ?? 0), (int) $idPeriode); // [V2] requête préparée
                $listBenevoles = $wpdb->get_results($rqt);
                $this->writeBenevole($listBenevoles, $idEvent, $idPeriode);
            }
        }
        // Trait de terminaison - pas besoin
        // $this->Cell(190,0,'','T');
    }



    function writeBenevole($listBenevoles, $idEvent, $idPeriode){
        $firstname = null;
        $lastname = null;
        $phone = null;
        $email = null;
        if ( $listBenevoles != null){
            //$html = '<table border="1">';

            // Draw the cells of the row
            // Restauration des couleurs et de la police
            $this->SetFillColor(224,235,255);
            $this->SetTextColor(0);
            $this->SetFont('');

            // la page fait 177 de largeur
            $tailleTablePDF = array(71, 35, 71);
            $fill = false;
            $this->SetWidths($tailleTablePDF);

            $fullName = "";
            foreach ($listBenevoles as $key => $value) { 
                /*if ( !isDeleteOrDesinscrit($value->userId, $idEvent, $idPeriode) ){
                    $firstname = substr($firstname, 0, 2)."...";
                    $lastname = substr($lastname, 0, 2)."...";
                    $email = "";
                    $phone = "";
                    $tootip = "(Le bénévole a supprimé son compte ou s'est désinscrit à votre évènement)";
                }*/
                if ( !isDeleteOrDesinscrit($value->userId, $idEvent, $idPeriode) ){
                    // ucfirst: 1mot uniquement ucwords : chaque mot de la chaîne en majuscule
                    $firstname = ucwords((string) $value->first_name);
                    $lastname = strtoupper((string) $value->last_name);
                    $email = getEmailBenevoleImportOrNot($value->userId);
                    $phone = (!empty($value->phoneMobile) ? $value->phoneMobile : $value->phoneFixe);
                    $tootip = "";
                
                    $fullName = "$firstname $lastname $tootip";
                    /*
                    // pour wraper le fullname
                    if (strlen($fullName) > 34 ){
                        $fullName = substr($fullName, 0, 34-3)."...";
                    }
                    */
                    $this->Row(array(htmlToText($fullName), $phone, $email), 10, false, $fill);
                    $fill = !$fill;
                }
                /*
                $html .='<tr>
                            <td width="33%" height="30">'.wordwrap("$lastname $firstname", 20, "<br>", true).'</td>
                            <td width="33%" height="30" bgcolor="#D0D0FF">'."$value->phoneMobile".'</td>
                            <td width="33%" height="30" bgcolor="#D0D0FF">'."$value->user_email".'</td>
                        </tr>';
                        */

            }
            /*$html .= '
                    </table>';
            $this->Cell(-40);					// Décalage à droite
            $this->WriteHTML($html);
            */
            $this->Ln();
        }
    }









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

//////////////////////////////////////
//html parser
//////////////////////////////////////

function WriteHTML($html)
{
	$html=strip_tags($html,"<b><u><i><a><img><p><br><strong><em><font><tr><blockquote><hr><td><tr><table><sup>"); //remove all unsupported tags
	$html=str_replace("\n",'',$html); //replace carriage returns with spaces
	$html=str_replace("\t",'',$html); //replace carriage returns with spaces
	$a=preg_split('/<(.*)>/U',$html,-1,PREG_SPLIT_DELIM_CAPTURE); //explode the string
	foreach($a as $i=>$e)
	{
		if($i%2==0)
		{
			//Text
			if($this->HREF)
				$this->PutLink($this->HREF,$e);
			elseif($this->tdbegin) {
				if(trim($e)!='' && $e!="&nbsp;") {
					$this->Cell($this->tdwidth,$this->tdheight,$e,$this->tableborder,'',$this->tdalign,$this->tdbgcolor);
				}
				elseif($e=="&nbsp;") {
					$this->Cell($this->tdwidth,$this->tdheight,'',$this->tableborder,'',$this->tdalign,$this->tdbgcolor);
				}
			}
			else
				$this->Write(5,txtentities($e));
		}
		else
		{
			//Tag
			if($e[0]=='/')
				$this->CloseTag(strtoupper(substr($e,1)));
			else
			{
				//Extract attributes
				$a2=explode(' ',$e);
				$tag=strtoupper(array_shift($a2));
				$attr=array();
				foreach($a2 as $v)
				{
					if(preg_match('/([^=]*)=["\']?([^"\']*)/',$v,$a3))
						$attr[strtoupper((string) $a3[1])]=$a3[2];
				}
				$this->OpenTag($tag,$attr);
			}
		}
	}
}

function OpenTag($tag, $attr)
{
	//Opening tag
	switch($tag){

		case 'SUP':
			if( !empty($attr['SUP']) ) {	
				//Set current font to 6pt 	
				$this->SetFont('','',6);
				//Start 125cm plus width of cell to the right of left margin 		
				//Superscript "1" 
				$this->Cell(2,2,$attr['SUP'],0,0,'L');
			}
			break;

		case 'TABLE': // TABLE-BEGIN
			if( !empty($attr['BORDER']) ) $this->tableborder=$attr['BORDER'];
			else $this->tableborder=0;
			break;
		case 'TR': //TR-BEGIN
			break;
		case 'TD': // TD-BEGIN
			if( $attr['WIDTH'] != ""  ) $this->tdwidth=($attr['WIDTH']/4);
			else $this->tdwidth=40; // Set to your own width if you need bigger fixed cells
			if( $attr['HEIGHT'] != "" ) $this->tdheight=($attr['HEIGHT']/6);
			else $this->tdheight=6; // Set to your own height if you need bigger fixed cells
			if( !empty($attr['ALIGN']) ) {
				$align=$attr['ALIGN'];		
				if($align=='LEFT') $this->tdalign='L';
				if($align=='CENTER') $this->tdalign='C';
				if($align=='RIGHT') $this->tdalign='R';
			}
			else $this->tdalign='L'; // Set to your own
			if( !empty($attr['BGCOLOR']) ) {
				$coul=hex2dec($attr['BGCOLOR']);
					$this->SetFillColor($coul['R'],$coul['G'],$coul['B']);
					$this->tdbgcolor=true;
				}
			$this->tdbegin=true;
			break;

		case 'HR':
			if( !empty($attr['WIDTH']) )
				$Width = $attr['WIDTH'];
			else
				$Width = $this->w - $this->lMargin-$this->rMargin;
			$x = $this->GetX();
			$y = $this->GetY();
			$this->SetLineWidth(0.2);
			$this->Line($x,$y,$x+$Width,$y);
			$this->SetLineWidth(0.2);
			$this->Ln(1);
			break;
		case 'STRONG':
			$this->SetStyle('B',true);
			break;
		case 'EM':
			$this->SetStyle('I',true);
			break;
		case 'B':
		case 'I':
		case 'U':
			$this->SetStyle($tag,true);
			break;
		case 'A':
			$this->HREF=$attr['HREF'];
			break;
		case 'IMG':
			if(isset($attr['SRC']) && (isset($attr['WIDTH']) || isset($attr['HEIGHT']))) {
				if(!isset($attr['WIDTH']))
					$attr['WIDTH'] = 0;
				if(!isset($attr['HEIGHT']))
					$attr['HEIGHT'] = 0;
				$this->Image($attr['SRC'], $this->GetX(), $this->GetY(), px2mm($attr['WIDTH']), px2mm($attr['HEIGHT']));
			}
			break;
		case 'BLOCKQUOTE':
		case 'BR':
			$this->Ln(5);
			break;
		case 'P':
			$this->Ln(10);
			break;
		case 'FONT':
			if (isset($attr['COLOR']) && $attr['COLOR']!='') {
				$coul=hex2dec($attr['COLOR']);
				$this->SetTextColor($coul['R'],$coul['G'],$coul['B']);
				$this->issetcolor=true;
			}
			if (isset($attr['FACE']) && in_array(strtolower((string) $attr['FACE']), $this->fontlist)) {
				$this->SetFont(strtolower((string) $attr['FACE']));
				$this->issetfont=true;
			}
			if (isset($attr['FACE']) && in_array(strtolower((string) $attr['FACE']), $this->fontlist) && isset($attr['SIZE']) && $attr['SIZE']!='') {
				$this->SetFont(strtolower((string) $attr['FACE']),'',$attr['SIZE']);
				$this->issetfont=true;
			}
			break;
	}
}

function CloseTag($tag)
{
	//Closing tag
	if($tag=='SUP') {
	}

	if($tag=='TD') { // TD-END
		$this->tdbegin=false;
		$this->tdwidth=0;
		$this->tdheight=0;
		$this->tdalign="L";
		$this->tdbgcolor=false;
	}
	if($tag=='TR') { // TR-END
		$this->Ln();
	}
	if($tag=='TABLE') { // TABLE-END
		$this->tableborder=0;
	}

	if($tag=='STRONG')
		$tag='B';
	if($tag=='EM')
		$tag='I';
	if($tag=='B' || $tag=='I' || $tag=='U')
		$this->SetStyle($tag,false);
	if($tag=='A')
		$this->HREF='';
	if($tag=='FONT'){
		if ($this->issetcolor==true) {
			$this->SetTextColor(0);
		}
		if ($this->issetfont) {
			$this->SetFont('arial');
			$this->issetfont=false;
		}
	}
}

function SetStyle($tag, $enable)
{
	//Modify style and select corresponding font
	$this->$tag+=($enable ? 1 : -1);
	$style='';
	foreach(array('B','I','U') as $s) {
		if($this->$s>0)
			$style.=$s;
	}
	$this->SetFont('',$style);
}

function PutLink($URL, $txt)
{
	//Put a hyperlink
	$this->SetTextColor(0,0,255);
	$this->SetStyle('U',true);
	$this->Write(5,$txt,$URL);
	$this->SetStyle('U',false);
	$this->SetTextColor(0);
}



}