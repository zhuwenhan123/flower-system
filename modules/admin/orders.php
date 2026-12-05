<?php
/**
 * 后台 — 订单管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$msg = $msgType = '';

// 修改订单状态
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = $_POST['status'] ?? '';
    $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$newStatus, $id]);

    // 同步配送状态
    if ($newStatus === 'shipped') {
        $stmt = $pdo->prepare('UPDATE delivery SET status = "in_transit" WHERE order_id = ?');
        $stmt->execute([$id]);
    } elseif ($newStatus === 'delivered') {
        $stmt = $pdo->prepare('UPDATE delivery SET status = "delivered", actual_time = NOW() WHERE order_id = ?');
        $stmt->execute([$id]);
    } elseif ($newStatus === 'cancelled') {
        // 恢复库存
        $stmt = $pdo->prepare('SELECT flower_id, quantity FROM order_items WHERE order_id = ?');
        $stmt->execute([$id]);
        $items = $stmt->fetchAll();
        foreach ($items as $item) {
            $pdo->prepare('UPDATE flowers SET stock = stock + ?, sales = sales - ? WHERE id = ?')->execute([$item['quantity'], $item['quantity'], $item['flower_id']]);
        }
        $stmt = $pdo->prepare('UPDATE delivery SET remark = "订单已取消" WHERE order_id = ?');
        $stmt->execute([$id]);
    }
    $msg = '订单状态已更新'; $msgType = 'success';
}

// 列表
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;
$statusFilter = $_GET['status'] ?? '';

$where = '1=1';
$params = [];
if ($statusFilter !== '') {
    $where .= ' AND o.status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $pdo->prepare("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE $where ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// 订单详情
$orderDetail = null;
$orderItems = [];
if ($action === 'view' && $id > 0) {
    $stmt = $pdo->prepare('SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?');
    $stmt->execute([$id]);
    $orderDetail = $stmt->fetch();

    if ($orderDetail) {
        $stmt = $pdo->prepare('SELECT oi.*, f.name FROM order_items oi JOIN flowers f ON oi.flower_id = f.id WHERE oi.order_id = ?');
        $stmt->execute([$id]);
        $orderItems = $stmt->fetchAll();

        // 配送信息
        $stmt = $pdo->prepare('SELECT * FROM delivery WHERE order_id = ?');
        $stmt->execute([$id]);
        $orderDelivery = $stmt->fetch();
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>订单管理 — 后台</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/flower-system/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-speedometer2"></i> 后台管理</a>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">仪表盘</a></li>
                <li class="nav-item"><a class="nav-link" href="categories.php">分类管理</a></li>
                <li class="nav-item"><a class="nav-link" href="flowers.php">鲜花管理</a></li>
                <li class="nav-item"><a class="nav-link active" href="orders.php">订单管理</a></li>
                <li class="nav-item"><a class="nav-link" href="delivery.php">配送管理</a></li>
                <li class="nav-item"><a class="nav-link" href="coupons.php">优惠券管理</a></li>
                <li class="nav-item"><a class="nav-link" href="bargains.php">砍价管理</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php">用户管理</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="/flower-system/index.php" target="_blank">前台</a></li>
                <li class="nav-item"><a class="nav-link" href="/flower-system/modules/user/logout.php">退出</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid mt-3">
    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show"><?= h($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($orderDetail): ?>
    <!-- 订单详情视图 -->
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header d-flex justify-content-between">
                    <strong>订单号：<?= h($orderDetail['order_no']) ?></strong>
                    <?= orderStatusLabel($orderDetail['status']) ?>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong>下单用户：</strong><?= h($orderDetail['username']) ?></p>
                            <p><strong>下单时间：</strong><?= h($orderDetail['created_at']) ?></p>
                            <p><strong>金额：</strong><span class="text-danger fw-bold fs-5">¥<?= number_format($orderDetail['total_amount'], 2) ?></span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>收花人：</strong><?= h($orderDetail['receiver_name']) ?></p>
                            <p><strong>电话：</strong><?= h($orderDetail['receiver_phone']) ?></p>
                            <p><strong>地址：</strong><?= h($orderDetail['delivery_address']) ?></p>
                            <p><strong>配送日期：</strong><?= h($orderDetail['delivery_date']) ?> <?= h($orderDetail['delivery_time']) ?></p>
                            <?php if ($orderDetail['note']): ?>
                            <p><strong>留言：</strong><?= h($orderDetail['note']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <h6>商品明细</h6>
                    <table class="table table-bordered">
                        <thead><tr><th>鲜花</th><th>单价</th><th>数量</th><th>小计</th></tr></thead>
                        <tbody>
                            <?php foreach ($orderItems as $i): ?>
                            <tr><td><?= h($i['name']) ?></td><td>¥<?= number_format($i['price'], 2) ?></td><td><?= $i['quantity'] ?></td><td class="text-danger">¥<?= number_format($i['price'] * $i['quantity'], 2) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <!-- 修改状态 -->
            <div class="card shadow-sm mb-3">
                <div class="card-header"><strong>修改订单状态</strong></div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="update_status" value="1">
                        <select name="status" class="form-select mb-3">
                            <option value="pending" <?= $orderDetail['status'] === 'pending' ? 'selected' : '' ?>>待付款</option>
                            <option value="paid" <?= $orderDetail['status'] === 'paid' ? 'selected' : '' ?>>已付款</option>
                            <option value="shipped" <?= $orderDetail['status'] === 'shipped' ? 'selected' : '' ?>>配送中</option>
                            <option value="delivered" <?= $orderDetail['status'] === 'delivered' ? 'selected' : '' ?>>已送达</option>
                            <option value="cancelled" <?= $orderDetail['status'] === 'cancelled' ? 'selected' : '' ?>>已取消</option>
                        </select>
                        <button type="submit" class="btn btn-primary w-100">更新状态</button>
                    </form>
                </div>
            </div>

            <!-- 配送信息 -->
            <?php if (isset($orderDelivery)): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header"><strong>配送信息</strong></div>
                <div class="card-body">
                    <p><strong>配送状态：</strong><?= deliveryStatusLabel($orderDelivery['status']) ?></p>
                    <?php if ($orderDelivery['delivery_person']): ?>
                    <p><strong>配送员：</strong><?= h($orderDelivery['delivery_person']) ?></p>
                    <p><strong>电话：</strong><?= h($orderDelivery['delivery_phone']) ?></p>
                    <?php endif; ?>
                    <?php if ($orderDelivery['estimated_time']): ?>
                    <p><strong>预计送达：</strong><?= h($orderDelivery['estimated_time']) ?></p>
                    <?php endif; ?>
                    <?php if ($orderDelivery['actual_time']): ?>
                    <p><strong>实际签收：</strong><?= h($orderDelivery['actual_time']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <a href="orders.php" class="btn btn-outline-secondary w-100">返回订单列表</a>
        </div>
    </div>

    <?php else: ?>
    <!-- 订单列表 -->
    <div class="d-flex justify-content-between mb-3 flex-wrap">
        <div class="btn-group btn-group-sm">
            <a href="orders.php" class="btn <?= $statusFilter === '' ? 'btn-success' : 'btn-outline-success' ?>">全部</a>
            <a href="orders.php?status=pending" class="btn <?= $statusFilter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">待付款</a>
            <a href="orders.php?status=paid" class="btn <?= $statusFilter === 'paid' ? 'btn-info' : 'btn-outline-info' ?>">已付款</a>
            <a href="orders.php?status=shipped" class="btn <?= $statusFilter === 'shipped' ? 'btn-primary' : 'btn-outline-primary' ?>">配送中</a>
            <a href="orders.php?status=delivered" class="btn <?= $statusFilter === 'delivered' ? 'btn-success' : 'btn-outline-success' ?>">已送达</a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-hover table-striped mb-0">
                <thead><tr><th>订单号</th><th>用户</th><th>收花人</th><th>金额</th><th>配送日期</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><small><?= h($o['order_no']) ?></small></td>
                        <td><?= h($o['username']) ?></td>
                        <td><?= h($o['receiver_name']) ?></td>
                        <td>¥<?= number_format($o['total_amount'], 2) ?></td>
                        <td><?= h($o['delivery_date']) ?></td>
                        <td><?= orderStatusLabel($o['status']) ?></td>
                        <td><small><?= h($o['created_at']) ?></small></td>
                        <td><a href="?action=view&id=<?= $o['id'] ?>" class="btn btn-outline-success btn-sm">详情</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <ul class="pagination pagination-sm mb-0 justify-content-center">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&status=<?= $statusFilter ?>"><?= $i ?></a></li>
                <?php endfor; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
