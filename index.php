<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/helpers.php';

/**
 * Ambil satu nilai integer dari query agregat.
 *
 * @param string $sql
 * @return int
 */
function fetch_scalar_int($sql)
{
    global $koneksi;
    $res = mysql_query($sql, $koneksi);
    if ($res && ($row = mysql_fetch_array($res, MYSQL_NUM))) {
        return (int)$row[0];
    }
    return 0;
}

$totalDepartemen = fetch_scalar_int("SELECT COUNT(*) FROM departemen");
$totalKaryawan   = fetch_scalar_int("SELECT COUNT(*) FROM karyawan");
$totalCuti       = fetch_scalar_int("SELECT COUNT(*) FROM pengajuan_cuti");
$totalHariCuti   = fetch_scalar_int("SELECT COALESCE(SUM(jumlah_hari), 0) FROM pengajuan_cuti");

$rekapDeptRes = mysql_query(
    "SELECT d.kode_departemen, d.nama_departemen, COUNT(k.id_karyawan) AS jumlah_karyawan
     FROM departemen d
     LEFT JOIN karyawan k ON d.id_departemen = k.id_departemen
     GROUP BY d.id_departemen, d.kode_departemen, d.nama_departemen
     ORDER BY d.nama_departemen ASC",
    $koneksi
);

$recentCutiRes = mysql_query(
    "SELECT c.kode_transaksi, c.tanggal_mulai, c.tanggal_selesai, c.jumlah_hari, c.jenis_cuti, c.status,
            k.nama_lengkap, d.kode_departemen
     FROM pengajuan_cuti c
     INNER JOIN karyawan k ON c.id_karyawan = k.id_karyawan
     INNER JOIN departemen d ON k.id_departemen = d.id_departemen
     ORDER BY c.id_cuti DESC
     LIMIT 5",
    $koneksi
);

render_header('Dashboard', 'dashboard', '');
?>

<div class="page-header">
    <div>
        <h1>Dashboard Sistem Karyawan &amp; Cuti</h1>
        <p class="page-subtitle">Ringkasan data kepegawaian dan transaksi pengajuan cuti.</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Departemen</div>
        <div class="stat-value"><?php echo $totalDepartemen; ?></div>
        <div class="stat-note">Master divisi aktif</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-label">Total Karyawan</div>
        <div class="stat-value"><?php echo $totalKaryawan; ?></div>
        <div class="stat-note">Terdaftar di database</div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-label">Total Transaksi Cuti</div>
        <div class="stat-value"><?php echo $totalCuti; ?></div>
        <div class="stat-note">Riwayat pengajuan cuti</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-label">Akumulasi Hari Cuti</div>
        <div class="stat-value"><?php echo $totalHariCuti; ?></div>
        <div class="stat-note">Total hari cuti tercatat</div>
    </div>
</div>

<div class="quick-actions">
    <div class="action-card">
        <div>
            <h3>Master Data Karyawan</h3>
            <p>Lihat daftar karyawan, cari berdasarkan Nama/NIK, filter per departemen, serta tambah, ubah, atau hapus data.</p>
        </div>
        <div class="action-buttons">
            <a href="karyawan/index.php" class="btn btn-primary">Kelola Karyawan</a>
            <a href="karyawan/tambah.php" class="btn btn-secondary">+ Tambah Baru</a>
        </div>
    </div>

    <div class="action-card">
        <div>
            <h3>Transaksi Pengajuan Cuti</h3>
            <p>Catat pengajuan cuti dengan kalkulasi durasi otomatis, cek tumpang tindih tanggal, dan rekap berdasarkan rentang tanggal.</p>
        </div>
        <div class="action-buttons">
            <a href="cuti/index.php" class="btn btn-primary">Riwayat Cuti</a>
            <a href="cuti/tambah.php" class="btn btn-secondary">+ Ajukan Cuti</a>
        </div>
    </div>

    <div class="action-card">
        <div>
            <h3>Verifikasi Environment PHP 5.6</h3>
            <p>Periksa versi PHP 5.6.x dan status aktif ekstensi legacy <code>mysql</code> melalui output <code>phpinfo()</code>.</p>
        </div>
        <div class="action-buttons">
            <a href="info.php" target="_blank" rel="noopener" class="btn btn-secondary">Buka info.php</a>
        </div>
    </div>
</div>

<div class="card">
    <h2 class="card-title">Sebaran Karyawan per Departemen</h2>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Departemen</th>
                    <th class="text-right" data-sort="number">Jumlah Karyawan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rekapDeptRes && mysql_num_rows($rekapDeptRes) > 0) : ?>
                    <?php while ($dept = mysql_fetch_array($rekapDeptRes, MYSQL_ASSOC)) : ?>
                        <tr>
                            <td><span class="badge badge-info"><?php echo e($dept['kode_departemen']); ?></span></td>
                            <td><?php echo e($dept['nama_departemen']); ?></td>
                            <td class="text-right" data-sort-value="<?php echo (int)$dept['jumlah_karyawan']; ?>"><strong><?php echo (int)$dept['jumlah_karyawan']; ?> orang</strong></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="page-header" style="margin-bottom: 12px;">
        <h2 class="card-title" style="margin: 0;">5 Pengajuan Cuti Terbaru</h2>
        <a href="cuti/index.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Karyawan</th>
                    <th>Dept</th>
                    <th data-sort="date">Periode Cuti</th>
                    <th class="text-center" data-sort="number">Durasi</th>
                    <th>Jenis</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentCutiRes && mysql_num_rows($recentCutiRes) > 0) : ?>
                    <?php while ($cuti = mysql_fetch_array($recentCutiRes, MYSQL_ASSOC)) : ?>
                        <tr>
                            <td class="nowrap"><strong><?php echo e($cuti['kode_transaksi']); ?></strong></td>
                            <td><?php echo e($cuti['nama_lengkap']); ?></td>
                            <td><span class="badge badge-info"><?php echo e($cuti['kode_departemen']); ?></span></td>
                            <td class="nowrap" data-sort-value="<?php echo e($cuti['tanggal_mulai']); ?>">
                                <?php echo e(format_tanggal($cuti['tanggal_mulai'])); ?>
                                &ndash;
                                <?php echo e(format_tanggal($cuti['tanggal_selesai'])); ?>
                            </td>
                            <td class="text-center nowrap" data-sort-value="<?php echo (int)$cuti['jumlah_hari']; ?>"><?php echo (int)$cuti['jumlah_hari']; ?> hari</td>
                            <td>
                                <span class="badge <?php echo e(jenis_cuti_badge_class($cuti['jenis_cuti'])); ?>">
                                    <?php echo e($cuti['jenis_cuti']); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge <?php echo e(status_badge_class($cuti['status'])); ?>">
                                    <?php echo e($cuti['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada data pengajuan cuti.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_footer(); ?>
