<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Accounting > Invoice & Penagihan
 * v27: tagihan dari Gudang (DO PO / Non PO), After Sales (WO) & Marketing (unit).
 * v28: alur persetujuan  Draft -> Diajukan -> ACC (Finance, jurnal diposting) -> upload scan TTD basah -> Final,
 *      upload faktur pajak, kompres gambar, cetak draft ber-watermark.
 */
class Invoice extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('accounting/Mod_invoice', 'inv');
        $this->load->library('akuntansi');
        $this->wajib('view');
    }

    private function filter()
    {
        $s = $this->inv->setting();
        return array(
            'dari' => tgl_sql($this->input->get('dari')) ?: $s['inv_mulai'],
            'sampai' => tgl_sql($this->input->get('sampai')) ?: date('Y-m-d'),
            'sumber' => (string) $this->input->get('sumber'),
            'status' => (string) ($this->input->get('status') ?: 'siap'),
            'q' => trim((string) $this->input->get('q')),
        );
    }

    public function index()
    {
        $f = $this->filter();
        $fi = array('dari' => tgl_sql($this->input->get('idari')) ?: date('Y-m-01', strtotime('-2 month')), 'sampai' => tgl_sql($this->input->get('isampai')) ?: date('Y-m-d'),
            'status' => (string) $this->input->get('istatus'), 'q' => trim((string) $this->input->get('iq')));
        $semua = $this->inv->antrian(array('status' => 'semua') + $f);
        $antrian = array_values(array_filter($semua, function ($r) use ($f) {
            return $f['status'] === 'semua' || ($f['status'] === 'siap' ? ! $r['faktur'] : (bool) $r['faktur']);
        }));
        $R = $this->inv->ringkasan($semua);
        $tab = (string) $this->input->get('tab');
        if ($tab === '') $tab = $this->inv->boleh_acc() && (int) $R['draft']->ajuan > 0 ? 'acc' : 'antrian';
        $this->template->load('layoutbackend', 'accounting/invoice/index', array(
            'page' => 'Invoice', 'judul' => 'Invoice & Penagihan', 'f' => $f, 'fi' => $fi, 'tab' => $tab,
            'antrian' => $antrian, 'R' => $R, 'inv' => $tab === 'invoice' ? $this->inv->daftar($fi) : array(), 'draft' => $this->inv->draft_list(),
            'set' => $this->inv->setting(), 'acc' => $this->inv->boleh_acc(),
            'boleh' => array('add' => $this->boleh('add'), 'delete' => $this->boleh('delete'), 'print' => $this->boleh('print'), 'edit' => $this->boleh('edit'), 'upload' => $this->boleh('upload') || $this->boleh('add')),
        ));
    }

    /** form invoice dari dokumen terpilih (?k[]=KPO:xxx&k[]=WO:yyy) atau ubah draft (?draft=id) */
    public function form()
    {
        $this->wajib('add');
        $idDraft = (int) $this->input->get('draft');
        $dr = $idDraft ? $this->inv->draft_get($idDraft) : null;
        $keys = $dr ? ($dr->isi['keys'] ?? array()) : array_values(array_unique(array_filter((array) $this->input->get('k'))));
        $s = $this->inv->setting();
        $docs = array(); $lines = array(); $kontak = array(); $ppn = array(); $ref = array(); $err = array();
        $T = $this->inv->tertagih(null, $idDraft);
        foreach ($keys as $k) {
            list($src, $no) = array_pad(explode(':', $k, 2), 2, '');
            if (isset($T[$src][$no])) { $err[] = $no . ' sudah ' . (($T[$src][$no][2] ?? 'F') === 'D' ? 'ada di draft ' : 'ditagih di ') . $T[$src][$no][1]; continue; }
            $r = $this->inv->rincian($src, $no);
            if ( ! $r) { $err[] = $no . ' tidak ditemukan'; continue; }
            $docs[] = array('key' => $k, 'sumber' => $src, 'no' => $no, 'info' => $r['info']);
            $kontak[$r['info']['kontak']] = true;
            if ($r['info']['ppn'] !== null) $ppn[] = $r['info']['ppn'];
            $label = $src === 'WO' ? 'WO ' . $no : 'DO ' . ($r['info']['ref']['do'] ?? $no);
            $ref[] = $label;
            foreach ($r['lines'] as $l) { $l['keterangan'] = (count($keys) > 1 ? '[' . $label . '] ' : '') . $l['keterangan']; $lines[] = $l; }
        }
        $poCus = array();
        foreach ($docs as $d) if ( ! empty($d['info']['ref']['po_cus'])) $poCus[$d['info']['ref']['po_cus']] = true;
        $h = $dr ? ($dr->isi['h'] ?? array()) : array();
        if ($dr) { $lines = $dr->isi['lines'] ?? $lines; if ($h['kontak'] ?? '') $kontak = array($h['kontak'] => true) + $kontak; }
        $this->load->view('accounting/invoice/form', array(
            'docs' => $docs, 'lines' => $lines, 'err' => $err, 'kontak' => array_keys($kontak), 'set' => $s, 'h' => $h, 'draft' => $dr, 'acc' => $this->inv->boleh_acc(),
            'ppn' => $dr ? to_number($h['ppn_persen'] ?? 0) : ($ppn ? max($ppn) : (float) $s['ppn_persen']), 'ppn_default' => $s['ppn_persen'],
            'no_ref' => $dr ? (string) ($h['no_referensi'] ?? '') : mb_substr(implode(', ', $ref) . ($poCus ? ' / PO ' . implode(', ', array_keys($poCus)) : ''), 0, 50),
            'akun' => $this->akuntansi->akun(), 'akunAr' => $h['kode_akun_ar_ap'] ?? $this->akuntansi->setting('akun_piutang'),
        ));
    }

    public function simpan()
    {
        $this->wajib('add');
        $p = $this->input->post();
        $g = function ($k) use ($p) { return isset($p[$k]) ? $p[$k] : ''; };
        $h = array('no_faktur' => '', 'tanggal' => $g('tanggal'), 'jatuh_tempo' => $g('jatuh_tempo'), 'kontak' => $g('kontak'),
            'no_referensi' => $g('no_referensi'), 'keterangan' => $g('keterangan'), 'kode_akun_ar_ap' => $g('kode_akun_ar_ap'), 'diskon' => $g('diskon'),
            'ppn_persen' => $g('pakai_ppn') ? $g('ppn_persen') : 0, 'pakai_ppn' => $g('pakai_ppn') ? 1 : 0, 'no_faktur_pajak' => $g('no_faktur_pajak'));
        $lines = isset($p['baris']) && is_array($p['baris']) ? array_values($p['baris']) : array();
        $keys = isset($p['dok']) && is_array($p['dok']) ? $p['dok'] : array();
        $aksi = in_array($g('aksi'), array('draft', 'ajukan', 'acc'), true) ? $g('aksi') : 'ajukan';
        $idDraft = (int) $g('id_draft');
        if ($aksi === 'acc') {
            if ( ! $this->inv->boleh_acc()) $this->json(array('status' => false, 'pesan' => 'Hanya Finance yang boleh ACC.'));
            $id = $this->inv->simpan_dan_acc($keys, $h, $lines, $idDraft);
            if ( ! $id) $this->json(array('status' => false, 'pesan' => $this->inv->error));
            $this->json(array('status' => true, 'pesan' => 'Invoice di-ACC: nomor resmi terbit, piutang & jurnal tercatat.', 'cetak' => site_url('Invoice/cetak/' . $id)));
        }
        $id = $this->inv->draft_simpan($keys, $h, $lines, $idDraft, $aksi);
        if ( ! $id) $this->json(array('status' => false, 'pesan' => $this->inv->error));
        $this->json(array('status' => true, 'pesan' => $aksi === 'ajukan' ? 'Invoice diajukan ke Finance untuk ACC.' : 'Draft invoice tersimpan (belum dijurnal).',
            'redirect' => site_url('Invoice?tab=acc')));
    }

    /* ---------- persetujuan ---------- */
    public function draft_aksi()
    {
        $id = (int) $this->input->post('id'); $a = (string) $this->input->post('aksi');
        if ($a === 'acc') {
            $idf = $this->inv->draft_acc($id);
            $this->json($idf ? array('status' => true, 'pesan' => 'Invoice di-ACC: nomor resmi terbit & jurnal diposting. Cetak, minta TTD basah, lalu upload scannya.')
                             : array('status' => false, 'pesan' => $this->inv->error));
        }
        if ($a === 'tolak') {
            if ( ! $this->inv->boleh_acc()) $this->json(array('status' => false, 'pesan' => 'Hanya Finance yang boleh menolak.'));
            $ok = $this->inv->draft_status($id, 'DITOLAK', (string) $this->input->post('alasan'));
        } elseif ($a === 'ajukan') { $this->wajib('add'); $ok = $this->inv->draft_status($id, 'DIAJUKAN'); }
        elseif ($a === 'hapus') { $this->wajib('delete'); $ok = $this->inv->draft_status($id, 'BATAL'); }
        else $this->json(array('status' => false, 'pesan' => 'Aksi tidak dikenal.'));
        $this->json($ok ? array('status' => true, 'pesan' => array('tolak' => 'Draft ditolak & dikembalikan ke pembuat.', 'ajukan' => 'Diajukan ke Finance untuk ACC.', 'hapus' => 'Draft dihapus, dokumen kembali ke antrian.')[$a])
                        : array('status' => false, 'pesan' => $this->inv->error));
    }

    /** penjualan unit: ajukan ACC (Finance bisa langsung ACC) */
    public function ajukan_unit()
    {
        $this->wajib('add');
        $id = $this->inv->draft_unit((int) $this->input->post('id'));
        if ( ! $id) $this->json(array('status' => false, 'pesan' => $this->inv->error));
        if ($this->input->post('langsung') && $this->inv->boleh_acc()) {
            $idf = $this->inv->draft_acc($id);
            $this->json($idf ? array('status' => true, 'pesan' => 'Invoice unit di-ACC & dijurnal.') : array('status' => false, 'pesan' => $this->inv->error));
        }
        $this->json(array('status' => true, 'pesan' => 'Invoice unit diajukan ke Finance untuk ACC.'));
    }

    public function cetak($id = 0)
    {
        $this->wajib('print');
        $f = $this->inv->cetak((int) $id);
        if ( ! $f) show_404();
        $this->load->view('accounting/invoice/cetak', array('f' => $f));
    }

    public function cetak_draft($id = 0)
    {
        $f = $this->inv->cetak_draft((int) $id);
        if ( ! $f) show_error('Draft tidak ditemukan atau draft penjualan unit (cetak setelah ACC).', 404);
        $this->load->view('accounting/invoice/cetak', array('f' => $f));
    }

    /* ---------- berkas TTD & faktur pajak ---------- */
    public function form_upload($id = 0, $jenis = 'TTD')
    {
        $this->load->model('accounting/Mod_acctrx');
        $f = $this->Mod_acctrx->faktur_get((int) $id, 'AR');
        if ( ! $f) show_404();
        $this->load->view('accounting/invoice/upload', array('f' => $f, 'jenis' => $jenis === 'FP' ? 'FP' : 'TTD', 'info' => $this->inv->info($f->id), 'ctrl' => 'Invoice'));
    }

    public function upload()
    {
        if ( ! ($this->boleh('upload') || $this->boleh('add'))) $this->json(array('status' => false, 'pesan' => 'Tidak punya hak upload.'), 403);
        $r = $this->inv->upload((int) $this->input->post('id'), $this->input->post('jenis') === 'FP' ? 'FP' : 'TTD', $_FILES['berkas'] ?? array(), (string) $this->input->post('nsfp'));
        $this->json($r ? array('status' => true, 'pesan' => 'File tersimpan (' . number_format($r['ukuran'] / 1024, 0, ',', '.') . ' KB).') : array('status' => false, 'pesan' => $this->inv->error));
    }

    public function berkas($id = 0, $jenis = 'TTD')
    {
        $p = $this->inv->berkas((int) $id, $jenis === 'FP' ? 'FP' : 'TTD');
        if ( ! $p) show_404();
        $mime = substr($p, -4) === '.pdf' ? 'application/pdf' : (substr($p, -4) === '.png' ? 'image/png' : 'image/jpeg');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($p));
        header('Content-Disposition: inline; filename="' . basename($p) . '"');
        readfile($p);
        exit;
    }

    public function form_setting()
    {
        $this->wajib('edit');
        $this->load->view('accounting/invoice/setting', array('s' => $this->inv->setting(), 'akun' => $this->akuntansi->akun(),
            'level' => $this->db->order_by('nama_level')->get('tbl_userlevel')->result()));
    }

    public function simpan_setting()
    {
        $this->wajib('edit');
        if ( ! $this->inv->boleh_acc() && (int) $this->session->userdata('id_level') !== 1) $this->json(array('status' => false, 'pesan' => 'Pengaturan invoice hanya bisa diubah Finance.'));
        $ok = $this->inv->simpan_setting($this->input->post());
        $this->json($ok ? array('status' => true, 'pesan' => 'Pengaturan invoice tersimpan.') : array('status' => false, 'pesan' => $this->inv->error));
    }

    /* ---------- detail, pembayaran & batal (memakai tampilan Piutang Usaha) ---------- */
    private function L()
    {
        return array('judul' => 'Piutang Usaha', 'faktur' => 'Invoice', 'kontak' => 'Pelanggan', 'bayar' => 'Penerimaan Pembayaran', 'kat' => 'PIUTANG');
    }

    public function detail($id = 0)
    {
        $this->load->model('accounting/Mod_acctrx');
        $f = $this->Mod_acctrx->faktur_get($id, 'AR');
        if ( ! $f) show_404();
        $this->load->view('accounting/trx/faktur_detail', array('f' => $f, 'L' => $this->L(), 'ctrl' => 'Invoice',
            'akun' => $this->akuntansi->akun(), 'boleh' => array('add' => $this->boleh('add'), 'delete' => $this->boleh('delete'))));
    }

    public function form_bayar($id = 0)
    {
        $this->wajib('add');
        $this->load->model('accounting/Mod_acctrx');
        $f = $this->Mod_acctrx->faktur_get($id, 'AR');
        if ( ! $f) show_404();
        $this->load->view('accounting/trx/faktur_bayar', array('f' => $f, 'L' => $this->L(), 'ctrl' => 'Invoice', 'akun' => $this->akuntansi->akun(),
            'dpp' => (float) $f->subtotal - (float) $f->diskon, 'pph23' => $this->akuntansi->setting('pph23_persen', '2')));
    }

    public function simpan_bayar()
    {
        $this->wajib('add');
        $this->load->model('accounting/Mod_acctrx');
        $p = $this->input->post();
        $g = function ($k, $d = '') use ($p) { return isset($p[$k]) ? $p[$k] : $d; };
        $id = $this->Mod_acctrx->pelunasan_simpan($g('id_faktur', 0), 'AR', array('tanggal' => $g('tanggal'), 'kode_akun_kas' => $g('kode_akun_kas'), 'jumlah' => $g('jumlah', 0),
            'keterangan' => $g('keterangan'), 'potongan' => $g('potongan', 0), 'jenis_pph' => $g('jenis_pph'), 'no_bukti_potong' => $g('no_bukti_potong')));
        $this->json($id ? array('status' => true, 'pesan' => 'Pembayaran tersimpan dan sudah dijurnal.') : array('status' => false, 'pesan' => $this->Mod_acctrx->error));
    }

    public function hapus_bayar()
    {
        $this->wajib('delete');
        $this->load->model('accounting/Mod_acctrx');
        $ok = $this->Mod_acctrx->pelunasan_hapus($this->input->post('id'), 'AR');
        $this->json(array('status' => (bool) $ok, 'pesan' => $ok ? 'Pembayaran dihapus.' : $this->Mod_acctrx->error));
    }

    public function batal()
    {
        $this->wajib('delete');
        if ( ! $this->inv->boleh_acc()) $this->json(array('status' => false, 'pesan' => 'Pembatalan invoice hanya oleh Finance.'));
        $this->load->model('accounting/Mod_acctrx');
        $id = (int) $this->input->post('id');
        if ($this->db->table_exists('tbl_mk_penjualan') && $this->db->where('id_faktur', $id)->count_all_results('tbl_mk_penjualan'))
            $this->json(array('status' => false, 'pesan' => 'Invoice penjualan unit dibatalkan dari menu Penjualan Unit (batal posting).'));
        $ok = $this->Mod_acctrx->faktur_batal($id, 'AR');
        $this->json(array('status' => (bool) $ok, 'pesan' => $ok ? 'Invoice dibatalkan & jurnal dihapus. Dokumennya kembali ke antrian siap ditagih.' : $this->Mod_acctrx->error));
    }
}
