<?php
require 'config/database.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Tambah ke keranjang
if (isset($_POST['add_cart'])) {
    $pid = (int)$_POST['produk_id'];
    $qty = max(1, (int)$_POST['qty']);
    $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + $qty;
    header("Location: index.php");
    exit;
}

// Hapus item keranjang
if (isset($_GET['hapus'])) {
    unset($_SESSION['cart'][(int)$_GET['hapus']]);
    header("Location: index.php");
    exit;
}

// Checkout Tanpa Login
if (isset($_POST['checkout']) && !empty($_SESSION['cart'])) {
    $nama_pembeli = mysqli_real_escape_string($conn, $_POST['nama_pembeli']);
    $no_hp        = mysqli_real_escape_string($conn, $_POST['no_hp_pembeli']);
    $alamat       = mysqli_real_escape_string($conn, $_POST['alamat']);
    $catatan      = mysqli_real_escape_string($conn, $_POST['catatan']);

    $tarif       = getTarifUpah($conn);
    $total_modal = 0;
    $total_jual  = 0;
    $total_galon = 0;
    $total_gas   = 0;
    $items_valid = [];

    foreach ($_SESSION['cart'] as $pid => $qty) {
        $q = mysqli_query($conn, "SELECT * FROM produk WHERE id=$pid");
        if ($pr = mysqli_fetch_assoc($q)) {
            $total_modal += $pr['harga_beli'] * $qty;
            $total_jual  += $pr['harga_jual'] * $qty;

            if (in_array($pr['kemasan'], ['Galon', 'Galon Isi Ulang'])) {
                $total_galon += $qty;
            } elseif ($pr['kemasan'] === 'Tabung Gas') {
                $total_gas += $qty;
            }

            $items_valid[] = ['produk' => $pr, 'qty' => $qty];
        }
    }

    $upah_petugas = ($total_galon * $tarif['galon']) + ($total_gas * $tarif['gas']);

    if (!empty($items_valid)) {
        mysqli_query($conn, "INSERT INTO pesanan (nama_pembeli, no_hp_pembeli, alamat_pengantaran, catatan_pembeli, total_modal, total_harga_jual, total_galon, total_gas, upah_petugas) 
                             VALUES ('$nama_pembeli', '$no_hp', '$alamat', '$catatan', $total_modal, $total_jual, $total_galon, $total_gas, $upah_petugas)");
        $pesanan_id = mysqli_insert_id($conn);

        foreach ($items_valid as $item) {
            $pr  = $item['produk'];
            $qty = $item['qty'];
            mysqli_query($conn, "INSERT INTO pesanan_detail (pesanan_id, produk_id, qty, harga_beli_saat_ini, harga_jual_saat_ini)
                                 VALUES ($pesanan_id, {$pr['id']}, $qty, {$pr['harga_beli']}, {$pr['harga_jual']})");
            mysqli_query($conn, "UPDATE produk SET stok = GREATEST(0, stok - $qty) WHERE id = {$pr['id']}");
        }

        $_SESSION['cart'] = [];
        $_SESSION['last_hp'] = $no_hp;
        header("Location: lacak.php?no_hp=" . urlencode($no_hp) . "&sukses=" . $pesanan_id);
        exit;
    }
}

$filter = $_GET['filter'] ?? 'Semua';
$where  = ($filter !== 'Semua') ? "WHERE kemasan = '" . mysqli_real_escape_string($conn, $filter) . "'" : "";
$produk = mysqli_query($conn, "SELECT * FROM produk $where ORDER BY kemasan ASC, merek ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warung Air & Gas Sembako - Pesan Antar Cepat</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-sky-50 text-gray-800">
    <nav class="bg-sky-600 text-white p-4 shadow sticky top-0 z-10">
        <div class="max-w-6xl mx-auto flex flex-wrap justify-between items-center gap-2">
            <a href="index.php" class="font-bold text-lg">💧🔥 Warung Air & Gas Sembako</a>
            <div class="flex items-center gap-3 text-sm">
                <a href="lacak.php" class="bg-sky-800 hover:bg-sky-900 px-3 py-1.5 rounded-lg font-medium">🚚 Lacak Pesanan</a>
                <a href="auth/login.php" class="bg-white/20 hover:bg-white/30 px-3 py-1.5 rounded-lg text-xs">Login Admin / Petugas</a>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Katalog Produk -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white p-4 rounded-xl border border-sky-100 flex flex-wrap justify-between items-center gap-2">
                <div>
                    <h1 class="font-bold text-gray-800">Pilih Air Minum & Gas LPG</h1>
                    <p class="text-xs text-gray-500">Langsung pesan tanpa daftar akun. Bayar di tempat (COD) saat barang tiba.</p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <?php foreach (['Semua', 'Galon', 'Dus Botol', 'Galon Isi Ulang', 'Tabung Gas'] as $f): ?>
                        <a href="?filter=<?= urlencode($f) ?>" class="px-3 py-1 rounded-full text-xs font-semibold <?= $filter === $f ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-700 border border-sky-200' ?>">
                            <?= $f ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <?php while ($p = mysqli_fetch_assoc($produk)): 
                    $isGas = ($p['kemasan'] === 'Tabung Gas');
                ?>
                <div class="bg-white p-5 rounded-xl shadow-sm border <?= $isGas ? 'border-emerald-200' : 'border-sky-100' ?> flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded <?= $isGas ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-sky-700' ?>">
                                <?= $p['merek'] ?> • <?= $p['kemasan'] ?>
                            </span>
                            <span class="text-xs text-gray-500">Stok: <?= $p['stok'] ?></span>
                        </div>
                        <h3 class="font-bold text-gray-800 mt-2"><?= htmlspecialchars($p['nama_produk']) ?></h3>
                        <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars($p['keterangan']) ?></p>
                    </div>

                    <div class="mt-4 pt-3 border-t flex items-center justify-between">
                        <span class="text-lg font-bold <?= $isGas ? 'text-emerald-700' : 'text-sky-700' ?>"><?= rupiah($p['harga_jual']) ?></span>
                        <?php if ($p['stok'] > 0): ?>
                        <form method="POST" class="flex items-center gap-1">
                            <input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
                            <input type="number" name="qty" value="1" min="1" max="<?= $p['stok'] ?>" class="w-12 p-1 border rounded text-center text-sm">
                            <button type="submit" name="add_cart" class="<?= $isGas ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-sky-600 hover:bg-sky-700' ?> text-white px-3 py-1.5 rounded-lg text-sm font-medium">+ Keranjang</button>
                        </form>
                        <?php else: ?>
                            <span class="text-xs font-semibold text-red-500">Stok Habis</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Keranjang & Form Checkout Langsung -->
        <div class="bg-white p-5 rounded-xl shadow-sm border border-sky-100 h-fit sticky top-20">
            <h2 class="font-bold text-lg border-b pb-3 mb-3">🛒 Keranjang & Data Pengantaran</h2>
            <?php if (empty($_SESSION['cart'])): ?>
                <p class="text-sm text-gray-500 py-8 text-center">Silakan pilih galon, air dus, atau gas terlebih dahulu.</p>
            <?php else: ?>
                <div class="space-y-3 mb-4">
                    <?php 
                    $grand_total = 0;
                    foreach ($_SESSION['cart'] as $pid => $qty): 
                        $q = mysqli_query($conn, "SELECT * FROM produk WHERE id=$pid");
                        $item = mysqli_fetch_assoc($q);
                        $sub = $item['harga_jual'] * $qty;
                        $grand_total += $sub;
                    ?>
                    <div class="flex justify-between items-center text-sm border-b pb-2">
                        <div>
                            <p class="font-medium"><?= htmlspecialchars($item['nama_produk']) ?></p>
                            <p class="text-xs text-gray-500"><?= $qty ?> x <?= rupiah($item['harga_jual']) ?></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold"><?= rupiah($sub) ?></span>
                            <a href="?hapus=<?= $pid ?>" class="text-red-500 text-xs hover:underline">Hapus</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex justify-between font-bold text-base mb-4 bg-sky-50 p-2.5 rounded-lg">
                    <span>Total Bayar (COD)</span>
                    <span class="text-sky-700"><?= rupiah($grand_total) ?></span>
                </div>

                <form method="POST" class="space-y-3 text-sm">
                    <div>
                        <label class="block font-medium text-gray-700">Nama Pembeli *</label>
                        <input type="text" name="nama_pembeli" required placeholder="Contoh: Ibu Siti" class="w-full mt-1 p-2 border rounded-lg">
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700">Nomor WhatsApp / HP *</label>
                        <input type="text" name="no_hp_pembeli" required placeholder="0812xxxxxxxx" class="w-full mt-1 p-2 border rounded-lg">
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700">Alamat Lengkap / Patokan Rumah *</label>
                        <textarea name="alamat" required rows="2" placeholder="Contoh: Jl. Mawar No. 8, RT 03/03, pagar hijau" class="w-full mt-1 p-2 border rounded-lg"></textarea>
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700">Catatan untuk Petugas</label>
                        <input type="text" name="catatan" placeholder="Misal: Galon/tabung gas kosong di teras" class="w-full mt-1 p-2 border rounded-lg">
                    </div>
                    <button type="submit" name="checkout" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-lg transition">
                        Pesan Sekarang (Antar ke Rumah)
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
