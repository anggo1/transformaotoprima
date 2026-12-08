<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'libraries/Lapwh_report.php';

/** Dokumen & Cetak Ulang Gudang — semua dokumen gudang dalam satu daftar, tiap baris bisa dicetak ulang (v18) */
class ReportWhDokumen extends MY_Controller
{
    use Lapwh_report;
    protected $rep = 'dokumen';
}
