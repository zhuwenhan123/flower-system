<?php
/**
 * 后台 — 配送管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$msg = $msgType = '';

// 更新配送信息
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_delivery'])) {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $person = trim($_POST['delivery_person'] ?? '');
    $phone = trim($_POST['delivery_phone'] ?? '');
    $status = $_POST['delivery_status'] ?? 'pending';
    $estimated = $_POST['estimated_time'] ?? null;
    $remark = trim($_POST['remark'] ?? '');

    $stmt = $pdo->prepare('UPDATE delivery SET delivery_person=?, delivery_phone=?, status=?, estimated_time=?, remark=? WHERE order_id=?');
    $stmt->execute([$person, $phone, $status, $estimated ?: null, $remark, $orderId]);

    // 同步订单状态
    if ($status === 'in_transit') {
        $pdo->prepare("UPDATE orders SET status = 'shipped' WHERE id = ?")->execute([$orderId]);
    } elseif ($status === 'delivered') {
        $pdo->prepare("UPDATE delivery SET actual_time = NOW() WHERE order_id = ?")->execute([$orderId]);
        $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE id = ?")->execute([$orderId]);
    }
    $msg = '配送信息已更新'; $msgType = 'success';
}

// 列表
$statusFilter = $_GET['status'] ?? '';
$where = '1=1';
$params = [];
if ($statusFilter !== '') {
    $where .= ' AND d.status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare("SELECT d.*, o.order_no, o.receiver_name, o.receiver_phone, o.delivery_address, o.delivery_date, o.delivery_time, o.status AS order_status, u.username
    FROM delivery d JOIN orders o ON d.order_id = o.id JOIN users u ON o.user_id = u.id
    WHERE $where ORDER BY o.delivery_date DESC, o.id DESC");
$stmt->execute($params);
$deliveries = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>配送管理 — 后台</title>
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
                <li class="nav-item"><a class="nav-link" href="orders.php">订单管理</a></li>
                <li class="nav-item"><a class="nav-link active" href="delivery.php">配送管理</a></li>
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

    <!-- 筛选 -->
    <div class="btn-group btn-group-sm mb-3">
        <a href="delivery.php" class="btn <?= $statusFilter === '' ? 'btn-success' : 'btn-outline-success' ?>">全部</a>
        <a href="delivery.php?status=pending" class="btn <?= $statusFilter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">待拣货</a>
        <a href="delivery.php?status=picking" class="btn <?= $statusFilter === 'picking' ? 'btn-info' : 'btn-outline-info' ?>">拣货中</a>
        <a href="delivery.php?status=in_transit" class="btn <?= $statusFilter === 'in_transit' ? 'btn-primary' : 'btn-outline-primary' ?>">配送中</a>
        <a href="delivery.php?status=delivered" class="btn <?= $statusFilter === 'delivered' ? 'btn-success' : 'btn-outline-success' ?>">已签收</a>
    </div>

    <div class="row">
        <?php foreach ($deliveries as $d): ?>
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card shadow-sm <?= $d['status'] === 'delivered' ? 'border-success' : ($d['status'] === 'in_transit' ? 'border-primary' : '') ?>">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted"><?= h($d['order_no']) ?></small>
                        <span class="ms-2"><?= deliveryStatusLabel($d['status']) ?></span>
                    </div>
                    <small class="text-muted"><?= h($d['delivery_date']) ?></small>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>收花人：</strong><?= h($d['receiver_name']) ?> (<?= h($d['receiver_phone']) ?>)</p>
                    <p class="mb-1"><strong>地址：</strong><small><?= h($d['delivery_address']) ?></small></p>
                    <p class="mb-1"><strong>时段：</strong><?= h($d['delivery_time']) ?></p>

                    <!-- 编辑表单 -->
                    <form method="post" class="mt-3 border-top pt-3">
                        <input type="hidden" name="update_delivery" value="1">
                        <input type="hidden" name="order_id" value="<?= $d['order_id'] ?>">
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="text" name="delivery_person" class="form-control form-control-sm" placeholder="配送员姓名" value="<?= h($d['delivery_person']) ?>">
                            </div>
                            <div class="col-6">
                                <input type="text" name="delivery_phone" class="form-control form-control-sm" placeholder="配送员电话" value="<?= h($d['delivery_phone']) ?>">
                            </div>
                            <div class="col-6">
                                <select name="delivery_status" class="form-select form-select-sm">
                                    <option value="pending" <?= $d['status'] === 'pending' ? 'selected' : '' ?>>待拣货</option>
                                    <option value="picking" <?= $d['status'] === 'picking' ? 'selected' : '' ?>>拣货中</option>
                                    <option value="in_transit" <?= $d['status'] === 'in_transit' ? 'selected' : '' ?>>配送中</option>
                                    <option value="delivered" <?= $d['status'] === 'delivered' ? 'selected' : '' ?>>已签收</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <input type="datetime-local" name="estimated_time" class="form-control form-control-sm" value="<?= $d['estimated_time'] ? date('Y-m-d\TH:i', strtotime($d['estimated_time'])) : '' ?>">
                            </div>
                            <div class="col-12">
                                <input type="text" name="remark" class="form-control form-control-sm" placeholder="备注" value="<?= h($d['remark']) ?>">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-success btn-sm w-100">更新配送信息</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($deliveries)): ?>
    <div class="text-center py-5 text-muted"><h4>暂无配送记录</h4></div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
