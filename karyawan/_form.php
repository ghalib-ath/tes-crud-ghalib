<?php
/**
 * Partial form data karyawan (dipakai bersama oleh tambah.php dan edit.php).
 * Variabel yang diharapkan: $formData (array), $submitLabel (string), $koneksi (resource)
 */

$deptQuery = mysql_query("SELECT id_departemen, kode_departemen, nama_departemen FROM departemen ORDER BY nama_departemen ASC", $koneksi);
?>
<div class="form-grid">
    <div class="form-group">
        <label for="nik">NIK <span class="required-mark">*</span></label>
        <input type="text" id="nik" name="nik" maxlength="20" required
               placeholder="Contoh: IWS-2026-007"
               value="<?php echo e($formData['nik']); ?>">
        <span class="form-hint">Nomor Induk Karyawan unik (maks. 20 karakter).</span>
    </div>

    <div class="form-group">
        <label for="nama_lengkap">Nama Lengkap <span class="required-mark">*</span></label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="150" required
               placeholder="Masukkan nama lengkap"
               value="<?php echo e($formData['nama_lengkap']); ?>">
    </div>

    <div class="form-group">
        <label for="email">Email <span class="required-mark">*</span></label>
        <input type="email" id="email" name="email" maxlength="100" required
               placeholder="nama@iwsteel.co.id"
               value="<?php echo e($formData['email']); ?>">
    </div>

    <div class="form-group">
        <label for="no_telepon">No. Telepon <span class="required-mark">*</span></label>
        <input type="text" id="no_telepon" name="no_telepon" maxlength="15" required
               placeholder="Contoh: 081234567890"
               value="<?php echo e($formData['no_telepon']); ?>">
        <span class="form-hint">Hanya angka, panjang 10-15 digit.</span>
    </div>

    <div class="form-group">
        <label for="id_departemen">Departemen <span class="required-mark">*</span></label>
        <select id="id_departemen" name="id_departemen" required>
            <option value="">-- Pilih Departemen --</option>
            <?php if ($deptQuery) : ?>
                <?php while ($dept = mysql_fetch_array($deptQuery, MYSQL_ASSOC)) : ?>
                    <?php $selected = ((int)$formData['id_departemen'] === (int)$dept['id_departemen']) ? 'selected' : ''; ?>
                    <option value="<?php echo (int)$dept['id_departemen']; ?>" <?php echo $selected; ?>>
                        <?php echo e($dept['kode_departemen'] . ' - ' . $dept['nama_departemen']); ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="jabatan">Jabatan <span class="required-mark">*</span></label>
        <input type="text" id="jabatan" name="jabatan" maxlength="100" required
               placeholder="Contoh: Software Engineer"
               value="<?php echo e($formData['jabatan']); ?>">
    </div>

    <div class="form-group">
        <label for="tanggal_masuk">Tanggal Masuk <span class="required-mark">*</span></label>
        <input type="date" id="tanggal_masuk" name="tanggal_masuk" required
               value="<?php echo e($formData['tanggal_masuk']); ?>">
    </div>

    <div class="form-group">
        <label for="gaji_pokok">Gaji Pokok (Rp) <span class="required-mark">*</span></label>
        <input type="number" id="gaji_pokok" name="gaji_pokok" step="0.01" min="1" required
               placeholder="Contoh: 8500000"
               value="<?php echo e($formData['gaji_pokok']); ?>">
        <span class="form-hint">Numerik positif lebih besar dari 0.</span>
    </div>
</div>

<div class="form-actions">
    <button type="submit" class="btn btn-primary"><?php echo e($submitLabel); ?></button>
    <a href="index.php" class="btn btn-secondary">Kembali ke Daftar</a>
</div>
