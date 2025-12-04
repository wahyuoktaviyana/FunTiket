<?php
session_start();
$user = $_SESSION['user'] ?? null;
if (!$user) { header("Location: index.php?page=register"); exit; }

$orderId = $_GET['order'] ?? null;
$order = null;

foreach ($_SESSION['orders'][$user['username']] as $ord) {
    if ($ord['id'] === $orderId) {
        $order = $ord;
        break;
    }
}

if (!$order) { echo "Tiket tidak ditemukan"; exit; }
?>

<html>
<head>
<style>
body { font-family:Poppins, sans-serif; background:#0a0f1f; color:white; display:flex; justify-content:center; align-items:center; height:100vh; margin:0;}
.card { background:white; color:black; padding:20px; border-radius:12px; width:360px; box-shadow:0 4px 12px rgba(0,0,0,0.2);}
button { background:orange; border:none; padding:10px; width:100%; border-radius:8px; font-weight:bold; cursor:pointer; margin-top:12px;}
button:hover { transform:scale(1.05); transition:0.3s;}
</style>
</head>
<body>

<div class="card">
  <h3>🎟️ Tiket Order</h3>
  <p><strong>ID:</strong> <?= htmlspecialchars($order['id']) ?></p>
  <p><strong>Total:</strong> <?= "Rp ".number_format($order['total'],0,',','.') ?></p>
  <p><strong>Status:</strong> <?= $order['status'] ?></p>

  <a href="?page=generate_pdf&order=<?= $order['id'] ?>"><button>Download PDF</button></a>
</div>

</body>
</html>