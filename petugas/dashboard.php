<?php
require '../config/database.php';
cekLogin('petugas');

$petugas_id = (int)$_SESSION['user_id'];
$tarif      = getTarifUpah($conn);

// Filter Tanggal Harian Petugas (Default: Hari Ini)
$tgl_filter = $_GET['tanggal'] ?? date('Y-m-d');
$tgl_safe   = mysqli_real_escape_string($conn, $tgl_filter);
$is_hari_ini = ($tgl_filter === date('Y-m-d'));

// Petugas mengklaim / memilih pesanan yang akan diantar
if (isset($_POST['ambil_pesanan']) && !empty($_POST['pilih_pesanan'])) {
    foreach ($_POST['pilih_pesanan'] as $pid) {
        $pid = (int)$pid;
        mysqli_query($conn, "UPDATE pesanan SET petugas_id=$petugas_id, status='Sedang Diantar' WHERE id=$pid AND (petugas_id IS NULL OR petugas_id=$petugas_id)");
    }
    $msg = "Pesanan terpilih berhasil masuk ke daftar pengantaran Anda!";
}

// Petugas menyelesaikan pengantaran atau melepas klaim pesanan
if (isset($_POST['aksi_pesanan'])) {
    $pid  = (int)$_POST['pesanan_id'];
    $aksi = $_POST['aksi_pesanan'];
    if ($aksi === 'selesai') {
        mysqli_query($conn, "UPDATE pesanan SET status='Selesai' WHERE id=$pid AND petugas_id=$petugas_id");
        $msg = "Pesanan #$pid ditandai SELESAI. Pendapatan harian Anda bertambah!";
    } elseif ($aksi === 'batal_ambil') {
        mysqli_query($conn, "UPDATE pesanan SET petugas_id=NULL, status='Menunggu Konfirmasi' WHERE id=$pid AND petugas_id=$petugas_id AND status!='Selesai'");
        $msg = "Pesanan #$pid dilepas kembali ke antrean.";
    }
}

// 1. Rekap Harian Petugas Sesuai Tanggal Terpilih (Default Hari Ini)
$q_harian = mysqli_query($conn, "SELECT 
    COUNT(id) AS total_order,
    COALESCE(SUM(total_galon), 0) AS total_galon_diantar,
    COALESCE(SUM(total_gas), 0) AS total_gas_diantar,
    COALESCE(SUM(upah_petugas), 0) AS total_pendapatan,
    COALESCE(SUM(total_harga_jual), 0) AS total_setoran_cod
    FROM pesanan 
    WHERE petugas_id=$petugas_id AND status='Selesai' AND DATE(tanggal_pesan)='$tgl_safe'");
$harian = mysqli_fetch_assoc($q_harian);

// 2. Estimasi yang sedang diantar saat ini
$q_jalan = mysqli_query($conn, "SELECT 
    COALESCE(SUM(total_galon), 0) AS galon_jalan, 
    COALESCE(SUM(total_gas), 0) AS gas_jalan, 
    COALESCE(SUM(upah_petugas), 0) AS upah_jalan,
    COALESCE(SUM(total_harga_jual), 0) AS cod_jalan
    FROM pesanan WHERE petugas_id=$petugas_id AND status='Sedang Diantar'");
$jalan = mysqli_fetch_assoc($q_jalan);

// 3. Rekap Riwayat Per Hari (7 Hari Terakhir Bekerja)
$riwayat_harian = mysqli_query($conn, "SELECT 
    DATE(tanggal_pesan) AS tgl,
    COUNT(id) AS jml_order,
    COALESCE(SUM(total_galon), 0) AS jml_galon,
    COALESCE(SUM(total_gas), 0) AS jml_gas,
    COALESCE(SUM(upah_petugas), 0) AS total_upah,
    COALESCE(SUM(total_harga_jual), 0) AS total_cod
    FROM pesanan 
    WHERE petugas_id=$petugas_id AND status='Selesai'
    GROUP BY DATE(tanggal_pesan)
    ORDER BY tgl DESC LIMIT 10");

// 4. Daftar Pesanan Masuk yang belum diambil petugas manapun
$antrean = mysqli_query($conn, "SELECT * FROM pesanan WHERE petugas_id IS NULL AND status='Menunggu Konfirmasi' ORDER BY id ASC");

// 5. Daftar Tugas Pengantaran Petugas Ini (Yang Sedang Diantar + Selesai pada tanggal terpilih)
$tugas_saya = mysqli_query($conn, "SELECT * FROM pesanan 
    WHERE petugas_id=$petugas_id AND (status='Sedang Diantar' OR DATE(tanggal_pesan)='$tgl_safe')
    ORDER BY FIELD(status, 'Sedang Diantar', 'Selesai', 'Dibatalkan'), id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Harian Petugas Galon & Gas</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
    <nav class="bg-emerald-700 text-white p-4 shadow">
        <div class="max-w-6xl mx-auto flex flex-wrap justify-between items-center gap-2">
            <div>
                <span class="font-bold text-lg">🚚 Portal Petugas Galon & Gas (Sistem Harian)</span>
                <span class="text-xs block text-emerald-100">
                    Tarif Upah: <strong><?= rupiah($tarif['galon']) ?> / galon</strong> • <strong><?= rupiah($tarif['gas']) ?> / tabung gas</strong>
                </span>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <span class="font-semibold"><?= htmlspecialchars($_SESSION['nama']) ?></span>
                <a href="../auth/logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-1.5 rounded-lg text-xs font-medium">Keluar</a>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto p-6 space-y-6">
        <?php if (isset($msg)): ?>
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-800 px-4 py-3 rounded-lg text-sm"><?= $msg ?></div>
        <?php endif; ?>

        <!-- Filter Tanggal Harian -->
        <div class="bg-white p-4 rounded-xl shadow-sm flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="font-bold text-gray-800">
                    📅 Rekap Kinerja Harian: 
                    <span class="text-emerald-700"><?= $is_hari_ini ? 'Hari Ini (' . date('d M Y') . ')' : date('d M Y', strtotime($tgl_filter)) ?></span>
                </h2>
                <p class="text-xs text-gray-500">Pendapatan dan uang COD otomatis dihitung per hari.</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <input type="date" name="tanggal" value="<?= htmlspecialchars($tgl_filter) ?>" class="p-2 border rounded-lg text-sm">
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-xs font-semibold">Lihat Tanggal</button>
                <?php if (!$is_hari_ini): ?>
                    <a href="dashboard.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg text-xs font-semibold">Hari Ini</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Ringkasan Pendapatan & Setoran Harian Petugas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-emerald-500">
                <p class="text-xs text-gray-500 uppercase font-semibold">Upah Saya (<?= $is_hari_ini ? 'Hari Ini' : date('d/m/Y', strtotime($tgl_filter)) ?>)</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1"><?= rupiah($harian['total_pendapatan']) ?></p>
                <p class="text-xs text-gray-500 mt-1">
                    <strong><?= $harian['total_galon_diantar'] ?></strong> Galon &bull; <strong><?= $harian['total_gas_diantar'] ?></strong> Gas (<?= $harian['total_order'] ?> order)
                </p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-indigo-500">
                <p class="text-xs text-gray-500 uppercase font-semibold">Uang COD Disetor ke Warung</p>
                <p class="text-2xl font-bold text-indigo-700 mt-1"><?= rupiah($harian['total_setoran_cod']) ?></p>
                <p class="text-xs text-gray-500 mt-1">Total uang tunai dari pembeli tanggal ini</p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-amber-500">
                <p class="text-xs text-gray-500 uppercase font-semibold">Sedang Diantar (Berjalan)</p>
                <p class="text-2xl font-bold text-amber-600 mt-1"><?= rupiah($jalan['upah_jalan']) ?></p>
                <p class="text-xs text-gray-500 mt-1">
                    <?= $jalan['galon_jalan'] ?> Galon &bull; <?= $jalan['gas_jalan'] ?> Gas (COD: <?= rupiah($jalan['cod_jalan']) ?>)
                </p>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-sky-500">
                <p class="text-xs text-gray-500 uppercase font-semibold">Tarif Upah Berlaku</p>
                <div class="mt-1 space-y-0.5">
                    <p class="text-sm font-bold text-sky-700">💧 Galon Air: <?= rupiah($tarif['galon']) ?> <span class="font-normal text-xs text-gray-500">/ gln</span></p>
                    <p class="text-sm font-bold text-emerald-700">🔥 Tabung Gas: <?= rupiah($tarif['gas']) ?> <span class="font-normal text-xs text-gray-500">/ gas</span></p>
                </div>
            </div>
        </div>

        <!-- Bagian 1: Pilih Pesanan yang Akan Diantar -->
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <h2 class="text-lg font-bold text-gray-800 mb-1">1. Antrean Pesanan Warga (Pilih Bagian yang Diantar)</h2>
            <p class="text-xs text-gray-500 mb-4">Centang pesanan galon/gas mana saja yang akan Anda antar sekarang.</p>

            <?php if (mysqli_num_rows($antrean) === 0): ?>
                <p class="text-sm text-gray-500 py-6 text-center bg-gray-50 rounded-lg">Semua pesanan warga sudah diambil oleh petugas.</p>
            <?php else: ?>
                <form method="POST">
                    <div class="space-y-3 mb-4">
                        <?php while ($a = mysqli_fetch_assoc($antrean)): 
                            $aid = $a['id'];
                            $items = mysqli_query($conn, "SELECT d.*, pr.nama_produk FROM pesanan_detail d JOIN produk pr ON d.produk_id = pr.id WHERE d.pesanan_id = $aid");
                        ?>
                        <label class="flex items-start gap-3 p-4 border rounded-xl hover:bg-sky-50 cursor-pointer transition">
                            <input type="checkbox" name="pilih_pesanan[]" value="<?= $a['id'] ?>" class="mt-1.5 w-5 h-5 accent-emerald-600">
                            <div class="flex-1">
                                <div class="flex flex-wrap justify-between items-center gap-2">
                                    <span class="font-bold text-sky-700">#PESANAN-<?= $a['id'] ?> — <?= htmlspecialchars($a['nama_pembeli']) ?> (<?= htmlspecialchars($a['no_hp_pembeli']) ?>)</span>
                                    <span class="text-xs font-bold bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full">
                                        <?= $a['total_galon'] ?> Galon + <?= $a['total_gas'] ?> Gas (Upah: <?= rupiah($a['upah_petugas']) ?>)
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 mt-1">📍 <?= htmlspecialchars($a['alamat_pengantaran']) ?></p>
                                <?php if ($a['catatan_pembeli']): ?>
                                    <p class="text-xs text-amber-700 mt-0.5">Catatan: <?= htmlspecialchars($a['catatan_pembeli']) ?></p>
                                <?php endif; ?>
                                <ul class="text-xs text-gray-700 mt-2 list-disc list-inside">
                                    <?php while ($it = mysqli_fetch_assoc($items)): ?>
                                        <li><?= $it['qty'] ?>x <?= htmlspecialchars($it['nama_produk']) ?></li>
                                    <?php endwhile; ?>
                                </ul>
                                <p class="text-xs font-bold text-gray-800 mt-1">Tagih COD ke Pembeli: <?= rupiah($a['total_harga_jual']) ?></p>
                            </div>
                        </label>
                        <?php endwhile; ?>
                    </div>
                    <button type="submit" name="ambil_pesanan" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-lg text-sm">
                        ✓ Ambil & Antar Pesanan Terpilih
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Bagian 2: Daftar Pengantaran Saya (Tanggal Terpilih & Sedang Diantar) -->
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <h2 class="text-lg font-bold text-gray-800 mb-4">2. Pengantaran Aktif & Selesai (<?= date('d M Y', strtotime($tgl_filter)) ?>)</h2>
            <div class="space-y-3">
                <?php if (mysqli_num_rows($tugas_saya) === 0): ?>
                    <p class="text-sm text-gray-500 text-center py-4">Belum ada pengantaran pada tanggal ini.</p>
                <?php endif; ?>
                <?php while ($t = mysqli_fetch_assoc($tugas_saya)): 
                    $tid = $t['id'];
                    $items = mysqli_query($conn, "SELECT d.*, pr.nama_produk FROM pesanan_detail d JOIN produk pr ON d.produk_id = pr.id WHERE d.pesanan_id = $tid");
                ?>
                <div class="border rounded-xl p-4 flex flex-col md:flex-row justify-between gap-4 <?= $t['status'] === 'Selesai' ? 'bg-gray-50' : 'bg-amber-50/40 border-amber-200' ?>">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-gray-800">#PESANAN-<?= $t['id'] ?></span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $t['status'] === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                                <?= $t['status'] ?>
                            </span>
                            <span class="text-xs text-gray-400"><?= date('H:i', strtotime($t['tanggal_pesan'])) ?> WIB</span>
                        </div>
                        <p class="font-semibold text-sm mt-1"><?= htmlspecialchars($t['nama_pembeli']) ?> (<?= htmlspecialchars($t['no_hp_pembeli']) ?>)</p>
                        <p class="text-xs text-gray-600">📍 <?= htmlspecialchars($t['alamat_pengantaran']) ?></p>
                        <ul class="text-xs text-gray-700 mt-1.5 list-disc list-inside">
                            <?php while ($it = mysqli_fetch_assoc($items)): ?>
                                <li><?= $it['qty'] ?>x <?= htmlspecialchars($it['nama_produk']) ?></li>
                            <?php endwhile; ?>
                        </ul>
                        <p class="text-xs mt-2">
                            Tagih COD: <strong><?= rupiah($t['total_harga_jual']) ?></strong> | 
                            Upah Anda: <strong class="text-emerald-700"><?= rupiah($t['upah_petugas']) ?> (<?= $t['total_galon'] ?> gln, <?= $t['total_gas'] ?> gas)</strong>
                        </p>
                    </div>

                    <?php if ($t['status'] === 'Sedang Diantar'): ?>
                    <form method="POST" class="flex flex-col justify-center gap-2 min-w-[180px]">
                        <input type="hidden" name="pesanan_id" value="<?= $t['id'] ?>">
                        <button type="submit" name="aksi_pesanan" value="selesai" class="bg-emerald-600 hover:bg-emerald-700 text-white py-2 px-3 rounded-lg text-xs font-bold">
                            ✓ Selesai Diantar & Dibayar
                        </button>
                        <button type="submit" name="aksi_pesanan" value="batal_ambil" class="bg-white border border-gray-300 hover:bg-gray-100 text-gray-600 py-1.5 px-3 rounded-lg text-xs">
                            Batal / Lepas Pesanan
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Bagian 3: Rekap Riwayat Pendapatan Harian Petugas -->
        <div class="bg-white p-6 rounded-xl shadow-sm">
            <h2 class="text-lg font-bold text-gray-800 mb-3">3. Riwayat Pendapatan Harian Saya</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b text-gray-600 text-xs">
                            <th class="p-2.5">Tanggal</th>
                            <th class="p-2.5 text-center">Order Selesai</th>
                            <th class="p-2.5 text-center">Galon Air</th>
                            <th class="p-2.5 text-center">Tabung Gas</th>
                            <th class="p-2.5 text-right">Pendapatan Upah</th>
                            <th class="p-2.5 text-right">Total Setoran COD</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php while ($rh = mysqli_fetch_assoc($riwayat_harian)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-2.5 font-medium">
                                <a href="?tanggal=<?= $rh['tgl'] ?>" class="text-sky-700 hover:underline font-semibold">
                                    <?= date('d M Y', strtotime($rh['tgl'])) ?>
                                </a>
                            </td>
                            <td class="p-2.5 text-center"><?= $rh['jml_order'] ?></td>
                            <td class="p-2.5 text-center"><?= $rh['jml_galon'] ?> gln</td>
                            <td class="p-2.5 text-center"><?= $rh['jml_gas'] ?> gas</td>
                            <td class="p-2.5 text-right font-bold text-emerald-600"><?= rupiah($rh['total_upah']) ?></td>
                            <td class="p-2.5 text-right font-semibold text-gray-700"><?= rupiah($rh['total_cod']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
