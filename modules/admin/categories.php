<?php
/**
 * 后台 — 分类管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if (isset($_POST['add'])) {
        $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->execute([$name, $desc]);
        $msg = '分类添加成功';
    } elseif (isset($_POST['edit'])) {
        $stmt = $pdo->prepare('UPDATE categories SET name=?, description=? WHERE id=?');
        $stmt->execute([$name, $desc, $id]);
        $msg = '分类更新成功';
    }
    $msgType = 'success';
}

// 删除
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $msg = '分类已删除'; $msgType = 'success';
    } catch (Exception $e) {
        $msg = '删除失败：该分类下可能还有鲜花'; $msgType = 'danger';
    }
    $action = 'list';
}

// 编辑时获取数据
$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
}

$categories = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM flowers WHERE category_id = c.id) AS flower_count FROM categories c ORDER BY c.id')->fetchAll();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>分类管理 — 后台</title>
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
                <li class="nav-item"><a class="nav-link active" href="categories.php">分类管理</a></li>
                <li class="nav-item"><a class="nav-link" href="flowers.php">鲜花管理</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php">订单管理</a></li>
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
    <?php if (isset($msg)): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show"><?= h($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header"><strong><?= $editData ? '编辑分类' : '添加分类' ?></strong></div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="<?= $editData ? 'edit' : 'add' ?>" value="1">
                        <div class="mb-3">
                            <label class="form-label">分类名称</label>
                            <input type="text" name="name" class="form-control" value="<?= h($editData['name'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">分类描述</label>
                            <textarea name="description" class="form-control" rows="3"><?= h($editData['description'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-success"><?= $editData ? '保存修改' : '添加分类' ?></button>
                        <?php if ($editData): ?>
                        <a href="categories.php" class="btn btn-outline-secondary">取消</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header"><strong>分类列表</strong></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>ID</th><th>名称</th><th>描述</th><th>鲜花数量</th><th>操作</th></tr></thead>
                        <tbody>
                            <?php foreach ($categories as $c): ?>
                            <tr>
                                <td><?= $c['id'] ?></td>
                                <td><?= h($c['name']) ?></td>
                                <td><small><?= h($c['description']) ?></small></td>
                                <td><?= $c['flower_count'] ?></td>
                                <td>
                                    <a href="?action=edit&id=<?= $c['id'] ?>" class="btn btn-outline-primary btn-sm">编辑</a>
                                    <a href="?action=delete&id=<?= $c['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('删除分类将同时影响关联的鲜花，确定删除？')">删除</a>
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
