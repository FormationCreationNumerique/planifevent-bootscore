<?php
// [V2] htmlToText(), hex2dec(), px2mm(), txtentities() : définies une seule fois dans inc/legacy/compat.php
require_once __DIR__ . '/WriteTag.php';
require_once ABSPATH . 'wp-admin/includes/file.php';




//function hex2dec
//returns an associative array (keys: R,G,B) from
//a hex html code (e.g. #3FE5AA)


//conversion pixel -> millimeter at 72 dpi




class PDFDroitImage extends PDF_WriteTag
{
    //variables of html parser
    protected $B;
    protected $I;
    protected $U;
    protected $HREF;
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
        $this->fontlist=array('arial', 'times', 'courier', 'helvetica', 'symbol');
        $this->issetfont=false;
        $this->issetcolor=false;
    }
    
	// En-tête
	function Header()
	{
		$this->SetFont('Arial','I',8);
		$this->SetX(0);
		$this->Cell(0,0,'PlanifEvent.fr',0,0,'C');
		$this->SetFont('');
        $this->Ln(2);						// Saut de ligne
        //$this->Image('http://chart.googleapis.com/chart?cht=p3&chd=t:60,40&chs=250x100&chl=Hello|World', 60, 30, 90, 0, 'PNG');
        // get_template_directory_uri l'URL du theme parent
        // get_stylesheet_directory_uri l'URL du theme enfant child
        // get_stylesheet_directory le path interne
        $urimg = get_stylesheet_directory().'/assets/images/logo.png';
        if ( is_file( $urimg) ){
            $this->Image( $urimg, 186,6,15);
        }
		// Logo
		//$this->Image(get_stylesheet_directory_uri().'/assets/images/logo.png',10,6,15);
        // ERREUR  : Uncaught Exception: FPDF error: Can't open image file: h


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
            $this->MultiCell(190,8, htmlToText("Attestation d’autorisation d’exploitation de"),0, 'C',false);
            //$this->SetX(25);
            $this->MultiCell(190,8, htmlToText(" droit à l’image de ".$firstname." ".$lastname),'T','C',false);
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

            /*
            echo "<br/>".get_home_url();     // https://mysiteurl.com
            echo "<br/>".ABSPATH;            // /app/
            echo "<br/>".get_home_path();    // /app/
            echo "<br/>".get_site_url();     // https://mysiteurl.com
            echo "<br/>".get_template_directory(); // /app/wp-content/themes/mytheme
            echo "<br/>".dirname(__FILE__);  // /app/wp-content/plugins/myplugin/includes
            echo "<br/>".get_theme_root();   // /app/wp-content/themes
            echo "<br/>".plugin_dir_path( __FILE__ ); // /app/wp-content/plugins/myplugin/includes/
            echo "<br/>".getcwd();           // /app/wp-admin
            */


        }
	}
	
	function addAttestation($user_name, $user_prenom, $dataDI, $dataDIS, $dataEvent, $dataPeriode){
        $nomEvent       = "";
        $nomOrga        = "";
        $statuOrga      = "";
        $adresseEvent   = "";
        $datePeriode    = "";
        $duree          = "";
        $territoire     = "";
        $date_naiss     = "";
        $time_sign      = "";
        if ( !empty($dataDI) && !empty($dataDIS) && !empty($dataEvent) && !empty($dataPeriode) ){
            $nomEvent = $dataEvent->name." ".$dataPeriode->name_periode;
            $adresseEvent = htmlspecialchars((string) $dataEvent->adresse)." ".htmlspecialchars((string) $dataEvent->CP)." ".htmlspecialchars((string) $dataEvent->ville);
            /// ==================== droit_image_config ============================	
            $nomOrga    = htmlspecialchars((string) $dataPeriode->droit_image_name_orga);	
            $statuOrga  = htmlspecialchars((string) $dataPeriode->droit_image_statu_orga);
            $duree      = htmlspecialchars((string) $dataPeriode->droit_image_duree);
            $territoire = htmlspecialchars((string) $dataPeriode->droit_image_territoire);
            /// ==================== dates periode ============================	
            $alldatePeriode = getDatesPlanningConfigPeriode(intval($dataPeriode->id));
            if ( !empty($alldatePeriode) 
            && !empty($alldatePeriode->date_prep_min) 
            && !empty($alldatePeriode->date_prep_max) ){
                $start = new datetime($alldatePeriode->date_prep_min);
                $start = $start->format('d/m/Y');
                $end = new datetime($alldatePeriode->date_prep_max);
                $end = $end->format('d/m/Y');
                $datePeriode =  $start ." au " . $end;
            }
            $date_naiss = (new Datetime($dataDI->date_naiss))->format("d-m-Y");
            $time_sign = (new Datetime($dataDIS->code_sign_valide_datetime));
            $time_sign = $time_sign->format("d-m-Y à H:i:s");
        }

        $texte = "<p>Je soussigné ". ucfirst($user_prenom)." ".strtoupper($user_name).", demeurant à ".str_replace('\\', '', "$dataDI->user_adresse $dataDI->user_cp $dataDI->user_ville").", né (e) le ".$date_naiss." à ".str_replace('\\', '', $dataDI->ville_naiss).", de nationalité $dataDI->nationalite, agissant en mon nom personnel.</p>
        <p>Autorise / autorisons les photographes, ses agents, ayants droit, ainsi que son client, pour $statuOrga ".htmlToText($nomOrga)." à reproduire et exploiter mon image ﬁxée dans le cadre de photographies pour la prestation de la promotion et la communication du ".htmlToText($nomEvent)." à ".htmlToText($adresseEvent).", qui a lieu les $datePeriode à ".htmlToText($adresseEvent).".
        </p>
        <p>Cette autorisation emporte la possibilité pour l'organisation d’apporter à la ﬁxation initiale de mon image toutes modifications, adaptations ou suppressions qu’il jugera utile. 
        </p>
        <p>Le photographe pourra notamment l’utiliser, la publier, la reproduire, l’adapter ou la modiﬁer, seule ou en combinaison avec d’autres matériels, par tous Ies moyens, méthodes ou techniques actuellement connues ou à venir.
        </p>
        <p>Cette autorisation est valable pour une utilisation :</p>
        <p>- Pour une durée de : $duree ans.</p>
        <p>- Sur les territoires : $territoire.</p>
        <p>- Sur tous les supports matériels et immatériels, en tous formats connus ou inconnus à ce jour, et notamment, sans que cette liste soit exhaustive : support papier (tirages des photographies), catalogues et éditions diverses, CDROM / DVDROM et autres supports numériques connus et inconnus a ce jour, tout support audiovisuel, notamment cinéma, TV et par tous moyens inhérents a ce mode de communication, internet (incluant Intranet, Extranet, Blogs, réseaux sociaux), tous vecteurs de réception confondus (smartphones, tablettes, etc.), médias presse (spots publicitaires télévisuels, spots publicitaires cinématographiques), supports de communication interne, supports promotionnels (PLV, ILV, campagnes d’afﬁchage en tous lieux, toutes dimensions et sur tous supports (urbain, aéroports, gares, transports en commun, etc.), supports destinés à la vente (produits de merchandising : cartes postales, posters, tee-shirt, etc.), droit d’intégration dans une autre œuvre / œuvre multimédia.
        </p>
        <p>Je garantis n’être lié(e) par aucun accord avec un tiers, de quelque nature que ce soit, ayant pour objet ou pour effet de limiter ou empêcher la mise en œuvre de la présente autorisation.
        </p>
        <p>La présente autorisation d’exploitation de mon droit à l’image est consentie à titre gratuit.
        </p>
        ";
		// Restauration des couleurs et de la police
		$this->SetFillColor(224,235,255);
		$this->SetTextColor(0);
        $this->Ln();						// Saut de ligne
		$this->SetFont('Arial','',11);
        //$this->Cell(190, 8, htmlToText($texte),1, 0, 'L');
        //$this->WriteHTML($texte);
        $this->SetTextColor(128);
        $this->WriteTag(0,6, htmlToText($texte),0,"J");
        //------------------------------------------
        // ATTENTION $this->Ln(5)
        //------------------------------------------
        $this->Ln(5);// il le faut sion fiat planter tres serieusement le Serveur
        //------------------------------------------
        // Signature
        $texte="<p>Fait à $dataDI->ville_sign, le $time_sign</p>
            <p>". ucfirst($user_prenom)." ".strtoupper($user_name)."</p>
            <p>Code : $dataDIS->code_sign_send</p>";
        $this->WriteTag(0,6,htmlToText($texte),0,"R");
	}

//////////////////////////////////////
//html parser
//////////////////////////////////////

function WriteHTML($html)
{
    //HTML parser
    $html=strip_tags($html,"<b><u><i><a><img><p><br><strong><em><font><tr><blockquote>"); //supprime tous les tags sauf ceux reconnus
    $html=str_replace("\n",' ',$html); //remplace retour à la ligne par un espace
    $a=preg_split('/<(.*)>/U',$html,-1,PREG_SPLIT_DELIM_CAPTURE); //éclate la chaîne avec les balises
    foreach($a as $i=>$e)
    {
        if($i%2==0)
        {
            //Text
            if($this->HREF)
                $this->PutLink($this->HREF,$e);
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
        case 'STRONG':
            $this->SetStyleHTML('B',true);
            break;
        case 'EM':
            $this->SetStyleHTML('I',true);
            break;
        case 'B':
        case 'I':
        case 'U':
            $this->SetStyleHTML($tag,true);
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
        case 'TR':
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
                $this->SetTextColor($coul['R'],$coul['V'],$coul['B']);
                $this->issetcolor=true;
            }
            if (isset($attr['FACE']) && in_array(strtolower((string) $attr['FACE']), $this->fontlist)) {
                $this->SetFont(strtolower((string) $attr['FACE']));
                $this->issetfont=true;
            }
            break;
    }
}

function CloseTag($tag)
{
    //Closing tag
    if($tag=='STRONG')
        $tag='B';
    if($tag=='EM')
        $tag='I';
    if($tag=='B' || $tag=='I' || $tag=='U')
        $this->SetStyleHTML($tag,false);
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

function SetStyleHTML($tag, $enable)
{
    //Modify style and select corresponding font
    $this->$tag+=($enable ? 1 : -1);
    $style='';
    foreach(array('B','I','U') as $s)
    {
        if($this->$s>0)
            $style.=$s;
    }
    $this->SetFont('',$style);
}

function PutLink($URL, $txt)
{
    //Put a hyperlink
    $this->SetTextColor(0,0,255);
    $this->SetStyleHTML('U',true);
    $this->Write(5,$txt,$URL);
    $this->SetStyleHTML('U',false);
    $this->SetTextColor(0);
}


}