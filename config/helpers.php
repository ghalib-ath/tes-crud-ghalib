<?php
/**
 * Fungsi pembantu bersama untuk sanitasi, validasi, format tampilan, dan layout HTML.
 */

/**
 * Escape output HTML untuk mencegah XSS.
 *
 * @param string|int|float|null $value
 * @return string
 */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitasi input string sebelum dirangkai ke query SQL.
 *
 * @param string $value
 * @return string
 */
function esc_sql($value)
{
    global $koneksi;
    return mysql_real_escape_string(trim((string)$value), $koneksi);
}

/**
 * Validasi format tanggal kalender YYYY-MM-DD menggunakan checkdate().
 *
 * @param string $dateStr
 * @return bool
 */
function is_valid_date($dateStr)
{
    $dateStr = trim((string)$dateStr);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateStr, $matches)) {
        return false;
    }
    $year  = (int)$matches[1];
    $month = (int)$matches[2];
    $day   = (int)$matches[3];
    return checkdate($month, $day, $year);
}

/**
 * Hitung jumlah hari inklusif antara tanggal mulai dan tanggal selesai.
 *
 * @param string $tglMulai
 * @param string $tglSelesai
 * @return int
 */
function hitung_jumlah_hari($tglMulai, $tglSelesai)
{
    $dtMulai = new DateTime($tglMulai);
    $dtSelesai = new DateTime($tglSelesai);
    $diff = $dtMulai->diff($dtSelesai);
    return (int)$diff->days + 1;
}

/**
 * Format angka nominal menjadi format Rupiah.
 *
 * @param float|string $nominal
 * @return string
 */
function format_rupiah($nominal)
{
    return 'Rp ' . number_format((float)$nominal, 0, ',', '.');
}

/**
 * Format tanggal YYYY-MM-DD menjadi DD/MM/YYYY.
 *
 * @param string $dateStr
 * @return string
 */
function format_tanggal($dateStr)
{
    if (!is_valid_date($dateStr)) {
        return (string)$dateStr;
    }
    return date('d/m/Y', strtotime($dateStr));
}

/**
 * Simpan pesan flash ke session lalu redirect ke URL tujuan.
 *
 * @param string $url
 * @param string $type ('success'|'error'|'warning'|'info')
 * @param string $message
 * @return void
 */
function redirect_with_flash($url, $type, $message)
{
    $_SESSION['flash'] = array(
        'type'    => $type,
        'message' => $message,
    );
    header('Location: ' . $url);
    exit;
}

/**
 * Ambil dan hapus pesan flash dari session.
 *
 * @return array|null
 */
function pop_flash()
{
    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Ambil seluruh data departemen urut nama.
 *
 * @return array
 */
function get_all_departemen()
{
    global $koneksi;
    $rows = array();
    $res = mysql_query("SELECT id_departemen, kode_departemen, nama_departemen FROM departemen ORDER BY nama_departemen ASC", $koneksi);
    if ($res) {
        while ($row = mysql_fetch_array($res, MYSQL_ASSOC)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Validasi input data karyawan untuk proses tambah dan edit.
 *
 * @param array $data
 * @param int $excludeId ID karyawan yang sedang diedit (0 jika tambah baru)
 * @return array Daftar pesan error (kosong jika valid)
 */
function validate_karyawan_input($data, $excludeId = 0)
{
    global $koneksi;
    $errors = array();
    $excludeId = (int)$excludeId;

    $requiredFields = array(
        'nik'           => 'NIK',
        'nama_lengkap'  => 'Nama Lengkap',
        'email'         => 'Email',
        'no_telepon'    => 'No. Telepon',
        'id_departemen' => 'Departemen',
        'jabatan'       => 'Jabatan',
        'tanggal_masuk' => 'Tanggal Masuk',
        'gaji_pokok'    => 'Gaji Pokok',
    );

    foreach ($requiredFields as $field => $label) {
        $val = isset($data[$field]) ? trim((string)$data[$field]) : '';
        if (empty($val) && $val !== '0') {
            $errors[] = $label . ' wajib diisi.';
        }
    }

    $nik = trim((string)(isset($data['nik']) ? $data['nik'] : ''));
    if ($nik !== '') {
        if (!preg_match('/^[A-Za-z0-9-]+$/', $nik)) {
            $errors[] = 'NIK hanya boleh berisi huruf, angka, dan tanda hubung (-).';
        } elseif (strlen($nik) > 20) {
            $errors[] = 'NIK maksimal 20 karakter.';
        } else {
            $nikEsc = esc_sql($nik);
            $sqlNik = "SELECT id_karyawan FROM karyawan WHERE nik = '$nikEsc'";
            if ($excludeId > 0) {
                $sqlNik .= " AND id_karyawan != $excludeId";
            }
            $resNik = mysql_query($sqlNik, $koneksi);
            if ($resNik && mysql_num_rows($resNik) > 0) {
                $errors[] = 'NIK sudah terdaftar pada karyawan lain.';
            }
        }
    }

    $nama = trim((string)(isset($data['nama_lengkap']) ? $data['nama_lengkap'] : ''));
    if ($nama !== '') {
        if (!preg_match('/^[A-Za-z ]+$/', $nama)) {
            $errors[] = 'Nama Lengkap hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).';
        } elseif (strlen($nama) > 150) {
            $errors[] = 'Nama Lengkap maksimal 150 karakter.';
        }
    }

    $email = trim((string)(isset($data['email']) ? $data['email'] : ''));
    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif (strlen($email) > 100) {
            $errors[] = 'Email maksimal 100 karakter.';
        } else {
            $emailEsc = esc_sql($email);
            $sqlEmail = "SELECT id_karyawan FROM karyawan WHERE email = '$emailEsc'";
            if ($excludeId > 0) {
                $sqlEmail .= " AND id_karyawan != $excludeId";
            }
            $resEmail = mysql_query($sqlEmail, $koneksi);
            if ($resEmail && mysql_num_rows($resEmail) > 0) {
                $errors[] = 'Email sudah terdaftar pada karyawan lain.';
            }
        }
    }

    $noTelepon = trim((string)(isset($data['no_telepon']) ? $data['no_telepon'] : ''));
    if ($noTelepon !== '') {
        if (!ctype_digit($noTelepon) || strlen($noTelepon) < 10 || strlen($noTelepon) > 15) {
            $errors[] = 'No. Telepon harus berupa angka dengan panjang 10-15 digit.';
        }
    }

    $idDept = (int)(isset($data['id_departemen']) ? $data['id_departemen'] : 0);
    if ($idDept > 0) {
        $resDept = mysql_query("SELECT id_departemen FROM departemen WHERE id_departemen = $idDept", $koneksi);
        if (!$resDept || mysql_num_rows($resDept) === 0) {
            $errors[] = 'Departemen yang dipilih tidak ditemukan.';
        }
    } elseif (trim((string)(isset($data['id_departemen']) ? $data['id_departemen'] : '')) !== '') {
        $errors[] = 'Departemen tidak valid.';
    }

    $jabatan = trim((string)(isset($data['jabatan']) ? $data['jabatan'] : ''));
    if ($jabatan !== '') {
        if (!preg_match('/^[A-Za-z0-9 -]+$/', $jabatan)) {
            $errors[] = 'Jabatan hanya boleh berisi huruf, angka, spasi, dan tanda hubung (-).';
        } elseif (strlen($jabatan) > 100) {
            $errors[] = 'Jabatan maksimal 100 karakter.';
        }
    }

    $tglMasuk = trim((string)(isset($data['tanggal_masuk']) ? $data['tanggal_masuk'] : ''));
    if ($tglMasuk !== '' && !is_valid_date($tglMasuk)) {
        $errors[] = 'Tanggal Masuk harus berupa tanggal kalender valid dengan format YYYY-MM-DD.';
    }

    $gajiPokok = trim((string)(isset($data['gaji_pokok']) ? $data['gaji_pokok'] : ''));
    if ($gajiPokok !== '') {
        if (!is_numeric($gajiPokok) || (float)$gajiPokok <= 0) {
            $errors[] = 'Gaji Pokok harus berupa angka valid dan lebih besar dari 0.';
        }
    }

    return $errors;
}

/**
 * Tentukan class CSS badge berdasarkan status cuti.
 *
 * @param string $status
 * @return string
 */
function status_badge_class($status)
{
    switch ($status) {
        case 'Disetujui':
            return 'badge-success';
        case 'Pending':
            return 'badge-warning';
        case 'Ditolak':
            return 'badge-danger';
        default:
            return 'badge-neutral';
    }
}

/**
 * Tentukan class CSS badge berdasarkan jenis cuti.
 *
 * @param string $jenis
 * @return string
 */
function jenis_cuti_badge_class($jenis)
{
    switch ($jenis) {
        case 'Tahunan':
            return 'badge-info';
        case 'Sakit':
            return 'badge-danger';
        case 'Izin Khusus':
            return 'badge-purple';
        default:
            return 'badge-neutral';
    }
}

/**
 * Render header HTML dan navigasi utama.
 *
 * @param string $title
 * @param string $activeNav ('dashboard'|'karyawan'|'cuti')
 * @param string $basePath ('' untuk root, '../' untuk subfolder)
 * @return void
 */
function render_header($title, $activeNav = 'dashboard', $basePath = '')
{
    $flash = pop_flash();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?> - IW Steel HRIS</title>
    <link rel="stylesheet" href="<?php echo e($basePath); ?>assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a href="<?php echo e($basePath); ?>index.php" class="brand">
                <span class="brand-mark">IW</span>
                <span class="brand-text">
                    <strong>IW Steel HRIS</strong>
                    <small>Manajemen Karyawan &amp; Cuti</small>
                </span>
            </a>
            <nav class="nav-links" aria-label="Navigasi Utama">
                <a href="<?php echo e($basePath); ?>index.php" class="<?php echo $activeNav === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="<?php echo e($basePath); ?>karyawan/index.php" class="<?php echo $activeNav === 'karyawan' ? 'active' : ''; ?>">Data Karyawan</a>
                <a href="<?php echo e($basePath); ?>cuti/index.php" class="<?php echo $activeNav === 'cuti' ? 'active' : ''; ?>">Pengajuan Cuti</a>
                <a href="<?php echo e($basePath); ?>info.php" target="_blank" rel="noopener">PHP Info</a>
            </nav>
        </div>
    </header>
    <main class="container main-content">
    <?php if ($flash !== null) : ?>
        <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert">
            <?php echo e($flash['message']); ?>
        </div>
    <?php endif; ?>
    <?php
}

/**
 * Render footer HTML.
 *
 * @return void
 */
function render_footer()
{
    ?>
    </main>
    <footer class="site-footer">
        <div class="container footer-inner">
            <span>&copy; <?php echo date('Y'); ?> IW Steel &mdash; Sistem Manajemen Data Karyawan &amp; Pengajuan Cuti</span>
        </div>
    </footer>
    <script>
    (function () {
        var dateInputs = document.querySelectorAll('input[type="date"]');
        if (!dateInputs.length) {
            return;
        }

        function openCalendar(el) {
            if (typeof el.showPicker === 'function') {
                try {
                    el.showPicker();
                } catch (err) {
                    // Fallback: browser tanpa dukungan showPicker tetap membuka via indicator CSS
                }
            }
        }

        for (var i = 0; i < dateInputs.length; i++) {
            (function (input) {
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Tab' || e.key === 'Escape') {
                        return;
                    }
                    e.preventDefault();
                    if (e.key === 'Enter' || e.key === ' ') {
                        openCalendar(input);
                    }
                });

                input.addEventListener('paste', function (e) {
                    e.preventDefault();
                });

                input.addEventListener('drop', function (e) {
                    e.preventDefault();
                });

                input.addEventListener('click', function () {
                    openCalendar(input);
                });
            })(dateInputs[i]);
        }
    })();

    (function () {
        var tables = document.querySelectorAll('table.data-table');
        if (!tables.length) {
            return;
        }

        function getCellValue(row, colIndex) {
            var cell = row.children[colIndex];
            if (!cell) {
                return '';
            }
            var sortAttr = cell.getAttribute('data-sort-value');
            if (sortAttr !== null) {
                return sortAttr;
            }
            return (cell.textContent || cell.innerText || '').replace(/\s+/g, ' ').trim();
        }

        function compareValues(a, b, type) {
            if (type === 'number') {
                var numA = parseFloat(a);
                var numB = parseFloat(b);
                if (isNaN(numA)) { numA = 0; }
                if (isNaN(numB)) { numB = 0; }
                return numA - numB;
            }
            if (type === 'date') {
                if (a < b) { return -1; }
                if (a > b) { return 1; }
                return 0;
            }
            return a.toLowerCase().localeCompare(b.toLowerCase(), 'id');
        }

        for (var t = 0; t < tables.length; t++) {
            (function (table) {
                var thead = table.querySelector('thead');
                var tbody = table.querySelector('tbody');
                if (!thead || !tbody) {
                    return;
                }

                var headers = thead.querySelectorAll('th');
                for (var h = 0; h < headers.length; h++) {
                    (function (th, colIndex) {
                        if (th.getAttribute('data-sortable') === 'false') {
                            return;
                        }

                        th.classList.add('sortable');
                        th.setAttribute('aria-sort', 'none');
                        th.setAttribute('tabindex', '0');

                        function sortColumn() {
                            var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
                            if (rows.length === 0 || (rows.length === 1 && rows[0].querySelector('.empty-state'))) {
                                return;
                            }

                            var currentSort = th.getAttribute('aria-sort');
                            var direction = (currentSort === 'ascending') ? 'descending' : 'ascending';
                            var sortType = th.getAttribute('data-sort') || 'text';

                            for (var j = 0; j < headers.length; j++) {
                                if (headers[j].classList.contains('sortable')) {
                                    headers[j].setAttribute('aria-sort', 'none');
                                }
                            }
                            th.setAttribute('aria-sort', direction);

                            var indexed = rows.map(function (row, idx) {
                                return { row: row, idx: idx, val: getCellValue(row, colIndex) };
                            });

                            indexed.sort(function (a, b) {
                                var cmp = compareValues(a.val, b.val, sortType);
                                if (cmp === 0) {
                                    return a.idx - b.idx;
                                }
                                return direction === 'ascending' ? cmp : -cmp;
                            });

                            var frag = document.createDocumentFragment();
                            for (var k = 0; k < indexed.length; k++) {
                                frag.appendChild(indexed[k].row);
                            }
                            tbody.appendChild(frag);
                        }

                        th.addEventListener('click', sortColumn);
                        th.addEventListener('keydown', function (e) {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                sortColumn();
                            }
                        });
                    })(headers[h], h);
                }
            })(tables[t]);
        }
    })();

    (function () {
        var selects = document.querySelectorAll('select.searchable-select');
        if (!selects.length) {
            return;
        }

        var openWrappers = [];

        function closeAll(exceptWrapper) {
            for (var i = 0; i < openWrappers.length; i++) {
                if (openWrappers[i] !== exceptWrapper) {
                    openWrappers[i].classList.remove('is-open');
                }
            }
        }

        document.addEventListener('click', function (e) {
            for (var i = 0; i < openWrappers.length; i++) {
                if (!openWrappers[i].contains(e.target)) {
                    openWrappers[i].classList.remove('is-open');
                }
            }
        });

        for (var s = 0; s < selects.length; s++) {
            (function (selectEl) {
                var minChars = parseInt(selectEl.getAttribute('data-min-chars') || '2', 10);
                var placeholder = selectEl.getAttribute('data-placeholder') || '-- Pilih --';

                var wrapper = document.createElement('div');
                wrapper.className = 'ss-wrapper';

                var trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'ss-trigger';
                trigger.setAttribute('aria-haspopup', 'listbox');
                trigger.setAttribute('aria-expanded', 'false');

                var dropdown = document.createElement('div');
                dropdown.className = 'ss-dropdown';

                var searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.className = 'ss-search';
                searchInput.placeholder = 'Ketik minimal ' + minChars + ' huruf untuk mencari...';
                searchInput.setAttribute('autocomplete', 'off');

                var optionsList = document.createElement('ul');
                optionsList.className = 'ss-options';
                optionsList.setAttribute('role', 'listbox');

                dropdown.appendChild(searchInput);
                dropdown.appendChild(optionsList);

                selectEl.parentNode.insertBefore(wrapper, selectEl);
                wrapper.appendChild(selectEl);
                wrapper.appendChild(trigger);
                wrapper.appendChild(dropdown);
                selectEl.classList.add('ss-native-hidden');
                selectEl.setAttribute('tabindex', '-1');

                openWrappers.push(wrapper);

                var activeIdx = -1;
                var visibleItems = [];

                function syncTriggerText() {
                    var selectedOption = selectEl.options[selectEl.selectedIndex];
                    if (selectedOption && selectedOption.value !== '') {
                        trigger.textContent = selectedOption.textContent.trim();
                        trigger.classList.remove('is-placeholder');
                    } else {
                        trigger.textContent = placeholder;
                        trigger.classList.add('is-placeholder');
                    }
                }

                function setActive(newIdx) {
                    for (var i = 0; i < visibleItems.length; i++) {
                        visibleItems[i].classList.remove('is-active');
                    }
                    activeIdx = newIdx;
                    if (activeIdx >= 0 && activeIdx < visibleItems.length) {
                        visibleItems[activeIdx].classList.add('is-active');
                        if (visibleItems[activeIdx].scrollIntoView) {
                            visibleItems[activeIdx].scrollIntoView({ block: 'nearest' });
                        }
                    }
                }

                function chooseValue(val) {
                    selectEl.value = val;
                    syncTriggerText();
                    wrapper.classList.remove('is-open');
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.focus();

                    var evt;
                    if (typeof Event === 'function') {
                        evt = new Event('change', { bubbles: true });
                    } else {
                        evt = document.createEvent('Event');
                        evt.initEvent('change', true, true);
                    }
                    selectEl.dispatchEvent(evt);
                }

                function renderOptions(query) {
                    var q = (query || '').replace(/\s+/g, ' ').trim().toLowerCase();
                    optionsList.innerHTML = '';
                    visibleItems = [];
                    activeIdx = -1;

                    if (q.length > 0 && q.length < minChars) {
                        var hintLi = document.createElement('li');
                        hintLi.className = 'ss-empty';
                        hintLi.textContent = 'Ketik minimal ' + minChars + ' huruf untuk mencari...';
                        optionsList.appendChild(hintLi);
                        return;
                    }

                    var matched = 0;
                    for (var i = 0; i < selectEl.options.length; i++) {
                        var opt = selectEl.options[i];
                        if (opt.value === '') {
                            continue;
                        }
                        var label = (opt.textContent || '').replace(/\s+/g, ' ').trim();
                        if (q.length >= minChars && label.toLowerCase().indexOf(q) === -1) {
                            continue;
                        }

                        matched++;
                        var li = document.createElement('li');
                        li.className = 'ss-option';
                        li.setAttribute('role', 'option');
                        li.textContent = label;
                        if (opt.value === selectEl.value) {
                            li.classList.add('is-selected');
                        }

                        (function (val) {
                            li.addEventListener('click', function () {
                                chooseValue(val);
                            });
                        })(opt.value);

                        optionsList.appendChild(li);
                        visibleItems.push(li);
                    }

                    if (matched === 0) {
                        var emptyLi = document.createElement('li');
                        emptyLi.className = 'ss-empty';
                        emptyLi.textContent = 'Tidak ada data yang cocok.';
                        optionsList.appendChild(emptyLi);
                    }
                }

                function openDropdown() {
                    closeAll(wrapper);
                    wrapper.classList.add('is-open');
                    trigger.setAttribute('aria-expanded', 'true');
                    searchInput.value = '';
                    renderOptions('');
                    setTimeout(function () {
                        searchInput.focus();
                    }, 0);
                }

                trigger.addEventListener('click', function () {
                    if (wrapper.classList.contains('is-open')) {
                        wrapper.classList.remove('is-open');
                        trigger.setAttribute('aria-expanded', 'false');
                    } else {
                        openDropdown();
                    }
                });

                selectEl.addEventListener('focus', function () {
                    trigger.focus();
                });

                searchInput.addEventListener('input', function () {
                    renderOptions(searchInput.value);
                });

                searchInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        wrapper.classList.remove('is-open');
                        trigger.setAttribute('aria-expanded', 'false');
                        trigger.focus();
                    } else if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (visibleItems.length > 0) {
                            setActive((activeIdx + 1) % visibleItems.length);
                        }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (visibleItems.length > 0) {
                            setActive(activeIdx <= 0 ? visibleItems.length - 1 : activeIdx - 1);
                        }
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        if (activeIdx >= 0 && activeIdx < visibleItems.length) {
                            visibleItems[activeIdx].click();
                        } else if (visibleItems.length === 1) {
                            visibleItems[0].click();
                        }
                    }
                });

                syncTriggerText();
            })(selects[s]);
        }
    })();
    </script>
</body>
</html>
    <?php
}
