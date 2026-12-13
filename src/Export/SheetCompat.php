<?php
/**
 * Compat PHPExcel -> PhpSpreadsheet pour les exports excel
 *
 * PHPExcel ne marche plus en PHP 8. dans PhpSpreadsheet les colonnes commencent a 1 (0 avant)
 * et les méthodes ...ByColumnAndRow() n'existent plus. ces méthodes prennent les colonnes
 * comme avant (à partir de 0) pour ne pas avoir a tout recompter dans les exports
 * pour un nouvel export utiliser PhpSpreadsheet directement
 *
 * [V2] nouveau fichier
 * ex : SheetCompat::setCellValueByColumnAndRow($sheet, 2, $ligne, 'x') écrit en colonne C comme avant
 */

declare(strict_types=1);

namespace PlanifEvent\Export;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Worksheet\ColumnDimension;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class SheetCompat
{
    /** Écrit une valeur. $col0 : colonne à partir de 0 (A = 0), $row : ligne à partir de 1. */
    public static function setCellValueByColumnAndRow(Worksheet $sheet, int $col0, int $row, mixed $value): Worksheet
    {
        return $sheet->setCellValue([$col0 + 1, $row], $value);
    }

    /** Renvoie la cellule (pour la mettre en forme). $col0 : à partir de 0. */
    public static function getCellByColumnAndRow(Worksheet $sheet, int $col0, int $row): Cell
    {
        return $sheet->getCell([$col0 + 1, $row]);
    }

    /** Insère $count colonne(s) AVANT la colonne $col0 (à partir de 0) */
    public static function insertNewColumnBeforeByIndex(Worksheet $sheet, int $col0, int $count = 1): Worksheet
    {
        return $sheet->insertNewColumnBeforeByIndex($col0 + 1, $count);
    }

    /** Réglages de largeur d'une colonne ($col0 : à partir de 0) */
    public static function getColumnDimensionByColumn(Worksheet $sheet, int $col0): ColumnDimension
    {
        return $sheet->getColumnDimensionByColumn($col0 + 1);
    }

    /** Lettre de colonne à partir d'un indice commençant à 0 (0 -> "A", 27 -> "AB") */
    public static function columnLetter(int $col0): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col0 + 1);
    }
}
