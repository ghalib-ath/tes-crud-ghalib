<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/helpers.php';

$errors = array();
$formData = array(
    'nik'           => '',
    'nama_lengkap'  => '',
    'email'         => '',
    'no_telepon'    => '',
    'id_departemen' => '',
    'jabatan'       => '',
    'tanggal_masuk' => date('Y-m-d'),
    'gaji_pokok'    => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $key => $defaultVal) {
        $formData[$key] = isset($_POST[$key]) ? trim($_POST[$key]) : '';
    }

    $errors = validate_karyawan_input($formData, 0);

    if (empty($errors)) {
        $nik          = esc_sql($formData['nik']);
        $namaLengkap  = esc_sql($formData['nama_lengkap']);
        $email        = esc_sql($formData['email']);
        $noTelepon    = esc_sql($formData['no_telepon']);
        $idDepartemen = (int)$formData['id_departemen'];
        $jabatan      = esc_sql($formData['jabatan']);
        $tanggalMasuk = esc_sql($formData['tanggal_masuk']);
        $gajiPokok    = number_format((float)$formData['gaji_pokok'], 2, '.', '');

        $sql = "INSERT INTO karyawan (nik, nama_lengkap, email, no_telepon, id_departemen, jabatan, tanggal_masuk, gaji_pokok)
                VALUES ('$nik', '$namaLengkap', '$email', '$noTelepon', $idDepartemen, '$jabatan', '$tanggalMasuk', $gajiPokok)";

        if (mysql_query($sql, $koneksi)) {
            redirect_with_flash('index.php', 'success', 'Data karyawan "' . $formData['nama_lengkap'] . '" berhasil ditambahkan.');
        } else {
            $errors[] = 'Gagal menyimpan data ke database: ' . mysql_error($koneksi);
        }
    }
}

render_header('Tambah Karyawan', 'karyawan', '../');
?>

<div class="page-header">
    <div>
        <h1>Tambah Data Karyawan</h1>
        <p class="page-subtitle">Lengkapi seluruh formulir di bawah ini dengan data yang valid.</p>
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
    <form method="POST" action="tambah.php" novalidate>
        <?php
        $submitLabel = 'Simpan Karyawan';
        include __DIR__ . '/_form.php';
        ?>
    </form>
</div>

<?php render_footer(); ?>
