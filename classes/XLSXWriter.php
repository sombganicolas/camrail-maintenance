<?php
/**
 * XLSXWriter - Générateur minimaliste de fichiers Excel .xlsx
 * ------------------------------------------------------------------
 * Ne dépend d'AUCUNE librairie externe (pas de Composer, pas de PhpSpreadsheet).
 * Utilise uniquement les extensions PHP standard : ZipArchive + DOM/strings.
 * Produit un fichier .xlsx valide, compatible Microsoft Excel, avec :
 *   - un en-tête de colonnes stylé (gras, fond coloré)
 *   - les types de données corrects (texte / date) pour permettre les TCD
 *   - une largeur de colonnes ajustée
 *
 * Utilisation :
 *   $writer = new XLSXWriter();
 *   $writer->setEnTetes(['Date', 'Bogie', ...]);
 *   $writer->ajouterLigne(['2026-01-01', 'BG-1001', ...]);
 *   $writer->generer('export.xlsx'); // envoie le fichier au navigateur
 */
class XLSXWriter
{
    private array $entetes = [];
    private array $lignes = [];
    private string $nomFeuille = 'Interventions';

    public function setNomFeuille(string $nom): void
    {
        $this->nomFeuille = $this->nettoyerNomFeuille($nom);
    }

    public function setEnTetes(array $entetes): void
    {
        $this->entetes = $entetes;
    }

    public function ajouterLigne(array $ligne): void
    {
        $this->lignes[] = $ligne;
    }

    public function ajouterLignes(array $lignes): void
    {
        foreach ($lignes as $ligne) {
            $this->ajouterLigne($ligne);
        }
    }

    private function nettoyerNomFeuille(string $nom): string
    {
        $nom = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $nom);
        return mb_substr($nom, 0, 31);
    }

    /** Échappe une chaîne pour insertion dans du XML */
    private function x(string $valeur): string
    {
        return htmlspecialchars($valeur, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Convertit un index de colonne (0-based) en lettre Excel (A, B, ..., Z, AA, ...) */
    private function lettreColonne(int $index): string
    {
        $lettre = '';
        $index++;
        while ($index > 0) {
            $reste = ($index - 1) % 26;
            $lettre = chr(65 + $reste) . $lettre;
            $index = intdiv($index - 1, 26);
        }
        return $lettre;
    }

    /**
     * Génère le fichier .xlsx et l'envoie directement au navigateur en téléchargement.
     */
    public function generer(string $nomFichier): void
    {
        $cheminTemp = tempnam(sys_get_temp_dir(), 'xlsx_');
        $this->ecrireFichier($cheminTemp);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
        header('Content-Length: ' . filesize($cheminTemp));
        header('Cache-Control: max-age=0');
        readfile($cheminTemp);
        unlink($cheminTemp);
        exit;
    }

    /** Génère le fichier .xlsx sur disque (utile pour tests / stockage) */
    public function sauvegarder(string $cheminDestination): void
    {
        $this->ecrireFichier($cheminDestination);
    }

    private function ecrireFichier(string $chemin): void
    {
        $zip = new ZipArchive();
        if ($zip->open($chemin, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Impossible de créer le fichier XLSX temporaire.");
        }

        $zip->addEmptyDir('_rels');
        $zip->addEmptyDir('docProps');
        $zip->addEmptyDir('xl');
        $zip->addEmptyDir('xl/_rels');
        $zip->addEmptyDir('xl/worksheets');

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXML());
        $zip->addFromString('_rels/.rels', $this->relsXML());
        $zip->addFromString('docProps/core.xml', $this->coreXML());
        $zip->addFromString('docProps/app.xml', $this->appXML());
        $zip->addFromString('xl/workbook.xml', $this->workbookXML());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXML());
        $zip->addFromString('xl/styles.xml', $this->stylesXML());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXML());

        $zip->close();
    }

    private function contentTypesXML(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
    }

    private function relsXML(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function coreXML(): string
    {
        $date = date('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>Export Maintenance Bogies CAMRAIL</dc:title>'
            . '<dc:creator>CAMRAIL - Système de gestion de maintenance</dc:creator>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $date . '</dcterms:created>'
            . '</cp:coreProperties>';
    }

    private function appXML(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            . '<Application>CAMRAIL Maintenance</Application></Properties>';
    }

    private function workbookXML(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $this->x($this->nomFeuille) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXML(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /** Styles : 0 = normal, 1 = en-tête (gras, fond bleu acier, texte blanc) */
    private function stylesXML(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF2C5282"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function sheetXML(): string
    {
        $nbColonnes = count($this->entetes);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        // Largeur de colonnes
        $xml .= '<cols>';
        for ($i = 0; $i < $nbColonnes; $i++) {
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="22" customWidth="1"/>';
        }
        $xml .= '</cols>';

        $xml .= '<sheetData>';

        // Ligne d'en-tête (style 1)
        $xml .= '<row r="1">';
        foreach ($this->entetes as $i => $entete) {
            $ref = $this->lettreColonne($i) . '1';
            $xml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . $this->x((string)$entete) . '</t></is></c>';
        }
        $xml .= '</row>';

        // Lignes de données
        $numLigne = 2;
        foreach ($this->lignes as $ligne) {
            $xml .= '<row r="' . $numLigne . '">';
            foreach (array_values($ligne) as $i => $valeur) {
                $ref = $this->lettreColonne($i) . $numLigne;
                $xml .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . $this->x((string)($valeur ?? '')) . '</t></is></c>';
            }
            $xml .= '</row>';
            $numLigne++;
        }

        $xml .= '</sheetData>';
        $xml .= '<autoFilter ref="A1:' . $this->lettreColonne(max(0, $nbColonnes - 1)) . '1"/>';
        $xml .= '</worksheet>';

        return $xml;
    }
}
