<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'controllers/InvoiceLihat.php';

/** v28: Warehouse > Invoice & Faktur Pajak (DO PO & DO Non PO) */
class InvoiceGudang extends InvoiceLihat
{
    protected $sumber = array('KPO', 'KU');
    protected $judul = 'Invoice & Faktur Pajak (Gudang)';
}
