<?php
/**
 * SimpleXlsxWriter - Lightweight native OOXML .xlsx generator
 * Generates valid OpenXML (.xlsx) files fully conforming to ECMA-376 and Microsoft Excel.
 */
class SimpleXlsxWriter {
    private array $sheets = [];

    public function __construct() {}

    /**
     * Add a worksheet with rows and column configuration.
     */
    public function addSheet(string $sheetName, array $rows, array $colWidths = [], array $merges = []): void {
        $this->sheets[] = [
            'name'      => $sheetName,
            'rows'      => $rows,
            'colWidths' => $colWidths,
            'merges'    => $merges,
        ];
    }

    /**
     * Generate the complete .xlsx zip archive file content as string.
     */
    public function build(): string {
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create temporary zip archive for xlsx.');
        }

        $styles = $this->buildStyles();

        // 1. [Content_Types].xml
        $zip->addFromString('[Content_Types].xml', $this->buildContentTypes());

        // 2. _rels/.rels
        $zip->addFromString('_rels/.rels', $this->buildRootRels());

        // 3. docProps/app.xml & docProps/core.xml
        $zip->addFromString('docProps/app.xml', $this->buildAppXml());
        $zip->addFromString('docProps/core.xml', $this->buildCoreXml());

        // 4. xl/_rels/workbook.xml.rels
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRels());

        // 5. xl/workbook.xml
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());

        // 6. xl/theme/theme1.xml
        $zip->addFromString('xl/theme/theme1.xml', $this->buildThemeXml());

        // 7. xl/styles.xml
        $zip->addFromString('xl/styles.xml', $styles['xml']);

        // 8. xl/worksheets/sheetN.xml
        foreach ($this->sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", $this->buildWorksheetXml($sheet, $styles['map']));
        }

        $zip->close();
        $content = file_get_contents($tempFile);
        @unlink($tempFile);
        return $content;
    }

    /**
     * Send headers and output the generated workbook directly to the browser.
     */
    public function download(string $filename): void {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $content = $this->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: max-age=0, must-revalidate');
        header('Pragma: public');
        header('Expires: 0');

        echo $content;
        exit;
    }

    private function buildContentTypes(): string {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $xml .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $xml .= '<Default Extension="xml" ContentType="application/xml"/>';
        $xml .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $xml .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $xml .= '<Override PartName="/xl/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>';
        $xml .= '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>';
        $xml .= '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>';
        foreach ($this->sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $xml .= "<Override PartName=\"/xl/worksheets/sheet{$sheetNum}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }
        $xml .= '</Types>';
        return $xml;
    }

    private function buildRootRels(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
             . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
             . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
             . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
             . '</Relationships>';
    }

    private function buildWorkbookRels(): string {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rId = 1;
        foreach ($this->sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $xml .= "<Relationship Id=\"rId{$rId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$sheetNum}.xml\"/>";
            $rId++;
        }
        $xml .= "<Relationship Id=\"rId{$rId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme\" Target=\"theme/theme1.xml\"/>";
        $rId++;
        $xml .= "<Relationship Id=\"rId{$rId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>";
        $xml .= '</Relationships>';
        return $xml;
    }

    private function buildWorkbookXml(): string {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $xml .= '<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="20000" windowHeight="10000"/></bookViews>';
        $xml .= '<sheets>';
        foreach ($this->sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $name = htmlspecialchars($sheet['name'], ENT_XML1, 'UTF-8');
            $xml .= "<sheet name=\"{$name}\" sheetId=\"{$sheetNum}\" r:id=\"rId{$sheetNum}\"/>";
        }
        $xml .= '</sheets>';
        $xml .= '</workbook>';
        return $xml;
    }

    private function buildAppXml(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
             . '<Application>Microsoft Excel</Application>'
             . '</Properties>';
    }

    private function buildCoreXml(): string {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
             . '<dc:title>Sales Report</dc:title>'
             . '<dc:creator>Betty Threads</dc:creator>'
             . "<dcterms:created xsi:type=\"dcterms:W3CDTF\">{$now}</dcterms:created>"
             . '</cp:coreProperties>';
    }

    private function buildThemeXml(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="Office Theme">'
             . '<a:themeElements>'
             . '<a:clrScheme name="Office">'
             . '<a:dk1><a:sysClr val="windowText" lastClr="000000"/></a:dk1>'
             . '<a:lt1><a:sysClr val="window" lastClr="FFFFFF"/></a:lt1>'
             . '<a:dk2><a:srgbClr val="44546A"/></a:dk2>'
             . '<a:lt2><a:srgbClr val="E7E6E6"/></a:lt2>'
             . '<a:accent1><a:srgbClr val="5B9BD5"/></a:accent1>'
             . '<a:accent2><a:srgbClr val="ED7D31"/></a:accent2>'
             . '<a:accent3><a:srgbClr val="A5A5A5"/></a:accent3>'
             . '<a:accent4><a:srgbClr val="FFC000"/></a:accent4>'
             . '<a:accent5><a:srgbClr val="4472C4"/></a:accent5>'
             . '<a:accent6><a:srgbClr val="70AD47"/></a:accent6>'
             . '<a:hlink><a:srgbClr val="0563C1"/></a:hlink>'
             . '<a:folHlink><a:srgbClr val="954F72"/></a:folHlink>'
             . '</a:clrScheme>'
             . '<a:fontScheme name="Office">'
             . '<a:majorFont><a:latin typeface="Calibri Light"/><a:ea typeface=""/><a:cs typeface=""/></a:majorFont>'
             . '<a:minorFont><a:latin typeface="Calibri"/><a:ea typeface=""/><a:cs typeface=""/></a:minorFont>'
             . '</a:fontScheme>'
             . '<a:fmtScheme name="Office">'
             . '<a:fillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:fillStyleLst>'
             . '<a:lnStyleLst><a:ln w="6350"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="12700"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="19050"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln></a:lnStyleLst>'
             . '<a:effectStyleLst><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle></a:effectStyleLst>'
             . '<a:bgFillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:bgFillStyleLst>'
             . '</a:fmtScheme>'
             . '</a:themeElements>'
             . '</a:theme>';
    }

    private function buildStyles(): array {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        // Number formats: 164 is custom currency format
        // In OpenXML formatCode, literal quotes must be escaped as &quot;
        $currencyFmt = '&quot;₱&quot;#,##0.00;[Red](&quot;₱&quot;#,##0.00);&quot;₱&quot;0.00';
        $xml .= '<numFmts count="1">';
        $xml .= '<numFmt numFmtId="164" formatCode="' . $currencyFmt . '"/>';
        $xml .= '</numFmts>';

        // Fonts
        // 0: Normal 11pt Calibri
        // 1: Bold 16pt #0F172A
        // 2: Bold 10pt #64748B
        // 3: Bold 14pt #EC1760
        // 4: Regular 10pt #475569
        // 5: Bold 12pt #0F172A
        // 6: Bold 10pt #1E293B
        // 7: Bold 10pt White
        // 8: Bold 11pt White
        // 9: Italic 9pt #64748B
        $xml .= '<fonts count="10">';
        $xml .= '<font><sz val="11"/><name val="Calibri"/><color rgb="FF1E293B"/></font>'; // 0
        $xml .= '<font><b/><sz val="16"/><name val="Calibri"/><color rgb="FF0F172A"/></font>'; // 1
        $xml .= '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF64748B"/></font>'; // 2
        $xml .= '<font><b/><sz val="14"/><name val="Calibri"/><color rgb="FFEC1760"/></font>'; // 3
        $xml .= '<font><sz val="10"/><name val="Calibri"/><color rgb="FF475569"/></font>'; // 4
        $xml .= '<font><b/><sz val="12"/><name val="Calibri"/><color rgb="FF0F172A"/></font>'; // 5
        $xml .= '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF1E293B"/></font>'; // 6
        $xml .= '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'; // 7
        $xml .= '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'; // 8
        $xml .= '<font><i/><sz val="9"/><name val="Calibri"/><color rgb="FF64748B"/></font>'; // 9
        $xml .= '</fonts>';

        // Fills
        // 0: none, 1: gray125, 2: #F1F5F9, 3: #0F172A
        $xml .= '<fills count="4">';
        $xml .= '<fill><patternFill patternType="none"/></fill>';
        $xml .= '<fill><patternFill patternType="gray125"/></fill>';
        $xml .= '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>';
        $xml .= '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>';
        $xml .= '</fills>';

        // Borders
        // 0: none, 1: thin #CBD5E1, 2: thin #0F172A
        $xml .= '<borders count="3">';
        $xml .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0
        $xml .= '<border>'
              . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
              . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
              . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
              . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
              . '</border>'; // 1
        $xml .= '<border>'
              . '<left style="thin"><color rgb="FF0F172A"/></left>'
              . '<right style="thin"><color rgb="FF0F172A"/></right>'
              . '<top style="thin"><color rgb="FF0F172A"/></top>'
              . '<bottom style="thin"><color rgb="FF0F172A"/></bottom>'
              . '</border>'; // 2
        $xml .= '</borders>';

        // Cell style Xfs
        $xml .= '<cellStyleXfs count="1">';
        $xml .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $xml .= '</cellStyleXfs>';

        // Cell Xfs
        $xml .= '<cellXfs count="20">';
        // 0: default
        $xml .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
        // 1: Title
        $xml .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
        // 2: Subtitle
        $xml .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
        // 3: Badge Right
        $xml .= '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="right"/></xf>';
        // 4: Meta Right
        $xml .= '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="right"/></xf>';
        // 5: Section Title
        $xml .= '<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
        // 6: Meta Label
        $xml .= '<xf numFmtId="0" fontId="6" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>';
        // 7: Meta Value
        $xml .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>';
        // 8: Table Header Left
        $xml .= '<xf numFmtId="0" fontId="7" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>';
        // 9: Table Header Center
        $xml .= '<xf numFmtId="0" fontId="7" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
        // 10: Table Header Right
        $xml .= '<xf numFmtId="0" fontId="7" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';
        // 11: Data Cell Left
        $xml .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>';
        // 12: Data Cell Center
        $xml .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
        // 13: Data Cell Right (number)
        $xml .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';
        // 14: Currency Cell Right
        $xml .= '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';
        // 15: Grand Total Label
        $xml .= '<xf numFmtId="0" fontId="8" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>';
        // 16: Grand Total Cell (qty/orders)
        $xml .= '<xf numFmtId="3" fontId="8" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';
        // 17: Grand Total Currency
        $xml .= '<xf numFmtId="164" fontId="8" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';
        // 18: Footer Note
        $xml .= '<xf numFmtId="0" fontId="9" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>';
        // 19: Signatory Right
        $xml .= '<xf numFmtId="0" fontId="6" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="right" vertical="bottom"/></xf>';
        $xml .= '</cellXfs>';

        $xml .= '<cellStyles count="1">';
        $xml .= '<cellStyle name="Normal" xfId="0" builtinId="0"/>';
        $xml .= '</cellStyles>';

        $xml .= '</styleSheet>';

        return [
            'xml' => $xml,
            'map' => [
                'default'              => 0,
                'title'                => 1,
                'subtitle'             => 2,
                'badge_right'          => 3,
                'meta_right'           => 4,
                'section_title'        => 5,
                'meta_label'           => 6,
                'meta_val'             => 7,
                'th_left'              => 8,
                'th_center'            => 9,
                'th_right'             => 10,
                'td_left'              => 11,
                'td_center'            => 12,
                'td_num'               => 13,
                'td_currency'          => 14,
                'total_label'          => 15,
                'total_num'            => 16,
                'total_currency'       => 17,
                'footer_note'          => 18,
                'signatory'            => 19,
            ],
        ];
    }

    private function buildWorksheetXml(array $sheet, array $styleMap): string {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $xml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane state="split"/><selection/></sheetView></sheetViews>';

        // Column widths
        if (!empty($sheet['colWidths'])) {
            $xml .= '<cols>';
            foreach ($sheet['colWidths'] as $colIdx => $width) {
                $xml .= "<col min=\"{$colIdx}\" max=\"{$colIdx}\" width=\"{$width}\" customWidth=\"1\"/>";
            }
            $xml .= '</cols>';
        }

        // Sheet Data
        $xml .= '<sheetData>';
        foreach ($sheet['rows'] as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $rowXml = '';
            foreach ($row as $cIdx => $cell) {
                $colLetter = $this->colIndexToLetter($cIdx + 1);
                $cellRef = "{$colLetter}{$rowNum}";

                if ($cell === null || $cell === '') {
                    continue;
                }

                $value = $cell;
                $styleKey = 'default';
                $cellType = 'string';

                if (is_array($cell)) {
                    $value = $cell['v'] ?? '';
                    $styleKey = $cell['style'] ?? 'default';
                    $cellType = $cell['type'] ?? (is_numeric($value) ? 'number' : 'string');
                } else {
                    $cellType = is_numeric($value) ? 'number' : 'string';
                }

                $styleId = $styleMap[$styleKey] ?? 0;

                if ($cellType === 'number' || $cellType === 'currency') {
                    $valNum = (float)$value;
                    $rowXml .= "<c r=\"{$cellRef}\" s=\"{$styleId}\"><v>{$valNum}</v></c>";
                } else {
                    $escaped = htmlspecialchars((string)$value, ENT_XML1, 'UTF-8');
                    $rowXml .= "<c r=\"{$cellRef}\" s=\"{$styleId}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
                }
            }
            $xml .= "<row r=\"{$rowNum}\">{$rowXml}</row>";
        }
        $xml .= '</sheetData>';

        // Merges (must be placed AFTER sheetData)
        if (!empty($sheet['merges'])) {
            $mergeCount = count($sheet['merges']);
            $xml .= "<mergeCells count=\"{$mergeCount}\">";
            foreach ($sheet['merges'] as $range) {
                $xml .= "<mergeCell ref=\"{$range}\"/>";
            }
            $xml .= '</mergeCells>';
        }

        $xml .= '</worksheet>';
        return $xml;
    }

    private function colIndexToLetter(int $col): string {
        $letter = '';
        while ($col > 0) {
            $mod = ($col - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $col = (int)(($col - $mod) / 26);
        }
        return $letter;
    }
}
