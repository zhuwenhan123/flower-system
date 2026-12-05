<?php
/**
 * 后台 — 砍价活动管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$msg = $msgType = '';

// 处理表单
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flowerId    = (int)($_POST['flower_id'] ?? 0);
    $title       = trim($_POST['title'] ?? '');
    $originalPrice = (float)($_POST['original_price'] ?? 0);
    $minPrice    = (float)($_POST['min_price'] ?? 0);
    $maxCut      = (float)($_POST['max_cut'] ?? 10);
    $minCut      = (float)($_POST['min_cut'] ?? 1);
    $helperLimit = (int)($_POST['helper_limit'] ?? 20);
    $startDate   = $_POST['start_date'] ?? '';
    $endDate     = $_POST['end_date'] ?? '';
    $status      = $_POST['status'] ?? 'on';

    if (isset($_POST['add'])) {
        $stmt = $pdo->prepare('INSERT INTO bargains (flower_id, title, original_price, min_price, max_cut, min_cut, helper_limit, start_date, end_date, status) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$flowerId, $title, $originalPrice, $minPrice, $maxCut, $minCut, $helperLimit, $startDate, $endDate, $status]);
        $msg = '砍价活动添加成功'; $msgType = 'success';
    } elseif (isset($_POST['edit']) && $id > 0) {
        $stmt = $pdo->prepare('UPDATE bargains SET flower_id=?, title=?, original_price=?, min_price=?, max_cut=?, min_cut=?, helper_limit=?, start_date=?, end_date=?, status=? WHERE id=?');
        $stmt->execute([$flowerId, $title, $originalPrice, $minPrice, $maxCut, $minCut, $helperLimit, $startDate, $endDate, $status, $id]);
        $msg = '砍价活动更新成功'; $msgType = 'success';
    }
}

// 删除
if ($action === 'delete' && $id > 0) {
    $pdo->prepare('DELETE FROM bargain_helpers WHERE bargain_order_id IN (SELECT id FROM bargain_orders WHERE bargain_id = ?)')->execute([$id]);
    $pdo->prepare('DELETE FROM bargain_orders WHERE bargain_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM bargains WHERE id = ?')->execute([$id]);
    $msg = '砍价活动已删除'; $msgType = 'success';
    $action = 'list';
}

// 编辑
$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM bargains WHERE id = ?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
}

$bargains = $pdo->query('SELECT b.*, f.name AS flower_name FROM bargains b JOIN flowers f ON b.flower_id = f.id ORDER BY b.id DESC')->fetchAll();
$flowers = $pdo->query("SELECT id, name FROM flowers WHERE status = 'on' ORDER BY id")->fetchAll();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>砍价管理 — 后台</title>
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
                <li class="nav-item"><a class="nav-link" href="coupons.php">优惠券管理</a></li>
                <li class="nav-item"><a class="nav-link active" href="bargains.php">砍价管理</a></li>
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
        <div class="col-md-4">
            <button class="btn btn-danger mb-3" data-bs-toggle="collapse" data-bs-target="#bargainForm">
                <i class="bi bi-plus-circle"></i> <?= $editData ? '编辑活动' : '创建砍价活动' ?>
            </button>
            <?php if ($editData): ?>
            <a href="bargains.php" class="btn btn-outline-secondary mb-3">取消</a>
            <?php endif; ?>

            <div class="collapse <?= $editData ? 'show' : '' ?>" id="bargainForm">
                <div class="card shadow-sm">
                    <div class="card-header"><strong><?= $editData ? '编辑活动' : '创建砍价活动' ?></strong></div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="<?= $editData ? 'edit' : 'add' ?>" value="1">
                            <div class="mb-3">
                                <label class="form-label">活动名称</label>
                                <input type="text" name="title" class="form-control" value="<?= h($editData['title'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">关联鲜花</label>
                                <select name="flower_id" class="form-select" required>
                                    <?php foreach ($flowers as $f): ?>
                                    <option value="<?= $f['id'] ?>" <?= ($editData['flower_id'] ?? '') == $f['id'] ? 'selected' : '' ?>><?= h($f['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="form-label">原价</label>
                                    <input type="number" name="original_price" class="form-control" step="0.01" value="<?= $editData['original_price'] ?? '' ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">底价</label>
                                    <input type="number" name="min_price" class="form-control" step="0.01" value="<?= $editData['min_price'] ?? '' ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="form-label">单次最低砍</label>
                                    <input type="number" name="min_cut" class="form-control" step="0.01" value="<?= $editData['min_cut'] ?? 1 ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">单次最高砍</label>
                                    <input type="number" name="max_cut" class="form-control" step="0.01" value="<?= $editData['max_cut'] ?? 10 ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">帮砍人数上限</label>
                                <input type="number" name="helper_limit" class="form-control" value="<?= $editData['helper_limit'] ?? 20 ?>">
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
                            <div class="mb-3">
                                <label class="form-label">状态</label>
                                <select name="status" class="form-select">
                                    <option value="on" <?= ($editData['status'] ?? '') === 'on' ? 'selected' : '' ?>>启用</option>
                                    <option value="off" <?= ($editData['status'] ?? '') === 'off' ? 'selected' : '' ?>>停用</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-danger w-100"><?= $editData ? '保存修改' : '创建活动' ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header"><strong>砍价活动列表</strong></div>
                <div class="card-body p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead><tr><th>ID</th><th>活动名称</th><th>鲜花</th><th>原价→底价</th><th>砍价范围</th><th>有效期</th><th>状态</th><th>操作</th></tr></thead>
                        <tbody>
                            <?php foreach ($bargains as $b): ?>
                            <tr>
                                <td><?= $b['id'] ?></td>
                                <td><?= h($b['title']) ?></td>
                                <td><small><?= h($b['flower_name']) ?></small></td>
                                <td class="text-danger">¥<?= number_format($b['original_price'], 0) ?> → ¥<?= number_format($b['min_price'], 0) ?></td>
                                <td><small>¥<?= number_format($b['min_cut'], 0) ?>~¥<?= number_format($b['max_cut'], 0) ?> ×<?= $b['helper_limit'] ?></small></td>
                                <td><small><?= $b['start_date'] ?>~<br><?= $b['end_date'] ?></small></td>
                                <td><?= $b['status'] === 'on' ? '<span class="badge bg-success">启用</span>' : '<span class="badge bg-secondary">停用</span>' ?></td>
                                <td>
                                    <a href="?action=edit&id=<?= $b['id'] ?>" class="btn btn-outline-primary btn-sm">编辑</a>
                                    <a href="?action=delete&id=<?= $b['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('确定删除？')">删除</a>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
