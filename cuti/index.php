<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCuti = isset($_POST['id_cuti']) ? (int)$_POST['id_cuti'] : 0;
    $aksi   = isset($_POST['aksi']) ? trim($_POST['aksi']) : '';

    $redirectParams = array();
    if (!empty($_POST['filter_by'])) {
        $redirectParams['filter_by'] = trim($_POST['filter_by']);
    }
    if (!empty($_POST['tanggal_awal'])) {
        $redirectParams['tanggal_awal'] = trim($_POST['tanggal_awal']);
    }
    if (!empty($_POST['tanggal_akhir'])) {
        $redirectParams['tanggal_akhir'] = trim($_POST['tanggal_akhir']);
    }
    $redirectUrl = 'index.php';
    if (!empty($redirectParams)) {
        $redirectUrl .= '?' . http_build_query($redirectParams);
    }

    if ($idCuti <= 0 || ($aksi !== 'approve' && $aksi !== 'reject')) {
        redirect_with_flash($redirectUrl, 'error', 'Permintaan perubahan status cuti tidak valid.');
    }

    $resCheck = mysql_query(
        "SELECT id_cuti, kode_transaksi, status FROM pengajuan_cuti WHERE id_cuti = $idCuti LIMIT 1",
        $koneksi
    );
    if (!$resCheck || mysql_num_rows($resCheck) === 0) {
        redirect_with_flash($redirectUrl, 'error', 'Data pengajuan cuti tidak ditemukan.');
    }

    $cutiRow = mysql_fetch_array($resCheck, MYSQL_ASSOC);
    if ($cutiRow['status'] !== 'Pending') {
        redirect_with_flash(
            $redirectUrl,
            'warning',
            'Pengajuan cuti "' . $cutiRow['kode_transaksi'] . '" sudah berstatus ' . $cutiRow['status'] . '.'
        );
    }

    $newStatus = ($aksi === 'approve') ? 'Disetujui' : 'Ditolak';
    $newStatusEsc = esc_sql($newStatus);
    $sqlUpdate = "UPDATE pengajuan_cuti
                  SET status = '$newStatusEsc'
                  WHERE id_cuti = $idCuti AND status = 'Pending'";

    if (mysql_query($sqlUpdate, $koneksi)) {
        $msg = ($aksi === 'approve')
            ? 'Pengajuan cuti "' . $cutiRow['kode_transaksi'] . '" berhasil disetujui.'
            : 'Pengajuan cuti "' . $cutiRow['kode_transaksi'] . '" telah ditolak.';
        redirect_with_flash($redirectUrl, 'success', $msg);
    } else {
        redirect_with_flash($redirectUrl, 'error', 'Gagal memperbarui status cuti: ' . mysql_error($koneksi));
    }
}

$tanggalAwal  = isset($_GET['tanggal_awal']) ? trim($_GET['tanggal_awal']) : '';
$tanggalAkhir = isset($_GET['tanggal_akhir']) ? trim($_GET['tanggal_akhir']) : '';
$filterBy     = isset($_GET['filter_by']) ? trim($_GET['filter_by']) : 'tanggal_mulai';

$allowedFilterCols = array(
    'tanggal_mulai'     => 'c.tanggal_mulai',
    'tanggal_pengajuan' => 'c.tanggal_pengajuan',
);
if (!array_key_exists($filterBy, $allowedFilterCols)) {
    $filterBy = 'tanggal_mulai';
}
$dateCol = $allowedFilterCols[$filterBy];

$filterError = '';
$whereClauses = array();

if ($tanggalAwal !== '' && !is_valid_date($tanggalAwal)) {
    $filterError = 'Format Tanggal Awal tidak valid (gunakan YYYY-MM-DD).';
    $tanggalAwal = '';
}
if ($tanggalAkhir !== '' && !is_valid_date($tanggalAkhir)) {
    $filterError = 'Format Tanggal Akhir tidak valid (gunakan YYYY-MM-DD).';
    $tanggalAkhir = '';
}
if ($tanggalAwal !== '' && $tanggalAkhir !== '' && strtotime($tanggalAkhir) < strtotime($tanggalAwal)) {
    $filterError = 'Tanggal Akhir tidak boleh lebih kecil dari Tanggal Awal.';
}

if ($filterError === '') {
    if ($tanggalAwal !== '' && $tanggalAkhir !== '') {
        $awalEsc  = esc_sql($tanggalAwal);
        $akhirEsc = esc_sql($tanggalAkhir);
        $whereClauses[] = "$dateCol BETWEEN '$awalEsc' AND '$akhirEsc'";
    } elseif ($tanggalAwal !== '') {
        $awalEsc = esc_sql($tanggalAwal);
        $whereClauses[] = "$dateCol >= '$awalEsc'";
    } elseif ($tanggalAkhir !== '') {
        $akhirEsc = esc_sql($tanggalAkhir);
        $whereClauses[] = "$dateCol <= '$akhirEsc'";
    }
}

$sql = "SELECT c.id_cuti, c.kode_transaksi, c.tanggal_pengajuan, c.tanggal_mulai,
               c.tanggal_selesai, c.jumlah_hari, c.jenis_cuti, c.keterangan, c.status,
               k.nik, k.nama_lengkap, d.kode_departemen, d.nama_departemen
        FROM pengajuan_cuti c
        INNER JOIN karyawan k ON c.id_karyawan = k.id_karyawan
        INNER JOIN departemen d ON k.id_departemen = d.id_departemen";

if (!empty($whereClauses)) {
    $sql .= " WHERE " . implode(' AND ', $whereClauses);
}
$sql .= " ORDER BY c.tanggal_mulai DESC, c.id_cuti DESC";

$result = mysql_query($sql, $koneksi);
if (!$result) {
    die('Query data pengajuan cuti gagal: ' . e(mysql_error($koneksi)));
}

$rows = array();
$totalTransaksi = 0;
$totalAkumulasiHari = 0;
while ($row = mysql_fetch_array($result, MYSQL_ASSOC)) {
    $rows[] = $row;
    $totalTransaksi++;
    $totalAkumulasiHari += (int)$row['jumlah_hari'];
}

render_header('Daftar & Rekap Pengajuan Cuti', 'cuti', '../');
?>

<div class="page-header">
    <div>
        <h1>Riwayat &amp; Rekapitulasi Pengajuan Cuti</h1>
        <p class="page-subtitle">Pantau transaksi pengajuan cuti karyawan berdasarkan rentang tanggal.</p>
    </div>
    <a href="tambah.php" class="btn btn-primary">+ Ajukan Cuti Baru</a>
</div>

<?php if ($filterError !== '') : ?>
    <div class="alert alert-warning" role="alert">
        <?php echo e($filterError); ?>
    </div>
<?php endif; ?>

<div class="card">
    <form method="GET" action="index.php" class="filter-form">
        <div class="filter-group">
            <label for="filter_by">Filter Berdasarkan</label>
            <select id="filter_by" name="filter_by">
                <option value="tanggal_mulai" <?php echo $filterBy === 'tanggal_mulai' ? 'selected' : ''; ?>>
                    Tanggal Mulai Cuti
                </option>
                <option value="tanggal_pengajuan" <?php echo $filterBy === 'tanggal_pengajuan' ? 'selected' : ''; ?>>
                    Tanggal Pengajuan
                </option>
            </select>
        </div>
        <div class="filter-group">
            <label for="tanggal_awal">Tanggal Awal</label>
            <input type="date" id="tanggal_awal" name="tanggal_awal" value="<?php echo e($tanggalAwal); ?>">
        </div>
        <div class="filter-group">
            <label for="tanggal_akhir">Tanggal Akhir</label>
            <input type="date" id="tanggal_akhir" name="tanggal_akhir" value="<?php echo e($tanggalAkhir); ?>">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
            <?php if ($tanggalAwal !== '' || $tanggalAkhir !== '') : ?>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" data-sort="number">No</th>
                    <th>Kode Transaksi</th>
                    <th>NIK &amp; Karyawan</th>
                    <th>Departemen</th>
                    <th data-sort="date">Tgl Pengajuan</th>
                    <th data-sort="date">Periode Cuti</th>
                    <th class="text-center" data-sort="number">Durasi</th>
                    <th>Jenis Cuti</th>
                    <th>Keterangan</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" data-sortable="false">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($totalTransaksi > 0) : ?>
                    <?php $no = 1; ?>
                    <?php foreach ($rows as $row) : ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td class="nowrap"><strong><?php echo e($row['kode_transaksi']); ?></strong></td>
                            <td data-sort-value="<?php echo e($row['nama_lengkap']); ?>">
                                <strong><?php echo e($row['nama_lengkap']); ?></strong><br>
                                <small class="form-hint"><?php echo e($row['nik']); ?></small>
                            </td>
                            <td data-sort-value="<?php echo e($row['nama_departemen']); ?>">
                                <span class="dept-cell">
                                    <span class="badge badge-info"><?php echo e($row['kode_departemen']); ?></span>
                                    <span><?php echo e($row['nama_departemen']); ?></span>
                                </span>
                            </td>
                            <td class="nowrap" data-sort-value="<?php echo e($row['tanggal_pengajuan']); ?>"><?php echo e(format_tanggal($row['tanggal_pengajuan'])); ?></td>
                            <td class="nowrap" data-sort-value="<?php echo e($row['tanggal_mulai']); ?>">
                                <?php echo e(format_tanggal($row['tanggal_mulai'])); ?>
                                &ndash;
                                <?php echo e(format_tanggal($row['tanggal_selesai'])); ?>
                            </td>
                            <td class="text-center nowrap" data-sort-value="<?php echo (int)$row['jumlah_hari']; ?>"><strong><?php echo (int)$row['jumlah_hari']; ?> hari</strong></td>
                            <td class="nowrap">
                                <span class="badge <?php echo e(jenis_cuti_badge_class($row['jenis_cuti'])); ?>">
                                    <?php echo e($row['jenis_cuti']); ?>
                                </span>
                            </td>
                            <td class="col-keterangan"><?php echo e($row['keterangan']); ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo e(status_badge_class($row['status'])); ?>">
                                    <?php echo e($row['status']); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ($row['status'] === 'Pending') : ?>
                                    <div class="action-buttons">
                                        <form method="POST" action="index.php" class="inline-action-form">
                                            <input type="hidden" name="id_cuti" value="<?php echo (int)$row['id_cuti']; ?>">
                                            <input type="hidden" name="aksi" value="approve">
                                            <input type="hidden" name="filter_by" value="<?php echo e($filterBy); ?>">
                                            <input type="hidden" name="tanggal_awal" value="<?php echo e($tanggalAwal); ?>">
                                            <input type="hidden" name="tanggal_akhir" value="<?php echo e($tanggalAkhir); ?>">
                                            <button type="submit" class="btn btn-success btn-sm"
                                                    onclick="return confirm('Setujui pengajuan cuti <?php echo e($row['kode_transaksi']); ?>?')">
                                                Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="index.php" class="inline-action-form">
                                            <input type="hidden" name="id_cuti" value="<?php echo (int)$row['id_cuti']; ?>">
                                            <input type="hidden" name="aksi" value="reject">
                                            <input type="hidden" name="filter_by" value="<?php echo e($filterBy); ?>">
                                            <input type="hidden" name="tanggal_awal" value="<?php echo e($tanggalAwal); ?>">
                                            <input type="hidden" name="tanggal_akhir" value="<?php echo e($tanggalAkhir); ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Tolak pengajuan cuti <?php echo e($row['kode_transaksi']); ?>?')">
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                <?php else : ?>
                                    <span class="form-hint">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="11" class="empty-state">
                            Tidak ada data pengajuan cuti pada rentang tanggal tersebut.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="11" class="table-footer-left">
                        <div class="summary-inline">
                            <span class="summary-item">
                                Total Jumlah Transaksi Cuti: <strong><?php echo (int)$totalTransaksi; ?> transaksi</strong>
                            </span>
                            <span class="summary-item">
                                Total Akumulasi Hari Cuti: <strong><?php echo (int)$totalAkumulasiHari; ?> hari</strong>
                            </span>
                        </div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php render_footer(); ?>
