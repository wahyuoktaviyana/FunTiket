<?php
session_start();

/* ================= INIT DATA ================= */
if (!isset($_SESSION['init_done'])) {
    $_SESSION['users'] = [];
    $_SESSION['events'] = [
        ['id' => 1, 'judul' => 'Konser Indie', 'desc' => 'Musik indie lokal', 'date' => '2026-01-15', 'venue' => 'Stadion Mini', 'harga' => 100000, 'stock' => 10],
        ['id' => 2, 'judul' => 'Comedy Night', 'desc' => 'Standup lucu', 'date' => '2026-02-10', 'venue' => 'Teater Kota', 'harga' => 50000, 'stock' => 12],
        ['id' => 3, 'judul' => 'Futsal Cup', 'desc' => 'Turnamen futsal', 'date' => '2026-03-05', 'venue' => 'GOR Semarang', 'harga' => 75000, 'stock' => 8],
        ['id' => 4, 'judul' => 'Jazz Sunset', 'desc' => 'Jazz dan senja', 'date' => '2026-04-20', 'venue' => 'Pantai Marina', 'harga' => 125000, 'stock' => 5],
        ['id' => 5, 'judul' => 'Rock Arena', 'desc' => 'Konser rock keras', 'date' => '2026-05-02', 'venue' => 'Stadion Utama', 'harga' => 175000, 'stock' => 2],
        ['id' => 6, 'judul' => 'Rebana Undip', 'desc' => 'Rebana dan Kajian', 'date' => '2026-05-02', 'venue' => 'Masjid Maskam Undip', 'harga' => 25000, 'stock' => 100],
    ];
    $_SESSION['cart'] = [];
    $_SESSION['orders'] = [];
    $_SESSION['init_done'] = true;
}

/* ================= HELPERS ================= */
function currentUser()
{
    return (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
}

function requireLogin()
{
    if (!currentUser()) {
        $_SESSION['flash'] = 'Silakan daftar / login terlebih dahulu.';
        header('Location:?page=register');
        exit;
    }
}

function format_rupiah($n)
{
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function findEvent($id)
{
    if (!isset($_SESSION['events'])) return null;
    foreach ($_SESSION['events'] as $ev) {
        if ($ev['id'] == $id) return $ev;
    }
    return null;
}

/* ================= POST HANDLERS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // REGISTER
    if (isset($_POST['register'])) {
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || $username === '' || $email === '' || $password === '') {
            $_SESSION['flash'] = 'Lengkapi semua field.';
            header('Location:?page=register');
            exit;
        }
        foreach ($_SESSION['users'] as $u) {
            if ($u['username'] === $username) {
                $_SESSION['flash'] = 'Username sudah dipakai.';
                header('Location:?page=register');
                exit;
            }
            if ($u['email'] === $email) {
                $_SESSION['flash'] = 'Email sudah terdaftar.';
                header('Location:?page=register');
                exit;
            }
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $_SESSION['users'][$username] = ['username' => $username, 'email' => $email, 'name' => $name, 'password' => $hash];
        $_SESSION['flash'] = 'Registrasi sukses. Silakan login.';
        header('Location:?page=login');
        exit;
    }

    // LOGIN
    if (isset($_POST['login'])) {
        $identity = trim($_POST['identity'] ?? '');
        $password = $_POST['password'] ?? '';
        $found = null;
        foreach ($_SESSION['users'] as $u) {
            if ($u['username'] === $identity || $u['email'] === $identity) {
                $found = $u;
                break;
            }
        }
        if (!$found || !password_verify($password, $found['password'])) {
            $_SESSION['flash'] = 'Login gagal. Periksa username/email & password.';
            header('Location:?page=login');
            exit;
        }
        $_SESSION['logged_in'] = true;
        $_SESSION['user'] = ['username' => $found['username'], 'email' => $found['email'], 'name' => $found['name']];
        $_SESSION['flash'] = 'Selamat datang, ' . $found['name'];
        header('Location:?page=home');
        exit;
    }

    // ADD TO CART
    if (isset($_POST['add_to_cart'])) {
        requireLogin();
        $user = currentUser();
        $event_id = intval($_POST['event_id'] ?? 0);
        $qty = max(1, intval($_POST['qty'] ?? 1));

        $evIndex = null;
        foreach ($_SESSION['events'] as $i => $e) {
            if ($e['id'] == $event_id) {
                $evIndex = $i;
                break;
            }
        }
        if ($evIndex === null) {
            $_SESSION['flash'] = 'Event tidak ditemukan.';
            header('Location:?page=home');
            exit;
        }
        if ($_SESSION['events'][$evIndex]['stock'] < $qty) {
            $_SESSION['flash'] = 'Stok tidak cukup.';
            header('Location:?page=event&id=' . $event_id);
            exit;
        }

        if (!isset($_SESSION['cart'][$user['username']])) $_SESSION['cart'][$user['username']] = [];
        $_SESSION['cart'][$user['username']][] = ['event_id' => $event_id, 'qty' => $qty, 'harga' => $_SESSION['events'][$evIndex]['harga']];
        $_SESSION['events'][$evIndex]['stock'] -= $qty;
        $_SESSION['flash'] = 'Tiket ditambahkan ke keranjang.';
        header('Location:?page=cart');
        exit;
    }

    // CHECKOUT
    if (isset($_POST['checkout'])) {
        requireLogin();
        $user = currentUser();
        $username = $user['username'];
        $cart = $_SESSION['cart'][$username] ?? [];
        if (empty($cart)) {
            $_SESSION['flash'] = 'Keranjang kosong.';
            header('Location:?page=cart');
            exit;
        }

        $items = [];
        $total = 0;
        foreach ($cart as $c) {
            $ev = findEvent($c['event_id']);
            if (!$ev) continue;
            $items[] = ['event_id' => $c['event_id'], 'qty' => $c['qty'], 'price' => $c['harga']];
            $total += $c['qty'] * $c['harga'];
        }

        $order = ['id' => 'ORD' . time() . rand(100, 999), 'items' => $items, 'total' => $total, 'status' => 'pending_payment', 'created_at' => date('Y-m-d H:i:s')];
        if (!isset($_SESSION['orders'][$username])) $_SESSION['orders'][$username] = [];
        $_SESSION['orders'][$username][] = $order;
        $_SESSION['cart'][$username] = [];
        $_SESSION['flash'] = 'Order berhasil dibuat. Silakan bayar di Riwayat.';
        header('Location:?page=orders');
        exit;
    }

    // PAY ORDER
    if (isset($_POST['pay_order'])) {
        requireLogin();
        $user = currentUser();
        $username = $user['username'];
        $order_id = $_POST['order_id'] ?? '';
        if (isset($_SESSION['orders'][$username])) {
            foreach ($_SESSION['orders'][$username] as &$o) {
                if ($o['id'] === $order_id) {
                    $o['status'] = 'paid';
                    $o['paid_at'] = date('Y-m-d H:i:s');
                    break;
                }
            }
            unset($o);
        }
        $_SESSION['flash'] = 'Pembayaran berhasil.';
        header('Location:?page=orders');
        exit;
    }

    // DOWNLOAD TICKET
    if (isset($_POST['download_ticket'])) {
        requireLogin();
        $user = currentUser();
        $username = $user['username'];
        $order_id = $_POST['order_id'] ?? '';
        $order = null;
        foreach ($_SESSION['orders'][$username] ?? [] as $o) {
            if ($o['id'] === $order_id) {
                $order = $o;
                break;
            }
        }
        if (!$order || $order['status'] !== 'paid') {
            $_SESSION['flash'] = 'Order belum dibayar atau tidak ditemukan';
            header('Location:?page=orders');
            exit;
        }

        $txt = "FunTiket - E-Ticket\n";
        $txt .= "Order ID: " . $order['id'] . "\n";
        $txt .= "Tanggal: " . ($order['paid_at'] ?? $order['created_at']) . "\n";
        $txt .= "--- ITEMS ---\n";
        foreach ($order['items'] as $it) {
            $ev = findEvent($it['event_id']);
            if (!$ev) continue;
            $txt .= $ev['judul'] . " x" . $it['qty'] . " @ " . format_rupiah($ev['harga']) . "\n";
        }
        $txt .= "Total: " . format_rupiah($order['total']) . "\n";

        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="' . $order['id'] . '.txt"');
        header('Content-Length: ' . strlen($txt));
        echo $txt;
        exit;
    }
}

/* ================= LOGOUT ================= */
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    // clear session but do not reset events array permanently
    session_destroy();
    header('Location:?page=register');
    exit;
}

/* ================= RENDER HTML ================= */
$page = $_GET['page'] ?? 'home';

// If user not logged in, force register/login pages
if (!currentUser() && !in_array($page, ['register', 'login'])) {
    $page = 'register';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>FunTiket - Prototype</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#071122;--card:#15203c;--accent:#ff9f00}
        *{box-sizing:border-box}
        body{margin:0;font-family:Poppins,sans-serif;background:var(--bg);color:#e6eef6}
        .header{background:linear-gradient(90deg,#031226,#071a2b);padding:14px 20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
        .brand{color:var(--accent);font-weight:800;font-size:20px;text-decoration:none}
        .nav{display:flex;gap:14px;align-items:center}
        .nav a{color:#cfe0ff;text-decoration:none;padding:6px 8px;border-radius:6px;font-weight:600}
        .nav a:hover{background:rgba(204,133,19,0.08);color:var(--accent)}
        .actions{display:flex;gap:10px;align-items:center}
        .btn{border:none;padding:10px 14px;border-radius:10px;cursor:pointer;font-weight:700;text-decoration:none;display:inline-block;text-align:center}
        .btn-accent{background:var(--accent);color:#071122}
        .btn-muted{background:#233043;color:#cfe0ff}
        .container{max-width:1100px;margin:22px auto;padding:0 16px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px}
        .card{background:var(--card);padding:16px;border-radius:14px;box-shadow:0 6px 18px rgba(2,6,23,0.6);color:#e6eef6}
        .card h3{margin:0 0 6px}
        .small{font-size:13px;color:#9fb4d1}
        .input{width:100%;padding:10px;border-radius:8px;border:1px solid #2e8ccbff;margin-bottom:10px;background:#071422;color:#e6eef6}
        .center{display:flex;justify-content:center;align-items:center}
        .message{background:linear-gradient(90deg,#ffeed8,#fff2d1);color:#2b2b2b;padding:10px;border-radius:10px;text-align:center;margin:12px 0}
        .footer{margin-top:30px;padding:16px;text-align:center;color:#7f93ad}
    </style>
</head>
<body>

<header class="header">
  <a class="brand" href="?page=home">🎟 FunTiket</a>
  <nav class="nav">
    <a href="?page=home">Beranda</a>
    <a href="?page=cart">Keranjang</a>
    <a href="?page=orders">Riwayat</a>
  </nav>
  <div class="actions">
    <?php if (currentUser()): ?>
      <span class="small">Halo, <?= htmlspecialchars(currentUser()['name']) ?></span>
      <a href="?action=logout" class="btn btn-muted">Logout</a>
    <?php else: ?>
      <a href="?page=login" class="btn btn-muted">Login</a>
      <a href="?page=register" class="btn btn-accent">Register</a>
    <?php endif; ?>
  </div>
</header>

<main class="container">
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="message"><?= htmlspecialchars($_SESSION['flash']) ?></div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <?php if ($page === 'home'): ?>
        <h2 style="text-align:center;margin-top:8px">🔥 Event Pilihan</h2>
        <div style="height:12px"></div>
        <div class="grid">
            <?php foreach ($_SESSION['events'] as $ev): ?>
                <div class="card">
                    <span class="small">🎫 Stok: <?= $ev['stock'] ?></span>
                    <h3><?= htmlspecialchars($ev['judul']) ?></h3>
                    <p class="small"><?= htmlspecialchars($ev['desc']) ?></p>
                    <p class="small">📅 <?= $ev['date'] ?> • 📍 <?= $ev['venue'] ?></p>
                    <p style="margin:8px 0"><strong><?= format_rupiah($ev['harga']) ?></strong></p>
                    <?php if (!currentUser()): ?>
                        <div class="center"><a href="?page=register" class="btn btn-accent">Pesan Sekarang</a></div>
                    <?php else: ?>
                        <?php if ($ev['stock'] <= 0): ?>
                            <div class="center"><span class="btn btn-muted" style="cursor:not-allowed">Habis</span></div>
                        <?php else: ?>
                            <div class="center"><a href="?page=event&id=<?= $ev['id'] ?>" class="btn btn-accent">Pesan Sekarang</a></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($page === 'register'): ?>
        <div style="max-width:420px;margin:18px auto">
            <div class="card">
                <h3>Daftar Akun</h3>
                <form method="post">
                    <input class="input" name="name" placeholder="Nama Lengkap" required>
                    <input class="input" name="username" placeholder="Username" required>
                    <input class="input" name="email" placeholder="Email" type="email" required>
                    <input class="input" type="password" name="password" placeholder="Password" required>
                    <div style="display:flex;gap:10px">
                        <button class="btn btn-accent" name="register" type="submit">Daftar</button>
                        <a href="?page=login" class="btn btn-muted">Saya sudah punya akun</a>
                    </div>
                </form>
            </div>
        </div>

    <?php elseif ($page === 'login'): ?>
        <div style="max-width:420px;margin:18px auto">
            <div class="card">
                <h3>Login Akun</h3>
                <form method="post">
                    <input class="input" name="identity" placeholder="Username atau Email" required>
                    <input class="input" type="password" name="password" placeholder="Password" required>
                    <div style="display:flex;gap:10px">
                        <button class="btn btn-accent" name="login" type="submit">Login</button>
                        <a href="?page=register" class="btn btn-muted">Daftar</a>
                    </div>
                </form>
            </div>
        </div>

    <?php elseif ($page === 'event'): ?>
        <?php requireLogin(); $id = intval($_GET['id'] ?? 0); $ev = findEvent($id); ?>
        <?php if (!$ev): ?>
            <div class="card">Event tidak ditemukan</div>
        <?php else: ?>
            <div style="max-width:720px;margin:18px auto" class="card">
                <h2><?= htmlspecialchars($ev['judul']) ?></h2>
                <p class="small"><?= htmlspecialchars($ev['desc']) ?></p>
                <p class="small">📅 <?= $ev['date'] ?> • 📍 <?= $ev['venue'] ?></p>
                <p><strong><?= format_rupiah($ev['harga']) ?></strong></p>
                <p class="small">Sisa stok: <?= $ev['stock'] ?></p>
                <?php if ($ev['stock'] > 0): ?>
                    <form method="post" style="max-width:240px;margin-top:12px">
                        <input type="hidden" name="event_id" value="<?= $ev['id'] ?>">
                        <input class="input" type="number" name="qty" min="1" max="<?= $ev['stock'] ?>" value="1" required>
                        <div class="center"><button class="btn btn-accent" name="add_to_cart">Tambah ke Keranjang</button></div>
                    </form>
                <?php else: ?>
                    <div class="center"><span class="btn btn-muted" style="cursor:not-allowed">Tiket Habis</span></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php elseif ($page === 'cart'): ?>
        <?php requireLogin(); $u = currentUser(); $cart = $_SESSION['cart'][$u['username']] ?? []; ?>
        <div style="max-width:560px;margin:18px auto" class="card">
            <h3>Keranjang</h3>
            <?php if (empty($cart)): ?>
                <p>Keranjang kosong</p>
            <?php else: ?>
                <?php $total = 0;
                foreach ($cart as $it):
                    $ev = findEvent($it['event_id']);
                    if (!$ev) continue;
                    $sub = $ev['harga'] * $it['qty'];
                    $total += $sub;
                    ?>
                    <div style="margin-bottom:8px;border-bottom:1px solid #233043;padding-bottom:6px">
                        <div><strong><?= htmlspecialchars($ev['judul']) ?></strong></div>
                        <div class="small">Qty: <?= $it['qty'] ?> • Harga: <?= format_rupiah($sub) ?></div>
                    </div>
                <?php endforeach; ?>
                <p><strong>Total: <?= format_rupiah($total) ?></strong></p>
                <form method="post">
                    <button class="btn btn-accent" name="checkout">Checkout</button>
                </form>
            <?php endif; ?>
        </div>

    <?php elseif ($page === 'orders'): ?>
        <?php requireLogin(); $u = currentUser(); $orders = $_SESSION['orders'][$u['username']] ?? []; ?>
        <div style="max-width:720px;margin:18px auto">
            <h3>Riwayat Pesanan</h3>
            <?php if (empty($orders)): ?><p>Belum ada pesanan</p><?php endif; ?>
            <?php foreach ($orders as $o): ?>
                <div class="card" style="margin-bottom:12px">
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <strong>Order ID:</strong> <?= $o['id'] ?>
                        <span class="small"><?= htmlspecialchars($o['created_at']) ?></span>
                    </div>
                    <div style="margin:8px 0">
                        <?php foreach ($o['items'] as $it):
                            $ev = findEvent($it['event_id']);
                            if (!$ev) continue; ?>
                            <div class="small">🎫 <?= htmlspecialchars($ev['judul']) ?> ×<?= $it['qty'] ?></div>
                        <?php endforeach; ?>
                    </div>
                    <p><strong>Total: <?= format_rupiah($o['total']) ?></strong></p>
                    <p class="small">Status: <?= htmlspecialchars($o['status']) ?></p>
                    <div style="display:flex;gap:6px;margin-top:8px">
                        <?php if ($o['status'] === 'pending_payment'): ?>
                            <form method="post" style="margin:0">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <button class="btn btn-accent" name="pay_order">Bayar Sekarang</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($o['status'] === 'paid'): ?>
                            <form method="post" style="margin:0">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <button class="btn btn-accent" name="download_ticket">Download Tiket</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <p>Halaman tidak ditemukan</p>
    <?php endif; ?>
</main>

<footer class="footer">
  &copy; <?= date('Y') ?> FunTiket • Dibuat dengan ❤️ oleh Prototype
</footer>

</body>
</html>