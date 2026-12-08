<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'controllers/InvoiceLihat.php';

/** v28: Marketing > Invoice & Faktur Pajak (unit, service & sparepart) */
class InvoiceMarketing extends InvoiceLihat
{
    protected $sumber = array();
    protected $judul = 'Invoice & Faktur Pajak (Marketing)';
}
