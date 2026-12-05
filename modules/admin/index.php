<?php
/**
 * 后台管理中心 — 四大业务模块统一管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$today = date('Y-m-d');

// ===== 全局统计 =====
$globalStats = [
    'orders_total'  => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'orders_today'  => $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    'orders_pending'=> $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'revenue_total' => $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status IN('paid','shipped','delivered')")->fetchColumn(),
    'revenue_today' => $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
    'users_total'   => $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
];

// ===== 鲜花商城统计 =====
$flowerStats = [
    'on_sale'    => $pdo->query("SELECT COUNT(*) FROM flowers WHERE status='on'")->fetchColumn(),
    'off_sale'   => $pdo->query("SELECT COUNT(*) FROM flowers WHERE status='off'")->fetchColumn(),
    'categories' => $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'total_stock'=> $pdo->query('SELECT COALESCE(SUM(stock),0) FROM flowers WHERE status="on"')->fetchColumn(),
];
$topFlowers = $pdo->query('SELECT id, name, price, sales, stock FROM flowers WHERE status="on" ORDER BY sales DESC LIMIT 4')->fetchAll();

// ===== 订单配送统计 =====
$orderStats = [
    'paid'      => $pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid'")->fetchColumn(),
    'shipped'   => $pdo->query("SELECT COUNT(*) FROM orders WHERE status='shipped'")->fetchColumn(),
    'delivered' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status='delivered'")->fetchColumn(),
    'cancelled' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status='cancelled'")->fetchColumn(),
    'delivery_pending' => $pdo->query("SELECT COUNT(*) FROM delivery WHERE status='pending'")->fetchColumn(),
    'delivery_transit' => $pdo->query("SELECT COUNT(*) FROM delivery WHERE status='in_transit'")->fetchColumn(),
];
$recentOrders = $pdo->query('SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 5')->fetchAll();

// ===== 优惠券统计 =====
$couponStats = [
    'active'      => $pdo->query("SELECT COUNT(*) FROM coupons WHERE status='on' AND start_date<='$today' AND end_date>='$today'")->fetchColumn(),
    'total_used'  => $pdo->query('SELECT COALESCE(SUM(used_count),0) FROM coupons')->fetchColumn(),
    'user_holding'=> $pdo->query("SELECT COUNT(*) FROM user_coupons WHERE status='unused'")->fetchColumn(),
    'total_issued'=> $pdo->query('SELECT COALESCE(SUM(total_count),0) FROM coupons')->fetchColumn(),
];
$activeCoupons = $pdo->query("SELECT * FROM coupons WHERE status='on' AND start_date<='$today' AND end_date>='$today' LIMIT 4")->fetchAll();

// ===== 砍价统计 =====
$bargainStats = [
    'active'     => $pdo->query("SELECT COUNT(*) FROM bargains WHERE status='on' AND start_date<='$today' AND end_date>='$today'")->fetchColumn(),
    'bargaining' => $pdo->query("SELECT COUNT(*) FROM bargain_orders WHERE status='bargaining'")->fetchColumn(),
    'done'       => $pdo->query("SELECT COUNT(*) FROM bargain_orders WHERE status='done'")->fetchColumn(),
    'helpers'    => $pdo->query('SELECT COUNT(*) FROM bargain_helpers')->fetchColumn(),
];
$activeBargains = $pdo->query("SELECT b.*, f.name AS flower_name FROM bargains b JOIN flowers f ON b.flower_id=f.id WHERE b.status='on' AND b.start_date<='$today' AND b.end_date>='$today' LIMIT 4")->fetchAll();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台管理中心 — 花语鲜花</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/flower-system/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-speedometer2"></i> 后台管理中心</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="index.php"><i class="bi bi-grid-fill"></i> 总览</a></li>
                <li class="nav-item"><a class="nav-link" href="categories.php">分类管理</a></li>
                <li class="nav-item"><a class="nav-link" href="flowers.php">鲜花管理</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php">订单管理</a></li>
                <li class="nav-item"><a class="nav-link" href="delivery.php">配送管理</a></li>
                <li class="nav-item"><a class="nav-link" href="coupons.php">优惠券管理</a></li>
                <li class="nav-item"><a class="nav-link" href="bargains.php">砍价管理</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php">用户管理</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="/flower-system/index.php" target="_blank"><i class="bi bi-box-arrow-up-right"></i> 前台</a></li>
                <li class="nav-item"><a class="nav-link" href="/flower-system/modules/user/logout.php"><i class="bi bi-box-arrow-right"></i> 退出</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 mt-4">

    <!-- 顶部全局统计 -->
    <div class="row g-3 mb-4">
        <div class="col-xl-2 col-md-4 col-6">
            <div class="stat-mini-card bg-white rounded-4 p-3 text-center shadow-sm h-100">
                <div class="stat-icon-sm bg-danger bg-opacity-10 text-danger mx-auto mb-2">📊</div>
                <h3 class="fw-bold mb-0"><?= $globalStats['orders_total'] ?></h3>
                <small class="text-muted">总订单 <span class="text-danger">+<?= $globalStats['orders_today'] ?></span></small>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="stat-mini-card bg-white rounded-4 p-3 text-center shadow-sm h-100">
                <div class="stat-icon-sm bg-success bg-opacity-10 text-success mx-auto mb-2">💰</div>
                <h3 class="fw-bold mb-0">¥<?= number_format($globalStats['revenue_total']/10000,1) ?>万</h3>
                <small class="text-muted">总营收</small>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="stat-mini-card bg-white rounded-4 p-3 text-center shadow-sm h-100">
                <div class="stat-icon-sm bg-info bg-opacity-10 text-info mx-auto mb-2">👥</div>
                <h3 class="fw-bold mb-0"><?= $globalStats['users_total'] ?></h3>
                <small class="text-muted">注册用户</small>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="stat-mini-card bg-white rounded-4 p-3 text-center shadow-sm h-100">
                <div class="stat-icon-sm bg-warning bg-opacity-10 text-warning mx-auto mb-2">⏳</div>
                <h3 class="fw-bold mb-0"><?= $globalStats['orders_pending'] ?></h3>
                <small class="text-muted">待处理订单</small>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="stat-mini-card bg-white rounded-4 p-3 text-center shadow-sm h-100">
                <div class="stat-icon-sm bg-primary bg-opacity-10 text-primary mx-auto mb-2">📦</div>
                <h3 class="fw-bold mb-0"><?= $orderStats['shipped'] ?></h3>
                <small class="text-muted">配送中</small>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="stat-mini-card bg-white rounded-4 p-3 text-center shadow-sm h-100">
                <div class="stat-icon-sm text-secondary mx-auto mb-2" style="background:rgba(0,0,0,0.04);">💵</div>
                <h3 class="fw-bold mb-0">¥<?= number_format($globalStats['revenue_today']) ?></h3>
                <small class="text-muted">今日营收</small>
            </div>
        </div>
    </div>

    <!-- 四大业务模块 -->
    <div class="row g-4">

        <!-- 1️⃣ 鲜花商城 -->
        <div class="col-xl-6">
            <div class="card shadow-sm h-100" style="border-left: 5px solid #2d6a4f;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><span class="text-success">💐</span> 鲜花商城</h5>
                    <div>
                        <a href="flowers.php" class="btn btn-success btn-sm rounded-pill">管理鲜花</a>
                        <a href="categories.php" class="btn btn-outline-success btn-sm rounded-pill">管理分类</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-success mb-0"><?= $flowerStats['on_sale'] ?></h4><small class="text-muted">在售</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-secondary mb-0"><?= $flowerStats['off_sale'] ?></h4><small class="text-muted">下架</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-info mb-0"><?= $flowerStats['categories'] ?></h4><small class="text-muted">分类</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-warning mb-0"><?= $flowerStats['total_stock'] ?></h4><small class="text-muted">库存</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-2 fw-bold">🔥 热销排行</p>
                    <?php foreach ($topFlowers as $idx => $f): ?>
                    <div class="d-flex align-items-center mb-2 gap-2">
                        <span class="badge <?= $idx<3 ? 'bg-danger' : 'bg-secondary' ?> rounded-pill" style="min-width:24px;"><?= $idx+1 ?></span>
                        <span class="flex-grow-1 small text-truncate"><?= h($f['name']) ?></span>
                        <span class="text-danger fw-bold small">¥<?= number_format($f['price']) ?></span>
                        <span class="text-muted" style="font-size:0.7rem;">售<?= $f['sales'] ?> | 存<?= $f['stock'] ?></span>
                        <a href="flowers.php?action=edit&id=<?= $f['id'] ?>" class="btn btn-outline-secondary btn-sm rounded-pill" style="font-size:0.7rem;">编辑</a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- 2️⃣ 订单追踪 -->
        <div class="col-xl-6">
            <div class="card shadow-sm h-100" style="border-left: 5px solid #3b82f6;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><span class="text-primary">📋</span> 订单追踪</h5>
                    <div>
                        <a href="orders.php" class="btn btn-primary btn-sm rounded-pill">订单管理</a>
                        <a href="delivery.php" class="btn btn-outline-primary btn-sm rounded-pill">配送管理</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-warning mb-0"><?= $orderStats['paid'] ?></h4><small class="text-muted">已付款</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-primary mb-0"><?= $orderStats['shipped'] ?></h4><small class="text-muted">配送中</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-success mb-0"><?= $orderStats['delivered'] ?></h4><small class="text-muted">已送达</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-secondary mb-0"><?= $orderStats['cancelled'] ?></h4><small class="text-muted">已取消</small>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6 text-center">
                            <span class="badge bg-warning text-dark"><?= $orderStats['delivery_pending'] ?> 待拣货</span>
                        </div>
                        <div class="col-6 text-center">
                            <span class="badge bg-primary"><?= $orderStats['delivery_transit'] ?> 配送中</span>
                        </div>
                    </div>
                    <p class="text-muted small mb-2 fw-bold">🕐 最新订单</p>
                    <div class="table-responsive">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>订单号</th><th>用户</th><th>金额</th><th>状态</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentOrders as $o): ?>
                                <tr>
                                    <td><a href="orders.php?action=view&id=<?= $o['id'] ?>" class="text-decoration-none"><?= h(substr($o['order_no'], -8)) ?></a></td>
                                    <td><?= h($o['username']) ?></td>
                                    <td>¥<?= number_format($o['total_amount'],2) ?></td>
                                    <td><?= orderStatusLabel($o['status']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3️⃣ 领券中心 -->
        <div class="col-xl-6">
            <div class="card shadow-sm h-100" style="border-left: 5px solid #f59e0b;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><span class="text-warning">🎫</span> 领券中心</h5>
                    <a href="coupons.php" class="btn btn-warning btn-sm rounded-pill text-dark">管理优惠券</a>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-success mb-0"><?= $couponStats['active'] ?></h4><small class="text-muted">进行中</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-info mb-0"><?= $couponStats['user_holding'] ?></h4><small class="text-muted">待使用</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-primary mb-0"><?= $couponStats['total_used'] ?></h4><small class="text-muted">已领取</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-secondary mb-0"><?= $couponStats['total_issued'] ?></h4><small class="text-muted">总发行</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-2 fw-bold">🎟️ 进行中的优惠券</p>
                    <?php if (empty($activeCoupons)): ?>
                    <p class="text-muted text-center py-2 mb-0">暂无进行中的优惠券</p>
                    <?php else: ?>
                    <?php foreach ($activeCoupons as $c): ?>
                    <div class="d-flex align-items-center mb-2 gap-2 p-2 bg-light rounded-3">
                        <span class="badge <?= $c['type']==='fixed'?'bg-danger':'bg-info' ?>"><?= $c['type']==='fixed'?'减':'折' ?></span>
                        <span class="flex-grow-1 small text-truncate"><?= h($c['title']) ?></span>
                        <span class="text-muted" style="font-size:0.7rem;">已领<?= $c['used_count'] ?>/<?= $c['total_count'] ?></span>
                        <a href="coupons.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-outline-secondary btn-sm rounded-pill" style="font-size:0.7rem;">编辑</a>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 4️⃣ 砍价专区 -->
        <div class="col-xl-6">
            <div class="card shadow-sm h-100" style="border-left: 5px solid #e63946;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><span class="text-danger">🪓</span> 砍价专区</h5>
                    <a href="bargains.php" class="btn btn-danger btn-sm rounded-pill">管理砍价</a>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-success mb-0"><?= $bargainStats['active'] ?></h4><small class="text-muted">进行中</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-warning mb-0"><?= $bargainStats['bargaining'] ?></h4><small class="text-muted">砍价中</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-info mb-0"><?= $bargainStats['done'] ?></h4><small class="text-muted">已完成</small>
                        </div>
                        <div class="col-3 text-center">
                            <h4 class="fw-bold text-primary mb-0"><?= $bargainStats['helpers'] ?></h4><small class="text-muted">帮砍人次</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-2 fw-bold">🔪 进行中的砍价活动</p>
                    <?php if (empty($activeBargains)): ?>
                    <p class="text-muted text-center py-2 mb-0">暂无进行中的砍价活动</p>
                    <?php else: ?>
                    <?php foreach ($activeBargains as $b): ?>
                    <div class="d-flex align-items-center mb-2 gap-2 p-2 bg-light rounded-3">
                        <span class="badge bg-danger rounded-pill">砍</span>
                        <span class="flex-grow-1 small text-truncate"><?= h($b['title']) ?></span>
                        <span class="text-muted" style="font-size:0.7rem;">¥<?= $b['original_price'] ?>→¥<?= $b['min_price'] ?></span>
                        <a href="bargains.php?action=edit&id=<?= $b['id'] ?>" class="btn btn-outline-danger btn-sm rounded-pill" style="font-size:0.7rem;">编辑</a>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
