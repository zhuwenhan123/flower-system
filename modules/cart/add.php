<?php
/**
 * 添加到购物车
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/flower-system/index.php');
}

$flowerId = (int)($_POST['flower_id'] ?? 0);
$quantity = max(1, (int)($_POST['quantity'] ?? 1));

if ($flowerId <= 0) {
    setMessage('error', '参数错误');
    redirect('/flower-system/index.php');
}

$pdo = getDB();

// 检查库存
$stmt = $pdo->prepare('SELECT stock, status FROM flowers WHERE id = ?');
$stmt->execute([$flowerId]);
$flower = $stmt->fetch();
if (!$flower || $flower['status'] !== 'on') {
    setMessage('error', '鲜花不存在或已下架');
    redirect('/flower-system/index.php');
}
if ($quantity > $flower['stock']) {
    $quantity = $flower['stock'];
}

// 检查购物车是否已有
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND flower_id = ?');
$stmt->execute([$userId, $flowerId]);
$existing = $stmt->fetch();

if ($existing) {
    $newQty = $existing['quantity'] + $quantity;
    if ($newQty > $flower['stock']) $newQty = $flower['stock'];
    $stmt = $pdo->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
    $stmt->execute([$newQty, $existing['id']]);
} else {
    $stmt = $pdo->prepare('INSERT INTO cart (user_id, flower_id, quantity) VALUES (?, ?, ?)');
    $stmt->execute([$userId, $flowerId, $quantity]);
}

setMessage('success', '已添加到购物车');
redirect('/flower-system/modules/cart/view.php');
