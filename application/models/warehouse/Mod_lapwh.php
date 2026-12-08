<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mesin laporan gudang (v14) — dipakai 8 report:
 *   po, part_order, po_masuk, penawaran, perbarang, penerimaan, pengeluaran, retur
 * Setiap report: baris dokumen (atau barang), kartu ringkasan, rekap, detail item.
 * Angka terima / kirim dihitung dari transaksi sebenarnya (part masuk, part keluar PO),
 * bukan dari kolom jml_masuk yang tidak selalu ter-update.
 */
class Mod_lapwh extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('warehouse/Mod_lapgudang');
    }

    /* ======================== util ======================== */
    private static function n($v)
    {
        if ($v === null || $v === '') return 0.0;
        if (is_numeric($v)) return (float) $v;
        $v = str_replace(array(' ', ','), '', (string) $v);
        return is_numeric($v) ? (float) $v : 0.0;
    }
    private static function lok($s) { return Mod_lapgudang::lok($s); }
    private static function cocok($q, array $teks)
    {
        if ($q === '') return true;
        return stripos(implode(' | ', $teks), $q) !== false;
    }
    private function ada($t) { return $this->db->table_exists($t); }

    private function supplier()
    {
        static $s = null;
        if ($s === null) { $s = array(); if ($this->ada('tbl_wh_supplier')) foreach ($this->db->select('kode_sup, nama_sup')->get('tbl_wh_supplier')->result() as $r) $s[trim($r->kode_sup)] = $r->nama_sup; }
        return $s;
    }
    private function customer()
    {
        static $c = null;
        if ($c === null) { $c = array(); foreach ($this->db->select('kode_cus, nama_cus, kelompok')->get('tbl_customer')->result() as $r) $c[trim($r->kode_cus)] = $r; }
        return $c;
    }
    public function kontak_list($rep)
    {
        if (in_array($rep, array('po', 'part_order', 'penerimaan', 'retur'), true)) { $o = array(); foreach ($this->supplier() as $k => $v) $o[] = array($k, $v); return $o; }
        if (in_array($rep, array('po_masuk', 'penawaran'), true)) { $o = array(); foreach ($this->customer() as $k => $v) $o[] = array($k, $v->nama_cus); usort($o, function ($a, $b) { return strcmp($a[1], $b[1]); }); return $o; }
        return array();
    }

    /** status pemenuhan: Belum / Sebagian / Lengkap */
    private static function status_penuh($qty, $done)
    {
        if ($qty <= 0) return 'Kosong';
        if ($done <= 0.0005) return 'Belum';
        return $done + 0.0005 >= $qty ? 'Lengkap' : 'Sebagian';
    }

    /** qty diterima per [no PO][no_part] dari part masuk */
    private function diterima_per_po()
    {
        $o = array();
        $q = $this->db->query("SELECT TRIM(h.no_po) AS po, TRIM(d.no_part) AS part, SUM(d.jumlah) AS q, MAX(h.tgl_masuk) AS tgl
            FROM tbl_wh_detail_part_masuk d JOIN tbl_wh_part_masuk h ON h.id_masuk = d.id_masuk
            WHERE TRIM(h.no_po) <> '' AND (h.part_return IS NULL OR h.part_return <> 'Y') GROUP BY TRIM(h.no_po), TRIM(d.no_part)")->result();
        foreach ($q as $r) foreach (array_unique(array($r->po, strtok($r->po, '/'))) as $k) {
            // nomor PO bisa tersimpan lengkap (26-0800002/PO/08/2026) atau hanya id-nya (26-0800002)
            $o[$k][$r->part] = (isset($o[$k][$r->part]) && $k !== $r->po ? $o[$k][$r->part] : 0) + (float) $r->q;
            $o[$k]['__tgl'] = max(isset($o[$k]['__tgl']) ? $o[$k]['__tgl'] : '', $r->tgl);
        }
        return $o;
    }

    /* ==================== PO ke supplier (List PO & Part Order) ==================== */
    private function order_supplier($rep, array $f)
    {
        $c = $rep === 'po'
            ? array('h' => 'tbl_wh_po', 'd' => 'tbl_wh_detail_po', 'id' => 'id_po', 'no' => 'kode_po', 'tgl' => 'tgl_po', 'ket2' => 'kode_pesan')
            : array('h' => 'tbl_wh_part_order', 'd' => 'tbl_wh_detail_part_order', 'id' => 'id_part_order', 'no' => 'kode_part_order', 'tgl' => 'tgl_part_order', 'ket2' => 'ket_pesan');
        if ( ! $this->ada($c['h'])) return array();
        $H = $this->db->where($c['tgl'] . ' >=', $f['dari'])->where($c['tgl'] . ' <=', $f['sampai'])->order_by($c['tgl'], 'DESC')->get($c['h'])->result();
        if ( ! $H) return array();
        $ids = array(); foreach ($H as $h) $ids[] = $h->{$c['id']};
        $D = array();
        foreach ($this->db->where_in($c['id'], $ids)->get($c['d'])->result() as $d) $D[$d->{$c['id']}][] = $d;
        $T = $this->diterima_per_po(); $S = $this->supplier(); $hari = strtotime(date('Y-m-d'));
        $out = array();
        foreach ($H as $h) {
            $no = trim($h->{$c['no']}); if ( ! isset($T[$no]) && isset($T[trim($h->{$c['id']})])) $no = trim($h->{$c['id']}); $item = 0; $qty = 0; $ter = 0; $nilai = 0; $nterima = 0; $bo = 0; $lokD = '';
            foreach (isset($D[$h->{$c['id']}]) ? $D[$h->{$c['id']}] : array() as $d) {
                $q = self::n($d->jumlah); if ($q <= 0) continue;
                $hrg = self::n($d->harga); $t = isset($T[$no][trim($d->no_part)]) ? $T[$no][trim($d->no_part)] : 0;
                $t = max($t, self::n($d->jml_masuk)); $t = min($t, $q);
                $item++; $qty += $q; $ter += $t; $nilai += self::n($d->total_harga) ?: $q * $hrg; $nterima += $t * $hrg;
                if (isset($d->bo) && $d->bo === 'Y') $bo++;
                if ( ! $lokD && isset($d->lokasi)) $lokD = $d->lokasi;
            }
            $lok = self::lok(isset($h->lokasi) ? ($h->lokasi ?: $lokD) : $lokD);
            if ($f['lokasi'] !== '' && $lok !== $f['lokasi']) continue;
            $sup = trim((string) $h->supplier);
            if ($f['kontak'] !== '' && $sup !== $f['kontak']) continue;
            $st = self::status_penuh($qty, $ter);
            if ($f['status'] !== '' && $f['status'] !== $st && ! ($f['status'] === 'Terbuka' && in_array($st, array('Belum', 'Sebagian'), true))) continue;
            $nama = isset($S[$sup]) ? $S[$sup] : $sup;
            if ( ! self::cocok($f['q'], array($no, $nama, $h->keterangan, $h->{$c['ket2']}, $h->user))) continue;
            $g = self::n($h->grand_total);
            $out[] = array('id' => $h->{$c['id']}, 'no' => $no, 'tgl' => $h->{$c['tgl']}, 'kontak' => $nama, 'kode_kontak' => $sup, 'lokasi' => $lok,
                'pesan' => (string) $h->{$c['ket2']}, 'item' => $item, 'qty' => $qty, 'diterima' => $ter, 'sisa' => max(0, $qty - $ter),
                'nilai' => $g > 0 ? $g : $nilai, 'nilai_sisa' => max(0, $nilai - $nterima), 'persen' => $qty > 0 ? round($ter / $qty * 100, 1) : 0, 'status' => $st,
                'umur' => in_array($st, array('Belum', 'Sebagian'), true) && $h->{$c['tgl']} ? (int) floor(($hari - strtotime($h->{$c['tgl']})) / 86400) : null,
                'terima_akhir' => isset($T[$no]['__tgl']) ? $T[$no]['__tgl'] : '', 'bo' => $bo, 'pembuat' => (string) $h->user, 'keterangan' => trim($h->keterangan . ' ' . $h->keterangan2),
                'cek' => $item === 0 ? 'Tanpa item / qty 0' : ($g <= 0 && $nilai <= 0 ? 'Nilai 0' : ''));
        }
        return $out;
    }

    private function order_supplier_detail($rep, $id)
    {
        $c = $rep === 'po' ? array('h' => 'tbl_wh_po', 'd' => 'tbl_wh_detail_po', 'id' => 'id_po', 'no' => 'kode_po') : array('h' => 'tbl_wh_part_order', 'd' => 'tbl_wh_detail_part_order', 'id' => 'id_part_order', 'no' => 'kode_part_order');
        $h = $this->db->get_where($c['h'], array($c['id'] => $id))->row(); if ( ! $h) return array();
        $T = $this->diterima_per_po(); $no = trim($h->{$c['no']}); $o = array();
        foreach ($this->db->get_where($c['d'], array($c['id'] => $id))->result() as $d) {
            $q = self::n($d->jumlah); $t = min($q, max(isset($T[$no][trim($d->no_part)]) ? $T[$no][trim($d->no_part)] : 0, self::n($d->jml_masuk)));
            $o[] = array('no_part' => $d->no_part, 'nama_part' => $d->nama_part, 'satuan' => $d->satuan, 'qty' => $q, 'harga' => self::n($d->harga), 'diskon' => self::n($d->diskon),
                'total' => self::n($d->total_harga), 'diterima' => $t, 'sisa' => max(0, $q - $t), 'status' => self::status_penuh($q, $t),
                'ket' => trim((isset($d->bo) && $d->bo === 'Y' ? 'BO · ' : '') . (isset($d->remark) ? $d->remark : '') . (isset($d->lokasi) && $d->lokasi ? ' · ' . $d->lokasi : ''), ' ·'));
        }
        return $o;
    }

    /* ==================== PO Masuk (dari customer) ==================== */
    private function po_masuk(array $f, $id = null)
    {
        if ( ! $this->ada('tbl_wh_po_masuk')) return array();
        $kirim = array();
        if ($this->ada('tbl_wh_detail_part_keluar_po'))
            foreach ($this->db->query('SELECT id_po_masuk, TRIM(no_part) p, SUM(jumlah) q, MAX(tgl_keluar) t FROM tbl_wh_detail_part_keluar_po GROUP BY id_po_masuk, TRIM(no_part)')->result() as $r) {
                $kirim[$r->id_po_masuk][$r->p] = (float) $r->q; $kirim[$r->id_po_masuk]['__tgl'] = max(isset($kirim[$r->id_po_masuk]['__tgl']) ? $kirim[$r->id_po_masuk]['__tgl'] : '', $r->t);
            }
        if ($id !== null) {
            $o = array();
            foreach ($this->db->get_where('tbl_wh_detail_po_masuk', array('id_po_masuk' => $id))->result() as $d) {
                $q = self::n($d->jumlah); $t = min($q, max(isset($kirim[$id][trim($d->no_part)]) ? $kirim[$id][trim($d->no_part)] : 0, self::n($d->jml_masuk)));
                $o[] = array('no_part' => $d->no_part, 'nama_part' => $d->nama_part, 'satuan' => $d->satuan, 'qty' => $q, 'harga' => self::n($d->harga), 'diskon' => self::n($d->diskon),
                    'total' => self::n($d->total_harga), 'diterima' => $t, 'sisa' => max(0, $q - $t), 'status' => self::status_penuh($q, $t), 'ket' => (string) $d->remark);
            }
            return $o;
        }
        $H = $this->db->where('tgl_po >=', $f['dari'])->where('tgl_po <=', $f['sampai'])->order_by('tgl_po', 'DESC')->get('tbl_wh_po_masuk')->result();
        if ( ! $H) return array();
        $ids = array(); foreach ($H as $h) $ids[] = $h->id_po_masuk;
        $D = array(); foreach ($this->db->where_in('id_po_masuk', $ids)->get('tbl_wh_detail_po_masuk')->result() as $d) $D[$d->id_po_masuk][] = $d;
        $C = $this->customer(); $hari = strtotime(date('Y-m-d')); $out = array();
        foreach ($H as $h) {
            $item = 0; $qty = 0; $ter = 0; $nilai = 0; $nk = 0;
            foreach (isset($D[$h->id_po_masuk]) ? $D[$h->id_po_masuk] : array() as $d) {
                $q = self::n($d->jumlah); if ($q <= 0) continue;
                $t = min($q, max(isset($kirim[$h->id_po_masuk][trim($d->no_part)]) ? $kirim[$h->id_po_masuk][trim($d->no_part)] : 0, self::n($d->jml_masuk)));
                $item++; $qty += $q; $ter += $t; $nilai += self::n($d->total_harga) ?: $q * self::n($d->harga); $nk += $t * self::n($d->harga);
            }
            $cus = trim((string) $h->customer);
            if ($f['kontak'] !== '' && $cus !== $f['kontak']) continue;
            $st = self::status_penuh($qty, $ter);
            if ($f['status'] !== '' && $f['status'] !== $st && ! ($f['status'] === 'Terbuka' && in_array($st, array('Belum', 'Sebagian'), true))) continue;
            $nama = isset($C[$cus]) ? $C[$cus]->nama_cus : $cus;
            if ( ! self::cocok($f['q'], array($h->kode_po, $nama, $h->kode_pesan, $h->keterangan, $h->user))) continue;
            $g = self::n($h->grand_total);
            $out[] = array('id' => $h->id_po_masuk, 'no' => $h->kode_po, 'tgl' => $h->tgl_po, 'kontak' => $nama, 'kode_kontak' => $cus, 'kelompok' => isset($C[$cus]) ? $C[$cus]->kelompok : '',
                'pesan' => (string) $h->kode_pesan, 'item' => $item, 'qty' => $qty, 'diterima' => $ter, 'sisa' => max(0, $qty - $ter), 'nilai' => $g > 0 ? $g : $nilai,
                'nilai_sisa' => max(0, $nilai - $nk), 'persen' => $qty > 0 ? round($ter / $qty * 100, 1) : 0, 'status' => $st,
                'umur' => in_array($st, array('Belum', 'Sebagian'), true) ? (int) floor(($hari - strtotime($h->tgl_po)) / 86400) : null,
                'terima_akhir' => isset($kirim[$h->id_po_masuk]['__tgl']) ? $kirim[$h->id_po_masuk]['__tgl'] : '', 'pembuat' => (string) $h->user,
                'keterangan' => trim($h->keterangan . ' ' . $h->keterangan2), 'cek' => $item === 0 ? 'Tanpa item / qty 0' : ($cus === '' ? 'Tanpa customer' : ''));
        }
        return $out;
    }

    /* ==================== Penawaran ==================== */
    private function penawaran(array $f)
    {
        if ( ! $this->ada('tbl_wh_estimasi_penawaran')) return array();
        $H = $this->db->where('tgl_estimasi_penawaran >=', $f['dari'])->where('tgl_estimasi_penawaran <=', $f['sampai'])->order_by('tgl_estimasi_penawaran', 'DESC')->get('tbl_wh_estimasi_penawaran')->result();
        if ( ! $H) return array();
        $ids = array(); foreach ($H as $h) $ids[] = $h->id_estimasi_penawaran;
        $D = array();
        foreach ($this->db->query('SELECT id_estimasi_penawaran i, COUNT(*) item, SUM(jumlah) qty, SUM(total_harga) total, SUM(IFNULL(total_diskon,0)) diskon, SUM(jumlah * harga) bruto
            FROM tbl_wh_detail_estimasi_penawaran WHERE id_estimasi_penawaran IN ? GROUP BY id_estimasi_penawaran', array($ids))->result() as $d) $D[$d->i] = $d;
        $C = $this->customer(); $out = array();
        foreach ($H as $h) {
            $cus = trim((string) $h->id_customer);
            if ($f['kontak'] !== '' && $cus !== $f['kontak']) continue;
            $d = isset($D[$h->id_estimasi_penawaran]) ? $D[$h->id_estimasi_penawaran] : null;
            $st = trim((string) $h->no_invoice) !== '' ? 'Invoice' : (trim((string) $h->no_do) !== '' ? 'DO / dikirim' : 'Penawaran');
            if ($f['status'] !== '' && $f['status'] !== $st) continue;
            $nama = isset($C[$cus]) ? $C[$cus]->nama_cus : ($cus === '' ? '(tanpa customer)' : $cus);
            if ( ! self::cocok($f['q'], array($h->kode_estimasi_penawaran, $nama, $h->no_reg, $h->no_vin, $h->no_invoice, $h->no_do, $h->keterangan, $h->user))) continue;
            $g = self::n($h->grand_total); $bruto = $d ? (float) $d->bruto : 0; $nilai = $d ? (float) $d->total : 0;
            $out[] = array('id' => $h->id_estimasi_penawaran, 'no' => $h->kode_estimasi_penawaran, 'tgl' => $h->tgl_estimasi_penawaran, 'kontak' => $nama, 'kode_kontak' => $cus,
                'kelompok' => isset($C[$cus]) ? $C[$cus]->kelompok : '', 'ref' => trim(implode(' · ', array_filter(array($h->no_reg, $h->no_vin)))),
                'item' => $d ? (int) $d->item : 0, 'qty' => $d ? (float) $d->qty : 0, 'bruto' => $bruto, 'diskon' => max(0, $bruto - $nilai), 'nilai' => $nilai,
                'ppn' => self::n($h->t_ppn), 'grand' => $g, 'status' => $st, 'dokumen' => trim(implode(' · ', array_filter(array($h->no_do ? 'DO ' . $h->no_do : '', $h->no_invoice ? 'Inv ' . $h->no_invoice : '', $h->no_kwitansi ? 'Kw ' . $h->no_kwitansi : '')))),
                'pembuat' => (string) $h->user, 'keterangan' => trim($h->keterangan . ' ' . $h->keterangan2),
                'cek' => $cus === '' ? 'Tanpa customer' : ( ! $d ? 'Tanpa item' : ($g <= 0 && $nilai <= 0 ? 'Nilai 0' : '')));
        }
        return $out;
    }

    private function penawaran_detail($id)
    {
        $o = array();
        foreach ($this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_estimasi_penawaran' => $id))->result() as $d)
            $o[] = array('no_part' => $d->no_part, 'nama_part' => $d->nama_part, 'satuan' => $d->satuan, 'qty' => self::n($d->jumlah), 'harga' => self::n($d->harga),
                'diskon' => self::n($d->diskon), 'total' => self::n($d->total_harga), 'diterima' => null, 'sisa' => null, 'status' => '',
                'ket' => trim(($d->diskon_sumber ? 'Diskon ' . $d->diskon_sumber : '') . ($d->remark ? ' · ' . $d->remark : ''), ' ·'));
        return $o;
    }

    /* ==================== Penerimaan / Retur (part masuk) ==================== */
    private function masuk(array $f, $retur)
    {
        $H = $this->db->where('tgl_masuk >=', $f['dari'])->where('tgl_masuk <=', $f['sampai'])->order_by('tgl_masuk', 'DESC')->get('tbl_wh_part_masuk')->result();
        if ( ! $H) return array();
        $ids = array(); foreach ($H as $h) $ids[] = $h->id_masuk;
        $D = array();
        foreach ($this->db->where_in('id_masuk', $ids)->get('tbl_wh_detail_part_masuk')->result() as $d) $D[$d->id_masuk][] = $d;
        $S = $this->supplier(); $out = array();
        foreach ($H as $h) {
            $rows = isset($D[$h->id_masuk]) ? $D[$h->id_masuk] : array();
            $isRet = $h->part_return === 'Y'; foreach ($rows as $d) if ($d->part_return === 'Y') $isRet = true;
            if ($retur !== $isRet) continue;
            $item = 0; $qty = 0; $nilai = 0; $nol = 0; $tanpaHarga = 0; $lokD = '';
            foreach ($rows as $d) {
                $q = self::n($d->jumlah); $p = self::n($d->hrg_part); $item++;
                if ($q <= 0) $nol++; if ($p <= 0) $tanpaHarga++;
                $qty += $q; $nilai += $q * $p; if ( ! $lokD) $lokD = $d->lokasi;
            }
            $lok = self::lok($h->lokasi ?: $lokD);
            if ($f['lokasi'] !== '' && $lok !== $f['lokasi']) continue;
            $sup = trim((string) $h->kode_sup);
            if ($f['kontak'] !== '' && $sup !== $f['kontak']) continue;
            $jenis = ($h->status_po === 'Y' || trim((string) $h->no_po) !== '') ? 'Dengan PO' : 'Non-PO';
            if ($f['status'] !== '' && $f['status'] !== $jenis) continue;
            $nama = trim((string) $h->nama_supplier) ?: (isset($S[$sup]) ? $S[$sup] : '');
            if ( ! self::cocok($f['q'], array($h->id_masuk, $nama, $h->no_po, $h->no_sj_sup, $h->no_inv_sup, $h->keterangan, $h->tujuan, $h->user))) continue;
            $cek = array();
            if ( ! $item) $cek[] = 'Tanpa item'; if ($nol) $cek[] = $nol . ' item qty 0'; if ($tanpaHarga) $cek[] = $tanpaHarga . ' item tanpa harga';
            if ($nama === '') $cek[] = 'Tanpa supplier'; if ($jenis === 'Dengan PO' && ! preg_match('#/#', (string) $h->no_po)) $cek[] = 'No. PO tidak dikenali';
            $out[] = array('id' => $h->id_masuk, 'no' => $h->id_masuk, 'tgl' => $h->tgl_masuk, 'kontak' => $nama !== '' ? $nama : '(tanpa supplier)', 'kode_kontak' => $sup,
                'jenis' => $jenis, 'lokasi' => $lok, 'ref' => trim(implode(' · ', array_filter(array($h->no_po ? 'PO ' . $h->no_po : '', $h->no_sj_sup ? 'SJ ' . $h->no_sj_sup : '', $h->no_inv_sup ? 'Inv ' . $h->no_inv_sup : '')))),
                'item' => $item, 'qty' => $qty, 'nilai' => $nilai, 'pembuat' => (string) $h->user, 'keterangan' => trim($h->keterangan . ' ' . $h->tujuan), 'cek' => implode(', ', $cek));
        }
        return $out;
    }

    private function masuk_detail($id)
    {
        $o = array();
        foreach ($this->db->get_where('tbl_wh_detail_part_masuk', array('id_masuk' => $id))->result() as $d) {
            $q = self::n($d->jumlah); $p = self::n($d->hrg_part);
            $o[] = array('no_part' => $d->no_part, 'nama_part' => $d->nama_part, 'satuan' => $d->satuan, 'qty' => $q, 'harga' => $p, 'diskon' => 0, 'total' => $q * $p,
                'diterima' => null, 'sisa' => null, 'status' => '', 'ket' => trim(($d->lokasi ? $d->lokasi : '') . ($d->no_po ? ' · PO ' . $d->no_po : '') . ($q <= 0 ? ' · qty 0' : '') . ($p <= 0 ? ' · tanpa harga' : ''), ' ·'));
        }
        return $o;
    }

    /* ==================== Pengeluaran (umum/PK, PO customer, WO service) ==================== */
    private function keluar(array $f)
    {
        $out = array();
        // umum / PK / antar cabang
        $H = $this->db->where('tgl_keluar >=', $f['dari'])->where('tgl_keluar <=', $f['sampai'])->get('tbl_wh_part_keluar')->result();
        $D = array();
        if ($H) { $ids = array(); foreach ($H as $h) $ids[] = $h->id_keluar;
            foreach ($this->db->query('SELECT id_keluar, COUNT(*) item, SUM(jumlah) qty, SUM(jumlah * hrg_part) nilai, SUM(jumlah <= 0) nol, SUM(hrg_part <= 0) tanpa, MAX(lokasi) lok, MAX(nama_divisi) divisi FROM tbl_wh_detail_part_keluar WHERE id_keluar IN ? GROUP BY id_keluar', array($ids))->result() as $d) $D[$d->id_keluar] = $d; }
        foreach ($H as $h) {
            $d = isset($D[$h->id_keluar]) ? $D[$h->id_keluar] : null;
            $tuj = trim((string) $h->tujuan);
            $jenis = preg_match('/oper\s*stock|operstock|mutasi|antar/i', $tuj) ? 'Antar gudang' : ($h->no_pk ? 'PK / Body repair' : 'Umum / divisi');
            $sjKu = isset($h->no_sj) && trim((string) $h->no_sj) !== '' && $h->no_sj !== $h->id_keluar ? trim($h->no_sj) : '';
            $out[] = array('id' => 'KU:' . $h->id_keluar, 'no' => $h->id_keluar, 'tgl' => $h->tgl_keluar, 'jenis' => $jenis, 'kontak' => $tuj !== '' ? $tuj : '(tanpa tujuan)', 'sj' => $sjKu,
                'divisi' => (string) ($h->nama_divisi ?: ($d ? $d->divisi : '')), 'lokasi' => self::lok($h->lokasi ?: ($d ? $d->lok : '')),
                'ref' => trim(implode(' · ', array_filter(array($sjKu !== '' ? 'SJ ' . $sjKu : '', $h->no_pk ? 'PK ' . $h->no_pk : '', $h->no_body ? 'Body ' . $h->no_body : '', $h->no_spk ? 'SPK ' . $h->no_spk : '', $h->no_po_cus ? 'PO ' . $h->no_po_cus : '')))),
                'item' => $d ? (int) $d->item : 0, 'qty' => $d ? (float) $d->qty : 0, 'nilai' => $d ? (float) $d->nilai : 0, 'pembuat' => (string) $h->user, 'keterangan' => (string) $h->keterangan,
                'cek' => implode(', ', array_filter(array( ! $d ? 'Tanpa item' : '', $d && $d->nol ? $d->nol . ' item qty 0' : '', $d && $d->tanpa ? $d->tanpa . ' item tanpa harga' : '', $tuj === '' || preg_match('/^test$/i', $tuj) ? 'Tujuan kosong / test' : ''))));
        }
        // PO customer
        if ($this->ada('tbl_wh_detail_part_keluar_po')) {
            foreach ($this->db->query('SELECT d.kode_keluar, MIN(d.tgl_keluar) tgl, COUNT(*) item, SUM(d.jumlah) qty, SUM(d.jumlah * d.harga) nilai, MAX(d.lokasi) lok, MAX(h.nama_cus) cus, MAX(h.kode_cus) kc, MAX(h.kode_po) po, MAX(h.no_sj) sj, MAX(h.pengguna) u, MAX(h.keterangan) ket
                FROM tbl_wh_detail_part_keluar_po d LEFT JOIN tbl_wh_part_keluar_po h ON h.kode_keluar = d.kode_keluar WHERE d.tgl_keluar BETWEEN ? AND ? GROUP BY d.kode_keluar', array($f['dari'], $f['sampai']))->result() as $r)
                $out[] = array('id' => 'KPO:' . $r->kode_keluar, 'no' => $r->kode_keluar, 'tgl' => $r->tgl, 'jenis' => 'PO customer', 'kontak' => $r->cus ?: $r->kc, 'divisi' => '', 'lokasi' => self::lok($r->lok), 'sj' => (string) $r->sj,
                    'ref' => trim(implode(' · ', array_filter(array($r->po ? 'PO ' . $r->po : '', $r->sj ? 'SJ ' . $r->sj : '')))), 'item' => (int) $r->item, 'qty' => (float) $r->qty, 'nilai' => (float) $r->nilai,
                    'pembuat' => (string) $r->u, 'keterangan' => (string) $r->ket, 'cek' => '');
        }
        // WO service
        if ($this->ada('tbl_wh_detail_part_keluar_service')) {
            $cusWo = array();
            if ($this->ada('tbl_after_sales')) foreach ($this->db->query('SELECT wo_no, MAX(customer_name) n FROM tbl_after_sales GROUP BY wo_no')->result() as $r) $cusWo[$r->wo_no] = $r->n;
            $hdWo = array();
            if ($this->ada('tbl_wh_part_keluar_service')) foreach ($this->db->query('SELECT kode_keluar, MAX(no_sj) sj, MAX(pengguna) u FROM tbl_wh_part_keluar_service GROUP BY kode_keluar')->result() as $x) $hdWo[$x->kode_keluar] = $x;
            foreach ($this->db->query("SELECT kode_keluar, MIN(tgl_keluar) tgl, MAX(wo_no) wo, COUNT(*) item, SUM(IF(jml_keluar > 0, jml_keluar, jumlah)) qty, SUM(IF(jml_keluar > 0, jml_keluar, jumlah) * harga) nilai, MAX(lokasi) lok
                FROM tbl_wh_detail_part_keluar_service WHERE tgl_keluar BETWEEN ? AND ? GROUP BY kode_keluar", array($f['dari'], $f['sampai']))->result() as $r) {
                $sjW = isset($hdWo[$r->kode_keluar]) ? trim((string) $hdWo[$r->kode_keluar]->sj) : '';
                $out[] = array('id' => 'KWO:' . $r->kode_keluar, 'no' => $r->kode_keluar, 'tgl' => $r->tgl, 'jenis' => 'WO service', 'kontak' => isset($cusWo[$r->wo]) ? $cusWo[$r->wo] : 'WO ' . $r->wo, 'divisi' => 'After Sales',
                    'lokasi' => self::lok($r->lok), 'sj' => $sjW, 'ref' => trim('WO ' . $r->wo . ($sjW !== '' ? ' · SJ ' . $sjW : '')), 'item' => (int) $r->item, 'qty' => (float) $r->qty, 'nilai' => (float) $r->nilai,
                    'pembuat' => isset($hdWo[$r->kode_keluar]) ? (string) $hdWo[$r->kode_keluar]->u : '', 'keterangan' => '', 'cek' => '');
            }
        }
        $o = array();
        foreach ($out as $r) {
            if ($f['lokasi'] !== '' && $r['lokasi'] !== $f['lokasi']) continue;
            if ($f['status'] !== '' && $r['jenis'] !== $f['status']) continue;
            if ( ! self::cocok($f['q'], array($r['no'], $r['kontak'], $r['ref'], $r['divisi'], $r['keterangan'], $r['pembuat'], $r['sj'] ?? ''))) continue;
            $o[] = $r;
        }
        usort($o, function ($a, $b) { return strcmp($b['tgl'] . $b['no'], $a['tgl'] . $a['no']); });
        return $o;
    }

    private function keluar_detail($id)
    {
        list($j, $no) = array_pad(explode(':', $id, 2), 2, '');
        $o = array();
        if ($j === 'KU') foreach ($this->db->get_where('tbl_wh_detail_part_keluar', array('id_keluar' => $no))->result() as $d) {
            $q = self::n($d->jumlah); $p = self::n($d->hrg_part);
            $o[] = array('no_part' => $d->no_part, 'nama_part' => $d->nama_part, 'satuan' => $d->satuan, 'qty' => $q, 'harga' => $p, 'diskon' => 0, 'total' => $q * $p, 'diterima' => null, 'sisa' => null, 'status' => '', 'ket' => trim($d->lokasi . ($d->ket_part ? ' · ' . $d->ket_part : '') . ($d->nama_divisi ? ' · ' . $d->nama_divisi : ''), ' ·'));
        }
        if ($j === 'KPO') foreach ($this->db->get_where('tbl_wh_detail_part_keluar_po', array('kode_keluar' => $no))->result() as $d)
            $o[] = array('no_part' => $d->no_part, 'nama_part' => $d->nama_part, 'satuan' => '', 'qty' => self::n($d->jumlah), 'harga' => self::n($d->harga), 'diskon' => 0, 'total' => self::n($d->total_harga) ?: self::n($d->jumlah) * self::n($d->harga), 'diterima' => null, 'sisa' => null, 'status' => '', 'ket' => $d->lokasi . ' · PO ' . $d->id_po_masuk);
        if ($j === 'KWO') foreach ($this->db->get_where('tbl_wh_detail_part_keluar_service', array('kode_keluar' => $no))->result() as $d) {
            $q = self::n($d->jml_keluar) ?: self::n($d->jumlah);
            $o[] = array('no_part' => $d->no_part, 'nama_part' => $d->nama_part, 'satuan' => '', 'qty' => $q, 'harga' => self::n($d->harga), 'diskon' => 0, 'total' => $q * self::n($d->harga), 'diterima' => null, 'sisa' => null, 'status' => '', 'ket' => $d->lokasi . ' · WO ' . $d->wo_no);
        }
        return $o;
    }

    /* ==================== Per barang (semua gerakan stok) ==================== */
    private function perbarang(array $f)
    {
        $B = $this->Mod_lapgudang->barang(); $P = array();
        $grupMasuk = array('MPO' => 'masuk_po', 'MNP' => 'masuk_npo', 'RTR' => 'retur');
        $grupKeluar = array('KU' => 'keluar_umum', 'KPO' => 'keluar_po', 'KWO' => 'keluar_wo');
        foreach ($this->Mod_lapgudang->gerakan($f['dari'], $f['sampai'], null, $f['lokasi']) as $g) {
            $k = $g->no_part;
            if ( ! isset($P[$k])) $P[$k] = array('masuk_po' => 0, 'masuk_npo' => 0, 'retur' => 0, 'keluar_umum' => 0, 'keluar_po' => 0, 'keluar_wo' => 0, 'adj' => 0,
                'nilai_masuk' => 0, 'nilai_keluar' => 0, 'trx' => 0, 'akhir' => '');
            $b = isset($B[$k]) ? $B[$k] : null; $h = $g->harga > 0 ? $g->harga : ($b ? Mod_lapgudang::harga($b, $f['lokasi']) : 0);
            if ($g->jenis === 'ADJ') $P[$k]['adj'] += $g->masuk - $g->keluar;
            elseif ($g->masuk > 0) { $P[$k][$grupMasuk[$g->jenis]] += $g->masuk; $P[$k]['nilai_masuk'] += $g->masuk * $h; }
            else { $P[$k][$grupKeluar[$g->jenis]] += $g->keluar; $P[$k]['nilai_keluar'] += $g->keluar * $h; }
            $P[$k]['trx']++; if ($g->tgl > $P[$k]['akhir']) $P[$k]['akhir'] = $g->tgl;
        }
        if ($f['status'] === 'semua') foreach ($B as $k => $b) if ( ! isset($P[$k])) $P[$k] = array('masuk_po' => 0, 'masuk_npo' => 0, 'retur' => 0, 'keluar_umum' => 0, 'keluar_po' => 0, 'keluar_wo' => 0, 'adj' => 0, 'nilai_masuk' => 0, 'nilai_keluar' => 0, 'trx' => 0, 'akhir' => '');
        $out = array();
        foreach ($P as $k => $x) {
            $b = isset($B[$k]) ? $B[$k] : null;
            if ($f['kontak'] !== '' && ( ! $b || $b->kategori !== $f['kontak'])) continue;
            if ( ! self::cocok($f['q'], array($k, $b ? $b->nama_part : ''))) continue;
            $masuk = $x['masuk_po'] + $x['masuk_npo'] + $x['retur']; $keluar = $x['keluar_umum'] + $x['keluar_po'] + $x['keluar_wo'];
            if ($f['status'] === 'masuk' && $masuk <= 0) continue;
            if ($f['status'] === 'keluar' && $keluar <= 0) continue;
            $stok = $b ? Mod_lapgudang::stok($b, $f['lokasi']) : 0;
            $out[] = array('id' => $k, 'no' => $k, 'nama' => $b ? $b->nama_part : '(tidak ada di master)', 'kategori' => $b ? $b->nama_kategori : '', 'satuan' => $b ? $b->satuan : '',
                'masuk' => $masuk, 'keluar' => $keluar, 'adj' => $x['adj'], 'masuk_po' => $x['masuk_po'], 'masuk_npo' => $x['masuk_npo'], 'retur' => $x['retur'],
                'keluar_umum' => $x['keluar_umum'], 'keluar_po' => $x['keluar_po'], 'keluar_wo' => $x['keluar_wo'], 'nilai_masuk' => $x['nilai_masuk'], 'nilai_keluar' => $x['nilai_keluar'],
                'stok' => $stok, 'nilai_stok' => $b ? $stok * Mod_lapgudang::harga($b, $f['lokasi']) : 0, 'trx' => $x['trx'], 'tgl' => $x['akhir'],
                'cek' => ! $b ? 'Tidak ada di master barang' : ($stok < 0 ? 'Stok minus' : ($b && Mod_lapgudang::harga($b, $f['lokasi']) <= 0 && ($masuk + $keluar) > 0 ? 'Tanpa harga' : '')));
        }
        usort($out, function ($a, $b) { return ($b['nilai_keluar'] + $b['nilai_masuk']) <=> ($a['nilai_keluar'] + $a['nilai_masuk']) ?: strcmp($a['no'], $b['no']); });
        return $out;
    }

    private function perbarang_detail($part, array $f)
    {
        $o = array(); $J = Mod_lapgudang::$JENIS;
        foreach ($this->Mod_lapgudang->gerakan($f['dari'], $f['sampai'], $part, $f['lokasi']) as $g)
            $o[] = array('tgl' => $g->tgl, 'jenis' => isset($J[$g->jenis]) ? $J[$g->jenis] : $g->jenis, 'ref' => $g->ref, 'lokasi' => Mod_lapgudang::$LOKASI[$g->lok] ?? $g->lok,
                'masuk' => $g->masuk, 'keluar' => $g->keluar, 'harga' => $g->harga, 'ket' => $g->ket);
        return $o;
    }

    /* ==================== Dokumen & cetak ulang (v18) ==================== */
    private static $JENIS_DOK = array('KU' => 'Surat Jalan Non PO', 'KPO' => 'Surat Jalan PO', 'KWO' => 'Surat Jalan WO', 'PEN' => 'Estimasi Penawaran',
        'POM' => 'PO Masuk', 'PO' => 'Purchase Order', 'PRO' => 'Part Order', 'MSK' => 'Penerimaan Barang', 'RTR' => 'Barang Return');

    private function dokumen(array $f)
    {
        $g = $f; $g['status'] = ''; $g['kontak'] = '';
        $mau = $f['status'];
        $pakai = function ($kode) use ($mau) { return $mau === '' || $mau === self::$JENIS_DOK[$kode]; };
        $out = array();
        if ($pakai('KU') || $pakai('KPO') || $pakai('KWO')) foreach ($this->keluar($g) as $r) {
            list($k) = explode(':', $r['id']);
            if ( ! $pakai($k)) continue;
            $r['jenis'] = self::$JENIS_DOK[$k]; $r['grup'] = 'SJ'; $r['sj'] = $r['sj'] ?? '';
            $out[] = $r;
        }
        $tambah = function ($kode, $rows, $grup) use (&$out) {
            foreach ($rows as $r) {
                $r['id'] = $kode . ':' . $r['id']; $r['asal_jenis'] = $r['jenis'] ?? ''; $r['jenis'] = self::$JENIS_DOK[$kode]; $r['grup'] = $grup;
                $r['sj'] = $r['sj'] ?? ''; $r['qty'] = $r['qty'] ?? 0; $r['lokasi'] = $r['lokasi'] ?? '';
                if ($kode === 'PEN' && ! empty($r['dokumen'])) $r['ref'] = trim(($r['ref'] ?? '') . ' · ' . $r['dokumen'], ' ·');
                if (in_array($kode, array('POM', 'PO', 'PRO'), true)) $r['ref'] = trim(($r['pesan'] ?? '') . ' · ' . ($r['status'] ?? ''), ' ·');
                $out[] = $r;
            }
        };
        if ($pakai('PEN')) $tambah('PEN', $this->penawaran($g), 'PEN');
        if ($pakai('POM')) $tambah('POM', $this->po_masuk($g), 'PO');
        if ($pakai('PO')) $tambah('PO', $this->order_supplier('po', $g), 'PO');
        if ($pakai('PRO')) $tambah('PRO', $this->order_supplier('part_order', $g), 'PO');
        if ($pakai('MSK')) $tambah('MSK', $this->masuk($g, false), 'MASUK');
        if ($pakai('RTR')) $tambah('RTR', $this->masuk($g, true), 'MASUK');
        // gudang
        if ($f['lokasi'] !== '') $out = array_values(array_filter($out, function ($r) use ($f) { return $r['lokasi'] === '' || $r['lokasi'] === $f['lokasi']; }));
        // cek nomor surat jalan: kosong / dobel (dibandingkan dengan semua SJ, bukan hanya periode ini)
        $semua = array();
        foreach (array('tbl_wh_part_keluar' => 'no_sj', 'tbl_wh_part_keluar_po' => 'no_sj', 'tbl_wh_part_keluar_service' => 'no_sj') as $t => $k)
            if ($this->ada($t) && $this->db->field_exists($k, $t))
                foreach ($this->db->query("SELECT UPPER(TRIM($k)) n, COUNT(*) c FROM $t WHERE TRIM($k) <> '' GROUP BY UPPER(TRIM($k))")->result() as $x) $semua[$x->n] = ($semua[$x->n] ?? 0) + (int) $x->c;
        foreach ($out as $i => $r) {
            if ($r['grup'] !== 'SJ') continue;
            $n = strtoupper(trim((string) $r['sj']));
            $c = array();
            if ($r['cek'] !== '') $c[] = $r['cek'];
            if ($n === '') $c[] = 'Tanpa no. surat jalan';
            elseif (($semua[$n] ?? 0) > 1) $c[] = 'No. SJ dipakai ' . $semua[$n] . '×';
            $out[$i]['cek'] = implode(', ', $c);
        }
        usort($out, function ($a, $b) { return strcmp($b['tgl'] . $b['no'], $a['tgl'] . $a['no']); });
        return $out;
    }

    private function dokumen_detail($id, array $f)
    {
        list($k, $no) = array_pad(explode(':', $id, 2), 2, '');
        switch ($k) {
            case 'KU': case 'KPO': case 'KWO': return $this->keluar_detail($id);
            case 'PEN': return $this->penawaran_detail($no);
            case 'POM': return $this->po_masuk($f, $no);
            case 'PO': return $this->order_supplier_detail('po', $no);
            case 'PRO': return $this->order_supplier_detail('part_order', $no);
            case 'MSK': case 'RTR': return $this->masuk_detail($no);
        }
        return array();
    }

    /**
     * Tombol cetak ulang untuk satu baris report: [[label, url, mode(modal|tab), id], ...]
     * modal = POST id ke url (cetakan lama berbentuk modal), tab = buka halaman cetak di tab baru.
     */
    public function cetak($rep, array $r)
    {
        $id = (string) $r['id'];
        $map = array('po' => 'PO', 'part_order' => 'PRO', 'po_masuk' => 'POM', 'penawaran' => 'PEN', 'penerimaan' => 'MSK', 'retur' => 'RTR');
        if (isset($map[$rep])) { $k = $map[$rep]; $no = $id; }
        elseif (in_array($rep, array('pengeluaran', 'dokumen'), true)) list($k, $no) = array_pad(explode(':', $id, 2), 2, '');
        else return array();
        $jenisMasuk = $r['asal_jenis'] ?? ($r['jenis'] ?? '');
        switch ($k) {
            case 'KU': return array(array('Surat Jalan', 'Part_keluar/cetak', 'modal', $no), array('Bon', 'Part_keluar/cetak_bon', 'modal', $no));
            case 'KPO': return array(array('Surat Jalan', 'PartKeluarPo/cetak', 'modal', $no), array('Bon', 'PartKeluarPo/cetak_bon', 'modal', $no));
            case 'KWO': return array(array('Surat Jalan', 'PartKeluarWo/cetak', 'modal', $no));
            case 'PEN': return array(array('Penawaran', 'EstimasiPenawaran/dokumen/' . rawurlencode($no), 'tab', $no), array('Internal', 'EstimasiPenawaran/cetak_int', 'modal', $no));
            case 'POM': return array(array('PO Masuk', 'PoMasuk/cetak', 'modal', $no));
            case 'PO': return array(array('PO', 'PurchaseOrder/cetak', 'modal', $no));
            case 'PRO': return array(array('Part Order', 'PartOrder/cetak', 'modal', $no));
            case 'MSK': case 'RTR': return array(array('Penerimaan', $jenisMasuk === 'Dengan PO' ? 'Part_masuk_po/cetak' : 'Part_masuk_npo/cetak', 'modal', $no));
        }
        return array();
    }

    /* ==================== API ==================== */
    public function data($rep, array $f)
    {
        switch ($rep) {
            case 'po': case 'part_order': return $this->order_supplier($rep, $f);
            case 'po_masuk': return $this->po_masuk($f);
            case 'penawaran': return $this->penawaran($f);
            case 'penerimaan': return $this->masuk($f, false);
            case 'retur': return $this->masuk($f, true);
            case 'pengeluaran': return $this->keluar($f);
            case 'perbarang': return $this->perbarang($f);
            case 'dokumen': return $this->dokumen($f);
        }
        return array();
    }

    public function detail($rep, $id, array $f)
    {
        switch ($rep) {
            case 'po': case 'part_order': return $this->order_supplier_detail($rep, $id);
            case 'po_masuk': return $this->po_masuk($f, $id);
            case 'penawaran': return $this->penawaran_detail($id);
            case 'penerimaan': case 'retur': return $this->masuk_detail($id);
            case 'pengeluaran': return $this->keluar_detail($id);
            case 'perbarang': return $this->perbarang_detail($id, $f);
            case 'dokumen': return $this->dokumen_detail($id, $f);
        }
        return array();
    }

    /** rekap berdasarkan kolom (kontak / bulan / jenis / status / lokasi / kategori) */
    public static function rekap(array $rows, $kol, array $jumlah)
    {
        $o = array();
        foreach ($rows as $r) {
            $k = $kol === 'bulan' ? substr((string) $r['tgl'], 0, 7) : (string) (isset($r[$kol]) ? $r[$kol] : '');
            if ($k === '') $k = '(kosong)';
            if ( ! isset($o[$k])) { $o[$k] = array('nama' => $k, 'dok' => 0); foreach ($jumlah as $j) $o[$k][$j] = 0; }
            $o[$k]['dok']++; foreach ($jumlah as $j) $o[$k][$j] += isset($r[$j]) ? (float) $r[$j] : 0;
        }
        $urut = in_array('nilai', $jumlah, true) ? 'nilai' : (in_array('nilai_keluar', $jumlah, true) ? 'nilai_keluar' : 'dok');
        if ($kol === 'bulan') krsort($o); else uasort($o, function ($a, $b) use ($urut) { return $b[$urut] <=> $a[$urut]; });
        return array_values($o);
    }
}
