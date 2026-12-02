<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Baca & tulis Excel (.xlsx) tanpa pustaka tambahan (hanya ekstensi zip + SimpleXML bawaan PHP).
 *  - baca($file)        -> array baris (baris pertama = judul kolom). Mendukung .xlsx dan .csv.
 *  - tulis($baris, $namaSheet) -> isi biner .xlsx (sel teks / angka; baris pertama ditebalkan)
 * Bila PhpSpreadsheet terpasang (composer), pembacaan memakai PhpSpreadsheet agar format apa pun didukung.
 */
class Xlsx
{
    public $error = '';

    public function baca($file, $namaAsli = '')
    {
        $ext = strtolower(pathinfo($namaAsli ?: $file, PATHINFO_EXTENSION));
        if ($ext === 'csv' || $ext === 'txt') return $this->baca_csv($file);
        if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            try {
                $s = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
                return $this->rapikan($s->getActiveSheet()->toArray(null, true, false, false));
            } catch (\Throwable $e) { /* lanjut ke pembaca bawaan */ }
        }
        if ($ext !== 'xlsx') { $this->error = 'Format file harus .xlsx atau .csv (file .xls lama: simpan ulang sebagai .xlsx).'; return false; }
        if ( ! class_exists('ZipArchive')) { $this->error = 'Ekstensi PHP zip tidak aktif. Aktifkan extension=zip di php.ini atau gunakan file .csv.'; return false; }
        $z = new ZipArchive();
        if ($z->open($file) !== true) { $this->error = 'File Excel tidak dapat dibuka (rusak / bukan .xlsx).'; return false; }
        $shared = array();
        if (($x = $z->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = simplexml_load_string($x);
            foreach ($sx->si as $si) {
                if (isset($si->t)) $shared[] = (string) $si->t;
                else { $t = ''; foreach ($si->r as $r) $t .= (string) $r->t; $shared[] = $t; }
            }
        }
        // sheet pertama
        $sheetPath = 'xl/worksheets/sheet1.xml';
        if (($wb = $z->getFromName('xl/workbook.xml')) !== false && ($rel = $z->getFromName('xl/_rels/workbook.xml.rels')) !== false) {
            $wbx = simplexml_load_string($wb); $relx = simplexml_load_string($rel);
            $ns = $wbx->getNamespaces(true);
            $first = $wbx->sheets->sheet[0];
            if ($first) {
                $rid = (string) $first->attributes(isset($ns['r']) ? $ns['r'] : 'http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
                foreach ($relx->Relationship as $r) if ((string) $r['Id'] === $rid) { $t = ltrim((string) $r['Target'], '/'); $sheetPath = strpos($t, 'xl/') === 0 ? $t : 'xl/' . $t; }
            }
        }
        $xml = $z->getFromName($sheetPath);
        $z->close();
        if ($xml === false) { $this->error = 'Sheet pertama tidak ditemukan.'; return false; }
        $sx = simplexml_load_string($xml);
        $rows = array();
        foreach ($sx->sheetData->row as $row) {
            $r = array();
            foreach ($row->c as $c) {
                $ref = (string) $c['r']; $col = $this->kolom(preg_replace('/\d+/', '', $ref));
                $t = (string) $c['t']; $v = isset($c->v) ? (string) $c->v : '';
                if ($t === 's') $v = isset($shared[(int) $v]) ? $shared[(int) $v] : '';
                elseif ($t === 'inlineStr') $v = isset($c->is->t) ? (string) $c->is->t : '';
                elseif ($t === 'b') $v = $v === '1' ? 'TRUE' : 'FALSE';
                $r[$col] = $v;
            }
            if ($r) { $max = max(array_keys($r)); $isi = array(); for ($i = 0; $i <= $max; $i++) $isi[] = isset($r[$i]) ? $r[$i] : ''; $rows[(int) $row['r'] - 1] = $isi; }
        }
        ksort($rows);
        return $this->rapikan(array_values($rows));
    }

    private function baca_csv($file)
    {
        $h = fopen($file, 'r');
        if ( ! $h) { $this->error = 'File tidak dapat dibaca.'; return false; }
        $awal = fgets($h); rewind($h);
        $awal = preg_replace('/^\xEF\xBB\xBF/', '', (string) $awal);
        $sep = substr_count($awal, ';') > substr_count($awal, ',') ? ';' : (substr_count($awal, "\t") > substr_count($awal, ',') ? "\t" : ',');
        $rows = array(); $i = 0;
        while (($r = fgetcsv($h, 0, $sep, '"', '\\')) !== false) { if ($i++ === 0 && isset($r[0])) $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]); $rows[] = $r; }
        fclose($h);
        return $this->rapikan($rows);
    }

    private function rapikan(array $rows)
    {
        $out = array();
        foreach ($rows as $r) {
            $r = array_map(function ($v) { return is_string($v) ? trim($v) : ($v === null ? '' : $v); }, (array) $r);
            if (implode('', $r) === '') continue;
            $out[] = $r;
        }
        return $out;
    }

    private function kolom($huruf)
    {
        $n = 0;
        foreach (str_split(strtoupper($huruf)) as $c) $n = $n * 26 + (ord($c) - 64);
        return $n - 1;
    }

    private static function huruf($i)
    {
        $s = ''; $i++;
        while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m) . $s; $i = (int) (($i - $m) / 26); }
        return $s;
    }

    /** buat .xlsx sederhana; $lebar = array lebar kolom (opsional) */
    public function tulis(array $baris, $namaSheet = 'Data', array $lebar = array())
    {
        if ( ! class_exists('ZipArchive')) { $this->error = 'Ekstensi PHP zip tidak aktif.'; return false; }
        $esc = function ($s) { return htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
        $sd = '';
        foreach (array_values($baris) as $ri => $r) {
            $sd .= '<row r="' . ($ri + 1) . '">';
            foreach (array_values((array) $r) as $ci => $v) {
                $ref = self::huruf($ci) . ($ri + 1); $st = $ri === 0 ? ' s="1"' : '';
                if (is_int($v) || is_float($v)) $sd .= '<c r="' . $ref . '"' . $st . '><v>' . $v . '</v></c>';
                elseif ($v !== '' && $v !== null) $sd .= '<c r="' . $ref . '" t="inlineStr"' . $st . '><is><t xml:space="preserve">' . $esc($v) . '</t></is></c>';
            }
            $sd .= '</row>';
        }
        $cols = '';
        if ($lebar) { $cols = '<cols>'; foreach (array_values($lebar) as $i => $w) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (float) $w . '" customWidth="1"/>'; $cols .= '</cols>'; }
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
        $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $esc(substr($namaSheet, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE7F4F5"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf/><xf fontId="1" fillId="2" applyFont="1" applyFill="1"/></cellXfs></styleSheet>');
        $z->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . $cols . '<sheetData>' . $sd . '</sheetData></worksheet>');
        $z->close();
        $bin = file_get_contents($tmp); @unlink($tmp);
        return $bin;
    }

    /*
     * Buku kerja multi-sheet dengan format (untuk laporan ke akuntansi).
     * $sheets = array(array('nama' => 'Ringkasan', 'lebar' => array(..), 'baris' => array(array(sel, ..), ..),
     *                       'gabung' => array('A1:F1'), 'beku' => 5 (baris judul dibekukan), 'filter' => 'A5:K20'), ..)
     * Sel: nilai biasa, atau array('v' => nilai, 's' => gaya, 'f' => 'SUM(A1:A3)').
     * Gaya: judul, sub, kepala, teks, rp, rp_tebal, tgl, label, total, persen, rp_merah, catatan, angka
     */
    public static $GAYA = array('' => 0, 'kepala' => 1, 'judul' => 2, 'rp' => 3, 'rp_tebal' => 4, 'tgl' => 5, 'label' => 6, 'persen' => 7,
        'teks' => 8, 'sub' => 9, 'rp_merah' => 10, 'total' => 11, 'catatan' => 12, 'angka' => 13, 'teks_merah' => 14);

    public function buku(array $sheets)
    {
        if ( ! class_exists('ZipArchive')) { $this->error = 'Ekstensi PHP zip tidak aktif.'; return false; }
        $esc = function ($s) { return htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
        $ct = ''; $wb = ''; $rel = ''; $n = 0; $namaDipakai = array(); $wb_dn = array();
        foreach ($sheets as $sh) {
            $n++;
            $nama = preg_replace('/[\\\\\/\?\*\[\]:]/', '-', mb_substr((string) ($sh['nama'] ?? 'Sheet' . $n), 0, 31));
            while (isset($namaDipakai[strtolower($nama)])) $nama = mb_substr($nama, 0, 28) . '-' . $n;
            $namaDipakai[strtolower($nama)] = true;
            $sd = '';
            foreach (array_values($sh['baris'] ?? array()) as $ri => $r) {
                $sd .= '<row r="' . ($ri + 1) . '">';
                foreach (array_values((array) $r) as $ci => $c) {
                    $ref = self::huruf($ci) . ($ri + 1);
                    $v = is_array($c) ? ($c['v'] ?? null) : $c;
                    $st = is_array($c) && isset($c['s']) ? (self::$GAYA[$c['s']] ?? 0) : 0;
                    $sa = $st ? ' s="' . $st . '"' : '';
                    if (is_array($c) && ! empty($c['f'])) { $sd .= '<c r="' . $ref . '"' . $sa . '><f>' . $esc(ltrim($c['f'], '=')) . '</f></c>'; continue; }
                    if ($v instanceof DateTime) $v = (float) (($v->getTimestamp() + $v->getOffset()) / 86400 + 25569);
                    if (is_int($v) || is_float($v)) $sd .= '<c r="' . $ref . '"' . $sa . '><v>' . (is_float($v) ? round($v, 4) : $v) . '</v></c>';
                    elseif ($v !== '' && $v !== null) $sd .= '<c r="' . $ref . '" t="inlineStr"' . $sa . '><is><t xml:space="preserve">' . $esc($v) . '</t></is></c>';
                    elseif ($st) $sd .= '<c r="' . $ref . '"' . $sa . '/>';
                }
                $sd .= '</row>';
            }
            $cols = '';
            if ( ! empty($sh['lebar'])) { $cols = '<cols>'; foreach (array_values($sh['lebar']) as $i => $w) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (float) $w . '" customWidth="1"/>'; $cols .= '</cols>'; }
            $beku = (int) ($sh['beku'] ?? 0);
            $view = '<sheetViews><sheetView workbookViewId="0"' . ($n === 1 ? ' tabSelected="1"' : '') . ' zoomScale="90">'
                . ($beku ? '<pane ySplit="' . $beku . '" topLeftCell="A' . ($beku + 1) . '" activePane="bottomLeft" state="frozen"/>' : '') . '</sheetView></sheetViews>';
            $merge = '';
            if ( ! empty($sh['gabung'])) { $merge = '<mergeCells count="' . count($sh['gabung']) . '">'; foreach ($sh['gabung'] as $m) $merge .= '<mergeCell ref="' . $m . '"/>'; $merge .= '</mergeCells>'; }
            $af = ! empty($sh['filter']) ? '<autoFilter ref="' . $sh['filter'] . '"/>' : '';
            $setup = '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>';
            $z->addFromString('xl/worksheets/sheet' . $n . '.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' . $view . '<sheetFormatPr defaultRowHeight="15"/>' . $cols . '<sheetData>' . $sd . '</sheetData>' . $af . $merge . $setup . '</worksheet>');
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wb .= '<sheet name="' . $esc($nama) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $rel .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
            if ( ! empty($sh['filter'])) $wb_dn[] = '<definedName name="_xlnm._FilterDatabase" localSheetId="' . ($n - 1) . '" hidden="1">\'' . $esc(str_replace("'", "''", $nama)) . '\'!$' . preg_replace('/(\d+)/', '\$$1', str_replace(':', ':$', $sh['filter'])) . '</definedName>';
        }
        $dn = ! empty($wb_dn) ? '<definedNames>' . implode('', $wb_dn) . '</definedNames>' : '';
        $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . $ct . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $wb . '</sheets>' . $dn . '<calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rel . '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $z->addFromString('xl/styles.xml', self::gaya_xml());
        $z->close();
        $bin = file_get_contents($tmp); @unlink($tmp);
        return $bin;
    }

    private static function gaya_xml()
    {
        $b = '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>';
        $bt = '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="medium"><color rgb="FF0F766E"/></top><bottom style="double"><color rgb="FF0F766E"/></bottom><diagonal/></border>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3"><numFmt numFmtId="164" formatCode="#,##0;[Red](#,##0);&quot;-&quot;"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/><numFmt numFmtId="166" formatCode="0.0%"/></numFmts>'
            . '<fonts count="7"><font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="15"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="9"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font></fonts>'
            . '<fills count="6"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF2F2"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill></fills>'
            . '<borders count="3"><border/>' . $b . $bt . '</borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="15">'
            . '<xf/>'                                                                                                             // 0
            . '<xf fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 1 kepala
            . '<xf fontId="2" applyFont="1"/>'                                                                                     // 2 judul
            . '<xf numFmtId="164" borderId="1" applyNumberFormat="1" applyBorder="1"/>'                                             // 3 rp
            . '<xf numFmtId="164" fontId="3" fillId="3" borderId="1" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 4 rp_tebal
            . '<xf numFmtId="165" borderId="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>' // 5 tgl
            . '<xf fontId="3" applyFont="1"/>'                                                                                     // 6 label
            . '<xf numFmtId="166" borderId="1" applyNumberFormat="1" applyBorder="1"/>'                                             // 7 persen
            . '<xf borderId="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'                    // 8 teks
            . '<xf fontId="4" applyFont="1"/>'                                                                                     // 9 sub
            . '<xf numFmtId="164" fontId="5" fillId="4" borderId="1" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 10 rp_merah
            . '<xf numFmtId="164" fontId="3" fillId="5" borderId="2" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' // 11 total
            . '<xf fontId="6" applyFont="1" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf>'                         // 12 catatan
            . '<xf numFmtId="3" borderId="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>' // 13 angka
            . '<xf fontId="5" fillId="4" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf>' // 14 teks_merah
            . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}
