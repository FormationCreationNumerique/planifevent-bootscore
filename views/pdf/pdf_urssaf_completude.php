<?php
require_once __DIR__ . '/FPDF_HTML.php';

class PDFUrssaf extends FPDF_HTML
{
    private $idEvent;
    private $idPeriode;
    private $results;

    public function __construct($idEvent, $idPeriode, $results) {
        parent::__construct('P', 'mm', 'A4');
        $this->idEvent = $idEvent;
        $this->idPeriode = $idPeriode;
        $this->results = $results;
    }

    // En-tête
    function Header() {
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'RECAPITULATIF DU TEMPS DE TRAVAIL', 0, 0, 'C');
        $this->Ln(10);

        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 10, 'Periode: ' . $this->idPeriode, 0, 0, 'C');
        $this->Ln(10);

        // Logo si disponible
        $logoPath = get_stylesheet_directory() . '/assets/images/logo.png';
        if (file_exists($logoPath)) {
            $this->Image($logoPath, 10, 6, 20);
        }

        $this->Ln(5);
    }

    // Pied de page
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb} - Generé le ' . date('d/m/Y H:i'), 0, 0, 'C');
    }

    // Contenu principal
    function generateContent() {
        $this->AddPage();
        $this->AliasNbPages();

        // Calcul des totaux
        $total_entrees = array_sum(array_column($this->results, 'nombre_entrees'));
        $total_sans_fin = array_sum(array_column($this->results, 'nombre_horaires_sans_fin'));
        $total_seconds = 0;

        foreach ($this->results as $ligne) {
            list($heures, $minutes) = explode(':', (string) $ligne->duree_totale_hh_mm);
            $total_seconds += ($heures * 3600) + ($minutes * 60);
        }

        $total_heure = floor($total_seconds / 3600) . ':' . str_pad(floor(($total_seconds % 3600) / 60), 2, '0', STR_PAD_LEFT);
        $taux_global = ($total_entrees > 0) ? round(100 - (($total_sans_fin/$total_entrees)*100), 1) : 100;

        // Titre du tableau
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(40, 7, 'Jour', 1);
        $this->Cell(30, 7, 'Duree totale', 1, 0, 'C');
        $this->Cell(30, 7, 'Missions affectées', 1, 0, 'C');
        $this->Cell(40, 7, 'Completude', 1, 0, 'C');
        $this->Cell(50, 7, 'Details', 1, 1, 'C');

        // Contenu du tableau
        $this->SetFont('Arial', '', 9);
        foreach ($this->results as $ligne) {
            $taux = ($ligne->nombre_entrees > 0) ? 100 - (($ligne->nombre_horaires_sans_fin/$ligne->nombre_entrees)*100) : 100;

            $this->Cell(40, 6, $ligne->label_jour, 1);
            $this->Cell(30, 6, $ligne->duree_totale_hh_mm, 1, 0, 'C');

            $entreesText = $ligne->nombre_entrees;
            if ($ligne->nombre_horaires_sans_fin > 0) {
                $entreesText .= ' (' . $ligne->nombre_horaires_sans_fin . ' incomplets)';
            }
            $this->Cell(30, 6, $entreesText, 1, 0, 'C');

            // Barre de progression pour la complétude
            $this->Cell(40, 6, $taux . '%', 1, 0, 'C');

            // Détails
            $details = "Taux: " . $taux . "%";
            if ($ligne->nombre_horaires_sans_fin > 0) {
                $details .= "\n" . $ligne->nombre_horaires_sans_fin . " horaires sans fin";
            }
            $this->MultiCell(50, 6, $details, 1, 1);
        }

        // Ligne de total
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(40, 7, 'TOTAL', 1);
        $this->Cell(30, 7, $total_heure, 1, 0, 'C');
        $this->Cell(30, 7, $total_entrees, 1, 0, 'C');
        $this->Cell(40, 7, $taux_global . '%', 1, 0, 'C');
        $this->Cell(50, 7, '', 1, 1);

        // Légende
        $this->Ln(5);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 5, 'Legende:', 0, 1);
        $this->Cell(0, 5, '- Les chiffres entre parentheses indiquent le nombre d\'horaires sans heure de fin', 0, 1);
        $this->Cell(0, 5, '- La "Completude" correspond au pourcentage d\'horaires correctement renseignes', 0, 1);
    }
}
