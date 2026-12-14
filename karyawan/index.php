<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/helpers.php';

$keyword    = isset($_GET['q']) ? trim($_GET['q']) : '';
$deptFilter = isset($_GET['departemen']) ? (int)$_GET['departemen'] : 0;

$whereClauses = array();
if ($keyword !== '') {
    $kwEsc = str_replace(array('%', '_'), array('\\%', '\\_'), esc_sql($keyword));
    $whereClauses[] = "(k.nama_lengkap LIKE '%$kwEsc%' OR k.nik LIKE '%$kwEsc%')";
}
if ($deptFilter > 0) {
    $whereClauses[] = "k.id_departemen = $deptFilter";
}

$sql = "SELECT k.id_karyawan, k.nik, k.nama_lengkap, k.email, k.no_telepon,
               k.jabatan, k.tanggal_masuk, k.gaji_pokok,
               d.kode_departemen, d.nama_departemen
        FROM karyawan k
        INNER JOIN departemen d ON k.id_departemen = d.id_departemen";

if (!empty($whereClauses)) {
    $sql .= " WHERE " . implode(' AND ', $whereClauses);
}
$sql .= " ORDER BY k.id_karyawan DESC";

$result = mysql_query($sql, $koneksi);
if (!$result) {
    die('Query data karyawan gagal: ' . e(mysql_error($koneksi)));
}

$departemenList = get_all_departemen();
$totalRows = mysql_num_rows($result);

render_header('Data Karyawan', 'karyawan', '../');
?>

<div class="page-header">
    <div>
        <h1>Master Data Karyawan</h1>
        <p class="page-subtitle">Kelola data karyawan perusahaan beserta departemen terkait.</p>
    </div>
    <a href="tambah.php" class="btn btn-primary">+ Tambah Karyawan</a>
</div>

<div class="card">
    <form method="GET" action="index.php" class="filter-form">
        <div class="filter-group">
            <label for="q">Cari Nama atau NIK</label>
            <input type="text" id="q" name="q" placeholder="Ketik nama atau NIK..."
                   value="<?php echo e($keyword); ?>">
        </div>
        <div class="filter-group">
            <label for="departemen">Filter Departemen</label>
            <select id="departemen" name="departemen">
                <option value="0">-- Semua Departemen --</option>
                <?php foreach ($departemenList as $dept) : ?>
                    <?php $sel = ($deptFilter === (int)$dept['id_departemen']) ? 'selected' : ''; ?>
                    <option value="<?php echo (int)$dept['id_departemen']; ?>" <?php echo $sel; ?>>
                        <?php echo e($dept['nama_departemen']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($keyword !== '' || $deptFilter > 0) : ?>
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
                    <th>NIK</th>
                    <th>Nama Lengkap</th>
                    <th>Departemen</th>
                    <th>Jabatan</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th data-sort="date">Tgl Masuk</th>
                    <th class="text-right" data-sort="number">Gaji Pokok</th>
                    <th class="text-center" data-sortable="false">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($totalRows > 0) : ?>
                    <?php $no = 1; ?>
                    <?php while ($row = mysql_fetch_array($result, MYSQL_ASSOC)) : ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td class="nowrap"><strong><?php echo e($row['nik']); ?></strong></td>
                            <td><?php echo e($row['nama_lengkap']); ?></td>
                            <td data-sort-value="<?php echo e($row['nama_departemen']); ?>">
                                <span class="dept-cell">
                                    <span class="badge badge-info"><?php echo e($row['kode_departemen']); ?></span>
                                    <span><?php echo e($row['nama_departemen']); ?></span>
                                </span>
                            </td>
                            <td><?php echo e($row['jabatan']); ?></td>
                            <td><?php echo e($row['email']); ?></td>
                            <td class="nowrap"><?php echo e($row['no_telepon']); ?></td>
                            <td class="nowrap" data-sort-value="<?php echo e($row['tanggal_masuk']); ?>"><?php echo e(format_tanggal($row['tanggal_masuk'])); ?></td>
                            <td class="text-right nowrap" data-sort-value="<?php echo (float)$row['gaji_pokok']; ?>"><?php echo e(format_rupiah($row['gaji_pokok'])); ?></td>
                            <td class="text-center">
                                <div class="action-buttons">
                                    <a href="edit.php?id=<?php echo (int)$row['id_karyawan']; ?>"
                                       class="btn btn-warning btn-sm">Edit</a>
                                    <a href="hapus.php?id=<?php echo (int)$row['id_karyawan']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus data karyawan ini?')">Hapus</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="10" class="empty-state">
                            Tidak ada data karyawan yang sesuai dengan kriteria pencarian.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="10" class="table-footer-left">
                        <div class="summary-inline">
                            <span class="summary-item">
                                Total Data Karyawan: <strong><?php echo (int)$totalRows; ?> orang</strong>
                            </span>
                        </div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php render_footer(); ?>
