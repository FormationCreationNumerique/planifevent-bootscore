<?php
require_once __DIR__ . '/FPDF_HTML.php';


class PDFAttestation extends FPDF_HTML
{
    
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
	
	
	
	function addTitre($user_info, $dataEvent, $dataPeriode, $code_authentification){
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
            $this->MultiCell(190,8, htmlToText("Attestation de bénévolat pour"),0, 'C',false);
            //$this->SetX(25);
            $this->MultiCell(190,8, htmlToText("$firstname $lastname"),'','C',false);
            //$this->SetX(25);
            $this->Ln(2);						// Saut de ligne
            $this->MultiCell(190,8, htmlToText("Code de vérification : $code_authentification"),'T','C',false);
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
	
	function addAttestation($user_name, $user_prenom, $dataEI, $dataVolumHoraire, $dataEvent, $dataPeriode){
        $nomEvent       = "";
        $nomOrga        = "";
        $statuOrga      = "";
        $adresseEvent   = "";
        $date_naiss     = "";
        $date_start     = "";
        $date_end       = "";
        $currDate       = "";
        $texte          = "";

        if ( !empty($dataEvent) && !empty($dataPeriode) ){
            //current datef
            setlocale(LC_TIME, 'fr_FR.UTF-8');
            date_default_timezone_set('Europe/Paris');
            $currDate = date('d-m-Y'); // Résultat : 09/03/2025
            
            $nomEvent = $dataEvent->name." ".$dataPeriode->name_periode;
            $adresseEvent = htmlspecialchars((string) $dataEvent->adresse)." ".htmlspecialchars((string) $dataEvent->CP)." ".htmlspecialchars((string) $dataEvent->ville);
            // TODO : faire les modif pour l'adresse de l'organisme pas event
            $adresseEvent = "";
            /// ==================== Nom et Satut ORGANISME ============================	
            $nomOrga    = htmlspecialchars((string) $dataPeriode->droit_image_name_orga);	
            $statuOrga  = htmlspecialchars((string) $dataPeriode->droit_image_statu_orga);
            /// ==================== dates periode ============================	
            $alldatePeriode = getDatesPlanningConfigPeriode(intval($dataPeriode->id));
            if ( !empty($alldatePeriode) 
            && !empty($alldatePeriode->date_prep_min) 
            && !empty($alldatePeriode->date_prep_max) ){
                $start = new datetime($alldatePeriode->date_prep_min);
                $start = $start->format('d/m/Y');
                $end = new datetime($alldatePeriode->date_prep_max);
                $end = $end->format('d/m/Y');
            }

            $texte = "<p>Planif Event certifie que "
                    . ucfirst($user_prenom)." ".strtoupper($user_name)
                    //.", né (e) le ".$date_naiss." à ".str_replace('\\', '', $dataCertif->ville_naiss)
                    //.", demeurant à: ".str_replace('\\', '', "$dataCertif->user_adresse $dataCertif->user_cp $dataCertif->user_ville")
                    ."";
            if( empty($dataVolumHoraire) ){
                 $texte = "n'as pas réalisé d'action de bénévola.";
            }
            else{
                $today = new DateTime(); // Date actuelle
                $eventDate = new DateTime($dataPeriode->date_end );
                $firstDateBenevola = new DateTime($dataVolumHoraire[0]->dateDay );
                $firstDateBenevola = $firstDateBenevola->format('d/m/Y');
                // end() on prende le dernie de la lite car trié par croissant les dates
                $endDateBenevola = new DateTime(end($dataVolumHoraire)->dateDay );
                $endDateBenevola = $endDateBenevola->format('d/m/Y');
                
                if ($eventDate >= $today) {
                    //echo "L'événement est dans le futur."; 
                    $texte .= " est bénévole dans l’association: $nomOrga, ".htmlToText($adresseEvent)." depuis le $firstDateBenevola.</p>";
                } else {
                    //echo "L'événement est passé.";
                    $texte .= " a été bénévole dans l’association: $nomOrga, ".htmlToText($adresseEvent)." du $firstDateBenevola au $endDateBenevola.</p>";
                }
                
                $texte .= "<h3>Nature des fonctions exercées pendant l'événement: </h3><ul>";
                $totalH = 0;
                $totalMin = 0;
                foreach ($dataVolumHoraire as $fonction) {
                    $dateJourEvent = (new Datetime($fonction->dateDay))->format("d-m-Y");
                    $totalH += intval( $fonction->hours_diff); 
                    $totalMin += intval( $fonction->minutes_diff); 
                    $texte .= "<li>- $dateJourEvent - $fonction->hours_diff h $fonction->minutes_diff: <br>$fonction->name.</li>";
                }
                $totalH += floor( $totalMin / 60);
                $totalMin = $totalMin % 60;
                $texte .= "</ul>
                <p>Nombre total d’heures effectuées: $totalH"."h"."$totalMin</p>";
                
                $texte .= "<p>Planif Event atteste sur l’honneur l’exactitude des renseignements fournis ci-dessus. </p>";
            }
                    
        }
        // Cachet (obligatoire) et signature du président : $president->prenom	$president->nom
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
        $texte="<p>Fait à ".htmlToText($adresseEvent).", le $currDate</p>";
        $this->WriteTag(0,6,htmlToText($texte),0,"R");
	}

}