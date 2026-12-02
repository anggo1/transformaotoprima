<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'controllers/ReportOpname.php';

/**
 * Report Stok Opname di menu Report Accounting = laporan yang sama dengan Gudang > Report Stock Opname
 * (hak akses mengikuti menu Report Accounting). Tombol lama "generate" yang menimpa stok sudah dihapus.
 */
class ReportAccOpname extends ReportOpname
{
    protected $base = 'ReportAccOpname';
}
