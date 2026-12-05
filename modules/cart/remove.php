<?php
/**
 * 移除购物车商品
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$cartId = (int)($_GET['id'] ?? 0);
$pdo = getDB();
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
$stmt->execute([$cartId, $userId]);

setMessage('success', '已从购物车移除');
redirect('/flower-system/modules/cart/view.php');
