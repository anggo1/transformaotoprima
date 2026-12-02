<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Laporan Stock Opname (sistem baru: tbl_wh_so + tbl_wh_so_detail).
 *  - ringkasan per dokumen: progres hitung, akurasi item & nilai, selisih lebih / kurang / neto
 *  - detail barang selisih lintas dokumen
 *  - analisis: per kategori, barang yang berulang selisih, selisih nilai terbesar
 *  - arsip opname lama (tbl_wh_opname) hanya untuk dibaca
 * Selisih = fisik − stok snapshot (stok sistem saat penghitungan dimulai); nilai = selisih × harga snapshot.
 */
class Mod_lapopname extends CI_Model
{
    const EPS = 0.0005;

    public function siap() { return $this->db->table_exists('tbl_wh_so') && $this->db->table_exists('tbl_wh_so_detail'); }

    /** WHERE untuk header; $f: dari, sampai, lokasi, status, id */
    private function where_h(array $f, $a = 'h')
    {
        $w = array(); $p = array();
        if ( ! empty($f['id'])) { $w[] = "$a.id = ?"; $p[] = (int) $f['id']; }
        else {
            $w[] = "$a.tgl BETWEEN ? AND ?"; $p[] = $f['dari']; $p[] = $f['sampai'];
            if ( ! empty($f['lokasi'])) { $w[] = "$a.lokasi = ?"; $p[] = $f['lokasi']; }
            if ( ! empty($f['status'])) {
                if ($f['status'] === 'AKTIF') $w[] = "$a.status <> 'BATAL'";
                else { $w[] = "$a.status = ?"; $p[] = $f['status']; }
            }
        }
        return array(implode(' AND ', $w), $p);
    }

    private static function agregat($d = 'd')
    {
        $e = self::EPS;
        return "COUNT($d.id) AS item,
            SUM($d.fisik IS NOT NULL) AS dihitung,
            SUM($d.fisik IS NOT NULL AND ABS($d.fisik - $d.stok_snapshot) < $e) AS cocok,
            SUM($d.fisik IS NOT NULL AND ABS($d.fisik - $d.stok_snapshot) >= $e) AS selisih,
            SUM($d.hitung2 IS NOT NULL) AS hitung_ulang,
            SUM(CASE WHEN $d.fisik > $d.stok_snapshot THEN $d.fisik - $d.stok_snapshot ELSE 0 END) AS qty_lebih,
            SUM(CASE WHEN $d.fisik < $d.stok_snapshot THEN $d.fisik - $d.stok_snapshot ELSE 0 END) AS qty_kurang,
            SUM(CASE WHEN $d.fisik > $d.stok_snapshot THEN ($d.fisik - $d.stok_snapshot) * $d.harga ELSE 0 END) AS nilai_lebih,
            SUM(CASE WHEN $d.fisik < $d.stok_snapshot THEN ($d.fisik - $d.stok_snapshot) * $d.harga ELSE 0 END) AS nilai_kurang,
            SUM(CASE WHEN $d.fisik IS NOT NULL THEN $d.stok_snapshot * $d.harga ELSE 0 END) AS nilai_buku,
            SUM(CASE WHEN $d.fisik IS NOT NULL THEN $d.fisik * $d.harga ELSE 0 END) AS nilai_fisik";
    }

    /** lengkapi persen akurasi */
    private static function hitung($r)
    {
        foreach (array('item', 'dihitung', 'cocok', 'selisih', 'hitung_ulang', 'dokumen') as $k) if (isset($r->$k)) $r->$k = (int) $r->$k;
        foreach (array('qty_lebih', 'qty_kurang', 'nilai_lebih', 'nilai_kurang', 'nilai_buku', 'nilai_fisik') as $k) $r->$k = (float) $r->$k;
        $r->nilai_neto = $r->nilai_lebih + $r->nilai_kurang;
        $r->progres = $r->item ? round($r->dihitung / $r->item * 100, 1) : 0;
        $r->akurasi_item = $r->dihitung ? round($r->cocok / $r->dihitung * 100, 1) : null;
        $kotor = $r->nilai_lebih - $r->nilai_kurang; // nilai absolut selisih
        $r->akurasi_nilai = $r->nilai_buku > 0 ? round(max(0, 100 - $kotor / $r->nilai_buku * 100), 1) : null;
        return $r;
    }

    /** daftar dokumen + metrik */
    public function dokumen(array $f)
    {
        list($w, $p) = $this->where_h($f);
        $rows = $this->db->query("SELECT h.*, " . self::agregat() . " FROM tbl_wh_so h LEFT JOIN tbl_wh_so_detail d ON d.id_so = h.id
            WHERE $w GROUP BY h.id ORDER BY h.tgl DESC, h.id DESC", $p)->result();
        foreach ($rows as $r) self::hitung($r);
        return $rows;
    }

    /** total semua dokumen sesuai filter (BATAL tidak dihitung) */
    public function total(array $f)
    {
        list($w, $p) = $this->where_h($f);
        $r = $this->db->query("SELECT COUNT(DISTINCT h.id) AS dokumen, " . self::agregat() . "
            FROM tbl_wh_so h LEFT JOIN tbl_wh_so_detail d ON d.id_so = h.id WHERE $w AND h.status <> 'BATAL'", $p)->row();
        $r->disetujui = (int) $this->db->query("SELECT COUNT(*) n FROM tbl_wh_so h WHERE $w AND h.status = 'DISETUJUI'", $p)->row('n');
        return self::hitung($r);
    }

    /**
     * detail barang. $f tambahan: tampil (selisih|semua|belum|ulang), kategori, q, urut (nilai|qty|rak), batas
     */
    public function barang(array $f)
    {
        list($w, $p) = $this->where_h($f);
        $e = self::EPS;
        $t = isset($f['tampil']) ? $f['tampil'] : 'selisih';
        if ($t === 'selisih') $w .= " AND d.fisik IS NOT NULL AND ABS(d.fisik - d.stok_snapshot) >= $e";
        elseif ($t === 'lebih') $w .= " AND d.fisik > d.stok_snapshot + $e";
        elseif ($t === 'kurang') $w .= " AND d.fisik < d.stok_snapshot - $e";
        elseif ($t === 'belum') $w .= ' AND d.fisik IS NULL';
        elseif ($t === 'ulang') $w .= ' AND d.hitung2 IS NOT NULL';
        if ( ! empty($f['kategori'])) { $w .= ' AND d.kategori = ?'; $p[] = $f['kategori']; }
        if ( ! empty($f['q'])) { $w .= ' AND (d.no_part LIKE ? OR d.nama_part LIKE ? OR d.rak LIKE ?)'; $q = '%' . $f['q'] . '%'; array_push($p, $q, $q, $q); }
        $urut = array('nilai' => 'ABS((IFNULL(d.fisik, d.stok_snapshot) - d.stok_snapshot) * d.harga) DESC', 'qty' => 'ABS(IFNULL(d.fisik, d.stok_snapshot) - d.stok_snapshot) DESC',
            'rak' => 'h.tgl DESC, d.rak, d.no_part', 'part' => 'd.no_part, h.tgl DESC');
        $o = isset($urut[isset($f['urut']) ? $f['urut'] : '']) ? $urut[$f['urut']] : $urut['nilai'];
        $batas = isset($f['batas']) ? (int) $f['batas'] : 2000;
        $total = (int) $this->db->query("SELECT COUNT(*) n FROM tbl_wh_so_detail d JOIN tbl_wh_so h ON h.id = d.id_so WHERE $w", $p)->row('n');
        $rows = $this->db->query("SELECT h.no_so, h.tgl, h.lokasi, h.status, d.*, (d.fisik - d.stok_snapshot) AS sel, (d.fisik - d.stok_snapshot) * d.harga AS nilai
            FROM tbl_wh_so_detail d JOIN tbl_wh_so h ON h.id = d.id_so WHERE $w ORDER BY $o LIMIT " . max(1, $batas), $p)->result();
        return array($total, $rows);
    }

    public function per_kategori(array $f)
    {
        list($w, $p) = $this->where_h($f);
        $rows = $this->db->query("SELECT IF(d.kategori = '', '(tanpa kategori)', d.kategori) AS kategori, " . self::agregat() . "
            FROM tbl_wh_so_detail d JOIN tbl_wh_so h ON h.id = d.id_so WHERE $w AND h.status <> 'BATAL' GROUP BY 1 ORDER BY (SUM(CASE WHEN d.fisik IS NOT NULL THEN ABS(d.fisik - d.stok_snapshot) * d.harga ELSE 0 END)) DESC", $p)->result();
        foreach ($rows as $r) self::hitung($r);
        return $rows;
    }

    public function per_rak(array $f)
    {
        list($w, $p) = $this->where_h($f);
        $rows = $this->db->query("SELECT h.lokasi, IF(d.rak = '', '(tanpa rak)', LEFT(d.rak, 3)) AS rak, " . self::agregat() . "
            FROM tbl_wh_so_detail d JOIN tbl_wh_so h ON h.id = d.id_so WHERE $w AND h.status <> 'BATAL' GROUP BY 1, 2
            HAVING selisih > 0 ORDER BY (SUM(d.fisik IS NOT NULL AND ABS(d.fisik - d.stok_snapshot) >= " . self::EPS . ") / GREATEST(SUM(d.fisik IS NOT NULL), 1)) DESC LIMIT 15", $p)->result();
        foreach ($rows as $r) self::hitung($r);
        return $rows;
    }

    /** barang yang selisih di lebih dari satu dokumen (masalah berulang) */
    public function berulang(array $f, $min = 2)
    {
        list($w, $p) = $this->where_h($f);
        $e = self::EPS;
        return $this->db->query("SELECT d.no_part, MAX(d.nama_part) AS nama_part, MAX(d.kategori) AS kategori, COUNT(DISTINCT h.id) AS dok_dihitung,
                COUNT(DISTINCT CASE WHEN ABS(d.fisik - d.stok_snapshot) >= $e THEN h.id END) AS dok_selisih,
                SUM(d.fisik - d.stok_snapshot) AS qty_neto, SUM((d.fisik - d.stok_snapshot) * d.harga) AS nilai_neto,
                SUM(ABS(d.fisik - d.stok_snapshot) * d.harga) AS nilai_abs, GROUP_CONCAT(DISTINCT h.no_so ORDER BY h.tgl SEPARATOR ', ') AS dokumen
            FROM tbl_wh_so_detail d JOIN tbl_wh_so h ON h.id = d.id_so
            WHERE $w AND h.status <> 'BATAL' AND d.fisik IS NOT NULL GROUP BY d.no_part
            HAVING dok_selisih >= ? ORDER BY dok_selisih DESC, nilai_abs DESC LIMIT 100", array_merge($p, array((int) $min)))->result();
    }

    /** arsip opname lama (menu Stock Opname lama) — hanya dibaca */
    public function arsip_lama(array $f)
    {
        if ( ! $this->db->table_exists('tbl_wh_opname')) return null;
        return $this->db->query("SELECT o.id_opname, MIN(o.tgl_opname) AS tgl_opname, GROUP_CONCAT(DISTINCT NULLIF(o.kelompok, '') SEPARATOR ', ') AS kelompok,
                MAX(o.keterangan) AS keterangan, MAX(o.status) AS status, MAX(o.pembuat) AS pembuat,
                (SELECT COUNT(*) FROM tbl_wh_detail_opname d WHERE d.id_opname = o.id_opname) AS item,
                (SELECT SUM(d.stok_fisik <> CAST(d.stok_lama AS DECIMAL(14,3))) FROM tbl_wh_detail_opname d WHERE d.id_opname = o.id_opname) AS selisih
            FROM tbl_wh_opname o WHERE o.tgl_opname BETWEEN ? AND ? GROUP BY o.id_opname ORDER BY tgl_opname DESC", array($f['dari'], $f['sampai']))->result();
    }

    public function arsip_detail($id)
    {
        return $this->db->query("SELECT d.*, CAST(d.stok_fisik AS DECIMAL(14,3)) - CAST(d.stok_lama AS DECIMAL(14,3)) AS sel FROM tbl_wh_detail_opname d
            WHERE d.id_opname = ? ORDER BY ABS(CAST(d.stok_fisik AS DECIMAL(14,3)) - CAST(d.stok_lama AS DECIMAL(14,3))) DESC, d.no_part LIMIT 3000", array((string) $id))->result();
    }

    public function kategori_ada()
    {
        return $this->db->query("SELECT DISTINCT kategori FROM tbl_wh_so_detail WHERE kategori <> '' ORDER BY kategori")->result();
    }
}
