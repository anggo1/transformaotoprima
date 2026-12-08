<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v26: daftar mekanik satu operasi */
$e = function ($v) { return html_escape(trim(str_replace(array('&nbsp;', "\xC2\xA0"), ' ', (string) $v))); };
?>
<?php if ( ! $dataM) { ?>
    <div class="wo-kosong-baris"><i class="fas fa-user-slash mr-1"></i>Belum ada mekanik untuk operasi ini.</div>
<?php } else { ?>
    <ul class="list-group">
        <?php foreach ($dataM as $m) { ?>
            <li class="list-group-item d-flex align-items-center py-2">
                <i class="fas fa-user-circle fa-lg text-muted mr-2"></i>
                <div class="mr-auto"><b><?php echo $e($m->nama); ?></b><div class="small text-muted"><?php echo $e($m->nik); ?></div></div>
                <button type="button" class="btn btn-sm btn-outline-danger wo-btn delete-mechanic" data-id="<?php echo (int) $m->id_labor; ?>" data-nama="<?php echo $e($m->nama); ?>" title="Hapus mekanik"><i class="fas fa-trash-alt"></i></button>
            </li>
        <?php } ?>
    </ul>
<?php } ?>
