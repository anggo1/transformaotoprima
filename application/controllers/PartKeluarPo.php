<?php
defined('BASEPATH') or exit('No direct script access allowed');

class PartKeluarPo extends MY_Controller
{

	function __construct()
	{
		parent::__construct();
		$this->load->model(array('warehouse/Mod_part_keluar_po'));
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
		$data['dataPo'] = $this->Mod_part_keluar_po->get_po();
		$data['dataSup'] = $this->Mod_part_keluar_po->get_sup();
		$data['dataKota'] = $this->Mod_part_keluar_po->get_kota();
		$data['saranSj'] = $this->gudang->saran_no_sj();
		$this->template->load('layoutbackend', 'warehouse/part_keluar_po', $data);
	}

	public function cariKode($id)
	{
		$data = $this->Mod_part_keluar_po->get_part($id);
		echo json_encode($data);
	}
	public function showPar1t()
	{
		$wo_no = $_GET['wo_no'];
		//if(!empty($po)){
		$data['dataPo'] = $this->Mod_part_keluar_po->select_part($wo_no);
		$this->load->view('warehouse/detail_po_part', $data);
	}
	public function showNopo()
	{
		$tgl_po = $_GET['tgl_po'];
		$data = $this->Mod_part_keluar_po->select_nopo($tgl_po);
		//$this->load->view('warehouse/data_po_partmasuk', $data);
		echo json_encode($data);
	}
	public function showPo()
	{
		//$tgl_po = $_GET['tgl_po'];
		$data['dataPo'] = $this->Mod_part_keluar_po->select_po();
		//$this->load->view('warehouse/data_po_partmasuk', $data);
		$this->load->view('warehouse/data_part_keluar_po', $data);
	}
	public function cari_barang()
	{
		$id_po_masuk = $_GET['id_po_masuk'];
		$data['dataPo'] = $this->Mod_part_keluar_po->cari_barang($id_po_masuk);
		//$this->load->view('warehouse/data_po_partmasuk', $data);
		$this->load->view('warehouse/detail_part_keluar_po', $data);
	}

	public function prosesPartkeluar()
	{
		$p = $this->input->post();
		$tgl = Gudang::tgl_db($p['tgl_keluar'] ?? '');
		$no_sj = trim((string) ($p['no_sj'] ?? ''));
		$err = array();
		if ($tgl === '') $err[] = 'Tanggal keluar wajib diisi (dd-mm-yyyy).';
		if (trim((string) ($p['id_po_masuk'] ?? '')) === '') $err[] = 'Pilih No PO terlebih dahulu.';
		if ($this->gudang->suffix() === '') $err[] = 'Lokasi user belum diatur.';
		$e = $this->gudang->cek_no_sj($no_sj);
		if ($e !== '') $err[] = $e;
		$item = array();
		$ids = (array) ($p['id_detail'] ?? array());
		$qs = (array) ($p['qty_keluar'] ?? array());
		foreach ($ids as $i => $id) $item[] = array((int) $id, Gudang::angka($qs[$i] ?? 0));
		if ( ! $err) {
			$hd = array(
				'kode_keluar' => $this->Mod_part_keluar_po->kode_baru($tgl),
				'id_po_masuk' => trim((string) $p['id_po_masuk']),
				'kode_cus'    => trim((string) ($p['kode_cus'] ?? '')),
				'nama_cus'    => trim((string) ($p['nama_cus'] ?? '')),
				'no_sj'       => $no_sj,
				'keterangan'  => trim((string) ($p['keterangan'] ?? '')),
				'tgl_keluar'  => $tgl,
				'no_po_cus'   => trim((string) ($p['no_po_cus'] ?? '')),
				'alamat'      => trim((string) ($p['alamat'] ?? '')),
				'kirim_via'   => trim((string) ($p['kirim_via'] ?? '')),
				'kontak'      => trim((string) ($p['kontak'] ?? '')),
				'telp'        => trim((string) ($p['telp'] ?? '')),
			);
			$r = $this->Mod_part_keluar_po->simpan_keluar($hd, $item);
			if ($r === true) $this->json(array('status' => '', 'dataPo' => $hd['kode_keluar'], 'no_sj' => $no_sj, 'msg' => show_ok_msg('Data ditambahkan!', '20px')));
			$err = $r;
		}
		$this->json(array('status' => 'form', 'msg' => show_err_msg(implode('<br>', $err))));
	}
	/** data customer untuk header (alamat, telp) */
	public function infoCustomer()
	{
		$c = $this->gudang->customer($this->input->get('kode_cus'));
		$this->json(array('alamat' => $c ? trim($c->alamat . (stripos($c->alamat, $c->kota) === false ? ' ' . $c->kota : '')) : '',
			'telp' => $c ? ($c->no_tlp ?: $c->tlp_person) : ''));
	}
	/** detail yang sudah dikeluarkan (setelah simpan) */
	public function tampilKeluar()
	{
		$data['dataPo'] = $this->Mod_part_keluar_po->detail_keluar($this->input->get('kode_keluar'));
		$this->load->view('warehouse/detail_part_keluar_po_cache', $data);
	}
	public function tampilDetail()
	{
		$id_po_masuk 				= $_GET['id_po'];
		$data['dataPo'] = $this->Mod_part_keluar_po->cari_barang($id_po_masuk);
		$this->load->view('warehouse/detail_part_keluar_po', $data);
	}
	public function tampilDetailCache()
	{
		$id_po_masuk = $_GET['id_po_masuk'];
		$data['dataPo'] = $this->Mod_part_keluar_po->cari_barang($id_po_masuk);
		//$this->load->view('warehouse/data_po_partmasuk', $data);
		$this->load->view('warehouse/detail_part_keluar_po_cache', $data);
	}
	public function deleteDetail()
	{
		$id = $_POST['id'];
		$result = $this->Mod_part_keluar_po->deleteDetail($id);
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
	public function updateJumlah()
	{
		$id = $_POST['id'];
		$jumlah = $_POST['jumlah'];
		$jml_keluar = $_POST['jml_keluar'];
		$hrg_part = $_POST['hrg_part'];
		$data['dataPo'] = $this->Mod_part_keluar_po->update_part($id, $jumlah, $jml_keluar, $hrg_part);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function deletepartDetail()
	{
		$id = $_POST['id'];
		$sisa = $_POST['sisa'];
		$result = $this->Mod_part_keluar_wo->deletepartDetail($id, $sisa);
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

	/** cetak Surat Jalan / Delivery Order; id = kode_keluar (data lama: id_po_masuk) */
	public function cetak()
	{
		$id = (string) ($this->input->post('id') ?: $this->input->post('id_po_masuk'));
		$k = $this->db->get_where('tbl_wh_part_keluar_po', array('kode_keluar' => $id), 1)->row();
		if ( ! $k) $k = $this->db->order_by('id', 'DESC')->get_where('tbl_wh_part_keluar_po', array('id_po_masuk' => $id), 1)->row();
		if ( ! $k) { echo '<script>Swal.fire({icon:"error",title:"Data surat jalan tidak ditemukan"});</script>'; return; }
		$po = $this->db->get_where('tbl_wh_po_masuk', array('id_po_masuk' => $k->id_po_masuk), 1)->row();
		$c = $this->gudang->customer($k->kode_cus);
		$items = array();
		foreach ($this->Mod_part_keluar_po->detail_keluar($k->kode_keluar) as $d) {
			$sat = $d->satuan;
			$items[] = array('no_part' => $d->no_part, 'nama' => $d->nama_part, 'qty' => $d->jumlah, 'uom' => $sat, 'remark' => '');
		}
		$tgl = ! empty($k->tgl_keluar) && substr($k->tgl_keluar, 0, 4) !== '0000' ? $k->tgl_keluar : $k->tgl_po;
		echo $this->gudang->cetak_do(array(
			'no_sj' => $k->no_sj,
			'tgl' => $tgl,
			'kepada' => $k->nama_cus !== '' ? $k->nama_cus : ($c ? $c->nama_cus : ''),
			'alamat' => ! empty($k->alamat) ? $k->alamat : ($c ? $c->alamat : ''),
			'kota' => empty($k->alamat) && $c ? $c->kota : '',
			'via' => $k->kirim_via ?? '',
			'kontak' => $k->kontak ?? '',
			'telp' => ! empty($k->telp) ? $k->telp : ($c ? ($c->no_tlp ?: $c->tlp_person) : ''),
			'sales_order' => $k->kode_po,
			'po_no' => ! empty($k->no_po_cus) ? $k->no_po_cus : ($po ? ($po->kode_pesan ?: $po->kode_po) : $k->kode_po),
			'gudang' => $k->pengguna,
			'lokasi' => $k->lokasi,
			'items' => $items,
		), 'cetak-keluar');
	}
	public function cetak_bon()
	{
		$id = (string) ($this->input->post('id') ?: $this->input->post('id_po_masuk'));
		$data['dataKeluar'] = $this->Mod_part_keluar_po->select_by_id($id);
		$data['detailKeluar'] = $this->Mod_part_keluar_po->select_detail_cetak($id);

		echo show_my_print('warehouse/modals/modal_cetak_faktur_po', 'cetak-bon-keluar', $data, ' modal-xl');
	}
}
