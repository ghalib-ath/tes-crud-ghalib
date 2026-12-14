<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/helpers.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    redirect_with_flash('index.php', 'error', 'Parameter ID karyawan tidak valid.');
}

$res = mysql_query("SELECT * FROM karyawan WHERE id_karyawan = $id", $koneksi);
if (!$res || mysql_num_rows($res) === 0) {
    redirect_with_flash('index.php', 'error', 'Data karyawan tidak ditemukan.');
}

$existing = mysql_fetch_array($res, MYSQL_ASSOC);
$errors = array();
$formData = array(
    'nik'           => $existing['nik'],
    'nama_lengkap'  => $existing['nama_lengkap'],
    'email'         => $existing['email'],
    'no_telepon'    => $existing['no_telepon'],
    'id_departemen' => $existing['id_departemen'],
    'jabatan'       => $existing['jabatan'],
    'tanggal_masuk' => $existing['tanggal_masuk'],
    'gaji_pokok'    => (string)(float)$existing['gaji_pokok'],
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $key => $defaultVal) {
        $formData[$key] = isset($_POST[$key]) ? trim($_POST[$key]) : '';
    }

    $errors = validate_karyawan_input($formData, $id);

    if (empty($errors)) {
        $nik          = esc_sql($formData['nik']);
        $namaLengkap  = esc_sql($formData['nama_lengkap']);
        $email        = esc_sql($formData['email']);
        $noTelepon    = esc_sql($formData['no_telepon']);
        $idDepartemen = (int)$formData['id_departemen'];
        $jabatan      = esc_sql($formData['jabatan']);
        $tanggalMasuk = esc_sql($formData['tanggal_masuk']);
        $gajiPokok    = number_format((float)$formData['gaji_pokok'], 2, '.', '');

        $sql = "UPDATE karyawan SET
                    nik = '$nik',
                    nama_lengkap = '$namaLengkap',
                    email = '$email',
                    no_telepon = '$noTelepon',
                    id_departemen = $idDepartemen,
                    jabatan = '$jabatan',
                    tanggal_masuk = '$tanggalMasuk',
                    gaji_pokok = $gajiPokok
                WHERE id_karyawan = $id";

        if (mysql_query($sql, $koneksi)) {
            redirect_with_flash('index.php', 'success', 'Data karyawan "' . $formData['nama_lengkap'] . '" berhasil diperbarui.');
        } else {
            $errors[] = 'Gagal memperbarui data: ' . mysql_error($koneksi);
        }
    }
}

render_header('Edit Karyawan', 'karyawan', '../');
?>

<div class="page-header">
    <div>
        <h1>Edit Data Karyawan</h1>
        <p class="page-subtitle">Perbarui informasi karyawan <strong><?php echo e($existing['nama_lengkap']); ?></strong> (<?php echo e($existing['nik']); ?>).</p>
    </div>
</div>

<?php if (!empty($errors)) : ?>
    <div class="alert alert-error" role="alert">
        <strong>Terdapat kesalahan validasi:</strong>
        <ul>
            <?php foreach ($errors as $err) : ?>
                <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="edit.php?id=<?php echo (int)$id; ?>" novalidate>
        <?php
        $submitLabel = 'Simpan Perubahan';
        include __DIR__ . '/_form.php';
        ?>
    </form>
</div>

<?php render_footer(); ?>
