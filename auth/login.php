<?php
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_hp    = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $password = $_POST['password'];

    $q = mysqli_query($conn, "SELECT * FROM users WHERE no_hp='$no_hp'");
    if (mysqli_num_rows($q) === 1) {
        $user = mysqli_fetch_assoc($q);
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];

            header("Location: " . ($user['role'] === 'admin' ? '../admin/dashboard.php' : '../petugas/dashboard.php'));
            exit;
        }
    }
    $error = "Nomor HP atau Password salah!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin & Petugas - Warung Air & Gas</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-sky-50 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white p-8 rounded-2xl shadow-lg max-w-md w-full border border-sky-100">
        <h1 class="text-2xl font-bold text-sky-700 text-center mb-1">🔐 Login Internal Warung</h1>
        <p class="text-sm text-gray-500 text-center mb-6">Khusus Juragan (Admin) & Petugas Pengantar Galon/Gas</p>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded-lg text-sm mb-4"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Nomor HP</label>
                <input type="text" name="no_hp" required placeholder="081234567890" class="w-full mt-1 p-2.5 border rounded-lg outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" required placeholder="••••••" class="w-full mt-1 p-2.5 border rounded-lg outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <button type="submit" class="w-full bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2.5 rounded-lg transition">Masuk</button>
        </form>

        <p class="text-center text-sm text-gray-600 mt-4">
            <a href="../index.php" class="text-sky-600 hover:underline">← Kembali ke Halaman Pemesanan Warga</a>
        </p>

        <div class="mt-6 p-3 bg-gray-50 rounded-lg text-xs text-gray-600 space-y-1">
            <p class="font-bold">Akun Demo (Password: 123456):</p>
            <p>• Admin Warung: <code>081234567890</code></p>
            <p>• Petugas 1 (Ujang): <code>081111111111</code></p>
            <p>• Petugas 2 (Dedi): <code>082222222222</code></p>
            <p>• Petugas 3 (Rian): <code>083333333333</code></p>
        </div>
    </div>
</body>
</html>
