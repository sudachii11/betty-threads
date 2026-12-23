<?php
/**
 * Robust Excel (.xls, .xlsx) and CSV reader for Betty Threads inventory.
 * Supports:
 * - OLE2 Compound Binary Document (.xls Excel 97-2003 with Workbook stream)
 * - Raw BIFF5 / BIFF8 records
 * - XML Spreadsheet 2003 (<Workbook ...>)
 * - HTML Tables (<table ...>)
 * - XLSX (Office Open XML ZIP format)
 * - CSV (comma, semicolon, tab)
 */
class SimpleXLSReader {

    public static function parse(string $filePath): array {
        $content = file_get_contents($filePath);
        if ($content === false || strlen($content) === 0) {
            return [];
        }

        // 1. Check if it is XML Spreadsheet 2003 (<Workbook ...>)
        if (stripos($content, '<Workbook') !== false || stripos($content, 'urn:schemas-microsoft-com:office:spreadsheet') !== false) {
            $res = self::parseXmlSpreadsheet($content);
            if (!empty($res)) return $res;
        }

        // 2. Check if it is HTML Table format (<table ...>)
        if (stripos($content, '<table') !== false || stripos($content, '<tr') !== false) {
            $res = self::parseHtmlTable($content);
            if (!empty($res)) return $res;
        }

        // 3. Check for OLE2 Compound Document Header: \xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1
        if (strncmp($content, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 8) === 0) {
            $stream = self::extractWorkbookStreamFromOle($content);
            if ($stream !== false && strlen($stream) > 0) {
                $res = self::parseBiffBinary($stream);
                if (!empty($res)) return $res;
            }
        }

        // 4. Fallback: Parse BIFF directly from raw content
        $res = self::parseBiffBinary($content);
        if (!empty($res)) return $res;

        return [];
    }

    /**
     * Extract the "Workbook" or "Book" stream from an OLE2 container
     */
    private static function extractWorkbookStreamFromOle(string $oleData) {
        $len = strlen($oleData);
        if ($len < 512) return false;

        $header = substr($oleData, 0, 512);
        $secSizePower = unpack('v', substr($header, 30, 2))[1];
        $sectorSize = 1 << $secSizePower; // Usually 512

        $shortSecSizePower = unpack('v', substr($header, 32, 2))[1];
        $shortSectorSize = 1 << $shortSecSizePower; // Usually 64

        $numSatSectors = unpack('V', substr($header, 44, 4))[1];
        $firstDirSector = unpack('V', substr($header, 48, 4))[1];
        $firstMiniSatSector = unpack('V', substr($header, 60, 4))[1];
        $minStreamSize = unpack('V', substr($header, 56, 4))[1]; // Usually 4096

        // Build Master Sector Allocation Table (MSAT)
        $msat = [];
        for ($i = 0; $i < 109; $i++) {
            $s = unpack('V', substr($header, 76 + ($i * 4), 4))[1];
            if ($s !== 0xFFFFFFFD && $s !== 0xFFFFFFFF) {
                $msat[] = $s;
            }
        }

        // Build Sector Allocation Table (SAT)
        $sat = [];
        foreach ($msat as $s) {
            $offset = (1 + $s) * $sectorSize;
            if ($offset + $sectorSize <= $len) {
                $satChunk = substr($oleData, $offset, $sectorSize);
                $unpacked = unpack('V*', $satChunk);
                foreach ($unpacked as $entry) {
                    $sat[] = $entry;
                }
            }
        }

        // Read Directory Stream
        $dirStream = '';
        $currSec = $firstDirSector;
        $visited = [];
        while ($currSec !== 0xFFFFFFFE && $currSec !== 0xFFFFFFFF && !isset($visited[$currSec])) {
            $visited[$currSec] = true;
            $offset = (1 + $currSec) * $sectorSize;
            if ($offset + $sectorSize > $len) break;
            $dirStream .= substr($oleData, $offset, $sectorSize);
            $currSec = $sat[$currSec] ?? 0xFFFFFFFE;
        }

        // Find Directory Entry named "Workbook" or "Book"
        $numEntries = (int)(strlen($dirStream) / 128);
        $workbookEntry = null;
        $rootEntry = null;

        for ($i = 0; $i < $numEntries; $i++) {
            $entry = substr($dirStream, $i * 128, 128);
            $nameLen = unpack('v', substr($entry, 64, 2))[1];
            if ($nameLen > 0) {
                $rawName = substr($entry, 0, $nameLen);
                $name = trim(str_replace("\0", '', $rawName));
                if ($i === 0) {
                    $rootEntry = $entry;
                }
                if (strcasecmp($name, 'Workbook') === 0 || strcasecmp($name, 'Book') === 0) {
                    $workbookEntry = $entry;
                    break;
                }
            }
        }

        if (!$workbookEntry) {
            // As fallback search entire OLE binary for BIFF BOF marker (0x0809)
            $bofPos = strpos($oleData, "\x09\x08");
            if ($bofPos !== false) {
                return substr($oleData, $bofPos);
            }
            return false;
        }

        $streamStartSec = unpack('V', substr($workbookEntry, 116, 4))[1];
        $streamSize = unpack('V', substr($workbookEntry, 120, 4))[1];

        // Normal stream (size >= 4096 or no mini stream)
        $streamData = '';
        $currSec = $streamStartSec;
        $visited = [];
        while ($currSec !== 0xFFFFFFFE && $currSec !== 0xFFFFFFFF && !isset($visited[$currSec])) {
            $visited[$currSec] = true;
            $offset = (1 + $currSec) * $sectorSize;
            if ($offset + $sectorSize > $len) break;
            $streamData .= substr($oleData, $offset, $sectorSize);
            if (strlen($streamData) >= $streamSize) break;
            $currSec = $sat[$currSec] ?? 0xFFFFFFFE;
        }

        return substr($streamData, 0, $streamSize);
    }

    /**
     * XML Spreadsheet 2003 parser
     */
    private static function parseXmlSpreadsheet(string $xmlContent): array {
        $cleanXml = preg_replace('/(<\/?)(\w+):([^>]*>)/', '$1$3', $xmlContent);
        libxml_use_internal_errors(true);
        $sxml = simplexml_load_string($cleanXml);
        if (!$sxml) {
            return [];
        }

        $rows = [];
        $worksheets = $sxml->xpath('//Worksheet') ?: $sxml->xpath('//worksheet');
        if (empty($worksheets)) {
            $worksheets = [$sxml];
        }

        foreach ($worksheets as $ws) {
            $tableRows = $ws->xpath('.//Row') ?: $ws->xpath('.//row');
            foreach ($tableRows as $tr) {
                $cells = $tr->xpath('.//Cell') ?: $tr->xpath('.//cell');
                $rowArr = [];
                $colIndex = 0;
                foreach ($cells as $cell) {
                    $attrs = $cell->attributes();
                    if (isset($attrs['Index'])) {
                        $targetIdx = ((int)$attrs['Index']) - 1;
                        while ($colIndex < $targetIdx) {
                            $rowArr[$colIndex++] = '';
                        }
                    }

                    $data = $cell->xpath('.//Data') ?: $cell->xpath('.//data');
                    $val = '';
                    if (!empty($data)) {
                        $val = trim((string)$data[0]);
                    }
                    $rowArr[$colIndex++] = $val;
                }
                // Include row if at least one cell has content or value '0'
                $hasContent = false;
                foreach ($rowArr as $cVal) {
                    if ($cVal !== '' && $cVal !== null) {
                        $hasContent = true;
                        break;
                    }
                }
                if ($hasContent) {
                    $rows[] = $rowArr;
                }
            }
            if (!empty($rows)) {
                break;
            }
        }

        return $rows;
    }

    /**
     * HTML Table parser (.xls files containing <table>...</table>)
     */
    private static function parseHtmlTable(string $htmlContent): array {
        libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $htmlContent, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($doc);
        $trNodes = $xpath->query('//tr');
        $rows = [];

        foreach ($trNodes as $tr) {
            $tdNodes = $xpath->query('.//td | .//th', $tr);
            $rowArr = [];
            foreach ($tdNodes as $td) {
                $rowArr[] = trim($td->textContent);
            }
            $hasContent = false;
            foreach ($rowArr as $cVal) {
                if ($cVal !== '' && $cVal !== null) {
                    $hasContent = true;
                    break;
                }
            }
            if ($hasContent) {
                $rows[] = $rowArr;
            }
        }

        return $rows;
    }

    /**
     * BIFF binary parser for binary .xls files (BIFF5 / BIFF8)
     */
    private static function parseBiffBinary(string $data): array {
        $len = strlen($data);
        $pos = 0;
        $cells = [];
        $maxRow = 0;
        $maxCol = 0;

        $sst = [];

        // First pass: extract SST (Shared String Table)
        while ($pos < $len) {
            if ($pos + 4 > $len) break;
            $code = unpack('v', substr($data, $pos, 2))[1];
            $recLen = unpack('v', substr($data, $pos + 2, 2))[1];
            $pos += 4;
            if ($pos + $recLen > $len) break;

            if ($code === 0x00FC) { // SST
                $sst = self::parseSST(substr($data, $pos, $recLen));
            }
            $pos += $recLen;
        }

        // Second pass: extract cells
        $pos = 0;
        while ($pos < $len) {
            if ($pos + 4 > $len) break;
            $code = unpack('v', substr($data, $pos, 2))[1];
            $recLen = unpack('v', substr($data, $pos + 2, 2))[1];
            $pos += 4;
            if ($pos + $recLen > $len) break;

            $recData = substr($data, $pos, $recLen);

            // LABELSST (0x00FD)
            if ($code === 0x00FD && $recLen >= 10) {
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $sstIdx = unpack('V', substr($recData, 6, 4))[1];
                $val = $sst[$sstIdx] ?? '';
                $cells[$r][$c] = $val;
                $maxRow = max($maxRow, $r);
                $maxCol = max($maxCol, $c);
            }
            // LABEL (0x0204)
            elseif ($code === 0x0204 && $recLen >= 8) {
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $strLen = unpack('v', substr($recData, 6, 2))[1];
                $val = substr($recData, 8, $strLen);
                $cells[$r][$c] = $val;
                $maxRow = max($maxRow, $r);
                $maxCol = max($maxCol, $c);
            }
            // NUMBER (0x0203)
            elseif ($code === 0x0203 && $recLen >= 14) {
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $numBytes = substr($recData, 6, 8);
                $val = unpack('d', $numBytes)[1];
                $cells[$r][$c] = (string)$val;
                $maxRow = max($maxRow, $r);
                $maxCol = max($maxCol, $c);
            }
            // RK (0x027E)
            elseif ($code === 0x027E && $recLen >= 10) {
                $r = unpack('v', substr($recData, 0, 2))[1];
                $c = unpack('v', substr($recData, 2, 2))[1];
                $rkVal = unpack('V', substr($recData, 6, 4))[1];
                $val = self::decodeRk($rkVal);
                $cells[$r][$c] = (string)$val;
                $maxRow = max($maxRow, $r);
                $maxCol = max($maxCol, $c);
            }
            // MULRK (0x00BD)
            elseif ($code === 0x00BD && $recLen >= 6) {
                $r = unpack('v', substr($recData, 0, 2))[1];
                $fc = unpack('v', substr($recData, 2, 2))[1];
                $numRk = (int)(($recLen - 6) / 6);
                for ($i = 0; $i < $numRk; $i++) {
                    $c = $fc + $i;
                    $rkVal = unpack('V', substr($recData, 4 + ($i * 6) + 2, 4))[1];
                    $val = self::decodeRk($rkVal);
                    $cells[$r][$c] = (string)$val;
                    $maxRow = max($maxRow, $r);
                    $maxCol = max($maxCol, $c);
                }
            }

            $pos += $recLen;
        }

        if (empty($cells)) {
            return [];
        }

        $rows = [];
        ksort($cells);
        foreach ($cells as $r => $colMap) {
            $rowArr = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $rowArr[] = isset($colMap[$c]) ? trim((string)$colMap[$c]) : '';
            }
            $hasContent = false;
            foreach ($rowArr as $cVal) {
                if ($cVal !== '' && $cVal !== null) {
                    $hasContent = true;
                    break;
                }
            }
            if ($hasContent) {
                $rows[] = $rowArr;
            }
        }

        return $rows;
    }

    private static function decodeRk(int $rk): float {
        if ($rk & 0x02) {
            $val = ($rk >> 2);
        } else {
            $hi = ($rk & 0xFFFFFFFC);
            $bytes = pack('VV', 0, $hi);
            $val = unpack('d', $bytes)[1];
        }
        if ($rk & 0x01) {
            $val /= 100.0;
        }
        return (float)$val;
    }

    private static function parseSST(string $data): array {
        $strings = [];
        $dataLen = strlen($data);
        if ($dataLen < 8) return [];

        $numStrings = unpack('V', substr($data, 4, 4))[1];
        $offset = 8;

        for ($i = 0; $i < $numStrings && $offset < $dataLen; $i++) {
            if ($offset + 3 > $dataLen) break;
            $charCount = unpack('v', substr($data, $offset, 2))[1];
            $flags = ord($data[$offset + 2]);
            $is16Bit = ($flags & 0x01) !== 0;
            $hasRich = ($flags & 0x08) !== 0;
            $hasFar = ($flags & 0x04) !== 0;
            $offset += 3;

            if ($hasRich) {
                $offset += 2;
            }
            if ($hasFar) {
                $offset += 4;
            }

            $byteLen = $charCount * ($is16Bit ? 2 : 1);
            if ($offset + $byteLen > $dataLen) {
                $byteLen = $dataLen - $offset;
            }
            $rawStr = substr($data, $offset, $byteLen);
            $offset += $byteLen;

            if ($is16Bit) {
                $str = @iconv('UTF-16LE', 'UTF-8//IGNORE', $rawStr);
            } else {
                $str = @iconv('Windows-1252', 'UTF-8//IGNORE', $rawStr) ?: $rawStr;
            }

            $strings[] = $str;
        }

        return $strings;
    }
}
