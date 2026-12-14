<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/helpers.php';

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
                    <th class="text-center">No</th>
                    <th>Kode Transaksi</th>
                    <th>NIK &amp; Karyawan</th>
                    <th>Departemen</th>
                    <th>Tgl Pengajuan</th>
                    <th>Periode Cuti</th>
                    <th class="text-center">Durasi</th>
                    <th>Jenis Cuti</th>
                    <th>Keterangan</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($totalTransaksi > 0) : ?>
                    <?php $no = 1; ?>
                    <?php foreach ($rows as $row) : ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td class="nowrap"><strong><?php echo e($row['kode_transaksi']); ?></strong></td>
                            <td>
                                <strong><?php echo e($row['nama_lengkap']); ?></strong><br>
                                <small class="form-hint"><?php echo e($row['nik']); ?></small>
                            </td>
                            <td>
                                <span class="badge badge-info"><?php echo e($row['kode_departemen']); ?></span>
                                <?php echo e($row['nama_departemen']); ?>
                            </td>
                            <td class="nowrap"><?php echo e(format_tanggal($row['tanggal_pengajuan'])); ?></td>
                            <td class="nowrap">
                                <?php echo e(format_tanggal($row['tanggal_mulai'])); ?>
                                &ndash;
                                <?php echo e(format_tanggal($row['tanggal_selesai'])); ?>
                            </td>
                            <td class="text-center nowrap"><strong><?php echo (int)$row['jumlah_hari']; ?> hari</strong></td>
                            <td>
                                <span class="badge <?php echo e(jenis_cuti_badge_class($row['jenis_cuti'])); ?>">
                                    <?php echo e($row['jenis_cuti']); ?>
                                </span>
                            </td>
                            <td><?php echo e($row['keterangan']); ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo e(status_badge_class($row['status'])); ?>">
                                    <?php echo e($row['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="10" class="empty-state">
                            Tidak ada data pengajuan cuti pada rentang tanggal tersebut.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right">
                        Total Jumlah Transaksi Cuti: <strong><?php echo (int)$totalTransaksi; ?> transaksi</strong>
                    </td>
                    <td class="text-center nowrap">
                        <strong><?php echo (int)$totalAkumulasiHari; ?> hari</strong>
                    </td>
                    <td colspan="3">
                        Total Akumulasi Hari Cuti (sesuai filter aktif)
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php render_footer(); ?>
