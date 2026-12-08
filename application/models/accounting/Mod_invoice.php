<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * v27 - Invoice (penagihan) dari dokumen operasional ke Piutang Usaha.
 *  Sumber : KPO  = Surat Jalan / DO PO customer (gudang)
 *           KU   = Surat Jalan / DO Non PO (gudang, hanya yang untuk customer)
 *           WO   = Work Order After Sales yang sudah selesai (jasa + part dari estimasi penawaran service)
 *           UNIT = Penjualan unit Marketing (memakai posting bawaan menu Penjualan Unit)
 *  Invoice disimpan sebagai faktur AR (tbl_acc_faktur) lewat Mod_acctrx->faktur_simpan, jadi langsung
 *  dijurnal, masuk umur piutang, pembayaran & PPN Keluaran. Hubungan invoice <-> dokumen di tbl_acc_invoice_sumber
 *  sehingga satu dokumen tidak bisa ditagih dua kali (kecuali invoicenya dibatalkan).
 *  Part pada DO WO tidak ditagih dari gudang: sudah ikut di invoice WO-nya.
 */
class Mod_invoice extends CI_Model
{
    public $error = '';
    public static $SUMBER = array('KPO' => 'DO PO customer', 'KU' => 'DO Non PO', 'WO' => 'Work Order', 'UNIT' => 'Penjualan unit');
    public static $GRUP = array('KPO' => 'Gudang', 'KU' => 'Gudang', 'WO' => 'After Sales', 'UNIT' => 'Marketing');

    public function __construct()
    {
        parent::__construct();
        $this->load->library('akuntansi');
        $this->skema();
    }

    private function t($x) { return $this->db->table_exists($x); }
    private function gagal($p) { $this->error = $p; return false; }
    private static function n($v) { return (float) str_replace(',', '', (string) $v); }

    /* ---------------- skema & pengaturan ---------------- */
    public function skema()
    {
        if ( ! $this->t('tbl_acc_invoice_sumber')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS tbl_acc_invoice_sumber (
                id int NOT NULL AUTO_INCREMENT, id_faktur int NOT NULL, sumber varchar(5) NOT NULL, no_dok varchar(60) NOT NULL,
                kode_cus varchar(30) NOT NULL DEFAULT '', nilai decimal(18,2) NOT NULL DEFAULT 0, dibuat_pada datetime NULL DEFAULT NULL,
                PRIMARY KEY (id), KEY idx_is_faktur (id_faktur), KEY idx_is_dok (sumber, no_dok)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
        // v28: alur persetujuan (Draft -> Diajukan -> ACC) & berkas TTD / faktur pajak
        if ( ! $this->t('tbl_acc_invoice_draft')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS tbl_acc_invoice_draft (
                id int NOT NULL AUTO_INCREMENT, no_draft varchar(20) NOT NULL, status varchar(10) NOT NULL DEFAULT 'DRAFT',
                sumber varchar(5) NOT NULL DEFAULT '', kontak varchar(100) NOT NULL DEFAULT '', tanggal date NULL DEFAULT NULL, total decimal(18,2) NOT NULL DEFAULT 0,
                ringkas varchar(255) NOT NULL DEFAULT '', data mediumtext NULL, catatan varchar(255) NOT NULL DEFAULT '',
                dibuat_oleh varchar(50) NOT NULL DEFAULT '', dibuat_pada datetime NULL DEFAULT NULL, diajukan_oleh varchar(50) NOT NULL DEFAULT '', diajukan_pada datetime NULL DEFAULT NULL,
                acc_oleh varchar(50) NOT NULL DEFAULT '', acc_pada datetime NULL DEFAULT NULL, id_faktur int NULL DEFAULT NULL,
                PRIMARY KEY (id), UNIQUE KEY uk_inv_draft (no_draft), KEY idx_inv_draft_st (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            $this->db->query("CREATE TABLE IF NOT EXISTS tbl_acc_invoice_draft_dok (
                id int NOT NULL AUTO_INCREMENT, id_draft int NOT NULL, sumber varchar(5) NOT NULL, no_dok varchar(60) NOT NULL,
                PRIMARY KEY (id), KEY idx_idd_draft (id_draft), KEY idx_idd_dok (sumber, no_dok)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
        if ( ! $this->t('tbl_acc_invoice_info')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS tbl_acc_invoice_info (
                id_faktur int NOT NULL, id_draft int NULL DEFAULT NULL, acc_oleh varchar(50) NOT NULL DEFAULT '', acc_pada datetime NULL DEFAULT NULL,
                ttd_file varchar(120) NOT NULL DEFAULT '', ttd_oleh varchar(50) NOT NULL DEFAULT '', ttd_pada datetime NULL DEFAULT NULL,
                fp_file varchar(120) NOT NULL DEFAULT '', fp_oleh varchar(50) NOT NULL DEFAULT '', fp_pada datetime NULL DEFAULT NULL,
                PRIMARY KEY (id_faktur)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
        $A = $this->akuntansi;
        if ($A->setting('inv_mulai') === '') $A->simpan_setting(array('inv_mulai' => date('Y-m-01')));
    }

    private function user() { return (string) $this->session->userdata('full_name'); }

    /* ---------------- hak ACC (Finance) ---------------- */
    /** id level yang boleh ACC: pengaturan inv_level_acc, default Super Admin + Accounting/Finance */
    public function level_acc()
    {
        $s = trim((string) $this->akuntansi->setting('inv_level_acc'));
        if ($s !== '') return array_values(array_filter(array_map('intval', explode(',', $s))));
        $o = array(1);
        foreach ($this->db->select('id_level')->group_start()->like('nama_level', 'financ')->or_like('nama_level', 'accounting')->or_like('nama_level', 'keuangan')->group_end()->get('tbl_userlevel')->result() as $r) $o[] = (int) $r->id_level;
        return array_values(array_unique($o));
    }
    public function boleh_acc()
    {
        return in_array((int) $this->session->userdata('id_level'), $this->level_acc(), true);
    }

    /** pengaturan invoice + tebakan akun bila belum diatur */
    public function setting()
    {
        $A = $this->akuntansi;
        $cari = function ($pola, $kat) use ($A) {
            foreach ($A->akun_kategori($kat) as $a) if (preg_match($pola, (string) $a->nama_akun)) return $a->kode_akun;
            return '';
        };
        $defPend = $A->setting('akun_pendapatan_default');
        $s = array(
            'inv_akun_part' => $A->setting('inv_akun_part') ?: ($cari('/spare\s*part|suku\s*cadang|sparepart|\bpart\b/i', 'PENDAPATAN') ?: $defPend),
            'inv_akun_jasa' => $A->setting('inv_akun_jasa') ?: ($cari('/jasa|service|servis|bengkel|labou?r/i', 'PENDAPATAN') ?: $defPend),
            'inv_akun_lain' => $A->setting('inv_akun_lain') ?: ($cari('/ongkos\s*kirim|pengiriman|surcharge|lain/i', array('PENDAPATAN', 'PENDAPATAN_LAIN')) ?: $defPend),
            'inv_top_hari' => $A->setting('inv_top_hari', '30'),
            'inv_principal' => $A->setting('inv_principal', 'PT Daimler Commercial Vehicles Indonesia'),
            'inv_mulai' => $A->setting('inv_mulai', date('Y-m-01')),
            'inv_bank' => $A->setting('inv_bank', ''),
            'inv_ttd_nama' => $A->setting('inv_ttd_nama', ''),
            'inv_ttd_jabatan' => $A->setting('inv_ttd_jabatan', 'Finance & Accounting'),
            'inv_catatan' => $A->setting('inv_catatan', 'Pembayaran dianggap sah setelah dana diterima di rekening perusahaan. Mohon cantumkan nomor invoice pada berita transfer.'),
            'ppn_persen' => $A->setting('ppn_persen', '11'),
            'inv_level_acc' => implode(',', $this->level_acc()),
        );
        return $s;
    }

    public function simpan_setting(array $p)
    {
        $boleh = array('inv_akun_part', 'inv_akun_jasa', 'inv_akun_lain', 'inv_top_hari', 'inv_principal', 'inv_mulai', 'inv_bank', 'inv_ttd_nama', 'inv_ttd_jabatan', 'inv_catatan', 'inv_level_acc');
        if (isset($p['inv_level_acc']) && is_array($p['inv_level_acc'])) $p['inv_level_acc'] = implode(',', array_map('intval', $p['inv_level_acc']));
        $d = array();
        foreach ($boleh as $k) if (isset($p[$k])) $d[$k] = mb_substr(trim((string) $p[$k]), 0, 255);
        foreach (array('inv_akun_part', 'inv_akun_jasa', 'inv_akun_lain') as $k)
            if (isset($d[$k]) && $d[$k] !== '' && ! $this->akuntansi->akun($d[$k])) return $this->gagal('Akun ' . $d[$k] . ' tidak ditemukan.');
        if (isset($d['inv_top_hari'])) $d['inv_top_hari'] = (string) max(0, (int) $d['inv_top_hari']);
        if (isset($d['inv_mulai']) && ! tgl_sql($d['inv_mulai'])) return $this->gagal('Tanggal mulai antrian tidak valid.');
        $this->akuntansi->simpan_setting($d);
        return true;
    }

    /* ---------------- dokumen yang sudah ditagih ---------------- */
    /** [sumber][no_dok] => [id_faktur, no_faktur] untuk invoice yang tidak batal */
    public function tertagih($sumber = null, $kecualiDraft = 0)
    {
        $this->db->select('s.sumber, s.no_dok, f.id, f.no_faktur')->from('tbl_acc_invoice_sumber s')->join('tbl_acc_faktur f', 'f.id = s.id_faktur')->where('f.status <>', 'BATAL');
        if ($sumber) $this->db->where('s.sumber', $sumber);
        $o = array();
        foreach ($this->db->get()->result() as $r) $o[$r->sumber][$r->no_dok] = array((int) $r->id, $r->no_faktur, 'F');
        // v28: dokumen yang sedang di draft / menunggu ACC juga dikunci (tipe 'D')
        $this->db->select('k.sumber, k.no_dok, d.id, d.no_draft, d.status')->from('tbl_acc_invoice_draft_dok k')->join('tbl_acc_invoice_draft d', 'd.id = k.id_draft')
            ->where_in('d.status', array('DRAFT', 'DIAJUKAN', 'DITOLAK'));
        if ($kecualiDraft) $this->db->where('d.id <>', (int) $kecualiDraft);
        if ($sumber) $this->db->where('k.sumber', $sumber);
        foreach ($this->db->get()->result() as $r) if ( ! isset($o[$r->sumber][$r->no_dok])) $o[$r->sumber][$r->no_dok] = array((int) $r->id, $r->no_draft, 'D', $r->status);
        return $o;
    }

    /* ---------------- antrian siap ditagih ---------------- */
    /**
     * $f: dari, sampai, sumber, q, status (siap|semua|tertagih)
     * baris: key, sumber, no, tgl, kontak, kode_cus, ref, nilai, item, cek, faktur
     */
    public function antrian(array $f)
    {
        $dari = $f['dari']; $sampai = $f['sampai']; $mau = $f['sumber'] ?? '';
        $T = $this->tertagih();
        $out = array();
        $add = function ($r) use (&$out, $T) {
            $r['faktur'] = $T[$r['sumber']][$r['no']] ?? null;
            $r['key'] = $r['sumber'] . ':' . $r['no'];
            $r['grup'] = self::$GRUP[$r['sumber']];
            $out[] = $r;
        };

        // DO PO customer
        if (($mau === '' || $mau === 'KPO') && $this->t('tbl_wh_part_keluar_po') && $this->t('tbl_wh_detail_part_keluar_po')) {
            $tglK = $this->db->field_exists('tgl_keluar', 'tbl_wh_part_keluar_po') ? 'COALESCE(h.tgl_keluar, h.tgl_po)' : 'h.tgl_po';
            $poc = $this->db->field_exists('no_po_cus', 'tbl_wh_part_keluar_po') ? 'h.no_po_cus' : "''";
            $q = $this->db->query("SELECT h.kode_keluar no, $tglK tgl, h.kode_cus, h.nama_cus, h.kode_po, $poc po_cus, h.no_sj, h.lokasi,
                    COUNT(*) item, SUM(d.jumlah * d.harga) nilai, SUM(d.harga <= 0) tanpa
                FROM tbl_wh_part_keluar_po h JOIN tbl_wh_detail_part_keluar_po d ON d.kode_keluar = h.kode_keluar
                WHERE h.kode_keluar <> '' AND $tglK BETWEEN ? AND ? GROUP BY h.kode_keluar", array($dari, $sampai));
            foreach ($q->result() as $r)
                $add(array('sumber' => 'KPO', 'no' => $r->no, 'tgl' => $r->tgl, 'kontak' => trim((string) $r->nama_cus) ?: $r->kode_cus, 'kode_cus' => (string) $r->kode_cus,
                    'ref' => trim(implode(' · ', array_filter(array($r->no_sj ? 'DO ' . $r->no_sj : '', $r->po_cus ? 'PO Cust ' . $r->po_cus : '', $r->kode_po ? 'PO ' . $r->kode_po : '')))),
                    'nilai' => (float) $r->nilai, 'item' => (int) $r->item, 'cek' => $r->tanpa ? $r->tanpa . ' item tanpa harga' : ''));
        }

        // DO Non PO (tanpa antar gudang / PK body repair)
        if (($mau === '' || $mau === 'KU') && $this->t('tbl_wh_part_keluar') && $this->t('tbl_wh_detail_part_keluar')) {
            $pen = $this->db->field_exists('id_penawaran', 'tbl_wh_part_keluar') ? 'h.id_penawaran' : "''";
            $sj = $this->db->field_exists('no_sj', 'tbl_wh_part_keluar') ? 'h.no_sj' : "''";
            $q = $this->db->query("SELECT h.id_keluar no, h.tgl_keluar tgl, h.tujuan, h.no_pk, h.no_po_cus, $pen id_pen, $sj no_sj,
                    COUNT(*) item, SUM(d.jumlah * d.hrg_part) nilai, SUM(d.hrg_part <= 0) tanpa
                FROM tbl_wh_part_keluar h JOIN tbl_wh_detail_part_keluar d ON d.id_keluar = h.id_keluar
                WHERE h.tgl_keluar BETWEEN ? AND ? AND TRIM(h.tujuan) <> '' AND (h.no_pk IS NULL OR TRIM(h.no_pk) = '' OR h.no_pk = 'NON')
                GROUP BY h.id_keluar", array($dari, $sampai));
            $rows = $q->result();
            $penCus = array();
            $idp = array_filter(array_map(function ($r) { return $r->id_pen; }, $rows));
            if ($idp && $this->t('tbl_wh_estimasi_penawaran'))
                foreach ($this->db->select('id_estimasi_penawaran, kode_estimasi_penawaran, id_customer')->where_in('id_estimasi_penawaran', array_values($idp))->get('tbl_wh_estimasi_penawaran')->result() as $p) $penCus[$p->id_estimasi_penawaran] = $p;
            foreach ($rows as $r) {
                // antar gudang / antar cabang TOP sendiri bukan penjualan
                if (preg_match('/oper\s*stock|operstock|mutasi|antar\s*(gudang|cabang)|^test$|transforma\s*oto|\bPT\.?\s*TOP\b|^TOP\b/i', trim($r->tujuan))) continue;
                $p = $penCus[$r->id_pen] ?? null;
                $add(array('sumber' => 'KU', 'no' => $r->no, 'tgl' => $r->tgl, 'kontak' => trim($r->tujuan), 'kode_cus' => $p ? (string) $p->id_customer : '',
                    'ref' => trim(implode(' · ', array_filter(array($r->no_sj && $r->no_sj !== $r->no ? 'DO ' . $r->no_sj : '', $r->no_po_cus ? 'PO Cust ' . $r->no_po_cus : '', $p ? 'Penawaran ' . $p->kode_estimasi_penawaran : '')))),
                    'nilai' => (float) $r->nilai, 'item' => (int) $r->item, 'cek' => $r->tanpa ? $r->tanpa . ' item tanpa harga' : ''));
            }
        }

        // Work Order selesai
        if (($mau === '' || $mau === 'WO') && $this->t('tbl_after_sales')) {
            $s = $this->setting();
            $rows = $this->db->select('wo_no, date_open_wo, date_close_wo, customer, customer_name, status_service, free_service, no_pol, vin, type')
                ->where('status', 'F')->where("COALESCE(NULLIF(date_close_wo, '0000-00-00'), date_open_wo) BETWEEN " . $this->db->escape($dari) . ' AND ' . $this->db->escape($sampai), null, false)
                ->get('tbl_after_sales')->result();
            $nil = array(); $bea = array();
            $wo = array_map(function ($r) { return $r->wo_no; }, $rows);
            if ($wo && $this->t('tbl_af_detail_estimasi_penawaran')) foreach (array_chunk($wo, 500) as $c)
                foreach ($this->db->select('wo_no, SUM(IF(harga_net > 0, harga_net, harga) * jumlah) n, COUNT(*) c', false)->where_in('wo_no', $c)->group_by('wo_no')->get('tbl_af_detail_estimasi_penawaran')->result() as $x) $nil[$x->wo_no] = $x;
            if ($wo && $this->t('tbl_af_estimasi_penawaran') && $this->db->field_exists('bea_kirim', 'tbl_af_estimasi_penawaran')) foreach (array_chunk($wo, 500) as $c)
                foreach ($this->db->select('wo_no, bea_kirim')->where_in('wo_no', $c)->get('tbl_af_estimasi_penawaran')->result() as $x) $bea[$x->wo_no] = self::n($x->bea_kirim);
            foreach ($rows as $r) {
                if ($r->status_service === 'I') continue; // internal: tidak ditagih
                $prin = in_array($r->status_service, array('W', 'GW'), true) || $r->free_service === 'Y';
                $jenis = $r->free_service === 'Y' ? 'Free service' : (Mod_lapservice_label($r->status_service));
                $n = isset($nil[$r->wo_no]) ? (float) $nil[$r->wo_no]->n : 0;
                $n += $bea[$r->wo_no] ?? 0;
                $tg = $r->date_close_wo && substr($r->date_close_wo, 0, 4) !== '0000' ? $r->date_close_wo : $r->date_open_wo;
                $add(array('sumber' => 'WO', 'no' => $r->wo_no, 'tgl' => $tg, 'kontak' => $prin ? $s['inv_principal'] : (trim((string) $r->customer_name) ?: $r->customer),
                    'kode_cus' => $prin ? '' : (string) $r->customer,
                    'ref' => trim(implode(' · ', array_filter(array($jenis, $r->no_pol, $r->type, $prin ? 'unit ' . $r->customer_name : '')))),
                    'nilai' => $n, 'item' => isset($nil[$r->wo_no]) ? (int) $nil[$r->wo_no]->c : 0,
                    'cek' => ! isset($nil[$r->wo_no]) ? 'Belum ada estimasi penawaran service' : ($n <= 0 ? 'Nilai 0' : '')));
            }
        }

        // Penjualan unit (Marketing)
        if (($mau === '' || $mau === 'UNIT') && $this->t('tbl_mk_penjualan')) {
            foreach ($this->db->select('p.*, f.no_faktur, f.status st_f')->from('tbl_mk_penjualan p')->join('tbl_acc_faktur f', 'f.id = p.id_faktur', 'left')
                ->where('p.status', 'AKTIF')->where('COALESCE(p.tgl_serah, p.tgl_spk) BETWEEN ' . $this->db->escape($dari) . ' AND ' . $this->db->escape($sampai), null, false)->get()->result() as $r) {
                $otr = (float) $r->harga_otr - (float) $r->diskon - (float) $r->bbn; $p = (float) $r->ppn_persen / 100;
                $dpp = $r->termasuk_ppn === 'Y' ? ($p > 0 ? round($otr / (1 + $p)) : $otr) : $otr;
                $ppnU = $r->termasuk_ppn === 'Y' ? $otr - $dpp : round($otr * $p);
                $out_n = $dpp + $ppnU + (float) $r->bbn;
                $row = array('sumber' => 'UNIT', 'no' => $r->no_spk, 'tgl' => $r->tgl_serah ?: $r->tgl_spk, 'kontak' => $r->nama_konsumen, 'kode_cus' => (string) $r->kode_cus,
                    'ref' => trim(implode(' · ', array_filter(array($r->tipe_kendaraan, $r->no_rangka, $r->cara_bayar === 'KREDIT' ? 'Kredit ' . $r->leasing : 'Tunai')))),
                    'nilai' => $out_n, 'item' => 1, 'cek' => '', 'id_unit' => (int) $r->id);
                $row['faktur_unit'] = $r->id_faktur && $r->st_f !== 'BATAL' ? array((int) $r->id_faktur, $r->no_faktur, 'F') : ($T['UNIT'][$r->no_spk] ?? null);
                $out[] = $row + array('key' => 'UNIT:' . $r->no_spk, 'grup' => 'Marketing', 'faktur' => $row['faktur_unit']);
            }
        }

        $st = $f['status'] ?? 'siap'; $qq = mb_strtolower(trim((string) ($f['q'] ?? '')));
        $out = array_values(array_filter($out, function ($r) use ($st, $qq) {
            if ($st === 'siap' && $r['faktur']) return false;
            if ($st === 'tertagih' && ! $r['faktur']) return false;
            if ($qq !== '' && mb_strpos(mb_strtolower($r['no'] . ' ' . $r['kontak'] . ' ' . $r['ref']), $qq) === false) return false;
            return true;
        }));
        usort($out, function ($a, $b) { return strcmp($a['tgl'] . $a['no'], $b['tgl'] . $b['no']); });
        return $out;
    }

    /* ---------------- rincian dokumen -> baris invoice ---------------- */
    /** return array(info, lines[]) ; line: kode_akun, keterangan, qty, harga, jenis */
    public function rincian($sumber, $no)
    {
        $s = $this->setting();
        $L = array(); $info = array('sumber' => $sumber, 'no' => $no, 'kontak' => '', 'kode_cus' => '', 'ref' => array(), 'ppn' => null);
        if ($sumber === 'KPO') {
            $h = $this->db->get_where('tbl_wh_part_keluar_po', array('kode_keluar' => $no))->row();
            if ( ! $h) return null;
            $info['kontak'] = trim((string) $h->nama_cus) ?: $h->kode_cus; $info['kode_cus'] = (string) $h->kode_cus;
            $info['ref'] = array_filter(array('do' => $h->no_sj ?: $no, 'po_cus' => $h->no_po_cus ?? '', 'po' => $h->kode_po));
            if ($this->db->field_exists('id_detail', 'tbl_wh_detail_part_keluar_po')) $this->db->order_by('id_detail');
            foreach ($this->db->get_where('tbl_wh_detail_part_keluar_po', array('kode_keluar' => $no))->result() as $d)
                $L[] = array('kode_akun' => $s['inv_akun_part'], 'keterangan' => trim($d->no_part . ' · ' . $d->nama_part), 'qty' => (float) $d->jumlah, 'harga' => (float) $d->harga, 'jenis' => 'part');
        } elseif ($sumber === 'KU') {
            $h = $this->db->get_where('tbl_wh_part_keluar', array('id_keluar' => $no))->row();
            if ( ! $h) return null;
            $info['kontak'] = trim((string) $h->tujuan);
            if ( ! empty($h->id_penawaran) && $this->t('tbl_wh_estimasi_penawaran')) {
                $p = $this->db->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $h->id_penawaran))->row();
                if ($p) { $info['kode_cus'] = (string) $p->id_customer; $info['ref']['penawaran'] = $p->kode_estimasi_penawaran; if (isset($p->ppn) && $p->ppn !== '') $info['ppn'] = (float) $p->ppn; }
            }
            $info['ref'] += array_filter(array('do' => ! empty($h->no_sj) ? $h->no_sj : $no, 'po_cus' => $h->no_po_cus));
            foreach ($this->db->order_by('id')->get_where('tbl_wh_detail_part_keluar', array('id_keluar' => $no))->result() as $d)
                $L[] = array('kode_akun' => $s['inv_akun_part'], 'keterangan' => trim($d->no_part . ' · ' . $d->nama_part), 'qty' => (float) $d->jumlah, 'harga' => (float) $d->hrg_part, 'jenis' => 'part');
        } elseif ($sumber === 'WO') {
            $h = $this->db->get_where('tbl_after_sales', array('wo_no' => $no))->row();
            if ( ! $h) return null;
            $prin = in_array($h->status_service, array('W', 'GW'), true) || $h->free_service === 'Y';
            $info['kontak'] = $prin ? $s['inv_principal'] : (trim((string) $h->customer_name) ?: $h->customer);
            $info['kode_cus'] = $prin ? '' : (string) $h->customer;
            $info['ref'] = array_filter(array('wo' => $no, 'nopol' => $h->no_pol, 'vin' => $h->vin, 'unit' => $h->type, 'pemilik' => $prin ? $h->customer_name : '',
                'jenis' => $h->free_service === 'Y' ? 'Free service' : Mod_lapservice_label($h->status_service), 'km' => $h->mileage ?? ''));
            $est = $this->t('tbl_af_estimasi_penawaran') ? $this->db->get_where('tbl_af_estimasi_penawaran', array('wo_no' => $no))->row() : null;
            if ($est && isset($est->ppn)) $info['ppn'] = (float) $est->ppn;
            $det = $this->t('tbl_af_detail_estimasi_penawaran') ? $this->db->order_by('id_detail')->get_where('tbl_af_detail_estimasi_penawaran', array('wo_no' => $no))->result() : array();
            $jasa = array(); $part = array();
            foreach ($det as $d) {
                $net = (float) $d->harga_net > 0 ? (float) $d->harga_net : (float) $d->harga;
                $ln = array('qty' => (float) str_replace(',', '.', (string) $d->jumlah), 'harga' => $net);
                if (($d->validasi_jenis ?? '') === 'S') $jasa[] = $ln + array('kode_akun' => $s['inv_akun_jasa'], 'keterangan' => trim('Jasa ' . $d->no_part . ' · ' . $d->nama_part), 'jenis' => 'jasa');
                else $part[] = $ln + array('kode_akun' => $s['inv_akun_part'], 'keterangan' => trim($d->no_part . ' · ' . $d->nama_part), 'jenis' => 'part');
            }
            $L = array_merge($jasa, $part);
            $bk = $est ? self::n($est->bea_kirim ?? 0) : 0;
            if ($bk > 0) $L[] = array('kode_akun' => $s['inv_akun_lain'], 'keterangan' => 'Surcharge / biaya kirim', 'qty' => 1, 'harga' => $bk, 'jenis' => 'lain');
        } else return null;
        $L = array_values(array_filter($L, function ($l) { return $l['qty'] > 0; }));
        return array('info' => $info, 'lines' => $L);
    }

    /* ---------------- simpan invoice ---------------- */
    /** $keys = ['KPO:...', 'WO:...'] ; $h = header faktur ; $lines dari form */
    public function buat(array $keys, array $h, array $lines, $kecualiDraft = 0)
    {
        $this->error = '';
        $docs = array();
        foreach ($keys as $k) {
            list($s, $no) = array_pad(explode(':', (string) $k, 2), 2, '');
            if ( ! isset(self::$SUMBER[$s]) || $s === 'UNIT' || $no === '') return $this->gagal('Dokumen tidak valid: ' . $k);
            $docs[$s . ':' . $no] = array($s, $no);
        }
        if ( ! $docs) return $this->gagal('Pilih minimal satu dokumen.');
        $T = $this->tertagih(null, $kecualiDraft);
        $kodeCus = '';
        foreach ($docs as $d) {
            if (isset($T[$d[0]][$d[1]])) return $this->gagal(self::$SUMBER[$d[0]] . ' ' . $d[1] . ' sudah ' . (($T[$d[0]][$d[1]][2] ?? 'F') === 'D' ? 'ada di draft ' : 'ditagih di invoice ') . $T[$d[0]][$d[1]][1] . '.');
            $r = $this->rincian($d[0], $d[1]);
            if ( ! $r) return $this->gagal('Dokumen ' . $d[1] . ' tidak ditemukan.');
            if ($kodeCus === '' && $r['info']['kode_cus'] !== '') $kodeCus = $r['info']['kode_cus'];
        }
        $this->load->model('accounting/Mod_acctrx');
        if ( ! isset($h['kode_akun_ar_ap']) || $h['kode_akun_ar_ap'] === '') $h['kode_akun_ar_ap'] = $this->akuntansi->setting('akun_piutang');
        $h['jenis'] = 'AR';
        $id = $this->Mod_acctrx->faktur_simpan($h, $lines);
        if ( ! $id) return $this->gagal($this->Mod_acctrx->error);
        $now = date('Y-m-d H:i:s');
        foreach ($docs as $d)
            $this->db->insert('tbl_acc_invoice_sumber', array('id_faktur' => $id, 'sumber' => $d[0], 'no_dok' => $d[1], 'kode_cus' => mb_substr($kodeCus, 0, 30), 'dibuat_pada' => $now));
        return $id;
    }

    /** posting penjualan unit memakai logika menu Penjualan Unit (BBN, fee, pembayaran ikut diposting) */
    public function posting_unit($id)
    {
        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        if ( ! $this->pj->posting((int) $id)) return $this->gagal($this->pj->error ?: 'Posting gagal.');
        $r = $this->db->select('id_faktur, no_spk, kode_cus')->get_where('tbl_mk_penjualan', array('id' => (int) $id))->row();
        if ($r && $r->id_faktur && ! $this->db->where(array('id_faktur' => $r->id_faktur, 'sumber' => 'UNIT'))->count_all_results('tbl_acc_invoice_sumber'))
            $this->db->insert('tbl_acc_invoice_sumber', array('id_faktur' => $r->id_faktur, 'sumber' => 'UNIT', 'no_dok' => $r->no_spk, 'kode_cus' => (string) $r->kode_cus, 'dibuat_pada' => date('Y-m-d H:i:s')));
        return $r ? (int) $r->id_faktur : true;
    }

    /* ---------------- daftar invoice & ringkasan ---------------- */
    public function daftar(array $f)
    {
        $this->db->select('f.*, i.acc_oleh, i.acc_pada, i.ttd_file, i.ttd_pada, i.fp_file, i.fp_pada, i.id_draft, GROUP_CONCAT(DISTINCT CONCAT(s.sumber, ":", s.no_dok) SEPARATOR "|") dok', false)
            ->from('tbl_acc_faktur f')->join('tbl_acc_invoice_sumber s', 's.id_faktur = f.id', 'left')->join('tbl_acc_invoice_info i', 'i.id_faktur = f.id', 'left')
            ->where('f.jenis', 'AR')->where('f.tanggal >=', $f['dari'])->where('f.tanggal <=', $f['sampai']);
        if ($f['status'] === 'TERBUKA') $this->db->where_in('f.status', array('BELUM', 'SEBAGIAN'));
        elseif ($f['status'] === 'LEWAT') $this->db->where_in('f.status', array('BELUM', 'SEBAGIAN'))->where('f.jatuh_tempo <', date('Y-m-d'));
        elseif ($f['status'] === 'TANPA_TTD') $this->db->where('f.status <>', 'BATAL')->where("(i.ttd_file IS NULL OR i.ttd_file = '')", null, false);
        elseif ($f['status'] === 'TANPA_FP') $this->db->where('f.status <>', 'BATAL')->where('f.ppn >', 0)->where("(i.fp_file IS NULL OR i.fp_file = '')", null, false);
        elseif ($f['status'] !== '') $this->db->where('f.status', $f['status']);
        if ( ! empty($f['sumber'])) $this->db->where_in('s.sumber', (array) $f['sumber']);
        if ( ! empty($f['hanya_acc'])) $this->db->where('f.status <>', 'BATAL');
        if ($f['q'] !== '') $this->db->group_start()->like('f.no_faktur', $f['q'])->or_like('f.kontak', $f['q'])->or_like('f.no_referensi', $f['q'])->or_like('s.no_dok', $f['q'])->or_like('f.no_faktur_pajak', $f['q'])->group_end();
        return $this->db->group_by('f.id')->order_by('f.tanggal DESC, f.id DESC')->get()->result();
    }

    public function ringkasan(array $antrian)
    {
        $o = array('siap' => array(), 'n_siap' => 0, 'nilai_siap' => 0);
        foreach (self::$SUMBER as $k => $v) $o['siap'][$k] = array(0, 0.0);
        foreach ($antrian as $r) if ( ! $r['faktur']) { $o['siap'][$r['sumber']][0]++; $o['siap'][$r['sumber']][1] += $r['nilai']; $o['n_siap']++; $o['nilai_siap'] += $r['nilai']; }
        $b = $this->db->select('COUNT(*) n, COALESCE(SUM(total - terbayar), 0) sisa, COALESCE(SUM(IF(jatuh_tempo < CURDATE(), total - terbayar, 0)), 0) lewat, SUM(jatuh_tempo < CURDATE()) n_lewat, SUM(ppn > 0 AND no_faktur_pajak = "") tanpa_fp', false)
            ->where('jenis', 'AR')->where_in('status', array('BELUM', 'SEBAGIAN'))->get('tbl_acc_faktur')->row();
        $o['terbuka'] = $b;
        $m = $this->db->select('COALESCE(SUM(total), 0) t, COUNT(*) n', false)->where('jenis', 'AR')->where('status <>', 'BATAL')->where('tanggal >=', date('Y-m-01'))->get('tbl_acc_faktur')->row();
        $o['bulan_ini'] = $m;
        $d = $this->db->select("SUM(status = 'DIAJUKAN') ajuan, SUM(status = 'DRAFT') draft, SUM(status = 'DITOLAK') tolak, COALESCE(SUM(IF(status = 'DIAJUKAN', total, 0)), 0) nilai_ajuan", false)->get('tbl_acc_invoice_draft')->row();
        $o['draft'] = $d;
        $t = $this->db->select("COUNT(*) n", false)->from('tbl_acc_faktur f')->join('tbl_acc_invoice_info i', 'i.id_faktur = f.id')
            ->where('f.jenis', 'AR')->where('f.status <>', 'BATAL')->where("i.ttd_file = ''", null, false)->get()->row();
        $o['tanpa_ttd'] = (int) $t->n;
        return $o;
    }

    /* =================== DRAFT & PERSETUJUAN (ACC) =================== */
    private static $ST_DRAFT = array('DRAFT' => 'Draft', 'DIAJUKAN' => 'Menunggu ACC', 'DITOLAK' => 'Ditolak', 'ACC' => 'Sudah ACC', 'BATAL' => 'Dihapus');
    public static function label_draft($s) { return self::$ST_DRAFT[$s] ?? $s; }

    public function draft_list($status = array('DRAFT', 'DIAJUKAN', 'DITOLAK'))
    {
        return $this->db->where_in('status', (array) $status)->order_by("FIELD(status, 'DIAJUKAN', 'DITOLAK', 'DRAFT')", '', false)->order_by('id', 'DESC')->get('tbl_acc_invoice_draft')->result();
    }

    public function draft_get($id)
    {
        $d = $this->db->get_where('tbl_acc_invoice_draft', array('id' => (int) $id))->row();
        if ($d) { $d->isi = json_decode((string) $d->data, true) ?: array(); $d->dok = $this->db->get_where('tbl_acc_invoice_draft_dok', array('id_draft' => $d->id))->result(); }
        return $d;
    }

    /** hitung subtotal/ppn/total seperti faktur_simpan, untuk pratinjau draft */
    public static function hitung_total(array $h, array $lines)
    {
        $sub = 0; foreach ($lines as $l) $sub += round(to_number($l['qty'] ?? 1) * to_number($l['harga'] ?? 0), 2);
        $disk = max(0, to_number($h['diskon'] ?? 0)); $p = max(0, to_number($h['ppn_persen'] ?? 0));
        $ppn = round(($sub - $disk) * $p / 100, 2);
        return array('subtotal' => $sub, 'diskon' => $disk, 'ppn' => $ppn, 'total' => round($sub - $disk + $ppn, 2));
    }

    /**
     * Simpan draft invoice (belum dijurnal). $aksi: 'draft' | 'ajukan'
     * Return id draft.
     */
    public function draft_simpan(array $keys, array $h, array $lines, $id = 0, $aksi = 'draft')
    {
        $this->error = '';
        $id = (int) $id; $lama = $id ? $this->draft_get($id) : null;
        if ($id && ( ! $lama || ! in_array($lama->status, array('DRAFT', 'DITOLAK', 'DIAJUKAN'), true))) return $this->gagal('Draft tidak ditemukan / sudah di-ACC.');
        $docs = array();
        foreach ($keys as $k) {
            list($s, $no) = array_pad(explode(':', (string) $k, 2), 2, '');
            if ( ! isset(self::$SUMBER[$s]) || $s === 'UNIT' || $no === '') return $this->gagal('Dokumen tidak valid: ' . $k);
            $docs[$s . ':' . $no] = array($s, $no);
        }
        if ( ! $docs) return $this->gagal('Pilih minimal satu dokumen.');
        $T = $this->tertagih(null, $id);
        foreach ($docs as $d) if (isset($T[$d[0]][$d[1]])) return $this->gagal(self::$SUMBER[$d[0]] . ' ' . $d[1] . ' sudah ' . (($T[$d[0]][$d[1]][2] ?? 'F') === 'D' ? 'ada di draft ' : 'ditagih di invoice ') . $T[$d[0]][$d[1]][1] . '.');
        if (trim((string) ($h['kontak'] ?? '')) === '') return $this->gagal('Isi nama yang ditagih.');
        if ( ! tgl_sql($h['tanggal'] ?? '')) return $this->gagal('Tanggal invoice wajib diisi.');
        $bersih = array();
        foreach ($lines as $l) {
            if (trim((string) ($l['kode_akun'] ?? '')) === '' && to_number($l['harga'] ?? 0) == 0) continue;
            if ( ! $this->akuntansi->akun(trim((string) ($l['kode_akun'] ?? '')))) return $this->gagal('Akun pada rincian "' . ($l['keterangan'] ?? '') . '" belum dipilih.');
            $bersih[] = array('kode_akun' => trim($l['kode_akun']), 'keterangan' => mb_substr(trim((string) ($l['keterangan'] ?? '')), 0, 255), 'qty' => $l['qty'] ?? 1, 'harga' => $l['harga'] ?? 0);
        }
        if ( ! $bersih) return $this->gagal('Isi minimal satu baris rincian.');
        $tot = self::hitung_total($h, $bersih);
        if ($tot['total'] <= 0) return $this->gagal('Total invoice harus lebih dari 0.');
        $src = array_values(array_unique(array_map(function ($d) { return $d[0]; }, $docs)));
        $ring = implode(', ', array_map(function ($d) { return ($d[0] === 'WO' ? 'WO ' : 'DO ') . $d[1]; }, array_values($docs)));
        $row = array('status' => $aksi === 'ajukan' ? 'DIAJUKAN' : 'DRAFT', 'sumber' => count($src) === 1 ? $src[0] : 'MIX', 'kontak' => mb_substr(trim($h['kontak']), 0, 100),
            'tanggal' => tgl_sql($h['tanggal']), 'total' => $tot['total'], 'ringkas' => mb_substr($ring, 0, 255),
            'data' => json_encode(array('keys' => array_keys($docs), 'h' => $h, 'lines' => $bersih), JSON_UNESCAPED_UNICODE), 'catatan' => $aksi === 'ajukan' ? '' : ($lama ? $lama->catatan : ''));
        if ($aksi === 'ajukan') $row += array('diajukan_oleh' => $this->user(), 'diajukan_pada' => date('Y-m-d H:i:s'));
        $this->db->trans_start();
        if ($id) $this->db->where('id', $id)->update('tbl_acc_invoice_draft', $row);
        else {
            $row += array('no_draft' => $this->akuntansi->nomor_baru('tbl_acc_invoice_draft', 'no_draft', 'DRF', date('Y-m-d')), 'dibuat_oleh' => $this->user(), 'dibuat_pada' => date('Y-m-d H:i:s'));
            $this->db->insert('tbl_acc_invoice_draft', $row); $id = (int) $this->db->insert_id();
        }
        $this->db->where('id_draft', $id)->delete('tbl_acc_invoice_draft_dok');
        foreach ($docs as $d) $this->db->insert('tbl_acc_invoice_draft_dok', array('id_draft' => $id, 'sumber' => $d[0], 'no_dok' => $d[1]));
        $this->db->trans_complete();
        return $this->db->trans_status() ? $id : $this->gagal('Gagal menyimpan draft.');
    }

    /** penjualan unit diajukan untuk ACC (dari menu Invoice atau Penjualan Unit) */
    public function draft_unit($idUnit, $aksi = 'ajukan')
    {
        $u = $this->db->get_where('tbl_mk_penjualan', array('id' => (int) $idUnit))->row();
        if ( ! $u || $u->status !== 'AKTIF') return $this->gagal('Penjualan unit tidak ditemukan / batal.');
        if ($u->id_faktur) return $this->gagal('Penjualan unit ini sudah punya invoice.');
        $T = $this->tertagih('UNIT');
        if (isset($T['UNIT'][$u->no_spk])) return $this->gagal('SPK ' . $u->no_spk . ' sudah ada di ' . $T['UNIT'][$u->no_spk][1] . '.');
        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        $r = Mod_penjualan_unit::hitung(clone $u);
        $this->db->insert('tbl_acc_invoice_draft', array('no_draft' => $this->akuntansi->nomor_baru('tbl_acc_invoice_draft', 'no_draft', 'DRF', date('Y-m-d')), 'status' => $aksi === 'ajukan' ? 'DIAJUKAN' : 'DRAFT',
            'sumber' => 'UNIT', 'kontak' => mb_substr($u->nama_konsumen, 0, 100), 'tanggal' => $u->tgl_serah ?: $u->tgl_spk, 'total' => $r->tagihan,
            'ringkas' => mb_substr('SPK ' . $u->no_spk . ' · ' . $u->tipe_kendaraan . ($u->no_rangka ? ' · ' . $u->no_rangka : ''), 0, 255),
            'data' => json_encode(array('keys' => array('UNIT:' . $u->no_spk), 'id_unit' => (int) $u->id)), 'dibuat_oleh' => $this->user(), 'dibuat_pada' => date('Y-m-d H:i:s'),
            'diajukan_oleh' => $aksi === 'ajukan' ? $this->user() : '', 'diajukan_pada' => $aksi === 'ajukan' ? date('Y-m-d H:i:s') : null));
        $id = (int) $this->db->insert_id();
        $this->db->insert('tbl_acc_invoice_draft_dok', array('id_draft' => $id, 'sumber' => 'UNIT', 'no_dok' => $u->no_spk));
        return $id;
    }

    public function draft_status($id, $status, $catatan = '')
    {
        $d = $this->draft_get($id);
        if ( ! $d) return $this->gagal('Draft tidak ditemukan.');
        if ($d->status === 'ACC') return $this->gagal('Draft sudah di-ACC.');
        $u = array('status' => $status);
        if ($status === 'DIAJUKAN') $u += array('diajukan_oleh' => $this->user(), 'diajukan_pada' => date('Y-m-d H:i:s'), 'catatan' => '');
        if ($status === 'DITOLAK') { if (trim($catatan) === '') return $this->gagal('Tulis alasan penolakan.'); $u += array('catatan' => mb_substr(trim($catatan), 0, 255), 'acc_oleh' => $this->user(), 'acc_pada' => date('Y-m-d H:i:s')); }
        $this->db->where('id', $d->id)->update('tbl_acc_invoice_draft', $u);
        if ($status === 'BATAL') $this->db->where('id_draft', $d->id)->delete('tbl_acc_invoice_draft_dok');
        return true;
    }

    /** ACC oleh Finance: jurnal diposting & nomor invoice resmi terbit */
    public function draft_acc($id)
    {
        $this->error = '';
        if ( ! $this->boleh_acc()) return $this->gagal('Hanya Finance / Accounting yang boleh ACC invoice.');
        $d = $this->draft_get($id);
        if ( ! $d || ! in_array($d->status, array('DRAFT', 'DIAJUKAN'), true)) return $this->gagal('Draft tidak ditemukan / bukan status menunggu ACC.');
        $isi = $d->isi;
        if ($d->sumber === 'UNIT') {
            $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
            if ( ! $this->pj->posting((int) ($isi['id_unit'] ?? 0))) return $this->gagal($this->pj->error ?: 'Posting penjualan unit gagal.');
            $u = $this->db->select('id_faktur, no_spk, kode_cus')->get_where('tbl_mk_penjualan', array('id' => (int) $isi['id_unit']))->row();
            $idf = $u ? (int) $u->id_faktur : 0;
            if ($idf && ! $this->db->where(array('id_faktur' => $idf, 'sumber' => 'UNIT'))->count_all_results('tbl_acc_invoice_sumber'))
                $this->db->insert('tbl_acc_invoice_sumber', array('id_faktur' => $idf, 'sumber' => 'UNIT', 'no_dok' => $u->no_spk, 'kode_cus' => (string) $u->kode_cus, 'dibuat_pada' => date('Y-m-d H:i:s')));
        } else {
            $idf = $this->buat($isi['keys'] ?? array(), $isi['h'] ?? array(), $isi['lines'] ?? array(), $d->id);
            if ( ! $idf) return false;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $d->id)->update('tbl_acc_invoice_draft', array('status' => 'ACC', 'acc_oleh' => $this->user(), 'acc_pada' => $now, 'id_faktur' => $idf));
        $this->db->replace('tbl_acc_invoice_info', array('id_faktur' => $idf, 'id_draft' => $d->id, 'acc_oleh' => $this->user(), 'acc_pada' => $now));
        return $idf;
    }

    /** langsung ACC dari form (khusus Finance) */
    public function simpan_dan_acc(array $keys, array $h, array $lines, $id = 0)
    {
        $idd = $this->draft_simpan($keys, $h, $lines, $id, 'ajukan');
        if ( ! $idd) return false;
        $idf = $this->draft_acc($idd);
        if ( ! $idf) { $this->db->where('id', $idd)->update('tbl_acc_invoice_draft', array('status' => 'DIAJUKAN')); return false; }
        return $idf;
    }

    public function info($idFaktur)
    {
        return $this->db->get_where('tbl_acc_invoice_info', array('id_faktur' => (int) $idFaktur))->row();
    }

    /* =================== BERKAS (scan TTD & faktur pajak) =================== */
    public static function folder()
    {
        $d = FCPATH . 'uploads/invoice/';
        if ( ! is_dir($d)) { @mkdir($d, 0775, true); @file_put_contents($d . 'index.html', ''); @file_put_contents($d . '.htaccess', "Require all denied\nDeny from all\n"); }
        return $d;
    }

    /**
     * Simpan upload: gambar dikompres (sisi terpanjang maks 2480 px = A4 300 dpi, JPEG kualitas 85, putar sesuai EXIF),
     * PDF disimpan apa adanya. $jenis: TTD | FP
     */
    public function upload($idFaktur, $jenis, array $file, $nsfp = '')
    {
        $this->error = '';
        $this->load->model('accounting/Mod_acctrx');
        $f = $this->Mod_acctrx->faktur_get($idFaktur, 'AR');
        if ( ! $f || $f->status === 'BATAL') return $this->gagal('Invoice tidak ditemukan / batal.');
        if (empty($file['tmp_name']) || ! is_uploaded_file($file['tmp_name'])) {
            $kode = $file['error'] ?? 4;
            return $this->gagal($kode == 1 || $kode == 2 ? 'Ukuran file melebihi batas server (upload_max_filesize).' : 'Pilih file yang akan diupload.');
        }
        if ($file['size'] > 15 * 1024 * 1024) return $this->gagal('Ukuran file maksimal 15 MB.');
        $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : ($file['type'] ?? '');
        $nama = strtolower($jenis) . '_' . $f->id . '_' . date('YmdHis');
        $dir = self::folder();
        if ($mime === 'application/pdf') {
            $nama .= '.pdf';
            if ( ! move_uploaded_file($file['tmp_name'], $dir . $nama)) return $this->gagal('Gagal menyimpan file.');
        } elseif (in_array($mime, array('image/jpeg', 'image/png', 'image/webp', 'image/gif'), true)) {
            $nama .= '.jpg';
            if ( ! self::kompres($file['tmp_name'], $dir . $nama, $mime)) {
                $nama = preg_replace('/\.jpg$/', '.' . ($mime === 'image/png' ? 'png' : 'jpg'), $nama);
                if ( ! move_uploaded_file($file['tmp_name'], $dir . $nama)) return $this->gagal('Gagal menyimpan file.');
            }
        } else return $this->gagal('Format file harus JPG, PNG atau PDF.');
        $i = $this->info($f->id);
        if ( ! $i) { $this->db->insert('tbl_acc_invoice_info', array('id_faktur' => $f->id, 'acc_oleh' => '(sebelum v28)')); $i = $this->info($f->id); }
        $kol = $jenis === 'FP' ? 'fp' : 'ttd';
        $lama = $i->{$kol . '_file'};
        $this->db->where('id_faktur', $f->id)->update('tbl_acc_invoice_info', array($kol . '_file' => $nama, $kol . '_oleh' => $this->user(), $kol . '_pada' => date('Y-m-d H:i:s')));
        if ($lama && $lama !== $nama && is_file($dir . $lama)) @unlink($dir . $lama);
        if ($jenis === 'FP' && trim($nsfp) !== '') $this->db->where('id', $f->id)->update('tbl_acc_faktur', array('no_faktur_pajak' => mb_substr(trim($nsfp), 0, 30)));
        return array('file' => $nama, 'ukuran' => filesize($dir . $nama));
    }

    /** kompres gambar tetap tajam untuk cetak; false bila GD tidak tersedia */
    public static function kompres($src, $dst, $mime)
    {
        if ( ! function_exists('imagecreatetruecolor')) return false;
        switch ($mime) {
            case 'image/jpeg': $im = @imagecreatefromjpeg($src); break;
            case 'image/png': $im = @imagecreatefrompng($src); break;
            case 'image/webp': $im = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false; break;
            case 'image/gif': $im = @imagecreatefromgif($src); break;
            default: $im = false;
        }
        if ( ! $im) return false;
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $ex = @exif_read_data($src);
            $o = (int) ($ex['Orientation'] ?? 1);
            if ($o === 3) $im = imagerotate($im, 180, 0); elseif ($o === 6) $im = imagerotate($im, -90, 0); elseif ($o === 8) $im = imagerotate($im, 90, 0);
        }
        $w = imagesx($im); $h = imagesy($im); $max = 2480;
        $k = max($w, $h) > $max ? $max / max($w, $h) : 1;
        $nw = (int) round($w * $k); $nh = (int) round($h * $k);
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // latar putih untuk PNG transparan
        imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($out, true);
        $ok = imagejpeg($out, $dst, 85);
        imagedestroy($im); imagedestroy($out);
        return $ok;
    }

    public function berkas($idFaktur, $jenis)
    {
        $i = $this->info($idFaktur);
        $n = $i ? ($jenis === 'FP' ? $i->fp_file : $i->ttd_file) : '';
        $p = $n !== '' ? self::folder() . basename($n) : '';
        return $p !== '' && is_file($p) ? $p : null;
    }

    /* =================== v28: penjualan unit otomatis dari SPK baru =================== */
    /** buat data Penjualan Unit dari satu SPK (bila belum ada). Return id penjualan / false */
    public function dari_spk($idSpk)
    {
        $this->error = '';
        if ( ! $this->t('tbl_mk_spk') || ! $this->t('tbl_mk_penjualan')) return $this->gagal('Tabel SPK / penjualan belum ada.');
        $s = $this->db->get_where('tbl_mk_spk', array('id_spk' => (int) $idSpk), 1)->row();
        if ( ! $s) return $this->gagal('SPK tidak ditemukan.');
        $ada = $this->db->select('id')->group_start()->where('id_spk', $s->id_spk)->or_where('no_spk', $s->no_spk)->group_end()->get('tbl_mk_penjualan', 1)->row();
        if ($ada) return (int) $ada->id;
        $g = function ($k) use ($s) { return isset($s->$k) ? $s->$k : null; };
        $qty = max(1, (int) ($g('jml_unit') ?: $g('jumlah') ?: 1));
        $harga = (float) $g('total_hrg_jual') ?: (float) $g('hrg_on_the_road') * $qty;
        $bbn = (float) $g('biaya_bbn') * $qty;
        $ch = null;
        if ($g('id_chasis') && $this->t('tbl_mk_chasis')) $ch = $this->db->get_where('tbl_mk_chasis', array('chasis_id' => $g('id_chasis')), 1)->row();
        $cus = $this->t('tbl_customer') ? $this->db->select('kode_cus')->where('nama_cus', trim((string) $g('nama_pemesan')))->get('tbl_customer', 1)->row() : null;
        $warna = (string) ($g('warna') ?: $g('warna_tahun'));
        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        $id = $this->pj->simpan(array(
            'no_spk' => $s->no_spk, 'tgl_spk' => $s->tgl_spk, 'id_spk' => $s->id_spk, 'chasis_id' => $g('id_chasis'), 'kode_cus' => $cus ? $cus->kode_cus : '',
            'nama_konsumen' => $g('nama_npwp_pemesan') ?: $g('nama_pemesan'), 'npwp' => $g('npwp_pemesan'), 'tipe_kendaraan' => $g('type_kendaraan') . ($qty > 1 ? ' (' . $qty . ' unit)' : ''),
            'no_rangka' => $ch ? $ch->no_rangka : '', 'no_mesin' => $ch ? $ch->no_mesin : '', 'thn_produksi' => (string) ($g('thn_produksi') ?: ($ch ? $ch->thn_produksi : '')), 'warna' => $warna,
            'nama_sales' => (string) $g('user'), 'cara_bayar' => 'TUNAI', 'harga_otr' => $harga, 'bbn' => $bbn, 'diskon' => 0, 'termasuk_ppn' => 'Y',
            'ppn_persen' => $this->akuntansi->setting('ppn_persen', '11'), 'keterangan' => 'Otomatis dari SPK ' . $s->no_spk . ' — lengkapi cara bayar / leasing bila kredit.',
        ), (string) ($g('user') ?: $this->user()));
        if ( ! $id) return $this->gagal($this->pj->error);
        return $id;
    }

    /** SPK yang dibuat setelah fitur ini aktif dan belum punya data penjualan -> dibuatkan otomatis */
    public function sinkron_spk_baru()
    {
        if ( ! $this->t('tbl_mk_spk') || ! $this->t('tbl_mk_penjualan')) return 0;
        $A = $this->akuntansi;
        $mulai = $A->setting('mk_spk_mulai_id');
        if ($mulai === '') { $m = $this->db->select_max('id_spk')->get('tbl_mk_spk')->row(); $A->simpan_setting(array('mk_spk_mulai_id' => (string) (int) $m->id_spk)); return 0; }
        $n = 0;
        foreach ($this->db->query('SELECT s.id_spk FROM tbl_mk_spk s LEFT JOIN tbl_mk_penjualan p ON p.id_spk = s.id_spk OR p.no_spk = s.no_spk WHERE s.id_spk > ? AND p.id IS NULL ORDER BY s.id_spk LIMIT 50', array((int) $mulai))->result() as $r)
            if ($this->dari_spk($r->id_spk)) $n++;
        return $n;
    }

    /* ---------------- data cetak ---------------- */
    public function cetak($id)
    {
        $this->load->model('accounting/Mod_acctrx');
        $f = $this->Mod_acctrx->faktur_get($id, 'AR');
        if ( ! $f) return null;
        $f->sumber = $this->db->order_by('id')->get_where('tbl_acc_invoice_sumber', array('id_faktur' => $f->id))->result();
        $f->info = $this->info($f->id);
        $f->draft = false;
        return $this->lengkapi($f);
    }

    /** cetak draft (belum ACC): watermark DRAFT, nomor sementara */
    public function cetak_draft($id)
    {
        $d = $this->draft_get($id);
        if ( ! $d) return null;
        if ($d->sumber === 'UNIT') return null;
        $h = $d->isi['h'] ?? array(); $L = $d->isi['lines'] ?? array();
        $t = self::hitung_total($h, $L);
        $f = (object) array('id' => 0, 'no_faktur' => $d->no_draft, 'tanggal' => $d->tanggal, 'jatuh_tempo' => tgl_sql($h['jatuh_tempo'] ?? '') ?: $d->tanggal, 'kontak' => $d->kontak,
            'no_referensi' => (string) ($h['no_referensi'] ?? ''), 'no_faktur_pajak' => '', 'subtotal' => $t['subtotal'], 'diskon' => $t['diskon'], 'ppn_persen' => to_number($h['ppn_persen'] ?? 0),
            'ppn' => $t['ppn'], 'total' => $t['total'], 'terbayar' => 0, 'status' => 'DRAFT', 'info' => null, 'draft' => $d);
        $f->detail = array();
        foreach ($L as $l) { $q = to_number($l['qty'] ?? 1); $p = to_number($l['harga'] ?? 0); $f->detail[] = (object) array('keterangan' => $l['keterangan'], 'qty' => $q, 'harga' => $p, 'jumlah' => round($q * $p, 2)); }
        $f->sumber = array();
        foreach ($d->dok as $k) $f->sumber[] = (object) array('sumber' => $k->sumber, 'no_dok' => $k->no_dok, 'kode_cus' => '');
        return $this->lengkapi($f);
    }

    private function lengkapi($f)
    {
        $kode = ''; foreach ($f->sumber as $s) if ($s->kode_cus !== '') { $kode = $s->kode_cus; break; }
        if ($kode === '') foreach ($f->sumber as $s) if ($s->sumber !== 'UNIT') { $r = $this->rincian($s->sumber, $s->no_dok); if ($r && $r['info']['kode_cus'] !== '') { $kode = $r['info']['kode_cus']; break; } }
        $f->cus = null;
        if ($this->t('tbl_customer')) {
            if ($kode !== '') $f->cus = $this->db->get_where('tbl_customer', array('kode_cus' => $kode))->row();
            if ( ! $f->cus) $f->cus = $this->db->where('nama_cus', $f->kontak)->limit(1)->get('tbl_customer')->row();
        }
        // referensi per dokumen
        $f->ref = array(); $f->unit = null;
        foreach ($f->sumber as $s) {
            if ($s->sumber === 'UNIT') {
                $u = $this->db->get_where('tbl_mk_penjualan', array('no_spk' => $s->no_dok))->row();
                if ($u) {
                    $f->ref[] = array_filter(array('SPK' => $u->no_spk, 'Unit' => $u->tipe_kendaraan, 'No. rangka' => $u->no_rangka, 'No. mesin' => $u->no_mesin, 'Tahun' => $u->thn_produksi, 'Warna' => $u->warna,
                        'Pembayaran' => $u->cara_bayar === 'KREDIT' ? 'Kredit ' . $u->leasing . ($u->tenor ? ' ' . $u->tenor . ' bln' : '') : 'Tunai'), function ($v) { return trim((string) $v) !== ''; });
                    $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
                    $by = $this->db->order_by('tanggal')->get_where('tbl_mk_penjualan_bayar', array('id_penjualan' => $u->id))->result();
                    $f->unit = Mod_penjualan_unit::hitung(clone $u, $by); $f->unit->bayar = $by;
                }
                continue;
            }
            $r = $this->rincian($s->sumber, $s->no_dok);
            if ( ! $r) continue;
            $i = $r['info']['ref']; $x = array();
            if ($s->sumber === 'WO') { $x = array('WO' => $s->no_dok, 'Jenis' => $i['jenis'] ?? '', 'No. polisi' => $i['nopol'] ?? '', 'VIN' => $i['vin'] ?? '', 'Unit' => $i['unit'] ?? '', 'Pemilik' => $i['pemilik'] ?? ''); }
            else $x = array('DO' => $i['do'] ?? $s->no_dok, 'PO customer' => $i['po_cus'] ?? '', 'No. PO' => $i['po'] ?? '', 'Penawaran' => $i['penawaran'] ?? '');
            $f->ref[] = array_filter($x, function ($v) { return trim((string) $v) !== ''; });
        }
        $l = (string) $this->session->userdata('lokasi');
        $f->apl = ($l !== '' ? $this->db->get_where('aplikasi', array('lokasi' => $l))->row() : null) ?: $this->db->get('aplikasi', 1)->row();
        $f->set = $this->setting();
        return $f;
    }
}

/** label jenis bayar WO (sama dengan Mod_lapservice::$CIW) */
if ( ! function_exists('Mod_lapservice_label')) {
    function Mod_lapservice_label($k)
    {
        $m = array('C' => 'Cash', 'I' => 'Internal', 'W' => 'Warranty', 'GW' => 'Goodwill');
        return $m[$k] ?? ($k ?: 'Cash');
    }
}
