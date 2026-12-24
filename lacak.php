<?php
require 'config/database.php';

$no_hp = $_GET['no_hp'] ?? ($_SESSION['last_hp'] ?? '');
$pesanan = null;

if ($no_hp !== '') {
    $hp_safe = mysqli_real_escape_string($conn, $no_hp);
    $pesanan = mysqli_query($conn, "SELECT p.*, u.nama AS nama_petugas, u.no_hp AS hp_petugas 
                                     FROM pesanan p 
                                     LEFT JOIN users u ON p.petugas_id = u.id 
                                     WHERE p.no_hp_pembeli LIKE '%$hp_safe%' 
                                     ORDER BY p.id DESC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan Galon & Gas - Warung Sembako</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-sky-50 text-gray-800">
    <nav class="bg-sky-600 text-white p-4 shadow">
        <div class="max-w-4xl mx-auto flex justify-between items-center">
            <a href="index.php" class="font-bold text-lg">← Kembali ke Katalog</a>
            <span class="text-sm">Lacak Pengantaran</span>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto p-6 space-y-5">
        <?php if (isset($_GET['sukses'])): ?>
            <div class="bg-emerald-100 text-emerald-800 p-4 rounded-xl border border-emerald-300">
                <strong>Pesanan #<?= (int)$_GET['sukses'] ?> Berhasil Dibuat!</strong> Petugas pengantar akan segera mengambil pesanan Anda.
            </div>
        <?php endif; ?>

        <div class="bg-white p-5 rounded-xl shadow-sm border border-sky-100">
            <h1 class="font-bold text-lg mb-2">Cek Status Pengantaran Galon & Gas</h1>
            <form method="GET" class="flex gap-2">
                <input type="text" name="no_hp" value="<?= htmlspecialchars($no_hp) ?>" required placeholder="Masukkan Nomor HP saat memesan..." class="flex-1 p-2.5 border rounded-lg text-sm">
                <button type="submit" class="bg-sky-600 hover:bg-sky-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold">Cari Pesanan</button>
            </form>
        </div>

        <?php if ($pesanan !== null): ?>
            <?php if (mysqli_num_rows($pesanan) === 0): ?>
                <div class="bg-white p-6 rounded-xl text-center text-gray-500 text-sm">Tidak ditemukan pesanan dengan nomor HP tersebut.</div>
            <?php else: ?>
                <?php while ($o = mysqli_fetch_assoc($pesanan)): 
                    $oid = $o['id'];
                    $items = mysqli_query($conn, "SELECT d.*, p.nama_produk FROM pesanan_detail d JOIN produk p ON d.produk_id = p.id WHERE d.pesanan_id = $oid");
                ?>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-sky-100 space-y-2">
                    <div class="flex flex-wrap justify-between items-center gap-2 border-b pb-2">
                        <div>
                            <span class="font-bold text-sky-700">#PESANAN-<?= $o['id'] ?></span>
                            <span class="text-xs text-gray-400 ml-2"><?= $o['tanggal_pesan'] ?></span>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold 
                            <?= $o['status'] === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : ($o['status'] === 'Sedang Diantar' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-700') ?>">
                            <?= $o['status'] ?>
                        </span>
                    </div>

                    <ul class="text-sm text-gray-700 list-disc list-inside">
                        <?php while ($it = mysqli_fetch_assoc($items)): ?>
                            <li><?= $it['qty'] ?>x <?= htmlspecialchars($it['nama_produk']) ?> — <?= rupiah($it['harga_jual_saat_ini'] * $it['qty']) ?></li>
                        <?php endwhile; ?>
                    </ul>

                    <div class="pt-2 flex flex-wrap justify-between items-center text-sm text-gray-600 bg-gray-50 p-3 rounded-lg">
                        <div>
                            <p>🚚 <strong>Petugas Pengantar:</strong> <?= $o['nama_petugas'] ? htmlspecialchars($o['nama_petugas']) . " ({$o['hp_petugas']})" : 'Menunggu petugas mengambil pesanan' ?></p>
                            <p class="text-xs mt-0.5">📍 <?= htmlspecialchars($o['alamat_pengantaran']) ?></p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs block">Total Bayar COD</span>
                            <span class="font-bold text-base text-gray-900"><?= rupiah($o['total_harga_jual']) ?></span>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
