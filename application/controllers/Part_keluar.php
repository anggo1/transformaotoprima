<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Part_keluar extends MY_Controller
{

	function __construct()
	{
		parent::__construct();
		$this->load->model(array('warehouse/Mod_part_keluar'));
		$this->load->helper('tgl_indo_helper');
		$this->load->library('gudang');
	}

	public function index()
	{
		$data['page'] 		= "Barang Keluar Non PO";
		$data['judul'] 		= "Barang Keluar";
		$this->load->helper('url');
		$data['dataSupplier'] = $this->Mod_part_keluar->select_supplier();
		$data['dataKategori'] = $this->Mod_part_keluar->select_kategori();
		$data['dataKota'] = $this->Mod_part_keluar->get_kota();
		// nomor transaksi unik per halaman (bukan nomor SJ) agar dua user yang input bersamaan tidak tercampur
		$data['idKeluar'] = $this->Mod_part_keluar->id_baru();
		$data['saranSj'] = $this->gudang->saran_no_sj();
		$this->template->load('layoutbackend', 'warehouse/part_keluar', $data);
	}

	public function ajax_list()
	{
		ini_set('memory_limit', '512M');
		set_time_limit(3600);
		$list = $this->Mod_part_keluar->get_datatables();
		$sf = $this->gudang->suffix();
		$data = array();
		foreach ($list as $p) {
			$row = array();
			$row[] = $p->id_part;
			$row[] = $p->no_part;
			$row[] = $p->nama_part;
			$row[] = $p->satuan;
			$row[] = $sf !== '' ? $p->{'stok_' . $sf} : 0;
			$data[] = $row;
		}

		$output = array(
			"draw" => $_POST['draw'],
			"recordsTotal" => $this->Mod_part_keluar->count_all(),
			"recordsFiltered" => $this->Mod_part_keluar->count_filtered(),
			"data" => $data,
		);
		echo json_encode($output);
	}
	public function cariKode($id)
	{
		$data = $this->Mod_part_keluar->get_part($id);
		echo json_encode($data);
	}
	/** tambah satu part ke daftar (harga & stok diambil dari master, bukan dari browser) */
	public function prosesDetailInput()
	{
		$id_keluar = trim((string) $this->input->post('id_keluar'));
		$no_part = trim((string) $this->input->post('no_part'));
		if ($id_keluar === '' || $no_part === '') $this->json(array('status' => false, 'pesan' => 'Data part tidak lengkap.'));
		if ($this->Mod_part_keluar->sudah_disimpan($id_keluar)) $this->json(array('status' => false, 'pesan' => 'Transaksi ini sudah disimpan. Klik Data Baru.'));
		$r = $this->Mod_part_keluar->insert_part($id_keluar, $no_part, $this->input->post('tgl_keluar'));
		$this->json(array('status' => $r === true, 'pesan' => $r === true ? '' : $r));
	}
	/** ambil part dari estimasi penawaran (lampiran SJ Non PO = penawaran) */
	public function ambilPenawaran()
	{
		$id_keluar = trim((string) $this->input->post('id_keluar'));
		$id_pen = trim((string) $this->input->post('id_penawaran'));
		if ($id_keluar === '' || $id_pen === '') $this->json(array('status' => false, 'pesan' => 'Pilih penawaran.'));
		if ($this->Mod_part_keluar->sudah_disimpan($id_keluar)) $this->json(array('status' => false, 'pesan' => 'Transaksi ini sudah disimpan. Klik Data Baru.'));
		$o = $this->Mod_part_keluar->ambil_penawaran($id_keluar, $id_pen, $this->input->post('tgl_keluar'));
		$this->json($o);
	}
	public function updateHarga()
	{
		$id = $_POST['id'];
		$hrg_part = Gudang::angka($_POST['hrg_part']);
		$this->Mod_part_keluar->update_harga($id, $hrg_part);
		$this->json(array('status' => true));
	}
	public function updateJumlah()
	{
		$id = $this->input->post('id');
		$jml = Gudang::angka($this->input->post('jml_part'));
		if ($jml < 0) $jml = 0;
		$this->Mod_part_keluar->update_jml($id, $jml);
		$this->json(array('status' => true));
	}
	public function prosesKeluar()
	{
		$idlokasi = $this->session->userdata['lokasi'];
		$p = $this->input->post();
		$id_keluar = trim((string) ($p['id_keluar'] ?? ''));
		$tgl = Gudang::tgl_db($p['tgl_keluar'] ?? '');
		$no_sj = trim((string) ($p['no_sj'] ?? ''));
		$err = array();
		if ($id_keluar === '') $err[] = 'Nomor transaksi kosong, muat ulang halaman.';
		if ($tgl === '') $err[] = 'Tanggal keluar wajib diisi (dd-mm-yyyy).';
		if (trim((string) ($p['tujuan'] ?? '')) === '') $err[] = 'Tujuan / customer wajib diisi.';
		if ($this->gudang->suffix() === '') $err[] = 'Lokasi user belum diatur.';
		if ($id_keluar !== '' && $this->Mod_part_keluar->sudah_disimpan($id_keluar)) $err[] = 'Transaksi ini sudah disimpan sebelumnya. Klik Data Baru.';
		$e = $this->gudang->cek_no_sj($no_sj);
		if ($e !== '') $err[] = $e;

		// qty dari form (id detail => qty) ditimpakan ke daftar part yang tersimpan
		$qtyForm = array();
		$ids = (array) ($p['id_detail'] ?? array());
		$qs = (array) ($p['qty_keluar'] ?? array());
		foreach ($ids as $i => $idd) $qtyForm[(int) $idd] = Gudang::angka($qs[$i] ?? 0);
		$detail = $id_keluar !== '' ? $this->Mod_part_keluar->detail_raw($id_keluar) : array();
		if ( ! $detail) $err[] = 'Belum ada part yang dipilih.';
		$perPart = array(); $kosong = array();
		foreach ($detail as $d) {
			$q = isset($qtyForm[(int) $d->id]) ? $qtyForm[(int) $d->id] : Gudang::angka($d->jumlah);
			$d->qty = $q;
			if ($q <= 0) { $kosong[] = $d->no_part; continue; }
			$np = trim($d->no_part);
			$perPart[$np] = ($perPart[$np] ?? 0) + $q;
		}
		if ($kosong) $err[] = 'Qty keluar masih 0 untuk: ' . implode(', ', $kosong) . '. Isi qty atau hapus barisnya.';
		if ( ! $err) {
			$s = $this->gudang->cek_stok($perPart);
			if ($s) $err[] = 'Stok tidak cukup: ' . implode('; ', $s);
		}
		if ($err) $this->json(array('status' => 'form', 'msg' => show_err_msg(implode('<br>', $err)), 'pesan' => implode("\n", $err)));

		$id_div = ''; $nama_div = '';
		if ( ! empty($p['divisi']) && strpos($p['divisi'], '|') !== false) list($id_div, $nama_div) = explode('|', $p['divisi'], 2);
		$header = array(
			'kode_keluar' 	=> $this->Mod_part_keluar->kode_baru($tgl),
			'id_keluar' 	=> $id_keluar,
			'tgl_keluar' 	=> $tgl,
			'tujuan'		=> trim((string) $p['tujuan']),
			'lokasi'		=> $idlokasi,
			'no_spk'		=> "NON",
			'keterangan'	=> (string) ($p['ket_surat'] ?? ''),
			'user'   		=> $this->session->userdata('full_name'),
			'no_po_cus'   	=> trim((string) ($p['no_po_cus'] ?? '')),
			'alamat'   		=> trim((string) ($p['alamat'] ?? '')),
			'faktur'		=> trim((string) ($p['faktur'] ?? '')),
			'divisi'   		=> $id_div,
			'nama_divisi'   => $nama_div,
		);
		foreach (array('no_sj' => $no_sj, 'id_penawaran' => trim((string) ($p['id_penawaran'] ?? '')), 'kirim_via' => trim((string) ($p['kirim_via'] ?? '')),
			'kontak' => trim((string) ($p['kontak'] ?? '')), 'telp' => trim((string) ($p['telp'] ?? ''))) as $k => $v)
			if ($this->db->field_exists($k, 'tbl_wh_part_keluar')) $header[$k] = $v;

		$this->db->trans_start();
		$this->db->insert('tbl_wh_part_keluar', $header);
		foreach ($detail as $d) {
			$stokAwal = $this->gudang->stok($d->no_part);
			$this->db->where('id', $d->id)->update('tbl_wh_detail_part_keluar', array(
				'jumlah' => $d->qty, 'tgl_keluar' => $tgl, 'lokasi' => $idlokasi, 'user' => $this->session->userdata('full_name'),
				'total_harga' => round((float) $d->hrg_part * $d->qty), 'stok_akhir' => $stokAwal - $d->qty,
				'divisi' => $id_div, 'nama_divisi' => $nama_div));
		}
		$this->gudang->kurangi_stok($perPart);
		if ($header['id_penawaran'] ?? '') {
			$up = array('status_po' => 'Y');
			if ($this->db->field_exists('no_do', 'tbl_wh_estimasi_penawaran')) $up['no_do'] = $no_sj;
			$this->db->where('id_estimasi_penawaran', $header['id_penawaran'])->update('tbl_wh_estimasi_penawaran', $up);
		}
		$this->db->trans_complete();

		if ($this->db->trans_status() === false) {
			$this->json(array('status' => 'form', 'msg' => show_err_msg('Gagal menyimpan ke database, coba lagi.'), 'pesan' => 'Gagal menyimpan ke database, coba lagi.'));
		}
		$this->json(array('status' => '', 'dataKeluar' => $id_keluar, 'no_sj' => $no_sj, 'msg' => show_ok_msg('Data ditambahkan!', '20px')));
	}
	public function tampilDetail()
	{
		$id 				= $_GET['id_keluar'];
		$data['dataDetail'] = $this->Mod_part_keluar->select_detail($id);
		$this->load->view('warehouse/detail_part_keluar', $data);
	}
	public function tampilDetailCache()
	{
		$id 				= $_GET['id_keluar'];
		$data['dataDetail'] = $this->Mod_part_keluar->select_detail($id);
		$this->load->view('warehouse/detail_part_keluar_cache', $data);
	}
	public function deleteDetail()
	{
		$id = $this->input->post('id');
		$result = $this->Mod_part_keluar->deletepartDetail($id);
		if ($result > 0) {
			$out['status'] = '';
			$out['msg'] = show_del_msg('Deleted', '10px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_err_msg('Filed !', '10px');
		}
		echo json_encode($out);
	}
	public function deletepartDetail()
	{
		$id = $this->input->post('id');
		$this->Mod_part_keluar->deletepartDetail($id);
		$this->json(array('status' => true));
	}
	/** cetak Surat Jalan / Delivery Order */
	public function cetak()
	{
		$id = $this->input->post('id');
		$hd = $this->Mod_part_keluar->select_by_id($id);
		$k = $hd ? $hd[0] : null;
		if ( ! $k) { echo '<script>Swal.fire({icon:"error",title:"Data surat jalan tidak ditemukan"});</script>'; return; }
		$items = array();
		foreach ($this->Mod_part_keluar->select_detail_cetak($id) as $d)
			$items[] = array('no_part' => $d->no_part, 'nama' => $d->nama_part, 'qty' => $d->jumlah,
				'uom' => $d->nama_satuan ?: $d->satuan, 'remark' => $d->ket_part ?? '');
		$pen = null;
		if ( ! empty($k->id_penawaran))
			$pen = $this->db->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $k->id_penawaran), 1)->row();
		echo $this->gudang->cetak_do(array(
			'no_sj' => ! empty($k->no_sj) ? $k->no_sj : $k->id_keluar,
			'tgl' => $k->tgl_keluar,
			'kepada' => $k->tujuan,
			'alamat' => $k->alamat,
			'via' => $k->kirim_via ?? '',
			'kontak' => $k->kontak ?? '',
			'telp' => $k->telp ?? '',
			'sales_order' => $pen ? $pen->kode_pesan : '',
			'po_no' => $k->no_po_cus,
			'gudang' => $k->user,
			'lokasi' => $k->lokasi,
			'items' => $items,
		), 'cetak-keluar');
	}
	public function cetak_bon()
	{
		$id 				= $_POST['id'];
		$data['dataPk'] = $this->Mod_part_keluar->select_by_id($id);
		$data['dataDetail'] = $this->Mod_part_keluar->select_detail($id);

		echo show_my_print('warehouse/modals/modal_cetak_bon_npk', 'cetak-bon-keluar', $data, ' modal-xl');
	}
}
