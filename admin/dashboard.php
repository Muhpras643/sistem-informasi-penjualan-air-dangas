<?php
require '../config/database.php';
cekLogin('admin');

// Update Tarif Upah Per Galon Air & Per Tabung Gas
if (isset($_POST['update_tarif'])) {
    $upah_galon = max(0, (int)$_POST['upah_per_galon']);
    $upah_gas   = max(0, (int)$_POST['upah_per_gas']);
    mysqli_query($conn, "UPDATE pengaturan SET upah_per_galon=$upah_galon, upah_per_gas=$upah_gas WHERE id=1");
    $msg = "Tarif upah berhasil diperbarui! Galon Air: " . rupiah($upah_galon) . " | Tabung Gas: " . rupiah($upah_gas);
}

// Tambah Pengeluaran Operasional Warung (Tutup galon, tisu, bensin, dll)
if (isset($_POST['tambah_pengeluaran'])) {
    $tgl_out  = mysqli_real_escape_string($conn, $_POST['tanggal_pengeluaran']);
    $kat_pil  = trim($_POST['kategori_pilih']);
    $kat_baru = trim($_POST['kategori_baru']);
    $kategori = mysqli_real_escape_string($conn, $kat_baru !== '' ? $kat_baru : $kat_pil);
    $nama_out = mysqli_real_escape_string($conn, $_POST['nama_pengeluaran']);
    $nominal  = max(0, (int)$_POST['nominal_pengeluaran']);
    $ket_out  = mysqli_real_escape_string($conn, $_POST['keterangan_pengeluaran']);

    mysqli_query($conn, "INSERT INTO pengeluaran (tanggal, kategori, nama_pengeluaran, nominal, keterangan) 
                         VALUES ('$tgl_out', '$kategori', '$nama_out', $nominal, '$ket_out')");
    $msg = "Pengeluaran '$nama_out' (" . rupiah($nominal) . ") berhasil dicatat!";
}

// Hapus Pengeluaran
if (isset($_POST['hapus_pengeluaran'])) {
    $id_out = (int)$_POST['id_pengeluaran'];
    mysqli_query($conn, "DELETE FROM pengeluaran WHERE id=$id_out");
    $msg = "Data pengeluaran berhasil dihapus!";
}

// Update Harga Beli, Harga Jual, & Stok
if (isset($_POST['update_produk'])) {
    $id         = (int)$_POST['id'];
    $harga_beli = (int)$_POST['harga_beli'];
    $harga_jual = (int)$_POST['harga_jual'];
    $stok       = (int)$_POST['stok'];

    mysqli_query($conn, "UPDATE produk SET harga_beli=$harga_beli, harga_jual=$harga_jual, stok=$stok WHERE id=$id");
    $msg = "Harga & stok produk berhasil diperbarui!";
}

// Tambah Produk Baru
if (isset($_POST['tambah_produk'])) {
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $merek = mysqli_real_escape_string($conn, $_POST['merek']);
    
    if ($merek === 'Isi Ulang') {
        $kemasan = 'Galon Isi Ulang';
    } elseif ($merek === 'Gas 3kg' || $merek === 'Gas 12kg') {
        $kemasan = 'Tabung Gas';
    } else {
        $kemasan = mysqli_real_escape_string($conn, $_POST['kemasan']);
    }

    $harga_beli = (int)$_POST['harga_beli'];
    $harga_jual = (int)$_POST['harga_jual'];
    $stok       = (int)$_POST['stok'];
    $ket        = mysqli_real_escape_string($conn, $_POST['keterangan']);

    mysqli_query($conn, "INSERT INTO produk (nama_produk, merek, kemasan, harga_beli, harga_jual, stok, keterangan) 
                         VALUES ('$nama', '$merek', '$kemasan', $harga_beli, $harga_jual, $stok, '$ket')");
    $msg = "Produk baru berhasil ditambahkan!";
}

// Tambah Petugas Baru
if (isset($_POST['tambah_petugas'])) {
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_petugas']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp_petugas']);
    $pass  = password_hash($_POST['password_petugas'], PASSWORD_DEFAULT);

    $cek = mysqli_query($conn, "SELECT id FROM users WHERE no_hp='$no_hp'");
    if (mysqli_num_rows($cek) === 0) {
        mysqli_query($conn, "INSERT INTO users (nama, no_hp, password, role) VALUES ('$nama', '$no_hp', '$pass', 'petugas')");
        $msg = "Akun petugas baru ($nama) berhasil dibuat!";
    } else {
        $err = "Nomor HP petugas sudah terdaftar!";
    }
}

// Assign / Ubah Petugas & Status Pesanan oleh Admin
if (isset($_POST['update_pesanan'])) {
    $pesanan_id = (int)$_POST['pesanan_id'];
    $petugas_id = $_POST['petugas_id'] !== '' ? (int)$_POST['petugas_id'] : "NULL";
    $status     = mysqli_real_escape_string($conn, $_POST['status']);

    mysqli_query($conn, "UPDATE pesanan SET petugas_id=$petugas_id, status='$status' WHERE id=$pesanan_id");
    $msg = "Pesanan #$pesanan_id diperbarui!";
}

$tarif = getTarifUpah($conn);

// Filter Periode Laporan: harian, bulanan, tahunan, atau semua
$periode = $_GET['periode'] ?? 'bulanan';
$tgl_ref = $_GET['tanggal'] ?? date('Y-m-d');
$bln_ref = $_GET['bulan'] ?? date('Y-m');
$thn_ref = (int)($_GET['tahun'] ?? date('Y'));

$where_pesanan = "";
$where_out     = "";
$label_periode = "";

if ($periode === 'harian') {
    $tgl_s = mysqli_real_escape_string($conn, $tgl_ref);
    $where_pesanan = "AND DATE(p.tanggal_pesan) = '$tgl_s'";
    $where_out     = "WHERE tanggal = '$tgl_s'";
    $label_periode = "Harian (" . date('d M Y', strtotime($tgl_ref)) . ")";
} elseif ($periode === 'bulanan') {
    $bln_s = mysqli_real_escape_string($conn, $bln_ref);
    $where_pesanan = "AND DATE_FORMAT(p.tanggal_pesan, '%Y-%m') = '$bln_s'";
    $where_out     = "WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bln_s'";
    $label_periode = "Bulanan (" . date('F Y', strtotime($bln_ref . '-01')) . ")";
} elseif ($periode === 'tahunan') {
    $where_pesanan = "AND YEAR(p.tanggal_pesan) = $thn_ref";
    $where_out     = "WHERE YEAR(tanggal) = $thn_ref";
    $label_periode = "Tahunan (Tahun $thn_ref)";
} else {
    $label_periode = "Semua Waktu (Keseluruhan)";
}

// 1. Ringkasan Pemasukan & Modal Penjualan Sesuai Periode
$q_keuangan = mysqli_query($conn, "SELECT 
    COALESCE(SUM(p.total_harga_jual), 0) AS omzet, 
    COALESCE(SUM(p.total_modal), 0) AS modal,
    COALESCE(SUM(p.total_galon), 0) AS total_galon_terjual,
    COALESCE(SUM(p.total_gas), 0) AS total_gas_terjual,
    COALESCE(SUM(p.upah_petugas), 0) AS total_upah_petugas
    FROM pesanan p WHERE p.status='Selesai' $where_pesanan");
$keuangan       = mysqli_fetch_assoc($q_keuangan);
$omzet          = $keuangan['omzet'];
$modal          = $keuangan['modal'];
$total_upah     = $keuangan['total_upah_petugas'];
$laba_kotor     = $omzet - $modal;

// Total Pengeluaran Operasional Sesuai Periode
$q_out_sum      = mysqli_query($conn, "SELECT COALESCE(SUM(nominal), 0) AS total_out FROM pengeluaran $where_out");
$total_out      = mysqli_fetch_assoc($q_out_sum)['total_out'];

// Total Pengeluaran Keseluruhan (Modal Stok + Upah Petugas + Operasional) & Laba Bersih Akhir
$total_pengeluaran_semua = $modal + $total_upah + $total_out;
$laba_bersih_akhir       = $omzet - $total_pengeluaran_semua;

// 2. Rekap Pendapatan Per Petugas Sesuai Periode
$rekap_petugas = mysqli_query($conn, "SELECT 
    u.id, u.nama, u.no_hp,
    COUNT(p.id) AS jumlah_pesanan,
    COALESCE(SUM(p.total_galon), 0) AS total_galon,
    COALESCE(SUM(p.total_gas), 0) AS total_gas,
    COALESCE(SUM(p.upah_petugas), 0) AS total_pendapatan,
    COALESCE(SUM(p.total_harga_jual), 0) AS total_setoran_cod
    FROM users u
    LEFT JOIN pesanan p ON u.id = p.petugas_id AND p.status = 'Selesai' $where_pesanan
    WHERE u.role = 'petugas'
    GROUP BY u.id
    ORDER BY total_pendapatan DESC");

// 3. Rekap Penjualan Per Merek & Produk Sesuai Periode
$rekap_produk = mysqli_query($conn, "SELECT 
    pr.nama_produk, pr.merek, pr.kemasan,
    COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN d.qty ELSE 0 END), 0) AS total_terjual,
    COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN d.qty * d.harga_jual_saat_ini ELSE 0 END), 0) AS total_omzet_produk,
    COALESCE(SUM(CASE WHEN p.id IS NOT NULL THEN d.qty * d.harga_beli_saat_ini ELSE 0 END), 0) AS total_modal_produk
    FROM produk pr
    LEFT JOIN pesanan_detail d ON pr.id = d.produk_id
    LEFT JOIN pesanan p ON d.pesanan_id = p.id AND p.status = 'Selesai' $where_pesanan
    GROUP BY pr.id
    ORDER BY total_terjual DESC, pr.merek ASC");

// 4. Rekap Bulanan dalam Tahun Terpilih (Untuk pantau per bulan)
$rekap_bulanan_arr = [];
for ($m = 1; $m <= 12; $m++) {
    $ym = sprintf("%04d-%02d", $thn_ref, $m);
    $qp = mysqli_query($conn, "SELECT COALESCE(SUM(total_harga_jual),0) AS omz, COALESCE(SUM(total_modal),0) AS mdl, COALESCE(SUM(upah_petugas),0) AS uph FROM pesanan WHERE status='Selesai' AND DATE_FORMAT(tanggal_pesan, '%Y-%m')='$ym'");
    $rp = mysqli_fetch_assoc($qp);
    $qo = mysqli_query($conn, "SELECT COALESCE(SUM(nominal),0) AS ops FROM pengeluaran WHERE DATE_FORMAT(tanggal, '%Y-%m')='$ym'");
    $ro = mysqli_fetch_assoc($qo);
    $tot_keluar = $rp['mdl'] + $rp['uph'] + $ro['ops'];
    $rekap_bulanan_arr[] = [
        'ym'     => $ym,
        'nama'   => date('F', mktime(0, 0, 0, $m, 1)),
        'omzet'  => $rp['omz'],
        'modal'  => $rp['mdl'],
        'upah'   => $rp['uph'],
        'ops'    => $ro['ops'],
        'keluar' => $tot_keluar,
        'bersih' => $rp['omz'] - $tot_keluar
    ];
}

// 5. Rekap Tahunan (Semua tahun yang ada transaksi)
$rekap_tahunan = mysqli_query($conn, "SELECT thn, SUM(omz) AS omzet, SUM(mdl) AS modal, SUM(uph) AS upah, SUM(ops) AS ops FROM (
    SELECT YEAR(tanggal_pesan) AS thn, total_harga_jual AS omz, total_modal AS mdl, upah_petugas AS uph, 0 AS ops FROM pesanan WHERE status='Selesai'
    UNION ALL
    SELECT YEAR(tanggal) AS thn, 0 AS omz, 0 AS mdl, 0 AS uph, nominal AS ops FROM pengeluaran
) gab GROUP BY thn ORDER BY thn DESC");

// Daftar Pengeluaran Operasional sesuai filter periode
$daftar_pengeluaran = mysqli_query($conn, "SELECT * FROM pengeluaran $where_out ORDER BY tanggal DESC, id DESC");

// Kategori pengeluaran unik yang sudah pernah dipakai (untuk dropdown cepat)
$kat_list = ['Perlengkapan Isi Ulang', 'Tutup & Tisu Galon', 'Bensin / Transport', 'Listrik & Air Depot', 'Beli Galon / Tabung Kosong', 'Plastik & Lakban', 'Lain-lain'];
$q_kat_db = mysqli_query($conn, "SELECT DISTINCT kategori FROM pengeluaran");
while ($kd = mysqli_fetch_assoc($q_kat_db)) {
    if (!in_array($kd['kategori'], $kat_list)) {
        $kat_list[] = $kd['kategori'];
    }
}

$produk_list  = mysqli_query($conn, "SELECT * FROM produk ORDER BY kemasan ASC, merek ASC");
$petugas_list = mysqli_query($conn, "SELECT * FROM users WHERE role='petugas' ORDER BY nama ASC");
$petugas_arr  = [];
while ($pt = mysqli_fetch_assoc($petugas_list)) {
    $petugas_arr[] = $pt;
}
$pesanan_list = mysqli_query($conn, "SELECT p.*, u.nama AS nama_petugas FROM pesanan p LEFT JOIN users u ON p.petugas_id = u.id WHERE 1=1 $where_pesanan ORDER BY p.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Warung Air & Gas - Laporan Harian, Bulanan, Tahunan & Pengeluaran</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
    <nav class="bg-sky-700 text-white p-4 shadow">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-2">
            <span class="font-bold text-lg">💧🔥 Admin Warung Air & Gas Sembako</span>
            <div class="flex items-center gap-4 text-sm">
                <a href="../index.php" target="_blank" class="bg-sky-800 hover:bg-sky-900 px-3 py-1.5 rounded-lg text-xs">Lihat Halaman Pembeli ↗</a>
                <span><?= htmlspecialchars($_SESSION['nama']) ?></span>
                <a href="../auth/logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1.5 rounded-lg font-medium text-xs">Keluar</a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto p-6 space-y-8">
        <?php if (isset($msg)): ?>
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-800 px-4 py-3 rounded-lg text-sm"><?= $msg ?></div>
        <?php endif; ?>
        <?php if (isset($err)): ?>
            <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-lg text-sm"><?= $err ?></div>
        <?php endif; ?>

        <!-- Filter Periode Laporan Keuangan (Harian, Bulanan, Tahunan, Semua) -->
        <div class="bg-white p-5 rounded-xl shadow-sm flex flex-wrap justify-between items-center gap-4 border-t-4 border-sky-600">
            <div>
                <h2 class="font-bold text-gray-800 text-base">📊 Filter Laporan Keuangan: <span class="text-sky-700"><?= $label_periode ?></span></h2>
                <p class="text-xs text-gray-500">Pilih tampilan Harian, Bulanan, atau Tahunan untuk memantau pemasukan dan pengeluaran warung.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-lg bg-gray-100 p-1 text-xs font-semibold">
                    <a href="?periode=harian&tanggal=<?= $tgl_ref ?>" class="px-3 py-1.5 rounded-md <?= $periode === 'harian' ? 'bg-sky-600 text-white shadow' : 'text-gray-600 hover:text-gray-900' ?>">Harian</a>
                    <a href="?periode=bulanan&bulan=<?= $bln_ref ?>" class="px-3 py-1.5 rounded-md <?= $periode === 'bulanan' ? 'bg-sky-600 text-white shadow' : 'text-gray-600 hover:text-gray-900' ?>">Bulanan</a>
                    <a href="?periode=tahunan&tahun=<?= $thn_ref ?>" class="px-3 py-1.5 rounded-md <?= $periode === 'tahunan' ? 'bg-sky-600 text-white shadow' : 'text-gray-600 hover:text-gray-900' ?>">Tahunan</a>
                    <a href="?periode=semua" class="px-3 py-1.5 rounded-md <?= $periode === 'semua' ? 'bg-sky-600 text-white shadow' : 'text-gray-600 hover:text-gray-900' ?>">Semua</a>
                </div>

                <?php if ($periode === 'harian'): ?>
                    <form method="GET" class="flex items-center gap-1.5">
                        <input type="hidden" name="periode" value="harian">
                        <input type="date" name="tanggal" value="<?= htmlspecialchars($tgl_ref) ?>" class="p-1.5 border rounded-lg text-xs">
                        <button type="submit" class="bg-sky-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">Tampilkan</button>
                    </form>
                <?php elseif ($periode === 'bulanan'): ?>
                    <form method="GET" class="flex items-center gap-1.5">
                        <input type="hidden" name="periode" value="bulanan">
                        <input type="month" name="bulan" value="<?= htmlspecialchars($bln_ref) ?>" class="p-1.5 border rounded-lg text-xs">
                        <button type="submit" class="bg-sky-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">Tampilkan</button>
                    </form>
                <?php elseif ($periode === 'tahunan'): ?>
                    <form method="GET" class="flex items-center gap-1.5">
                        <input type="hidden" name="periode" value="tahunan">
                        <input type="number" name="tahun" value="<?= $thn_ref ?>" min="2020" max="2099" class="w-24 p-1.5 border rounded-lg text-xs">
                        <button type="submit" class="bg-sky-600 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">Tampilkan</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kartu Ringkasan Pemasukan, Pengeluaran & Laba Bersih -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-sky-500">
                <p class="text-xs text-gray-500 font-semibold uppercase">Total Pemasukan (Omzet)</p>
                <p class="text-2xl font-bold text-sky-700 mt-1"><?= rupiah($omzet) ?></p>
                <p class="text-xs text-gray-500 mt-1">
                    Terjual: <?= $keuangan['total_galon_terjual'] ?> galon &bull; <?= $keuangan['total_gas_terjual'] ?> gas
                </p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-rose-500">
                <p class="text-xs text-gray-500 font-semibold uppercase">Total Semua Pengeluaran</p>
                <p class="text-2xl font-bold text-rose-600 mt-1"><?= rupiah($total_pengeluaran_semua) ?></p>
                <p class="text-xs text-gray-500 mt-1">
                    Modal: <?= rupiah($modal) ?> + Upah: <?= rupiah($total_upah) ?> + Ops: <?= rupiah($total_out) ?>
                </p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-amber-500">
                <p class="text-xs text-gray-500 font-semibold uppercase">Pengeluaran Operasional</p>
                <p class="text-2xl font-bold text-amber-600 mt-1"><?= rupiah($total_out) ?></p>
                <p class="text-xs text-gray-500 mt-1">Tutup galon, tisu, bensin, dll (<?= $label_periode ?>)</p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-emerald-500">
                <p class="text-xs text-gray-500 font-semibold uppercase">Laba Bersih Akhir</p>
                <p class="text-2xl font-bold <?= $laba_bersih_akhir >= 0 ? 'text-emerald-600' : 'text-red-600' ?> mt-1"><?= rupiah($laba_bersih_akhir) ?></p>
                <p class="text-xs text-gray-500 mt-1">Pemasukan - Modal - Upah - Operasional</p>
            </div>
        </div>

        <!-- Menu Pengeluaran Operasional Warung (Bisa Tambah Sendiri) -->
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <div class="flex flex-wrap justify-between items-center mb-4 gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">💸 Catatan Pengeluaran Operasional Warung</h2>
                    <p class="text-xs text-gray-500">Catat pembelian perlengkapan seperti tutup galon isi ulang, tisu galon, segel, bensin, dll. Kategori bisa ditambah sendiri.</p>
                </div>
                <button onclick="document.getElementById('modalPengeluaran').classList.remove('hidden')" class="bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 rounded-lg text-xs font-bold">
                    + Catat Pengeluaran Baru
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b text-gray-600 text-xs">
                            <th class="p-2.5">Tanggal</th>
                            <th class="p-2.5">Kategori</th>
                            <th class="p-2.5">Nama Pengeluaran</th>
                            <th class="p-2.5">Keterangan</th>
                            <th class="p-2.5 text-right">Nominal</th>
                            <th class="p-2.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (mysqli_num_rows($daftar_pengeluaran) === 0): ?>
                            <tr><td colspan="6" class="p-4 text-center text-gray-400 text-xs">Belum ada catatan pengeluaran pada periode ini.</td></tr>
                        <?php endif; ?>
                        <?php while ($out = mysqli_fetch_assoc($daftar_pengeluaran)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-2.5 text-xs font-medium"><?= date('d M Y', strtotime($out['tanggal'])) ?></td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 rounded text-xs font-semibold">
                                    <?= htmlspecialchars($out['kategori']) ?>
                                </span>
                            </td>
                            <td class="p-2.5 font-medium"><?= htmlspecialchars($out['nama_pengeluaran']) ?></td>
                            <td class="p-2.5 text-xs text-gray-500"><?= htmlspecialchars($out['keterangan']) ?></td>
                            <td class="p-2.5 text-right font-bold text-rose-600"><?= rupiah($out['nominal']) ?></td>
                            <td class="p-2.5 text-center">
                                <form method="POST" onsubmit="return confirm('Hapus catatan pengeluaran ini?')">
                                    <input type="hidden" name="id_pengeluaran" value="<?= $out['id'] ?>">
                                    <button type="submit" name="hapus_pengeluaran" class="text-red-500 hover:underline text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rekap Pemasukan & Pengeluaran Per Bulan (Tahun <?= $thn_ref ?>) & Rekap Per Tahun -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Rekap Bulanan -->
            <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm">
                <div class="flex justify-between items-center mb-3">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">📆 Rekap Pemasukan & Pengeluaran Per Bulan (<?= $thn_ref ?>)</h2>
                        <p class="text-xs text-gray-500">Klik nama bulan untuk melihat rincian bulan tersebut.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b text-gray-600">
                                <th class="p-2.5">Bulan</th>
                                <th class="p-2.5 text-right">Pemasukan</th>
                                <th class="p-2.5 text-right">Modal Stok</th>
                                <th class="p-2.5 text-right">Upah Petugas</th>
                                <th class="p-2.5 text-right">Operasional</th>
                                <th class="p-2.5 text-right">Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php foreach ($rekap_bulanan_arr as $rb): ?>
                            <tr class="hover:bg-sky-50 <?= ($periode === 'bulanan' && $bln_ref === $rb['ym']) ? 'bg-sky-50 font-semibold' : '' ?>">
                                <td class="p-2.5">
                                    <a href="?periode=bulanan&bulan=<?= $rb['ym'] ?>" class="text-sky-700 hover:underline font-semibold">
                                        <?= $rb['nama'] ?>
                                    </a>
                                </td>
                                <td class="p-2.5 text-right text-sky-700 font-semibold"><?= rupiah($rb['omzet']) ?></td>
                                <td class="p-2.5 text-right text-gray-600"><?= rupiah($rb['modal']) ?></td>
                                <td class="p-2.5 text-right text-amber-600"><?= rupiah($rb['upah']) ?></td>
                                <td class="p-2.5 text-right text-rose-600"><?= rupiah($rb['ops']) ?></td>
                                <td class="p-2.5 text-right font-bold <?= $rb['bersih'] >= 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                                    <?= rupiah($rb['bersih']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Rekap Tahunan -->
            <div class="bg-white p-6 rounded-xl shadow-sm">
                <h2 class="text-lg font-bold text-gray-800 mb-1">🗓️ Rekap Per Tahun</h2>
                <p class="text-xs text-gray-500 mb-3">Ringkasan keuangan tahunan warung.</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b text-gray-600">
                                <th class="p-2.5">Tahun</th>
                                <th class="p-2.5 text-right">Pemasukan</th>
                                <th class="p-2.5 text-right">Pengeluaran</th>
                                <th class="p-2.5 text-right">Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($rt = mysqli_fetch_assoc($rekap_tahunan)): 
                                $keluar_thn = $rt['modal'] + $rt['upah'] + $rt['ops'];
                                $bersih_thn = $rt['omzet'] - $keluar_thn;
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="p-2.5 font-bold">
                                    <a href="?periode=tahunan&tahun=<?= $rt['thn'] ?>" class="text-sky-700 hover:underline"><?= $rt['thn'] ?></a>
                                </td>
                                <td class="p-2.5 text-right text-sky-700 font-semibold"><?= rupiah($rt['omzet']) ?></td>
                                <td class="p-2.5 text-right text-rose-600"><?= rupiah($keluar_thn) ?></td>
                                <td class="p-2.5 text-right font-bold <?= $bersih_thn >= 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                                    <?= rupiah($bersih_thn) ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pengaturan Tarif Upah Petugas (Terpisah Galon & Gas) -->
        <div class="bg-white p-5 rounded-xl shadow-sm flex flex-wrap justify-between items-center gap-4">
            <div>
                <h3 class="font-bold text-gray-800">Pengaturan Tarif Upah Petugas Pengantar</h3>
                <p class="text-xs text-gray-500">Atur tarif upah terpisah untuk pengantaran Galon Air dan Tabung Gas LPG.</p>
            </div>
            <form method="POST" class="flex flex-wrap items-center gap-4">
                <div class="flex items-center gap-1.5 bg-sky-50 px-3 py-2 rounded-lg border border-sky-200">
                    <span class="text-xs font-semibold text-sky-800">💧 Galon Air: Rp</span>
                    <input type="number" name="upah_per_galon" value="<?= $tarif['galon'] ?>" class="w-24 p-1.5 border rounded font-bold text-sm bg-white">
                    <span class="text-xs text-gray-500">/ galon</span>
                </div>
                <div class="flex items-center gap-1.5 bg-emerald-50 px-3 py-2 rounded-lg border border-emerald-200">
                    <span class="text-xs font-semibold text-emerald-800">🔥 Tabung Gas: Rp</span>
                    <input type="number" name="upah_per_gas" value="<?= $tarif['gas'] ?>" class="w-24 p-1.5 border rounded font-bold text-sm bg-white">
                    <span class="text-xs text-gray-500">/ gas</span>
                </div>
                <button type="submit" name="update_tarif" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2.5 rounded-lg text-sm font-semibold">Simpan Tarif</button>
            </form>
        </div>

        <!-- Grid 2 Kolom: Rekap Pendapatan Per Petugas & Rekap Terjual -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Rekap Per Petugas -->
            <div class="bg-white p-6 rounded-xl shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">Pendapatan Per Petugas (<?= $label_periode ?>)</h2>
                        <p class="text-xs text-gray-500">Berdasarkan pesanan selesai pada periode terpilih.</p>
                    </div>
                    <button onclick="document.getElementById('modalPetugas').classList.remove('hidden')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">+ Petugas</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b text-gray-600 text-xs">
                                <th class="p-2.5">Nama Petugas</th>
                                <th class="p-2.5 text-center">Order</th>
                                <th class="p-2.5 text-center">Rincian Antar</th>
                                <th class="p-2.5 text-right">Upah Petugas</th>
                                <th class="p-2.5 text-right">Uang COD</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($rp = mysqli_fetch_assoc($rekap_petugas)): ?>
                            <tr>
                                <td class="p-2.5 font-medium">
                                    <?= htmlspecialchars($rp['nama']) ?>
                                    <span class="block text-xs text-gray-400"><?= htmlspecialchars($rp['no_hp']) ?></span>
                                </td>
                                <td class="p-2.5 text-center"><?= $rp['jumlah_pesanan'] ?></td>
                                <td class="p-2.5 text-center text-xs">
                                    <span class="font-bold text-sky-700"><?= $rp['total_galon'] ?> gln</span> • 
                                    <span class="font-bold text-emerald-700"><?= $rp['total_gas'] ?> gas</span>
                                </td>
                                <td class="p-2.5 text-right font-bold text-amber-600"><?= rupiah($rp['total_pendapatan']) ?></td>
                                <td class="p-2.5 text-right font-semibold text-gray-700"><?= rupiah($rp['total_setoran_cod']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Rekap Penjualan Per Merek & Produk -->
            <div class="bg-white p-6 rounded-xl shadow-sm">
                <h2 class="text-lg font-bold text-gray-800 mb-1">Rekap Galon, Dus & Gas Terjual (<?= $label_periode ?>)</h2>
                <p class="text-xs text-gray-500 mb-4">Rincian unit terjual per merek dan kemasan.</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b text-gray-600 text-xs">
                                <th class="p-2.5">Produk & Merek</th>
                                <th class="p-2.5 text-center">Terjual</th>
                                <th class="p-2.5 text-right">Omzet</th>
                                <th class="p-2.5 text-right">Margin Produk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php while ($rk = mysqli_fetch_assoc($rekap_produk)): 
                                $margin_p = $rk['total_omzet_produk'] - $rk['total_modal_produk'];
                            ?>
                            <tr>
                                <td class="p-2.5">
                                    <span class="font-medium"><?= htmlspecialchars($rk['nama_produk']) ?></span>
                                    <span class="block text-xs text-sky-600"><?= $rk['merek'] ?> • <?= $rk['kemasan'] ?></span>
                                </td>
                                <td class="p-2.5 text-center font-bold"><?= $rk['total_terjual'] ?> unit</td>
                                <td class="p-2.5 text-right"><?= rupiah($rk['total_omzet_produk']) ?></td>
                                <td class="p-2.5 text-right font-semibold text-emerald-600"><?= rupiah($margin_p) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Manajemen Harga Beli & Harga Jual Produk -->
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <div class="flex flex-wrap justify-between items-center mb-4 gap-2">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Daftar Produk Air & Gas LPG</h2>
                    <p class="text-sm text-gray-500">Edit harga beli dari distributor/agen dan patokan harga jual ke masyarakat.</p>
                </div>
                <button onclick="document.getElementById('modalTambah').classList.remove('hidden')" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg text-sm font-medium">+ Tambah Produk</button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b text-gray-600">
                            <th class="p-3">Produk</th>
                            <th class="p-3">Merek / Kemasan</th>
                            <th class="p-3">Harga Beli (Modal)</th>
                            <th class="p-3">Harga Jual (Ke Pembeli)</th>
                            <th class="p-3">Margin Kotor / Unit</th>
                            <th class="p-3">Stok</th>
                            <th class="p-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php while ($p = mysqli_fetch_assoc($produk_list)): 
                            $untung = $p['harga_jual'] - $p['harga_beli'];
                            $isGas  = ($p['kemasan'] === 'Tabung Gas');
                        ?>
                        <tr class="hover:bg-gray-50">
                            <form method="POST">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <td class="p-3 font-medium">
                                    <?= htmlspecialchars($p['nama_produk']) ?>
                                    <span class="block text-xs text-gray-400"><?= htmlspecialchars($p['keterangan']) ?></span>
                                </td>
                                <td class="p-3">
                                    <span class="px-2 py-1 <?= $isGas ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-sky-700' ?> rounded text-xs font-semibold"><?= $p['merek'] ?></span>
                                    <span class="block text-xs text-gray-600 mt-1"><?= $p['kemasan'] ?></span>
                                </td>
                                <td class="p-3">
                                    <input type="number" name="harga_beli" value="<?= $p['harga_beli'] ?>" class="w-28 p-1.5 border rounded bg-amber-50 font-medium">
                                </td>
                                <td class="p-3">
                                    <input type="number" name="harga_jual" value="<?= $p['harga_jual'] ?>" class="w-28 p-1.5 border rounded bg-emerald-50 font-medium">
                                </td>
                                <td class="p-3 font-bold <?= $untung >= 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                                    <?= rupiah($untung) ?>
                                </td>
                                <td class="p-3">
                                    <input type="number" name="stok" value="<?= $p['stok'] ?>" class="w-16 p-1.5 border rounded text-center">
                                </td>
                                <td class="p-3">
                                    <button type="submit" name="update_produk" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded text-xs font-semibold">Simpan</button>
                                </td>
                            </form>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Daftar Pesanan & Pembagian Petugas -->
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Monitoring Pesanan (<?= $label_periode ?>)</h2>
            <div class="space-y-4">
                <?php if (mysqli_num_rows($pesanan_list) === 0): ?>
                    <p class="text-sm text-gray-500 text-center py-6">Tidak ada pesanan pada periode ini.</p>
                <?php endif; ?>
                <?php while ($o = mysqli_fetch_assoc($pesanan_list)): 
                    $oid = $o['id'];
                    $items = mysqli_query($conn, "SELECT d.*, pr.nama_produk FROM pesanan_detail d JOIN produk pr ON d.produk_id = pr.id WHERE d.pesanan_id = $oid");
                    $laba_pesanan_bersih = ($o['total_harga_jual'] - $o['total_modal']) - $o['upah_petugas'];
                ?>
                <div class="border rounded-xl p-4 flex flex-col md:flex-row justify-between gap-4 bg-gray-50">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sky-700">#PESANAN-<?= $o['id'] ?></span>
                            <span class="text-xs text-gray-500"><?= $o['tanggal_pesan'] ?></span>
                        </div>
                        <p class="font-semibold"><?= htmlspecialchars($o['nama_pembeli']) ?> (<?= htmlspecialchars($o['no_hp_pembeli']) ?>)</p>
                        <p class="text-sm text-gray-600">📍 <?= htmlspecialchars($o['alamat_pengantaran']) ?></p>
                        <?php if ($o['catatan_pembeli']): ?>
                            <p class="text-xs bg-amber-100 text-amber-800 inline-block px-2 py-1 rounded">Catatan: <?= htmlspecialchars($o['catatan_pembeli']) ?></p>
                        <?php endif; ?>
                        <ul class="text-sm text-gray-700 mt-2 list-disc list-inside">
                            <?php while ($it = mysqli_fetch_assoc($items)): ?>
                                <li><?= $it['qty'] ?>x <?= htmlspecialchars($it['nama_produk']) ?> (<?= rupiah($it['harga_jual_saat_ini'] * $it['qty']) ?>)</li>
                            <?php endwhile; ?>
                        </ul>
                        <div class="text-xs pt-1 space-x-2">
                            <span class="font-bold text-gray-800">Total COD: <?= rupiah($o['total_harga_jual']) ?></span>
                            <span>•</span>
                            <span class="text-amber-700 font-semibold">Upah Petugas (<?= $o['total_galon'] ?> gln, <?= $o['total_gas'] ?> gas): <?= rupiah($o['upah_petugas']) ?></span>
                            <span>•</span>
                            <span class="text-emerald-700 font-bold">Laba Kotor Order: <?= rupiah($laba_pesanan_bersih) ?></span>
                        </div>
                    </div>

                    <form method="POST" class="flex flex-col justify-center gap-2 min-w-[240px] bg-white p-3 rounded-lg border">
                        <input type="hidden" name="pesanan_id" value="<?= $o['id'] ?>">
                        <label class="text-xs font-semibold text-gray-600">Petugas Pengantar:</label>
                        <select name="petugas_id" class="p-1.5 border rounded text-sm">
                            <option value="">-- Belum Ditugaskan --</option>
                            <?php foreach ($petugas_arr as $pt): ?>
                                <option value="<?= $pt['id'] ?>" <?= $o['petugas_id'] == $pt['id'] ? 'selected' : '' ?>><?= htmlspecialchars($pt['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        
                        <label class="text-xs font-semibold text-gray-600">Status Pengantaran:</label>
                        <select name="status" class="p-1.5 border rounded text-sm">
                            <?php foreach (['Menunggu Konfirmasi', 'Sedang Diantar', 'Selesai', 'Dibatalkan'] as $st): ?>
                                <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_pesanan" class="bg-sky-600 hover:bg-sky-700 text-white py-1.5 rounded text-sm font-semibold mt-1">Simpan Perubahan</button>
                    </form>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- Modal Catat Pengeluaran Operasional -->
    <div id="modalPengeluaran" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <h3 class="text-lg font-bold mb-1">💸 Catat Pengeluaran Operasional</h3>
            <p class="text-xs text-gray-500 mb-4">Tambahkan pengeluaran seperti beli tutup galon, tisu, bensin, dll.</p>
            <form method="POST" class="space-y-3 text-sm">
                <div>
                    <label class="block font-medium">Tanggal Pengeluaran *</label>
                    <input type="date" name="tanggal_pengeluaran" required value="<?= date('Y-m-d') ?>" class="w-full p-2 border rounded">
                </div>
                <div>
                    <label class="block font-medium">Pilih Kategori</label>
                    <select name="kategori_pilih" class="w-full p-2 border rounded">
                        <?php foreach ($kat_list as $kl): ?>
                            <option value="<?= htmlspecialchars($kl) ?>"><?= htmlspecialchars($kl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-xs text-gray-600">Atau Tulis Kategori Baru Sendiri (Opsional)</label>
                    <input type="text" name="kategori_baru" placeholder="Kosongkan jika pakai kategori di atas" class="w-full p-2 border rounded text-xs bg-gray-50">
                </div>
                <div>
                    <label class="block font-medium">Nama / Item Pengeluaran *</label>
                    <input type="text" name="nama_pengeluaran" required placeholder="Contoh: Beli Tutup Galon Isi Ulang 100 pcs" class="w-full p-2 border rounded">
                </div>
                <div>
                    <label class="block font-medium">Nominal Biaya (Rp) *</label>
                    <input type="number" name="nominal_pengeluaran" required min="1" placeholder="Contoh: 25000" class="w-full p-2 border rounded">
                </div>
                <div>
                    <label class="block font-medium">Keterangan Tambahan</label>
                    <input type="text" name="keterangan_pengeluaran" placeholder="Misal: Beli di toko plastik pasar" class="w-full p-2 border rounded">
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('modalPengeluaran').classList.add('hidden')" class="px-4 py-2 border rounded">Batal</button>
                    <button type="submit" name="tambah_pengeluaran" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded font-semibold">Simpan Pengeluaran</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Produk -->
    <div id="modalTambah" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <h3 class="text-lg font-bold mb-4">Tambah Produk Air / Gas Baru</h3>
            <form method="POST" class="space-y-3 text-sm">
                <div>
                    <label class="block font-medium">Merek / Jenis</label>
                    <select name="merek" id="pilihMerek" onchange="cekKemasanOtomatis()" class="w-full p-2 border rounded">
                        <option value="Aqua">Aqua</option>
                        <option value="Le Minerale">Le Minerale</option>
                        <option value="Vit">Vit</option>
                        <option value="Isi Ulang">Isi Ulang (Hanya Galon)</option>
                        <option value="Gas 3kg">Gas 3kg (Tabung Gas)</option>
                        <option value="Gas 12kg">Gas 12kg (Tabung Gas)</option>
                    </select>
                </div>
                <div id="divKemasan">
                    <label class="block font-medium">Kemasan</label>
                    <select name="kemasan" class="w-full p-2 border rounded">
                        <option value="Galon">Galon</option>
                        <option value="Dus Botol">Dus Botol</option>
                    </select>
                </div>
                <div>
                    <label class="block font-medium">Nama Produk</label>
                    <input type="text" name="nama_produk" required placeholder="Contoh: Gas LPG 3kg (Tukar Tabung)" class="w-full p-2 border rounded">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-medium">Harga Beli (Modal)</label>
                        <input type="number" name="harga_beli" required class="w-full p-2 border rounded">
                    </div>
                    <div>
                        <label class="block font-medium">Harga Jual (Pembeli)</label>
                        <input type="number" name="harga_jual" required class="w-full p-2 border rounded">
                    </div>
                </div>
                <div>
                    <label class="block font-medium">Stok Awal</label>
                    <input type="number" name="stok" required value="10" class="w-full p-2 border rounded">
                </div>
                <div>
                    <label class="block font-medium">Keterangan</label>
                    <input type="text" name="keterangan" placeholder="Misal: Tukar tabung kosong" class="w-full p-2 border rounded">
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('modalTambah').classList.add('hidden')" class="px-4 py-2 border rounded">Batal</button>
                    <button type="submit" name="tambah_produk" class="px-4 py-2 bg-sky-600 text-white rounded font-semibold">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Petugas -->
    <div id="modalPetugas" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <h3 class="text-lg font-bold mb-4">Tambah Akun Petugas Pengantar</h3>
            <form method="POST" class="space-y-3 text-sm">
                <div>
                    <label class="block font-medium">Nama Petugas</label>
                    <input type="text" name="nama_petugas" required placeholder="Contoh: Agus (Petugas 4)" class="w-full p-2 border rounded">
                </div>
                <div>
                    <label class="block font-medium">Nomor HP (Untuk Login)</label>
                    <input type="text" name="no_hp_petugas" required placeholder="084444444444" class="w-full p-2 border rounded">
                </div>
                <div>
                    <label class="block font-medium">Password</label>
                    <input type="password" name="password_petugas" required value="123456" class="w-full p-2 border rounded">
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('modalPetugas').classList.add('hidden')" class="px-4 py-2 border rounded">Batal</button>
                    <button type="submit" name="tambah_petugas" class="px-4 py-2 bg-emerald-600 text-white rounded font-semibold">Simpan Petugas</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function cekKemasanOtomatis() {
            const merek = document.getElementById('pilihMerek').value;
            const divKemasan = document.getElementById('divKemasan');
            const sembunyikan = (merek === 'Isi Ulang' || merek === 'Gas 3kg' || merek === 'Gas 12kg');
            divKemasan.style.display = sembunyikan ? 'none' : 'block';
        }
    </script>
</body>
</html>
