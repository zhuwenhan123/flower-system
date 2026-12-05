<?php
/**
 * 后台 — 优惠券管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$msg = $msgType = '';

// 处理表单
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $code        = trim($_POST['code'] ?? '');
    $type        = $_POST['type'] ?? 'fixed';
    $value       = (float)($_POST['value'] ?? 0);
    $minAmount   = (float)($_POST['min_amount'] ?? 0);
    $maxDiscount = (float)($_POST['max_discount'] ?? 0);
    $totalCount  = (int)($_POST['total_count'] ?? 0);
    $startDate   = $_POST['start_date'] ?? '';
    $endDate     = $_POST['end_date'] ?? '';
    $status      = $_POST['status'] ?? 'on';

    if (isset($_POST['add'])) {
        $stmt = $pdo->prepare('INSERT INTO coupons (title, code, type, value, min_amount, max_discount, total_count, start_date, end_date, status) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$title, $code, $type, $value, $minAmount, $maxDiscount, $totalCount, $startDate, $endDate, $status]);
        $msg = '优惠券添加成功'; $msgType = 'success';
    } elseif (isset($_POST['edit']) && $id > 0) {
        $stmt = $pdo->prepare('UPDATE coupons SET title=?, code=?, type=?, value=?, min_amount=?, max_discount=?, total_count=?, start_date=?, end_date=?, status=? WHERE id=?');
        $stmt->execute([$title, $code, $type, $value, $minAmount, $maxDiscount, $totalCount, $startDate, $endDate, $status, $id]);
        $msg = '优惠券更新成功'; $msgType = 'success';
    }
}

// 删除
if ($action === 'delete' && $id > 0) {
    $pdo->prepare('DELETE FROM user_coupons WHERE coupon_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM coupons WHERE id = ?')->execute([$id]);
    $msg = '优惠券已删除'; $msgType = 'success';
    $action = 'list';
}

// 编辑
$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
}

$coupons = $pdo->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>优惠券管理 — 后台</title>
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
                <li class="nav-item"><a class="nav-link" href="delivery.php">配送管理</a></li>
                <li class="nav-item"><a class="nav-link active" href="coupons.php">优惠券管理</a></li>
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

    <div class="row">
        <!-- 表单 -->
        <div class="col-md-4">
            <button class="btn btn-success mb-3" data-bs-toggle="collapse" data-bs-target="#couponForm">
                <i class="bi bi-plus-circle"></i> <?= $editData ? '编辑优惠券' : '创建优惠券' ?>
            </button>
            <?php if ($editData): ?>
            <a href="coupons.php" class="btn btn-outline-secondary mb-3">取消</a>
            <?php endif; ?>

            <div class="collapse <?= $editData ? 'show' : '' ?>" id="couponForm">
                <div class="card shadow-sm">
                    <div class="card-header"><strong><?= $editData ? '编辑优惠券' : '创建优惠券' ?></strong></div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="<?= $editData ? 'edit' : 'add' ?>" value="1">
                            <div class="mb-3">
                                <label class="form-label">优惠券名称</label>
                                <input type="text" name="title" class="form-control" value="<?= h($editData['title'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">兑换码 <small class="text-muted">（留空=直接领取）</small></label>
                                <input type="text" name="code" class="form-control" value="<?= h($editData['code'] ?? '') ?>">
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="form-label">类型</label>
                                    <select name="type" class="form-select" id="couponType">
                                        <option value="fixed" <?= ($editData['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>满减券</option>
                                        <option value="percent" <?= ($editData['type'] ?? '') === 'percent' ? 'selected' : '' ?>>折扣券</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label" id="valueLabel">面值 (元)</label>
                                    <input type="number" name="value" class="form-control" step="0.01" value="<?= $editData['value'] ?? '' ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="form-label">最低消费 (元)</label>
                                    <input type="number" name="min_amount" class="form-control" step="0.01" value="<?= $editData['min_amount'] ?? 0 ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label" id="maxDiscountLabel">最高优惠 (折扣券用)</label>
                                    <input type="number" name="max_discount" class="form-control" step="0.01" value="<?= $editData['max_discount'] ?? 0 ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="form-label">发行量</label>
                                    <input type="number" name="total_count" class="form-control" value="<?= $editData['total_count'] ?? 100 ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">状态</label>
                                    <select name="status" class="form-select">
                                        <option value="on" <?= ($editData['status'] ?? '') === 'on' ? 'selected' : '' ?>>启用</option>
                                        <option value="off" <?= ($editData['status'] ?? '') === 'off' ? 'selected' : '' ?>>停用</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="form-label">开始日期</label>
                                    <input type="date" name="start_date" class="form-control" value="<?= $editData['start_date'] ?? date('Y-m-d') ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">结束日期</label>
                                    <input type="date" name="end_date" class="form-control" value="<?= $editData['end_date'] ?? '' ?>">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success w-100"><?= $editData ? '保存修改' : '创建优惠券' ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- 列表 -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header"><strong>优惠券列表</strong></div>
                <div class="card-body p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr><th>ID</th><th>名称</th><th>类型</th><th>优惠</th><th>条件</th><th>已用/总量</th><th>有效期</th><th>状态</th><th>操作</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($coupons as $c):
                                $typeLabel = $c['type'] === 'fixed' ? '满减' : '折扣';
                                $discountLabel = $c['type'] === 'fixed'
                                    ? '减¥' . number_format($c['value'], 0)
                                    : number_format($c['value'], 0) . '%';
                                if ($c['type'] === 'percent' && $c['max_discount'] > 0) {
                                    $discountLabel .= ' (上限¥' . number_format($c['max_discount'], 0) . ')';
                                }
                                $cond = $c['min_amount'] > 0 ? '满¥' . number_format($c['min_amount'], 0) : '无门槛';
                            ?>
                            <tr>
                                <td><?= $c['id'] ?></td>
                                <td><?= h($c['title']) ?><?= $c['code'] ? '<br><small class="text-muted">码: '.h($c['code']).'</small>' : '' ?></td>
                                <td><span class="badge <?= $c['type']==='fixed'?'bg-warning text-dark':'bg-info' ?>"><?= $typeLabel ?></span></td>
                                <td><strong class="text-danger"><?= $discountLabel ?></strong></td>
                                <td><?= $cond ?></td>
                                <td><?= $c['used_count'] ?>/<?= $c['total_count'] ?></td>
                                <td><small><?= $c['start_date'] ?> ~<br><?= $c['end_date'] ?></small></td>
                                <td><?= $c['status']==='on'?'<span class="badge bg-success">启用</span>':'<span class="badge bg-secondary">停用</span>' ?></td>
                                <td>
                                    <a href="?action=edit&id=<?= $c['id'] ?>" class="btn btn-outline-primary btn-sm">编辑</a>
                                    <a href="?action=delete&id=<?= $c['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('删除后用户已领的券也将清除，确定？')">删除</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// 切换类型时更新标签
document.getElementById('couponType').addEventListener('change', function() {
    var isPercent = this.value === 'percent';
    document.getElementById('valueLabel').textContent = isPercent ? '折扣率 (%)' : '面值 (元)';
    document.getElementById('maxDiscountLabel').textContent = isPercent ? '最高优惠上限 (元)' : '封顶金额 (满减用, 0=无)';
});
// 初始触发
window.addEventListener('DOMContentLoaded', function() {
    document.getElementById('couponType').dispatchEvent(new Event('change'));
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
