<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard Marketing Sales (gaya Sinar Express).
 * Semua angka penjualan diambil dari Mod_penjualan_unit::daftar() agar sama persis dengan
 * menu Penjualan Unit & Laporan Penjualan Sales. Target bulanan per sales disimpan di tbl_mk_target.
 */
class Mod_mk_dashboard extends CI_Model
{
    public static $BULAN = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
    public $error = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        $this->skema();
    }

    /* ======================= skema & menu ======================= */
    public function skema()
    {
        if ($this->session && $this->session->userdata('skema_mk_v10') === 'ok') return;
        $db = $this->db; $d = $db->db_debug; $db->db_debug = false;
        $db->query("CREATE TABLE IF NOT EXISTS tbl_mk_target (
            id int NOT NULL AUTO_INCREMENT, periode char(7) NOT NULL, nama_sales varchar(60) NOT NULL,
            target_unit int NOT NULL DEFAULT 0, target_nilai decimal(16,2) NOT NULL DEFAULT 0,
            diubah_oleh varchar(50) NOT NULL DEFAULT '', diubah_pada datetime NULL DEFAULT NULL,
            PRIMARY KEY (id), UNIQUE KEY uk_mkt (periode, nama_sales)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        // menu "Dashboard Marketing" di urutan teratas Marketing Sales, hak akses disalin dari List SPK
        if ( ! $db->get_where('tbl_submenu', array('link' => 'MarketingDashboard'), 1)->row()) {
            $ref = $db->query("SELECT id_submenu, id_menu FROM tbl_submenu WHERE link IN ('ListSpk','PenjualanUnit','Chasis') ORDER BY FIELD(link,'ListSpk','PenjualanUnit','Chasis') LIMIT 1")->row();
            if ($ref) {
                $db->insert('tbl_submenu', array('nama_submenu' => 'Dashboard Marketing', 'link' => 'MarketingDashboard', 'icon' => 'fas fa-chart-pie',
                    'id_menu' => $ref->id_menu, 'is_active' => 'Y', 'urutan' => 0));
                $baru = (int) $db->insert_id();
                if ($baru) $db->query("INSERT INTO tbl_akses_submenu (id_level, id_submenu, view_level, add_level, edit_level, delete_level, print_level, upload_level)
                    SELECT id_level, ?, view_level, add_level, edit_level, delete_level, print_level, upload_level FROM tbl_akses_submenu WHERE id_submenu = ?", array($baru, $ref->id_submenu));
                if ($this->session) $this->session->unset_userdata('menu_cache');
            }
        }
        $db->db_debug = $d;
        if ($this->session && $db->table_exists('tbl_mk_target')) $this->session->set_userdata('skema_mk_v10', 'ok');
    }

    /* ======================= util ======================= */
    private static function persen($kini, $lalu)
    {
        if ($lalu <= 0) return $kini > 0 ? null : false;  // null = "baru", false = tidak ada data untuk dibandingkan
        return round(($kini - $lalu) / $lalu * 100, 1);
    }

    private static function jumlah($rows, $k) { $t = 0.0; foreach ($rows as $r) $t += (float) $r->$k; return $t; }

    /** penerimaan kas (semua SPK) per tanggal, sesuai filter wilayah / sales */
    private function penerimaan($dari, $sampai, $wilayah, $sales)
    {
        $db = $this->db->select('b.tanggal, b.jumlah, b.jenis')->from('tbl_mk_penjualan_bayar b')->join('tbl_mk_penjualan p', 'p.id = b.id_penjualan')
            ->where('b.tanggal >=', $dari)->where('b.tanggal <=', $sampai)->where('p.status', 'AKTIF');
        if ($wilayah !== null) { $w = (array) $wilayah; if ($w) $db->where_in('p.wilayah', $w); else $db->where('1 = 0', null, false); }
        if ($sales !== '') $db->where('p.nama_sales', $sales);
        return $db->get()->result();
    }

    public function target($periode)
    {
        $o = array();
        if ( ! $this->db->table_exists('tbl_mk_target')) return $o;
        foreach ($this->db->get_where('tbl_mk_target', array('periode' => $periode))->result() as $r) $o[strtoupper($r->nama_sales)] = $r;
        return $o;
    }

    /* ======================= ringkasan dashboard ======================= */
    /**
     * $periode YYYY-MM, $wilayah null = semua / array nama wilayah, $sales '' = semua.
     */
    public function ringkasan($periode, $wilayah = null, $sales = '')
    {
        $hari  = date('Y-m-d');
        $awal  = $periode . '-01';
        $akhir = date('Y-m-t', strtotime($awal));
        $berjalan = $periode === date('Y-m');
        $sampai = $berjalan ? $hari : $akhir;                         // posisi angka (hari ini / akhir bulan)
        $f = array('wilayah' => $wilayah, 'sales' => $sales);

        // 12 bulan terakhir s.d. periode (sekali ambil, lalu dibagi di PHP)
        $awal12 = date('Y-m-01', strtotime($awal . ' -11 months'));
        $semua12 = $this->pj->daftar($f + array('dari' => $awal12, 'sampai' => $akhir, 'per' => $sampai));
        $aktif12 = array_values(array_filter($semua12, function ($r) { return $r->status === 'AKTIF'; }));

        $diBulan = function ($rows, $dari, $ke) { return array_values(array_filter($rows, function ($r) use ($dari, $ke) { return $r->tgl_spk >= $dari && $r->tgl_spk <= $ke; })); };
        $jual = $diBulan($aktif12, $awal, $akhir);
        $batal = count(array_filter($diBulan($semua12, $awal, $akhir), function ($r) { return $r->status === 'BATAL'; }));

        // pembanding: bulan lalu, pada rentang hari yang sama bila bulan berjalan
        $awalL = date('Y-m-01', strtotime($awal . ' -1 month'));
        $hariKe = (int) date('d', strtotime($sampai));
        $akhirL = $berjalan ? date('Y-m-d', strtotime($awalL . ' +' . (min($hariKe, (int) date('t', strtotime($awalL))) - 1) . ' days')) : date('Y-m-t', strtotime($awalL));
        $jualL = $diBulan($aktif12, $awalL, $akhirL);

        $terima  = $this->penerimaan($awal, $sampai, $wilayah, $sales);
        $terimaL = $this->penerimaan($awalL, $akhirL, $wilayah, $sales);

        // piutang terbuka (semua SPK aktif sampai akhir periode)
        $piutang = array_values(array_filter($this->pj->daftar($f + array('sampai' => $akhir, 'per' => $sampai, 'aktif' => 1)), function ($r) { return $r->sisa > 0.5; }));
        usort($piutang, function ($a, $b) { return $b->telat <=> $a->telat ?: $b->umur <=> $a->umur; });

        // target
        $tgt = $this->target($periode);
        $tgtUnit = 0; $tgtNilai = 0.0;
        foreach ($tgt as $k => $t) if ($sales === '' || $k === strtoupper($sales)) { $tgtUnit += (int) $t->target_unit; $tgtNilai += (float) $t->target_nilai; }

        $k = array(
            'unit' => count($jual), 'unit_lalu' => count($jualL), 'unit_pct' => self::persen(count($jual), count($jualL)),
            'netto' => self::jumlah($jual, 'netto'), 'netto_lalu' => self::jumlah($jualL, 'netto'),
            'terima' => self::jumlah($terima, 'jumlah'), 'n_terima' => count($terima), 'terima_lalu' => self::jumlah($terimaL, 'jumlah'),
            'piutang' => self::jumlah($piutang, 'sisa'), 'n_piutang' => count($piutang),
            'telat' => count(array_filter($piutang, function ($r) { return $r->telat > 0; })),
            'telat_nilai' => self::jumlah(array_filter($piutang, function ($r) { return $r->telat > 0; }), 'sisa'),
            'tunggu_leasing' => self::jumlah(array_filter($piutang, function ($r) { return $r->status_bayar === 'TUNGGU LEASING'; }), 'sisa'),
            'diskon' => self::jumlah($jual, 'diskon'), 'otr' => self::jumlah($jual, 'harga_otr'), 'batal' => $batal,
            'kredit' => count(array_filter($jual, function ($r) { return $r->cara_bayar === 'KREDIT'; })),
            'target_unit' => $tgtUnit, 'target_nilai' => $tgtNilai,
        );
        $k['netto_pct']  = self::persen($k['netto'], $k['netto_lalu']);
        $k['terima_pct'] = self::persen($k['terima'], $k['terima_lalu']);
        $k['diskon_pct'] = $k['otr'] > 0 ? round($k['diskon'] / $k['otr'] * 100, 1) : 0;
        $k['capai_unit'] = $tgtUnit > 0 ? round($k['unit'] / $tgtUnit * 100, 1) : null;
        $k['capai_nilai'] = $tgtNilai > 0 ? round($k['netto'] / $tgtNilai * 100, 1) : null;
        $k['tunai'] = $k['unit'] - $k['kredit'];

        // grafik harian (bulan terpilih)
        $harian = array();
        for ($t = strtotime($awal); $t <= strtotime($akhir); $t += 86400) $harian[date('Y-m-d', $t)] = array('l' => date('d/m', $t), 'unit' => 0, 'netto' => 0.0, 'terima' => 0.0);
        foreach ($jual as $r) if (isset($harian[$r->tgl_spk])) { $harian[$r->tgl_spk]['unit']++; $harian[$r->tgl_spk]['netto'] += $r->netto; }
        foreach ($terima as $b) if (isset($harian[$b->tanggal])) $harian[$b->tanggal]['terima'] += (float) $b->jumlah;
        if ($berjalan) $harian = array_slice($harian, 0, $hariKe, true);  // jangan gambar hari yang belum lewat

        // grafik 12 bulan
        $bulanan = array();
        for ($i = 11; $i >= 0; $i--) { $m = date('Y-m', strtotime($awal . " -$i months")); $bulanan[$m] = array('l' => self::$BULAN[(int) substr($m, 5)] . ' ' . substr($m, 2, 2), 'unit' => 0, 'netto' => 0.0, 'terima' => 0.0); }
        foreach ($aktif12 as $r) { $m = substr($r->tgl_spk, 0, 7); if (isset($bulanan[$m])) { $bulanan[$m]['unit']++; $bulanan[$m]['netto'] += $r->netto; } }
        foreach ($this->penerimaan($awal12, $sampai, $wilayah, $sales) as $b) { $m = substr($b->tanggal, 0, 7); if (isset($bulanan[$m])) $bulanan[$m]['terima'] += (float) $b->jumlah; }

        // status pembayaran SPK bulan ini
        $urut = array('BELUM BAYAR' => 0, 'SEBAGIAN' => 0, 'TUNGGU LEASING' => 0, 'LUNAS' => 0, 'LEBIH BAYAR' => 0);
        foreach ($jual as $r) if (isset($urut[$r->status_bayar])) $urut[$r->status_bayar]++;
        if ( ! $urut['LEBIH BAYAR']) unset($urut['LEBIH BAYAR']);

        // peringkat sales + target
        $ps = array();
        foreach ($jual as $r) {
            $n = $r->nama_sales !== '' ? strtoupper($r->nama_sales) : '(TANPA SALES)';
            if ( ! isset($ps[$n])) $ps[$n] = array('nama' => $n, 'unit' => 0, 'netto' => 0.0, 'diterima' => 0.0);
            $ps[$n]['unit']++; $ps[$n]['netto'] += $r->netto; $ps[$n]['diterima'] += $r->diterima;
        }
        foreach ($tgt as $n => $t) if (($sales === '' || $n === strtoupper($sales)) && ! isset($ps[$n]) && ((int) $t->target_unit || (float) $t->target_nilai))
            $ps[$n] = array('nama' => $n, 'unit' => 0, 'netto' => 0.0, 'diterima' => 0.0);
        foreach ($ps as $n => &$s) { $s['t_unit'] = isset($tgt[$n]) ? (int) $tgt[$n]->target_unit : 0; $s['t_nilai'] = isset($tgt[$n]) ? (float) $tgt[$n]->target_nilai : 0; }
        unset($s);
        usort($ps, function ($a, $b) { return $b['unit'] <=> $a['unit'] ?: $b['netto'] <=> $a['netto']; });

        // tipe terlaris
        $pt = array();
        foreach ($jual as $r) { $n = $r->tipe_kendaraan ?: '(tanpa tipe)'; if ( ! isset($pt[$n])) $pt[$n] = array('nama' => $n, 'unit' => 0, 'netto' => 0.0); $pt[$n]['unit']++; $pt[$n]['netto'] += $r->netto; }
        usort($pt, function ($a, $b) { return $b['unit'] <=> $a['unit'] ?: $b['netto'] <=> $a['netto']; });

        // cara bayar / leasing
        $pb = array();
        foreach ($jual as $r) { $n = $r->cara_bayar === 'KREDIT' ? ($r->leasing ?: 'Kredit (leasing ?)') : 'Tunai'; $pb[$n] = ($pb[$n] ?? 0) + 1; }
        arsort($pb);

        // penjualan terbaru (tanpa batas bulan)
        $baru = array();
        $q = $this->db->select('id')->from('tbl_mk_penjualan');
        if ($wilayah !== null) { $w = (array) $wilayah; if ($w) $q->where_in('wilayah', $w); else $q->where('1 = 0', null, false); }
        if ($sales !== '') $q->where('nama_sales', $sales);
        $ids = array_column($q->order_by('tgl_spk', 'DESC')->order_by('id', 'DESC')->limit(8)->get()->result_array(), 'id');
        if ($ids) {
            $rows = $this->db->where_in('id', $ids)->get('tbl_mk_penjualan')->result();
            $byr = $this->pj->bayar_per($ids);
            foreach ($rows as $r) Mod_penjualan_unit::hitung($r, $byr[$r->id] ?? array());
            usort($rows, function ($a, $b) { return strcmp($b->tgl_spk . sprintf('%09d', $b->id), $a->tgl_spk . sprintf('%09d', $a->id)); });
            foreach ($rows as $r) $baru[] = array('id' => (int) $r->id, 'no_spk' => $r->no_spk, 'tgl' => $r->tgl_spk, 'konsumen' => $r->nama_konsumen, 'tipe' => $r->tipe_kendaraan,
                'sales' => $r->nama_sales, 'cara' => $r->cara_bayar, 'leasing' => $r->leasing, 'netto' => $r->netto, 'diterima' => $r->diterima, 'sisa' => $r->sisa,
                'status' => $r->status_bayar, 'pct' => $r->tagihan > 0 ? min(100, round($r->diterima / $r->tagihan * 100)) : 0);
        }

        $tagih = array();
        foreach (array_slice($piutang, 0, 8) as $r) $tagih[] = array('id' => (int) $r->id, 'no_spk' => $r->no_spk, 'konsumen' => $r->nama_konsumen, 'sales' => $r->nama_sales,
            'sisa' => $r->sisa, 'telat' => $r->telat, 'umur' => $r->umur, 'status' => $r->status_bayar, 'est' => $r->tgl_est_lunas, 'leasing' => $r->leasing);
        $umur = array('0-30' => 0.0, '31-60' => 0.0, '61-90' => 0.0, '> 90' => 0.0);
        foreach ($piutang as $r) { $u = $r->umur; $umur[$u <= 30 ? '0-30' : ($u <= 60 ? '31-60' : ($u <= 90 ? '61-90' : '> 90'))] += $r->sisa; }

        // hal yang perlu perhatian
        $perhatian = array(
            'belum_posting' => count(array_filter($this->pj->daftar($f + array('sampai' => $akhir, 'aktif' => 1)), function ($r) { return ! $r->id_faktur; })),
            'telat' => $k['telat'], 'tanpa_est' => count(array_filter($piutang, function ($r) { return ! $r->tgl_est_lunas; })),
            'spk_belum' => null, 'stok_lama' => null,
        );

        return array('periode' => $periode, 'awal' => $awal, 'akhir' => $akhir, 'sampai' => $sampai, 'berjalan' => $berjalan,
            'banding' => array($awalL, $akhirL), 'kpi' => $k, 'harian' => array_values($harian), 'bulanan' => array_values($bulanan),
            'status' => $urut, 'sales' => array_slice($ps, 0, 10), 'tipe' => array_slice($pt, 0, 6), 'bayar' => $pb,
            'terbaru' => $baru, 'tagih' => $tagih, 'umur' => $umur, 'perhatian' => $perhatian);
    }

    /** ringkasan stok chasis (tabel tanpa kolom wilayah: tampil untuk semua) */
    public function stok()
    {
        if ( ! $this->db->table_exists('tbl_mk_chasis')) return null;
        $rows = $this->db->select('type_body, nama_customer, tgl_masuk')->get_where('tbl_mk_chasis', array('status_chasis' => 'S'))->result();
        $o = array('total' => count($rows), 'dipesan' => 0, 'bebas' => 0, 'umur' => array('0-30' => 0, '31-90' => 0, '> 90' => 0), 'tipe' => array());
        $hari = time();
        foreach ($rows as $r) {
            if (trim((string) $r->nama_customer) !== '') $o['dipesan']++; else $o['bebas']++;
            $t = strtotime((string) $r->tgl_masuk);
            $u = $t && $t > 0 && $r->tgl_masuk !== '0000-00-00' ? (int) floor(($hari - $t) / 86400) : 0;
            $o['umur'][$u <= 30 ? '0-30' : ($u <= 90 ? '31-90' : '> 90')]++;
            $n = trim((string) $r->type_body) ?: '(tanpa tipe)'; $o['tipe'][$n] = ($o['tipe'][$n] ?? 0) + 1;
        }
        arsort($o['tipe']); $o['tipe'] = array_slice($o['tipe'], 0, 5, true);
        return $o;
    }

    /** SPK (List SPK) 60 hari terakhir yang belum dicatat di Penjualan Unit */
    public function spk_belum_dicatat()
    {
        if ( ! $this->db->table_exists('tbl_mk_spk')) return null;
        return (int) $this->db->query("SELECT COUNT(*) n FROM tbl_mk_spk s WHERE s.tgl_spk >= ? AND s.no_spk <> ''
            AND NOT EXISTS (SELECT 1 FROM tbl_mk_penjualan p WHERE p.no_spk = s.no_spk COLLATE utf8mb4_general_ci)", array(date('Y-m-d', strtotime('-60 days'))))->row()->n;
    }

    /* ======================= target ======================= */
    public function target_simpan($periode, array $nama, array $unit, array $nilai, $user)
    {
        $this->error = '';
        if ( ! preg_match('/^\d{4}-\d{2}$/', $periode)) { $this->error = 'Periode tidak valid.'; return false; }
        $this->db->trans_begin();
        foreach ($nama as $i => $n) {
            $n = strtoupper(mb_substr(trim((string) $n), 0, 60));
            if ($n === '') continue;
            $u = max(0, (int) ($unit[$i] ?? 0));
            $v = max(0, (float) preg_replace('/[^\d]/', '', (string) ($nilai[$i] ?? '0')));
            $ada = $this->db->get_where('tbl_mk_target', array('periode' => $periode, 'nama_sales' => $n), 1)->row();
            if ( ! $u && ! $v) { if ($ada) $this->db->delete('tbl_mk_target', array('id' => $ada->id)); continue; }
            $d = array('target_unit' => $u, 'target_nilai' => $v, 'diubah_oleh' => mb_substr((string) $user, 0, 50), 'diubah_pada' => date('Y-m-d H:i:s'));
            if ($ada) $this->db->update('tbl_mk_target', $d, array('id' => $ada->id));
            else $this->db->insert('tbl_mk_target', $d + array('periode' => $periode, 'nama_sales' => $n));
        }
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); $this->error = 'Target gagal disimpan.'; return false; }
        $this->db->trans_commit();
        return true;
    }
}
