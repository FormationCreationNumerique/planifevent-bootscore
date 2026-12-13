<?php
// [V2] l'ancien fpdf.php copié dans le thème générait des deprecated en PHP 8 et cassait les PDF
pe_require_composer_library('FPDF'); // [V2] FPDF 1.86 installé par Composer (setasign/fpdf)
require_once ABSPATH . 'wp-admin/includes/file.php';

class pdf_fiche_inscription extends FPDF
{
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
            if (!empty($dataSecteur->localisation) ){
                $largeurQRCode = 48;
                $largeurCadre = $this->GetPageWidth()-$largeurQRCode-10;
                $urlSecteurPub = home_url( '/index.php/equipe?id='.$dataEvent->ide.'&pe='.$dataPeriode->id.'&ids='.$dataSecteur->id);
                $qrcodeImg 	   = genere_qrcode($urlSecteurPub, $dataEvent->id, $dataPeriode->id);
                //$qrcodeImg = genere_qrcode_gmap($dataSecteur->localisation);
                $this->Image($qrcodeImg,0,0,$largeurQRCode);
                $this->Ln();
                $this->Cell(0,75,\PlanifEvent\Support\Encoding::utf8Decode("Flasher pour s'y rendre"));
            }

            // Police Arial gras 15
            $this->SetFont('Arial','B',15);
            // Décalage à droite
            $this->Cell(80);
            // Titre
            //$this->Cell($largeurQRCode,10,\PlanifEvent\Support\Encoding::utf8Decode(ucfirst(getSecteurName($dataEvent->ide)).' - '.ucfirst((string) $dataSecteur->name)),0,0,'C');
            $this->Ln(10);
            $this->MultiCell(180,5,\PlanifEvent\Support\Encoding::utf8Decode(ucfirst(getSecteurName($dataEvent->ide)).' - '.ucfirst((string) $dataSecteur->name)),0, 'C',false);
            $this->Ln(10);
            // Couleurs du cadre, du fond et du texte
            $this->SetFillColor(255,255,255);
            $this->Ln();						// Saut de ligne
            $this->SetFont('Arial','B',14);
            $this->SetX($largeurQRCode);
            $this->MultiCell($largeurCadre,8,\PlanifEvent\Support\Encoding::utf8Decode('Evènement : '.ucfirst((string) $dataEvent->name)),'LRTB','L',false);
            
            $this->SetFont('Arial','',11);
            $this->Ln();						// Saut de ligne
            $this->SetTextColor(128);
            if ($dataPeriode != null){
                $this->SetFont('');                 // pas gras
                $this->Cell(10);					// Décalage à droite
                $this->MultiCell(0,5,\PlanifEvent\Support\Encoding::utf8Decode(ucfirst((string) $dataPeriode->name_periode)),0, 'L',false);  
                $this->Cell(10);					// Décalage à droite
                $this->MultiCell(0,5,\PlanifEvent\Support\Encoding::utf8Decode("Dates : ".ft_dateToFrench($dataPeriode->date_start, "l d F Y")
                                            ." au ".ft_dateToFrench($dataPeriode->date_end, "l d F Y"))
                                            ,0, 'L',false);
            }
            if ($dataSecteur != null){
                $this->Ln();						// Saut de ligne
                $this->SetTextColor(0);
                $this->SetFont('Arial','B',14);
                $this->Cell(190, 8,\PlanifEvent\Support\Encoding::utf8Decode(ucfirst(getSecteurName($dataEvent->ide)).' - '.ucfirst((string) $dataSecteur->name).' : '),1, 0, 'L');
                $this->Ln();						// Saut de ligne
                $this->SetFont('Arial','',11);
                $this->SetTextColor(128);
                $this->Cell(10);					// Décalage à droite
                $this->MultiCell(0,5,\PlanifEvent\Support\Encoding::utf8Decode("Descriptif : ".$dataSecteur->descriptif),0, 'L',false);
                $this->Cell(10);					// Décalage à droite
                $this->MultiCell(0,5,\PlanifEvent\Support\Encoding::utf8Decode("Lat, Long : ".$dataSecteur->localisation),0, 'L',false);
                $this->Cell(10);					// Décalage à droite
                $this->Cell(0,6,\PlanifEvent\Support\Encoding::utf8Decode("Responsable(s) : "));
                if ( empty($dataSecteur->list_resp_id) ){
                    $this->Ln();						// Saut de ligne
                    $this->Cell(20);					// Décalage à droite
                    $this->Cell(0,6,\PlanifEvent\Support\Encoding::utf8Decode("Aucun "));
                }
                else{
                    $listRespId = explode(",", (string) $dataSecteur->list_resp_id);
                    $phoneFixe = explode(",", (string) $dataSecteur->list_resp_phone_fixe);
                    $phoneMobile = explode(",", (string) $dataSecteur->list_resp_phone_mobile);
                    $__nbResp 	= sizeof($listRespId);
                    $this->Ln();						// Saut de ligne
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
                        $email = getEmailBenevoleImportOrNot( $idResp);

                        $this->Cell(20);					// Décalage à droite
                        $this->MultiCell(0,5,\PlanifEvent\Support\Encoding::utf8Decode($firstname." ".$lastname." | ".$telephones." | ".$email  ),0, 'L',false);
                    }
                }
            }
        }
	}
	

    // Tableau amélioré
    function ImprovedTable($wColonne, $data, $idPeriode)
    {
        global $wpdb;
        $this->SetTextColor(0);
        $this->SetFont('Arial','B',14);
        $this->Cell(190, 8,\PlanifEvent\Support\Encoding::utf8Decode('Agenda : '),1, 0, 'L');
        $this->SetFont('Arial','',11);
        // Couleurs, épaisseur du trait et police grasse
        //$this->SetFillColor(255,0,0);
        $this->SetTextColor(128);
        $this->SetDrawColor(128,0,0);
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
        
        $content = "";
        $this->Ln();						// Saut de ligne
        foreach($data as $row){
            $this->SetFont('','B');
            //$this->Cell(190,5,\PlanifEvent\Support\Encoding::utf8Decode($row->jour),1, 0, 'L');
            $this->Cell(40,5,\PlanifEvent\Support\Encoding::utf8Decode($row->jour));
            $this->Ln();
            $this->SetFont('');
            // [V2] arrive quand un jour n'a encore aucun créneau
            $listHeures = !empty($row->heures) ? explode(",", (string) $row->heures) : array(); // [V2] array() et non null : sizeof(null) = erreur fatale PHP 8
            $listQuotaMin = !empty($row->matin_quota_min) ? explode(",", (string) $row->matin_quota_min) : array(); // [V2] la requête renvoie matin_quota_min (quotaMin n'existait pas : quotas jamais affichés)
            $listQuotaMax = !empty($row->matin_quota_max) ? explode(",", (string) $row->matin_quota_max) : array();
            $listPlanningId = !empty($row->list_planning_id) ? explode(",", (string) $row->list_planning_id) : array();
            $__nbPlanning 	= sizeof($listHeures);
            for($i=0; $i < $__nbPlanning; $i++){
                // gestion de l'affichage des quotas
                $strQuota = "";
                if (($listQuotaMin[$i] ?? 0) > 0 && ($listQuotaMax[$i] ?? 0) > 0 ){
                    $strQuota = '<span class="" title="Min:'.($listQuotaMin[$i] ?? 0).'..Max:'.($listQuotaMax[$i] ?? 0).'">['.($listQuotaMin[$i] ?? 0).'..'.($listQuotaMax[$i] ?? 0).']</span>' ;
                }
                elseif (($listQuotaMin[$i] ?? 0) > 0 && ($listQuotaMax[$i] ?? 0) <= 0 ) {
                    $strQuota = '<span class="" title="Min:'.($listQuotaMin[$i] ?? 0).'..Max:aucune">['.($listQuotaMin[$i] ?? 0).'..+]</span>' ;
                }
                elseif (($listQuotaMin[$i] ?? 0) <= 0 && ($listQuotaMax[$i] ?? 0) > 0 ) {
                    $strQuota = '<span class="" title="Min:aucune..Max:'.($listQuotaMax[$i] ?? 0).'">[-..'.($listQuotaMax[$i] ?? 0).']</span>' ;
                }
                $this->Cell(10);					// Décalage à droite
                $this->MultiCell(180,5,\PlanifEvent\Support\Encoding::utf8Decode($listHeures[$i]." ".$strQuota),0, 'L',false);
                
                // on recherche les agendas des bénévoles
                // -------------------------------------------------
                $rqt = 'SELECT DISTINCT userId, LOWER(uF.meta_value) last_name, LOWER(uL.meta_value) first_name
                        FROM agenda a
                        INNER JOIN '.$wpdb->prefix.'usermeta uF ON uF.user_id = a.userId and uF.meta_key = \'last_name\'
                        INNER JOIN '.$wpdb->prefix.'usermeta uL ON uL.user_id = a.userId and uL.meta_key = \'first_name\' 
                        WHERE planningId = %d
                        AND a.event_periode_id = %d
                        ORDER by last_name, first_name';
                // [V2] prepare() remplace les %d / %s par les valeurs en les échappant
                $rqt = $wpdb->prepare($rqt, (int) ($listPlanningId[$i] ?? 0), (int) $idPeriode); // [V2] requête préparée
                $agendaBenevole = $wpdb->get_results($rqt);
                if ( $agendaBenevole != null){
                    $isEmptyBenevole = false;
                    foreach ($agendaBenevole as $key => $value) { 
                        // ucfirst: 1mot uniquement ucwords : chaque mot de la chaîne en majuscule
                        $firstname = ucwords((string) $value->first_name);
                        $lastname = strtoupper((string) $value->last_name);
                        $tootip = "";
                        if ( isDeleteOrDesinscrit($value->userId, $idEvent, $idPeriode) ){
                            $firstname = substr($firstname, 0, 2)."...";
                            $lastname = substr($lastname, 0, 2)."...";
                            $tootip = " (Le bénévole a supprimé son compte ou s'est désinscrit à votre évènement)";
                        }
                        $this->Cell(20);					// Décalage à droite
                        $this->MultiCell(180,5,\PlanifEvent\Support\Encoding::utf8Decode($lastname.' '.$firstname.$tootip),0, 'L',false);
                    }
                }
            }
        }
        // Trait de terminaison - pas besoin
        // $this->Cell(190,0,'','T');
    }


// Tableau coloré
function FancyTable($header, $data)
{
    // Couleurs, épaisseur du trait et police grasse
    $this->SetFillColor(255,0,0);
    $this->SetTextColor(255);
    $this->SetDrawColor(128,0,0);
    $this->SetLineWidth(.3);
    $this->SetFont('','B');
    // En-tête
    $w = array(40, 35, 45, 40);
    for($i=0;$i<count($header);$i++)
        $this->Cell($w[$i],7,$header[$i],1,0,'C',true);
    $this->Ln();
    // Restauration des couleurs et de la police
    $this->SetFillColor(224,235,255);
    $this->SetTextColor(0);
    $this->SetFont('');
    // Données
    $fill = false;
    foreach($data as $row)
    {
        $this->Cell($w[0],6,$row[0],'LR',0,'L',$fill);
        $this->Cell($w[1],6,$row[1],'LR',0,'L',$fill);
        $this->Cell($w[2],6,number_format($row[2],0,',',' '),'LR',0,'R',$fill);
        $this->Cell($w[3],6,number_format($row[3],0,',',' '),'LR',0,'R',$fill);
        $this->Ln();
        $fill = !$fill;
    }
    // Trait de terminaison
    $this->Cell(array_sum($w),0,'','T');
}
}