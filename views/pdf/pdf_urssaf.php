<?php
require_once __DIR__ . '/FPDF_HTML.php';

class PDFUrssaf extends FPDF_HTML
{
    private $idEvent;
    private $idPeriode;
    public $results;
    public $total_entrees;
    public $total_heure;
    private $data_event;
    private $data_periode;

    public function __construct($idEvent, $idPeriode) {
        parent::__construct('P', 'mm', 'A4');
        $this->idEvent = $idEvent;
        $this->idPeriode = $idPeriode;

        global $wpdb;
        $rqt = $wpdb->prepare("
            SELECT
                pc.label_jour,
                CONCAT(
                    FLOOR(SUM(
                        CASE
                            WHEN p.horaire_fin IS NOT NULL THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, p.horaire_fin), 0)
                            WHEN HOUR(p.horaire) BETWEEN 0 AND 11 THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('12:00:00')), 0)
                            WHEN HOUR(p.horaire) BETWEEN 12 AND 18 THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('19:00:00')), 0)
                            WHEN HOUR(p.horaire) BETWEEN 19 AND 23 THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('23:59:59')), 0)
                            ELSE 0
                        END
                    ) / 3600),
                    ':',
                    LPAD(FLOOR((SUM(
                        CASE
                            WHEN p.horaire_fin IS NOT NULL THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, p.horaire_fin), 0)
                            WHEN HOUR(p.horaire) BETWEEN 0 AND 11 THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('12:00:00')), 0)
                            WHEN HOUR(p.horaire) BETWEEN 12 AND 18 THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('19:00:00')), 0)
                            WHEN HOUR(p.horaire) BETWEEN 19 AND 23 THEN
                                GREATEST(TIMESTAMPDIFF(SECOND, p.horaire, TIME('23:59:59')), 0)
                            ELSE 0
                        END
                    ) % 3600) / 60), 2, '0')
                ) AS duree_totale_hh_mm,
                COUNT(*) AS nombre_entrees,
                SUM(CASE WHEN p.horaire_fin IS NULL THEN 1 ELSE 0 END) AS nombre_horaires_sans_fin
            FROM planning_config pc
            INNER JOIN planning p ON p.jour = pc.id
            INNER JOIN agenda a ON a.planningId = p.id
                                AND a.event_id = pc.event_id 
                                AND a.event_periode_id = pc.event_periode_id
            INNER JOIN secteurs s ON s.id = p.secteur
                                 AND s.date_delete IS NULL
            INNER JOIN secteurs_periodes sp ON sp.secteur_id = s.id
                                            AND sp.event_periode_id = pc.event_periode_id 
                                            AND sp.date_delete IS NULL
            INNER JOIN events_inscrit ei ON ei.user_id = a.userId 
                                        AND ei.event_id = pc.event_id 
                                        AND ei.event_periode_id = pc.event_periode_id
                                        AND ei.is_benevole = 1
                                        AND ei.date_unaffect IS NULL
                                        AND ei.date_delete IS NULL
            WHERE pc.event_id = %d
            AND pc.event_periode_id = %d
            GROUP BY pc.label_jour
            ORDER BY pc.ordre",
            $idEvent, $idPeriode
        );

        $results = $wpdb->get_results($rqt);

        $this->results = $results;
        // recuperer les données event & periode
        $this->data_event   = getEvent( $idEvent);
        $this->data_periode = getEventPeriode($idEvent, $idPeriode);
        if (empty( $this->data_periode->code_authentification)){
        	$this->data_periode->code_authentification = setCodeAttestationEdition($idPeriode);
        }
        
        // Calcul des totaux
        $this->total_entrees = array_sum(array_column($this->results, 'nombre_entrees'));
        $total_seconds = 0;

        foreach ($this->results as $ligne) {
            list($heures, $minutes) = explode(':', (string) $ligne->duree_totale_hh_mm);
            $total_seconds += ((int)$heures * 3600) + ((int)$minutes * 60);
        }

        $this->total_heure = floor($total_seconds / 3600) . ':' . str_pad(floor(($total_seconds % 3600) / 60), 2, '0', STR_PAD_LEFT);

    }

    // En-tête avec gestion UTF-8
    function Header() {
        $nomEvent = $this->data_event->name." ".$this->data_periode->name_periode;
        $adresseEvent = htmlspecialchars((string) $this->data_event->adresse)." ".htmlspecialchars((string) $this->data_event->CP)." ".htmlspecialchars((string) $this->data_event->ville);

        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, $this->utf8_to_latin1('RECAPITULATIF DU TEMPS DE TRAVAIL'), 0, 0, 'C');
        $this->Ln(10);
        $this->SetFont('Arial', '', 10);
        
        $this->Cell(0, 10, $this->utf8_to_latin1(htmlToText($nomEvent)), 0, 0, 'C');
        $this->Ln(10);
        $this->Cell(0, 10, $this->utf8_to_latin1(htmlToText($adresseEvent)), 0, 0, 'C');
        
        $this->SetFont('Arial', 'B', 12);
        $this->Ln(10);        $this->Cell(0, 10, $this->utf8_to_latin1("Code d'authenticité: ". $this->data_periode->code_authentification), 0, 0, 'C');
        $this->Ln(10);

        // Logo si disponible
        $logoPath = get_stylesheet_directory() . '/assets/images/logo.png';
        if (file_exists($logoPath)) {
            $this->Image( $logoPath, 186,6,15);
        }
        if (!empty($this->data_event)){
            $urimg = (string) parse_url((string) ($this->data_event->logo_url ?? ''), PHP_URL_PATH) /* [V2] pas de logo -> pas d'erreur PHP 8 */;
            $pathThemeChild = get_home_path(); //getcwd(); //get_theme_root() dirname(__DIR__);
            $pathLogoEvent = $pathThemeChild.$urimg;
            if ( is_file( $pathLogoEvent) ){
                $this->Image( $pathLogoEvent,10,6,12,12);
            }
        }
        $this->Ln(5);
    }

    // Pied de page avec gestion UTF-8
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, $this->utf8_to_latin1('PlanifEvent.fr - Page ' . $this->PageNo() . '/{nb} - Généré le ' . date('d/m/Y H:i')), 0, 0, 'C');
    }

    // Fonction de conversion UTF-8 vers ISO-8859-1
    function utf8_to_latin1($text) {
        return iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    }

    // Contenu principal avec gestion UTF-8
    function generateContent() {
        $this->AddPage();
        $this->AliasNbPages();

        // Titre du tableau
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(90, 7, $this->utf8_to_latin1('Jour'), 1);
        $this->Cell(45, 7, $this->utf8_to_latin1('Durée totale'), 1, 0, 'C');
        $this->Cell(45, 7, $this->utf8_to_latin1('Tâches accomplies'), 1, 1, 'C');

        // Contenu du tableau
        $this->SetFont('Arial', '', 9);
        foreach ($this->results as $ligne) {
            $this->Cell(90, 6, $this->utf8_to_latin1($ligne->label_jour), 1);
            $this->Cell(45, 6, $this->utf8_to_latin1($ligne->duree_totale_hh_mm), 1, 0, 'C');
            $this->Cell(45, 6, $this->utf8_to_latin1((string)$ligne->nombre_entrees), 1, 1, 'C');
        }

        // Ligne de total
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(90, 7, $this->utf8_to_latin1('TOTAL'), 1);
        $this->Cell(45, 7, $this->utf8_to_latin1($this->total_heure), 1, 0, 'C');
        $this->Cell(45, 7, $this->utf8_to_latin1((string)$this->total_entrees), 1, 1, 'C');

        // Légende
        $this->Ln(5);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 5, $this->utf8_to_latin1('Ce document présente le récapitulatif des temps de travail par jour.'), 0, 1);
        $this->Cell(0, 5, $this->utf8_to_latin1('Durée totale : format HH:MM | Tâches accomplies : nombre total d\'actions'), 0, 1);
    }
}
