<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Laporan Penjualan Sales bulanan (sekali klik untuk tutup bulan):
 * ringkasan, rincian penjualan, penerimaan kas, piutang & umur, rekap sales, usulan jurnal — tampil, cetak & Excel.
 * Tombol "Posting ke akuntansi" menjurnal semua penjualan / penerimaan bulan itu yang belum dijurnal.
 */
class LaporanSales extends MY_Controller
{
    private static $BULAN = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');

    public function __construct()
    {
        parent::__construct();
        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        $this->wajib('view');
    }

    private function param()
    {
        $p = (string) $this->input->get_post('periode');
        if ( ! preg_match('/^\d{4}-\d{2}$/', $p)) $p = date('Y-m', strtotime('first day of last month'));
        if ((int) date('d') > 20 && ! $this->input->get_post('periode')) $p = date('Y-m'); // akhir bulan: default bulan berjalan
        $w = (string) $this->input->get_post('wilayah');
        $boleh = $this->wilayah_akses();
        $wil = $w !== '' && in_array($w, $boleh, true) ? array($w) : ($this->wilayah_semua() ? null : $boleh);
        return array($p, $wil, $w !== '' && in_array($w, $boleh, true) ? $w : '', trim((string) $this->input->get_post('sales')));
    }

    public static function nama_periode($p) { return self::$BULAN[(int) substr($p, 5, 2)] . ' ' . substr($p, 0, 4); }

    public function index()
    {
        list($p, $wil, $w, $sales) = $this->param();
        $L = $this->pj->laporan($p, $wil, $sales);
        $this->template->load('layoutbackend', 'marketing/laporan_sales', array('page' => 'Laporan Penjualan Sales', 'judul' => 'Marketing Sales',
            'L' => $L, 'periode' => $p, 'nama_periode' => self::nama_periode($p), 'wil' => $w, 'sales' => $sales, 'akses' => $this->hak_akses(),
            'wilayah' => $this->wilayah_akses(), 'wil_semua' => $this->wilayah_semua(), 'daftar_sales' => $this->pj->sales_list(), 'set' => $this->pj->setting()));
    }

    public function cetak()
    {
        $this->wajib('print');
        list($p, $wil, $w, $sales) = $this->param();
        $this->load->view('marketing/laporan_sales_cetak', array('L' => $this->pj->laporan($p, $wil, $sales), 'nama_periode' => self::nama_periode($p), 'wil' => $w, 'sales' => $sales,
            'apl' => $this->db->get('aplikasi', 1)->row(), 'user' => (string) $this->session->userdata('full_name')));
    }

    /** posting semua penjualan & penerimaan periode ini yang belum dijurnal */
    public function posting()
    {
        $this->wajib('edit');
        list($p, $wil, $w, $sales) = $this->param();
        $L = $this->pj->laporan($p, $wil, $sales);
        $ok = 0; $gagal = array();
        $ids = array();
        foreach (array_merge($L['jual'], $L['piutang']) as $r) $ids[$r->id] = $r;
        foreach ($L['terima'] as $b) $ids[$b->pj->id] = $b->pj;
        foreach ($ids as $r) {
            if ($r->tgl_spk > $L['akhir']) continue;
            $sudah = (bool) $r->id_faktur;
            if ($this->pj->posting($r->id)) { if ( ! $sudah) $ok++; } else $gagal[] = 'SPK ' . $r->no_spk . ': ' . $this->pj->error;
        }
        $this->json(array('status' => ! $gagal, 'pesan' => $ok . ' penjualan baru diposting; penerimaan yang belum dijurnal ikut diposting.' . ($gagal ? ' Gagal: ' . implode(' | ', array_slice($gagal, 0, 5)) : '')));
    }

    /** Excel untuk akuntansi (6 sheet) */
    public function excel()
    {
        $this->wajib('print');
        list($p, $wil, $w, $sales) = $this->param();
        $L = $this->pj->laporan($p, $wil, $sales);
        $K = $L['kpi']; $np = self::nama_periode($p);
        $apl = $this->db->get('aplikasi', 1)->row();
        $per = 'Periode ' . $np . ' (' . date('d/m/Y', strtotime($L['awal'])) . ' – ' . date('d/m/Y', strtotime($L['akhir'])) . ')' . ($w ? ' · Cabang ' . $w : ' · Semua cabang') . ($sales ? ' · Sales ' . $sales : '');
        $dibuat = 'Dibuat ' . date('d/m/Y H:i') . ' oleh ' . $this->session->userdata('full_name') . ' dari TOP ERP › Laporan Penjualan Sales';
        $tg = function ($d) { return $d ? new DateTime($d) : ''; };
        $rp = function ($v, $s = 'rp') { return array('v' => (float) $v, 's' => $s); };
        $t = function ($v, $s = 'teks') { return array('v' => (string) $v, 's' => $s); };
        $d = function ($v) use ($tg) { return array('v' => $tg($v), 's' => 'tgl'); };
        $kop = function ($judul) use ($apl, $per) { return array(array(array('v' => ($apl->nama_owner ?? 'PT. Transforma Oto Prima') . ' — ' . $judul, 's' => 'judul')), array(array('v' => $per, 's' => 'sub')), array()); };

        /* 1. Rincian penjualan (format laporan sales + kolom akuntansi) */
        $H = array('No', 'Tgl SPK', 'No. SPK', 'Konsumen', 'NPWP', 'Cabang', 'Sales', 'Tipe kendaraan', 'No. rangka', 'No. mesin', 'Cara bayar', 'Leasing',
            'Harga jual (OTR)', 'Diskon', 'Harga netto', 'BBN (titipan)', 'DPP', 'PPN', 'Total tagihan', 'Tanda jadi', 'DP & angsuran DP', 'Pencairan leasing', 'Pelunasan / lain',
            'Total diterima', 'Sisa piutang', 'Est. pelunasan', 'Status bayar', 'Mediator', 'Fee mediator', 'Komisi sales', 'Status jurnal', 'Keterangan');
        $rows = $kop('Rincian Penjualan Unit'); $rows[] = array_map(function ($h) { return array('v' => $h, 's' => 'kepala'); }, $H);
        $r0 = count($rows) + 1;
        foreach ($L['jual'] as $i => $r) {
            $n = $r0 + $i;
            $rows[] = array(array('v' => $i + 1, 's' => 'angka'), $d($r->tgl_spk), $t($r->no_spk), $t($r->nama_konsumen), $t($r->npwp), $t($r->wilayah), $t($r->nama_sales), $t($r->tipe_kendaraan),
                $t($r->no_rangka), $t($r->no_mesin), $t($r->cara_bayar === 'KREDIT' ? 'Kredit' : 'Tunai'), $t($r->leasing),
                $rp($r->harga_otr), $rp($r->diskon), array('f' => "M$n-N$n", 's' => 'rp'), $rp($r->bbn), $rp($r->dpp), $rp($r->ppn), array('f' => "P$n+Q$n+R$n", 's' => 'rp'),
                $rp($r->tj), $rp($r->dp), $rp($r->leasing_cair), $rp($r->pelunasan + $r->lain), array('f' => "SUM(T$n:W$n)", 's' => 'rp'),
                array('f' => "S$n-X$n", 's' => $r->telat > 0 ? 'rp_merah' : 'rp'), $d($r->tgl_est_lunas), $t($r->status_bayar . ($r->telat ? ' (telat ' . $r->telat . ' hr)' : ''), $r->telat ? 'teks_merah' : 'teks'),
                $t($r->nama_mediator), $rp($r->fee_mediator), $rp($r->komisi_sales), $t($r->id_faktur ? 'Sudah dijurnal' : 'Belum dijurnal'), $t($r->keterangan));
        }
        $rn = count($rows); $tot = array(array('v' => 'TOTAL ' . count($L['jual']) . ' unit', 's' => 'total'));
        for ($c = 1; $c < count($H); $c++) {
            $col = self::kol($c);
            $tot[] = in_array($col, array('M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'AC', 'AD'), true) ? array('f' => $L['jual'] ? "SUM({$col}{$r0}:{$col}{$rn})" : '0', 's' => 'total') : array('v' => '', 's' => 'total');
        }
        $rows[] = $tot;
        $rows[] = array(); $rows[] = array(array('v' => 'Netto = OTR − diskon. BBN adalah titipan biro jasa (bukan pendapatan, bukan objek PPN). DPP/PPN dihitung dari (netto − BBN)' . ' sesuai pilihan harga termasuk / belum termasuk PPN di tiap SPK. Total tagihan = DPP + PPN + BBN. Sisa piutang = tagihan − total diterima s.d. ' . date('d/m/Y', strtotime($L['akhir'])) . '.', 's' => 'sub'));
        $sh1 = array('nama' => 'Rincian Penjualan', 'baris' => $rows, 'beku' => 4, 'filter' => 'A4:' . self::kol(count($H) - 1) . $rn,
            'lebar' => array(5, 11, 13, 28, 18, 11, 12, 26, 20, 16, 9, 14, 15, 13, 15, 13, 15, 13, 15, 13, 14, 15, 14, 15, 15, 11, 18, 16, 13, 13, 14, 30));

        /* 2. Penerimaan kas bulan ini (untuk rekonsiliasi bank & jurnal penerimaan) */
        $rows = $kop('Penerimaan Kas dari Penjualan Unit');
        $rows[] = array_map(function ($h) { return array('v' => $h, 's' => 'kepala'); }, array('No', 'Tanggal', 'No. SPK', 'Konsumen', 'Sales', 'Jenis', 'Metode', 'Akun kas/bank', 'No. bukti', 'Jumlah', 'Status jurnal', 'Keterangan'));
        $r0 = count($rows) + 1;
        foreach ($L['terima'] as $i => $b) $rows[] = array(array('v' => $i + 1, 's' => 'angka'), $d($b->tanggal), $t($b->pj->no_spk), $t($b->pj->nama_konsumen), $t($b->pj->nama_sales),
            $t(Mod_penjualan_unit::$BAYAR[$b->jenis] . ($b->angsuran_ke ? ' ke-' . $b->angsuran_ke : '')), $t($b->metode), $t($b->kode_akun_kas ?: '(default)'), $t($b->no_bukti), $rp($b->jumlah),
            $t($b->id_pelunasan ? 'Sudah dijurnal' : 'Belum dijurnal'), $t($b->keterangan));
        $rn = count($rows);
        $rows[] = array(array('v' => 'TOTAL PENERIMAAN', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'),
            array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('f' => $L['terima'] ? "SUM(J$r0:J$rn)" : '0', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'));
        $sh2 = array('nama' => 'Penerimaan Kas', 'baris' => $rows, 'beku' => 4, 'filter' => 'A4:L' . $rn, 'lebar' => array(5, 11, 13, 28, 12, 18, 11, 16, 16, 15, 14, 30));

        /* 3. Piutang outstanding per akhir bulan + umur */
        $rows = $kop('Piutang Penjualan Unit per ' . date('d/m/Y', strtotime($L['akhir'])));
        $rows[] = array_map(function ($h) { return array('v' => $h, 's' => 'kepala'); }, array('No', 'Tgl SPK', 'No. SPK', 'Konsumen', 'Sales', 'Cara bayar', 'Leasing', 'Total tagihan', 'Diterima', 'Sisa piutang', 'Umur (hari)', 'Kelompok umur', 'Est. pelunasan', 'Telat (hari)', 'Status', 'Tindak lanjut'));
        $r0 = count($rows) + 1;
        foreach ($L['piutang'] as $i => $r) {
            $u = $r->umur; $kel = $u <= 30 ? '0-30' : ($u <= 60 ? '31-60' : ($u <= 90 ? '61-90' : '> 90'));
            $tl = $r->status_bayar === 'TUNGGU LEASING' ? 'Follow up pencairan ' . $r->leasing : ($r->telat ? 'Tagih konsumen — lewat jatuh tempo' : ($r->diterima <= 0 ? 'Tagih tanda jadi / DP' : 'Pantau sesuai jadwal'));
            $rows[] = array(array('v' => $i + 1, 's' => 'angka'), $d($r->tgl_spk), $t($r->no_spk), $t($r->nama_konsumen), $t($r->nama_sales), $t($r->cara_bayar === 'KREDIT' ? 'Kredit' : 'Tunai'), $t($r->leasing),
                $rp($r->tagihan), $rp($r->diterima), array('f' => 'H' . ($r0 + $i) . '-I' . ($r0 + $i), 's' => $r->telat ? 'rp_merah' : 'rp'), array('v' => $u, 's' => 'angka'), $t($kel), $d($r->tgl_est_lunas),
                array('v' => $r->telat, 's' => 'angka'), $t($r->status_bayar, $r->telat ? 'teks_merah' : 'teks'), $t($tl));
        }
        $rn = count($rows);
        $rows[] = array(array('v' => 'TOTAL', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'),
            array('f' => $L['piutang'] ? "SUM(H$r0:H$rn)" : '0', 's' => 'total'), array('f' => $L['piutang'] ? "SUM(I$r0:I$rn)" : '0', 's' => 'total'), array('f' => $L['piutang'] ? "SUM(J$r0:J$rn)" : '0', 's' => 'total'),
            array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'));
        $rows[] = array(); $rows[] = array(array('v' => 'Umur piutang', 's' => 'kepala'), array('v' => 'Sisa piutang', 's' => 'kepala'), array('v' => '% dari total', 's' => 'kepala'));
        $ru = count($rows) + 1; $i = 0;
        foreach ($L['umur'] as $kel => $v) { $rows[] = array($t($kel . ' hari'), $rp($v), array('f' => $K['piutang'] > 0 ? 'B' . ($ru + $i) . '/SUM(B' . $ru . ':B' . ($ru + 3) . ')' : '0', 's' => 'persen')); $i++; }
        $sh3 = array('nama' => 'Piutang & Umur', 'baris' => $rows, 'beku' => 4, 'filter' => 'A4:P' . $rn, 'lebar' => array(5, 11, 13, 28, 12, 10, 14, 15, 15, 15, 10, 12, 12, 10, 16, 32));

        /* 4. Rekap per sales / tipe / cara bayar / cabang */
        $rows = $kop('Rekap Penjualan');
        foreach (array('Per sales' => $L['per_sales'], 'Per tipe kendaraan' => $L['per_tipe'], 'Per cara bayar / leasing' => $L['per_bayar'], 'Per cabang' => $L['per_wilayah']) as $jd => $g) {
            $rows[] = array(array('v' => $jd, 's' => 'label'));
            $rows[] = array_map(function ($h) { return array('v' => $h, 's' => 'kepala'); }, array('Nama', 'Unit', 'Penjualan netto', 'Diskon', 'DPP', 'Diterima', 'Sisa piutang', 'Fee & komisi', 'Kontribusi'));
            $a = count($rows) + 1;
            foreach ($g as $x) { $n = count($rows) + 1; $rows[] = array($t($x->nama), array('v' => $x->unit, 's' => 'angka'), $rp($x->netto), $rp($x->diskon), $rp($x->dpp), $rp($x->diterima), $rp($x->sisa), $rp($x->fee), array('f' => $K['netto'] > 0 ? "C$n/" . $K['netto'] : '0', 's' => 'persen')); }
            $b = count($rows);
            $rows[] = array(array('v' => 'TOTAL', 's' => 'total'), array('f' => $g ? "SUM(B$a:B$b)" : '0', 's' => 'total'), array('f' => $g ? "SUM(C$a:C$b)" : '0', 's' => 'total'), array('f' => $g ? "SUM(D$a:D$b)" : '0', 's' => 'total'),
                array('f' => $g ? "SUM(E$a:E$b)" : '0', 's' => 'total'), array('f' => $g ? "SUM(F$a:F$b)" : '0', 's' => 'total'), array('f' => $g ? "SUM(G$a:G$b)" : '0', 's' => 'total'), array('f' => $g ? "SUM(H$a:H$b)" : '0', 's' => 'total'), array('v' => '', 's' => 'total'));
            $rows[] = array();
        }
        $sh4 = array('nama' => 'Rekap Sales', 'baris' => $rows, 'lebar' => array(30, 8, 16, 14, 16, 16, 16, 14, 11));

        /* 5. Usulan jurnal (bila belum diposting otomatis) */
        $s = $this->pj->setting(); $this->load->library('akuntansi'); $A = $this->akuntansi;
        $nm = function ($k) use ($A) { $a = $A->akun($k); return $a ? $a->nama_akun : '(akun ' . $k . ' belum ada)'; };
        $akP = $A->setting('akun_piutang', '10.08.21'); $akPpn = $A->setting('akun_ppn_keluaran', '40.05.05');
        $rows = $kop('Ringkasan Jurnal Penjualan Unit');
        $rows[] = array_map(function ($h) { return array('v' => $h, 's' => 'kepala'); }, array('Transaksi', 'Kode akun', 'Nama akun', 'Debit', 'Kredit', 'Keterangan'));
        $j = array(
            array('Penjualan', $akP, $K['tagihan'], 0, 'Piutang usaha = total tagihan ' . $K['unit'] . ' unit'),
            array('Penjualan', $s['mk_akun_pendapatan'], 0, $K['dpp'], 'Pendapatan penjualan unit (DPP)'),
            array('Penjualan', $akPpn, 0, $K['ppn'], 'PPN keluaran — terbitkan faktur pajak per SPK'),
            array('Penjualan', $s['mk_akun_bbn'], 0, $K['bbn'], 'Titipan BBN — dibayar ke biro jasa'),
            array('Penerimaan', $s['mk_akun_kas'], $K['terima'], 0, 'Kas/bank masuk bulan ini (rincian per akun di sheet Penerimaan Kas)'),
            array('Penerimaan', $akP, 0, $K['terima'], 'Pelunasan piutang'),
            array('Biaya penjualan', $s['mk_akun_beban_fee'], $K['fee'] + $K['komisi'], 0, 'Fee mediator ' . number_format($K['fee'], 0, ',', '.') . ' + komisi sales ' . number_format($K['komisi'], 0, ',', '.')),
            array('Biaya penjualan', $s['mk_akun_hutang_fee'], 0, $K['fee'] + $K['komisi'], 'Hutang fee & komisi (dibayar via Kas & Bank)'),
        );
        $a = count($rows) + 1;
        foreach ($j as $x) $rows[] = array($t($x[0]), $t($x[1]), $t($nm($x[1])), $rp($x[2]), $rp($x[3]), $t($x[4]));
        $b = count($rows);
        $rows[] = array(array('v' => 'TOTAL (harus seimbang)', 's' => 'total'), array('v' => '', 's' => 'total'), array('v' => '', 's' => 'total'), array('f' => "SUM(D$a:D$b)", 's' => 'total'), array('f' => "SUM(E$a:E$b)", 's' => 'total'), array('f' => "IF(ROUND(D" . ($b + 1) . "-E" . ($b + 1) . ",0)=0,\"Seimbang\",\"TIDAK SEIMBANG\")", 's' => 'total'));
        $rows[] = array(); $rows[] = array(array('v' => $K['belum_posting'] ? $K['belum_posting'] . ' SPK belum diposting. Klik "Posting ke akuntansi" di menu Laporan Penjualan Sales agar jurnal otomatis dibuat (tidak perlu input manual).' : 'Semua penjualan sudah diposting otomatis ke akuntansi. Sheet ini sebagai kontrol saja — jangan dijurnal ulang.', 's' => 'sub'));
        $sh5 = array('nama' => 'Jurnal', 'baris' => $rows, 'beku' => 4, 'lebar' => array(16, 12, 38, 16, 16, 60));

        /* 0. Ringkasan (sheet pertama) */
        $R = $kop('Laporan Penjualan Sales ke Akuntansi');
        $baris = array(
            array('PENJUALAN BULAN INI', null, 'label'), array('Jumlah unit terjual', $K['unit'], 'angka', $K['tunai'] . ' tunai · ' . $K['kredit'] . ' kredit'),
            array('Harga jual (OTR)', $K['otr']), array('Diskon diberikan', $K['diskon'], 'rp', round($K['diskon_pct'] * 100, 2) . '% dari OTR'),
            array('Penjualan netto', $K['netto'], 'rp_tebal'), array('  BBN (titipan biro jasa)', $K['bbn']), array('  DPP (pendapatan)', $K['dpp'], 'rp_tebal'), array('  PPN keluaran', $K['ppn']),
            array('Total tagihan (piutang terbentuk)', $K['tagihan'], 'rp_tebal'),
            array('', null), array('KAS & PIUTANG', null, 'label'), array('Uang diterima bulan ini (semua SPK)', $K['terima'], 'rp_tebal', 'termasuk pelunasan SPK bulan sebelumnya'),
            array('  dari SPK bulan ini', $K['terima_jual']), array('Sisa piutang per akhir bulan', $K['piutang'], 'rp_tebal', $K['n_piutang'] . ' SPK · ' . $K['telat'] . ' lewat jatuh tempo'),
            array('  menunggu pencairan leasing', $K['piutang_leasing']),
            array('', null), array('BIAYA PENJUALAN', null, 'label'), array('Fee mediator', $K['fee']), array('Komisi sales', $K['komisi']), array('Total biaya penjualan', $K['fee'] + $K['komisi'], 'rp_tebal'),
            array('', null), array('STATUS', null, 'label'), array('SPK belum diposting ke akuntansi', $K['belum_posting'], 'angka', $K['belum_posting'] ? 'Klik Posting ke akuntansi' : 'Lengkap'),
        );
        foreach ($baris as $x) {
            if ($x[0] === '') { $R[] = array(); continue; }
            if ($x[1] === null) { $R[] = array(array('v' => $x[0], 's' => 'label')); continue; }
            $R[] = array(array('v' => $x[0], 's' => 'teks'), array('v' => (float) $x[1], 's' => $x[2] ?? 'rp'), array('v' => (string) ($x[3] ?? ''), 's' => 'catatan'));
        }
        $R[] = array(); $R[] = array(array('v' => $dibuat, 's' => 'sub'));
        $R[] = array(array('v' => 'Sheet: Rincian Penjualan · Penerimaan Kas · Piutang & Umur · Rekap Sales · Jurnal', 's' => 'sub'));
        $sh0 = array('nama' => 'Ringkasan', 'baris' => $R, 'lebar' => array(40, 20, 48));

        $this->load->library('xlsx');
        $bin = $this->xlsx->buku(array($sh0, $sh1, $sh2, $sh3, $sh4, $sh5));
        if ($bin === false) show_error($this->xlsx->error);
        $nama = 'Laporan_Penjualan_Sales_' . str_replace(' ', '_', $np) . ($w ? '_' . $w : '') . ($sales ? '_' . preg_replace('/\W+/', '', $sales) : '') . '.xlsx';
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="' . $nama . '"')->set_output($bin);
    }

    private static function kol($i)
    {
        $s = ''; $i++;
        while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m) . $s; $i = (int) (($i - $m) / 26); }
        return $s;
    }
}
