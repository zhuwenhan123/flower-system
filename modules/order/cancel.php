<?php
/**
 * 取消订单
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$pdo = getDB();
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$order = $stmt->fetch();

if (!$order) {
    setMessage('error', '订单不存在');
} elseif ($order['status'] !== 'pending') {
    setMessage('error', '只能取消待付款状态的订单');
} else {
    // 恢复库存和销量
    $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $stmt->execute([$id]);
    $items = $stmt->fetchAll();

    $pdo->beginTransaction();
    try {
        foreach ($items as $item) {
            $stmt = $pdo->prepare('UPDATE flowers SET stock = stock + ?, sales = sales - ? WHERE id = ?');
            $stmt->execute([$item['quantity'], $item['quantity'], $item['flower_id']]);
        }
        $stmt = $pdo->prepare('UPDATE orders SET status = "cancelled" WHERE id = ?');
        $stmt->execute([$id]);

        // 同步更新配送状态
        $stmt = $pdo->prepare('UPDATE delivery SET status = "pending", remark = "订单已取消" WHERE order_id = ?');
        $stmt->execute([$id]);

        $pdo->commit();
        setMessage('success', '订单已取消');
    } catch (Exception $e) {
        $pdo->rollBack();
        setMessage('error', '操作失败，请重试');
    }
}

redirect('/flower-system/modules/order/list.php');
