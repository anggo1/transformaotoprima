<?php
defined('BASEPATH') or exit('No direct script access allowed');

class PartKeluarWo extends MY_Controller
{

	function __construct()
	{
		parent::__construct();
		$this->load->model(array('warehouse/Mod_part_keluar_wo'));
		$this->load->helper('tgl_indo_helper');
		$this->load->library('gudang');
	}

	public function index()
	{
		$data['page'] 		= "Barang Keluar";
		$data['judul'] 		= "Out Stock";
		$this->load->helper('url');
		//$data['dataKode'] = $this->Mod_cuti->select_kode_cuti();
        $idlokasi = $this->session->userdata['lokasi'];
        $idlevel = $this->session->userdata['id_level'];
        $data['dataPo'] = $this->Mod_part_keluar_wo->get_po();
        $data['dataSup'] = $this->Mod_part_keluar_wo->get_sup();
        $data['dataKota'] = $this->Mod_part_keluar_wo->get_kota();
		$data['saranSj'] = $this->gudang->saran_no_sj();
		$this->template->load('layoutbackend', 'warehouse/part_keluar_wo',$data);
	}

	public function cariKode($id)
	{
	$data = $this->Mod_part_keluar_wo->get_part($id);
	echo json_encode($data);
	}
	public function showPar1t()
    {
		$wo_no = $_GET['wo_no'];
		//if(!empty($po)){
        $data['dataPo'] = $this->Mod_part_keluar_wo->select_part($wo_no);
        $this->load->view('warehouse/detail_wo_part', $data);
    }
	public function showNopo()
    {
		$tgl_po = $_GET['tgl_po'];
        $data = $this->Mod_part_keluar_wo->select_nopo($tgl_po);
        //$this->load->view('warehouse/data_po_partmasuk', $data);
		echo json_encode($data);
    }
	public function showWo()
    {
		//$tgl_po = $_GET['tgl_po'];
        $data['skip'] = $this->input->get('skip') === '1';
        $data['dataPo']= $this->Mod_part_keluar_wo->select_wo($data['skip']);
        $data['bolehSkip'] = $this->boleh('edit') || $this->boleh('delete');
        //$this->load->view('warehouse/data_po_partmasuk', $data);
        $this->load->view('warehouse/data_part_keluar_wo', $data);
    }
	public function cari_barang()
    {
		$wo_no = $_GET['wo_no'];
        $data['dataPo']= $this->Mod_part_keluar_wo->cari_barang($wo_no);
        //$this->load->view('warehouse/data_po_partmasuk', $data);
        $this->load->view('warehouse/detail_wo_part', $data);
    }
	/** info WO untuk header surat jalan (customer, alamat, Purchase Order No.) */
	public function infoWo()
	{
		$this->json($this->Mod_part_keluar_wo->info_wo($this->input->get('wo_no')));
	}
	public function prosesPartkeluar()
	{
		$idlokasi = $this->session->userdata['lokasi'];
		$p = $this->input->post();
		$wo_no = trim((string) ($p['wo_no'] ?? ''));
		$tgl = Gudang::tgl_db($p['tgl_keluar'] ?? '');
		$no_sj = trim((string) ($p['no_sj'] ?? ''));
		$err = array();
		if ($tgl === '') $err[] = 'Tanggal keluar wajib diisi (dd-mm-yyyy).';
		if ($wo_no === '') $err[] = 'Pilih No WO terlebih dahulu.';
		if ($this->gudang->suffix() === '') $err[] = 'Lokasi user belum diatur.';
		$e = $this->gudang->cek_no_sj($no_sj);
		if ($e !== '') $err[] = $e;
		// part & qty diambil ulang dari database (bukan dari angka stok di form)
		$rows = $wo_no !== '' ? $this->Mod_part_keluar_wo->cari_barang($wo_no) : array();
		$perPart = array();
		foreach ($rows as $r) {
			if (trim((string) $r->no_part) === '') continue;
			$q = (float) $r->jumlah;
			if ($q > 0) $perPart[trim($r->no_part)] = ($perPart[trim($r->no_part)] ?? 0) + $q;
		}
		if ( ! $err && ! $perPart) $err[] = 'WO ini tidak punya part yang perlu dikeluarkan.';
		if ( ! $err) { $s = $this->gudang->cek_stok($perPart); if ($s) $err[] = 'Stok tidak cukup: ' . implode('; ', $s); }
		if ($err) $this->json(array('status' => 'form', 'msg' => show_err_msg(implode('<br>', $err))));

		$kode_keluar = $this->Mod_part_keluar_wo->kode_baru($tgl);
		$head = array(
			'kode_keluar' => $kode_keluar,
			'wo_no'       => $wo_no,
			'tgl_keluar'  => $tgl,
			'no_sj'       => $no_sj,
			'nik'         => (string) ($p['nik'] ?? ''),
			'petugas'     => (string) ($p['petugas'] ?? ''),
			'pengguna'    => $this->session->userdata('full_name'),
			'lokasi'      => $idlokasi,
		);
		foreach (array('no_po_cus', 'kirim_via', 'kontak', 'telp') as $k)
			if ($this->db->field_exists($k, 'tbl_wh_part_keluar_service')) $head[$k] = trim((string) ($p[$k] ?? ''));
		$this->db->trans_start();
		$this->db->insert('tbl_wh_part_keluar_service', $head);
		$this->Mod_part_keluar_wo->simpan_detail($wo_no, $kode_keluar, $rows, $tgl);
		$this->gudang->kurangi_stok($perPart);
		$this->db->trans_complete();
		if ($this->db->trans_status() === false) $this->json(array('status' => 'form', 'msg' => show_err_msg('Gagal menyimpan ke database, coba lagi.')));
		$this->json(array('status' => '', 'dataPo' => $kode_keluar, 'no_sj' => $no_sj, 'msg' => show_ok_msg('Data ditambahkan!', '20px')));
	}
	public function tampilDetail()
	{
		$id 				= $_GET['id_po'];
		$data['dataDetail'] = $this->Mod_part_keluar_wo->select_detail($id);
		$this->load->view('warehouse/detail_part_masuk', $data);
	}
	public function deleteDetail()
	{
		$id = $_POST['id'];
		$result = $this->Mod_part_keluar_wo->deleteDetail($id);
		if ($result > 0) {
			//$out['datakode']=$kodeBaru;
			$out['status'] = '';
			$out['msg'] = show_del_msg('Deleted', '10px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_err_msg('Filed !', '10px');
		}
		echo json_encode($out);
	}
	public function updatePart()
	{
        $id = $_POST['id'];
        $jumlah = $_POST['jumlah'];
        $jml_keluar = $_POST['jml_keluar'];
		$data['dataPo'] = $this->Mod_part_keluar_wo->update_part($id,$jumlah,$jml_keluar);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function deletepartDetail()
	{
		$id = $_POST['id'];
		$sisa = $_POST['sisa'];
		$result = $this->Mod_part_keluar_wo->deletepartDetail($id,$sisa);
		if ($result > 0) {
			//$out['datakode']=$kodeBaru;
			$out['status'] = '';
			$out['msg'] = show_del_msg('Deleted', '10px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_err_msg('Filed !', '10px');
		}
		echo json_encode($out);
	}

	/** cetak Surat Jalan / Delivery Order (id = kode_keluar) */
	public function cetak()
	{
		$id = (string) $this->input->post('id');
		$k = $this->db->get_where('tbl_wh_part_keluar_service', array('kode_keluar' => $id), 1)->row();
		if ( ! $k) { echo '<script>Swal.fire({icon:"error",title:"Data surat jalan tidak ditemukan"});</script>'; return; }
		$wo = $this->Mod_part_keluar_wo->info_wo($k->wo_no);
		$items = array();
		foreach ($this->Mod_part_keluar_wo->detail_keluar($k->kode_keluar) as $d)
			$items[] = array('no_part' => $d->no_part, 'nama' => $d->nama_barang ?: $d->nama_part, 'qty' => $d->jumlah, 'uom' => $d->satuan, 'remark' => '');
		echo $this->gudang->cetak_do(array(
			'no_sj' => $k->no_sj,
			'tgl' => $k->tgl_keluar,
			'kepada' => $wo['nama_cus'],
			'alamat' => $wo['alamat'],
			'via' => $k->kirim_via ?? '',
			'kontak' => $k->kontak ?? '',
			'telp' => ! empty($k->telp) ? $k->telp : $wo['telp'],
			'sales_order' => $k->wo_no,
			'po_no' => ! empty($k->no_po_cus) ? $k->no_po_cus : $wo['po_no'],
			'gudang' => $k->pengguna,
			'lokasi' => $k->lokasi,
			'items' => $items,
		), 'cetak-keluar');
	}

	/** v28: skip WO (data percobaan / stok kosong) agar tidak tampil lagi di daftar; bisa dikembalikan */
	public function skipWo()
	{
		if ( ! ($this->boleh('edit') || $this->boleh('delete'))) $this->json(array('status' => false, 'pesan' => 'Tidak punya hak mengubah.'), 403);
		$wo = trim((string) $this->input->post('wo_no'));
		$batal = $this->input->post('batal') === '1';
		$alasan = trim((string) $this->input->post('alasan'));
		if ($wo === '') $this->json(array('status' => false, 'pesan' => 'WO tidak valid.'));
		if ( ! $batal && $alasan === '') $this->json(array('status' => false, 'pesan' => 'Isi alasan skip.'));
		$this->Mod_part_keluar_wo->skip_wo($wo, $alasan, (string) $this->session->userdata('full_name'), $batal);
		$this->json(array('status' => true, 'pesan' => $batal ? 'WO ' . $wo . ' dikembalikan ke daftar.' : 'WO ' . $wo . ' di-skip dan tidak tampil lagi di daftar.'));
	}
}
