<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/helpers.php';

/**
 * Generate kode transaksi cuti unik berformat CT-YYYYMMDD-NNN.
 *
 * @param string $tanggalPengajuan Format YYYY-MM-DD
 * @return string
 */
function generate_kode_transaksi_cuti($tanggalPengajuan)
{
    global $koneksi;
    $datePart = str_replace('-', '', $tanggalPengajuan);
    $prefix = 'CT-' . $datePart . '-';
    $prefixEsc = esc_sql($prefix);

    $sql = "SELECT kode_transaksi
            FROM pengajuan_cuti
            WHERE kode_transaksi LIKE '$prefixEsc%'
            ORDER BY kode_transaksi DESC
            LIMIT 1";
    $res = mysql_query($sql, $koneksi);
    $nextNum = 1;
    if ($res && mysql_num_rows($res) > 0) {
        $row = mysql_fetch_array($res, MYSQL_ASSOC);
        $lastCode = $row['kode_transaksi'];
        $parts = explode('-', $lastCode);
        $lastSeq = (int)end($parts);
        $nextNum = $lastSeq + 1;
    }

    return $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
}

$allowedJenis  = array('Tahunan', 'Sakit', 'Izin Khusus');
$allowedStatus = array('Disetujui', 'Pending', 'Ditolak');

$errors = array();
$formData = array(
    'id_karyawan'       => '',
    'tanggal_pengajuan' => date('Y-m-d'),
    'tanggal_mulai'     => date('Y-m-d'),
    'tanggal_selesai'   => date('Y-m-d'),
    'jenis_cuti'        => 'Tahunan',
    'status'            => 'Disetujui',
    'keterangan'        => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $key => $defaultVal) {
        $formData[$key] = isset($_POST[$key]) ? trim($_POST[$key]) : '';
    }

    if ($formData['id_karyawan'] === '') {
        $errors[] = 'Karyawan wajib dipilih.';
    }
    if ($formData['tanggal_pengajuan'] === '') {
        $errors[] = 'Tanggal Pengajuan wajib diisi.';
    }
    if ($formData['tanggal_mulai'] === '') {
        $errors[] = 'Tanggal Mulai wajib diisi.';
    }
    if ($formData['tanggal_selesai'] === '') {
        $errors[] = 'Tanggal Selesai wajib diisi.';
    }
    if ($formData['jenis_cuti'] === '') {
        $errors[] = 'Jenis Cuti wajib dipilih.';
    }
    if ($formData['keterangan'] === '') {
        $errors[] = 'Keterangan cuti wajib diisi.';
    }

    $idKaryawan = (int)$formData['id_karyawan'];
    if ($formData['id_karyawan'] !== '') {
        if ($idKaryawan <= 0) {
            $errors[] = 'Karyawan tidak valid.';
        } else {
            $resEmp = mysql_query("SELECT id_karyawan FROM karyawan WHERE id_karyawan = $idKaryawan", $koneksi);
            if (!$resEmp || mysql_num_rows($resEmp) === 0) {
                $errors[] = 'Data karyawan yang dipilih tidak ditemukan.';
            }
        }
    }

    if ($formData['jenis_cuti'] !== '' && !in_array($formData['jenis_cuti'], $allowedJenis, true)) {
        $errors[] = 'Jenis Cuti tidak valid.';
    }

    if ($formData['status'] === '') {
        $formData['status'] = 'Disetujui';
    } elseif (!in_array($formData['status'], $allowedStatus, true)) {
        $errors[] = 'Status pengajuan tidak valid.';
    }

    $validTglPengajuan = ($formData['tanggal_pengajuan'] !== '' && is_valid_date($formData['tanggal_pengajuan']));
    $validTglMulai     = ($formData['tanggal_mulai'] !== '' && is_valid_date($formData['tanggal_mulai']));
    $validTglSelesai   = ($formData['tanggal_selesai'] !== '' && is_valid_date($formData['tanggal_selesai']));

    if ($formData['tanggal_pengajuan'] !== '' && !$validTglPengajuan) {
        $errors[] = 'Tanggal Pengajuan harus berupa tanggal valid berformat YYYY-MM-DD.';
    }
    if ($formData['tanggal_mulai'] !== '' && !$validTglMulai) {
        $errors[] = 'Tanggal Mulai harus berupa tanggal valid berformat YYYY-MM-DD.';
    }
    if ($formData['tanggal_selesai'] !== '' && !$validTglSelesai) {
        $errors[] = 'Tanggal Selesai harus berupa tanggal valid berformat YYYY-MM-DD.';
    }

    if ($validTglMulai && $validTglSelesai) {
        if (strtotime($formData['tanggal_selesai']) < strtotime($formData['tanggal_mulai'])) {
            $errors[] = 'Tanggal Selesai cuti tidak boleh lebih kecil dari Tanggal Mulai.';
        } elseif ($idKaryawan > 0) {
            // Cek pengajuan cuti yang tumpang tindih untuk karyawan yang sama (kecuali yang Ditolak)
            $mulaiEsc   = esc_sql($formData['tanggal_mulai']);
            $selesaiEsc = esc_sql($formData['tanggal_selesai']);
            $sqlOverlap = "SELECT kode_transaksi, tanggal_mulai, tanggal_selesai
                           FROM pengajuan_cuti
                           WHERE id_karyawan = $idKaryawan
                             AND status != 'Ditolak'
                             AND tanggal_mulai <= '$selesaiEsc'
                             AND tanggal_selesai >= '$mulaiEsc'
                           LIMIT 1";
            $resOverlap = mysql_query($sqlOverlap, $koneksi);
            if ($resOverlap && mysql_num_rows($resOverlap) > 0) {
                $conflict = mysql_fetch_array($resOverlap, MYSQL_ASSOC);
                $errors[] = 'Tanggal cuti tumpang tindih dengan transaksi ' . $conflict['kode_transaksi']
                    . ' (' . format_tanggal($conflict['tanggal_mulai']) . ' s/d '
                    . format_tanggal($conflict['tanggal_selesai']) . ').';
            }
        }
    }

    if (empty($errors)) {
        $kodeTransaksi = generate_kode_transaksi_cuti($formData['tanggal_pengajuan']);
        $jumlahHari    = hitung_jumlah_hari($formData['tanggal_mulai'], $formData['tanggal_selesai']);

        $kodeEsc       = esc_sql($kodeTransaksi);
        $tglPengEsc    = esc_sql($formData['tanggal_pengajuan']);
        $tglMulaiEsc   = esc_sql($formData['tanggal_mulai']);
        $tglSelesaiEsc = esc_sql($formData['tanggal_selesai']);
        $jenisEsc      = esc_sql($formData['jenis_cuti']);
        $ketEsc        = esc_sql($formData['keterangan']);
        $statusEsc     = esc_sql($formData['status']);

        $sqlInsert = "INSERT INTO pengajuan_cuti
                        (kode_transaksi, id_karyawan, tanggal_pengajuan, tanggal_mulai, tanggal_selesai, jumlah_hari, jenis_cuti, keterangan, status)
                      VALUES
                        ('$kodeEsc', $idKaryawan, '$tglPengEsc', '$tglMulaiEsc', '$tglSelesaiEsc', $jumlahHari, '$jenisEsc', '$ketEsc', '$statusEsc')";

        if (mysql_query($sqlInsert, $koneksi)) {
            redirect_with_flash(
                'index.php',
                'success',
                'Pengajuan cuti "' . $kodeTransaksi . '" (' . $jumlahHari . ' hari) berhasil disimpan.'
            );
        } else {
            $errors[] = 'Gagal menyimpan pengajuan cuti: ' . mysql_error($koneksi);
        }
    }
}

$karyawanQuery = mysql_query(
    "SELECT k.id_karyawan, k.nik, k.nama_lengkap, d.nama_departemen
     FROM karyawan k
     INNER JOIN departemen d ON k.id_departemen = d.id_departemen
     ORDER BY k.nama_lengkap ASC",
    $koneksi
);

$previewHari = 1;
if (is_valid_date($formData['tanggal_mulai']) && is_valid_date($formData['tanggal_selesai'])) {
    if (strtotime($formData['tanggal_selesai']) >= strtotime($formData['tanggal_mulai'])) {
        $previewHari = hitung_jumlah_hari($formData['tanggal_mulai'], $formData['tanggal_selesai']);
    } else {
        $previewHari = 0;
    }
}

render_header('Tambah Pengajuan Cuti', 'cuti', '../');
?>

<div class="page-header">
    <div>
        <h1>Form Pengajuan Cuti Karyawan</h1>
        <p class="page-subtitle">Kode transaksi digenerate otomatis dan durasi cuti dihitung inklusif.</p>
    </div>
</div>

<?php if (!empty($errors)) : ?>
    <div class="alert alert-error" role="alert">
        <strong>Pengajuan cuti gagal diproses:</strong>
        <ul>
            <?php foreach ($errors as $err) : ?>
                <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="tambah.php" novalidate>
        <div class="form-grid">
            <div class="form-group full-width">
                <label for="id_karyawan">Karyawan <span class="required-mark">*</span></label>
                <select id="id_karyawan" name="id_karyawan" required>
                    <option value="">-- Pilih Karyawan --</option>
                    <?php if ($karyawanQuery) : ?>
                        <?php while ($emp = mysql_fetch_array($karyawanQuery, MYSQL_ASSOC)) : ?>
                            <?php $sel = ((int)$formData['id_karyawan'] === (int)$emp['id_karyawan']) ? 'selected' : ''; ?>
                            <option value="<?php echo (int)$emp['id_karyawan']; ?>" <?php echo $sel; ?>>
                                <?php echo e($emp['nik'] . ' - ' . $emp['nama_lengkap'] . ' (' . $emp['nama_departemen'] . ')'); ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tanggal_pengajuan">Tanggal Pengajuan <span class="required-mark">*</span></label>
                <input type="date" id="tanggal_pengajuan" name="tanggal_pengajuan" required
                       value="<?php echo e($formData['tanggal_pengajuan']); ?>">
            </div>

            <div class="form-group">
                <label for="jenis_cuti">Jenis Cuti <span class="required-mark">*</span></label>
                <select id="jenis_cuti" name="jenis_cuti" required>
                    <?php foreach ($allowedJenis as $jenis) : ?>
                        <?php $sel = ($formData['jenis_cuti'] === $jenis) ? 'selected' : ''; ?>
                        <option value="<?php echo e($jenis); ?>" <?php echo $sel; ?>>
                            <?php echo e($jenis); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tanggal_mulai">Tanggal Mulai Cuti <span class="required-mark">*</span></label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" required
                       value="<?php echo e($formData['tanggal_mulai']); ?>">
            </div>

            <div class="form-group">
                <label for="tanggal_selesai">Tanggal Selesai Cuti <span class="required-mark">*</span></label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" required
                       value="<?php echo e($formData['tanggal_selesai']); ?>">
            </div>

            <div class="form-group">
                <label>Estimasi Durasi Cuti</label>
                <div>
                    <span class="duration-box" id="durasiPreview">
                        <?php echo $previewHari > 0 ? e($previewHari . ' Hari') : 'Rentang tanggal tidak valid'; ?>
                    </span>
                </div>
                <span class="form-hint">Dihitung otomatis secara inklusif dari Tanggal Mulai hingga Tanggal Selesai.</span>
            </div>

            <div class="form-group">
                <label for="status">Status Pengajuan <span class="required-mark">*</span></label>
                <select id="status" name="status" required>
                    <?php foreach ($allowedStatus as $st) : ?>
                        <?php $sel = ($formData['status'] === $st) ? 'selected' : ''; ?>
                        <option value="<?php echo e($st); ?>" <?php echo $sel; ?>>
                            <?php echo e($st); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group full-width">
                <label for="keterangan">Keterangan / Alasan Cuti <span class="required-mark">*</span></label>
                <textarea id="keterangan" name="keterangan" rows="3" required
                          placeholder="Tuliskan alasan pengajuan cuti..."><?php echo e($formData['keterangan']); ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Pengajuan Cuti</button>
            <a href="index.php" class="btn btn-secondary">Kembali ke Daftar Cuti</a>
        </div>
    </form>
</div>

<script>
(function () {
    var tglMulaiEl = document.getElementById('tanggal_mulai');
    var tglSelesaiEl = document.getElementById('tanggal_selesai');
    var previewEl = document.getElementById('durasiPreview');

    function updateDuration() {
        if (!tglMulaiEl.value || !tglSelesaiEl.value) {
            previewEl.textContent = '-';
            return;
        }
        var start = new Date(tglMulaiEl.value + 'T00:00:00');
        var end = new Date(tglSelesaiEl.value + 'T00:00:00');
        var diffDays = Math.round((end - start) / 86400000) + 1;

        if (isNaN(diffDays) || diffDays < 1) {
            previewEl.textContent = 'Tanggal selesai harus >= tanggal mulai';
            previewEl.style.backgroundColor = '#fee2e2';
            previewEl.style.color = '#b91c1c';
            previewEl.style.borderColor = '#fca5a5';
        } else {
            previewEl.textContent = diffDays + ' Hari';
            previewEl.style.backgroundColor = '';
            previewEl.style.color = '';
            previewEl.style.borderColor = '';
        }
    }

    tglMulaiEl.addEventListener('change', updateDuration);
    tglSelesaiEl.addEventListener('change', updateDuration);
})();
</script>

<?php render_footer(); ?>
