<?php
/**
 * 更新购物车数量
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/flower-system/modules/cart/view.php');

$cartId = (int)($_POST['cart_id'] ?? 0);
$quantity = max(1, (int)($_POST['quantity'] ?? 1));

$pdo = getDB();
$userId = $_SESSION['user_id'];

// 确认购物车项属于当前用户
$stmt = $pdo->prepare('SELECT c.*, f.stock FROM cart c JOIN flowers f ON c.flower_id = f.id WHERE c.id = ? AND c.user_id = ?');
$stmt->execute([$cartId, $userId]);
$item = $stmt->fetch();

if (!$item) {
    setMessage('error', '购物车项不存在');
} else {
    if ($quantity > $item['stock']) $quantity = $item['stock'];
    $stmt = $pdo->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
    $stmt->execute([$quantity, $cartId]);
    setMessage('success', '数量已更新');
}

redirect('/flower-system/modules/cart/view.php');
