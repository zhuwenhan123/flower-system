<?php
/**
 * 后台 — 鲜花管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$msg = $msgType = '';

// 处理表单
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $status = $_POST['status'] ?? 'on';
    $image = 'default.jpg';

    // 图片上传
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploaded = uploadImage($_FILES['image']);
        if ($uploaded) $image = $uploaded;
    }

    if (isset($_POST['add'])) {
        $stmt = $pdo->prepare('INSERT INTO flowers (name, description, price, image, category_id, stock, status) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$name, $desc, $price, $image, $categoryId, $stock, $status]);
        $msg = '鲜花添加成功'; $msgType = 'success';
    } elseif (isset($_POST['edit']) && $id > 0) {
        if ($image === 'default.jpg') {
            $stmt = $pdo->prepare('UPDATE flowers SET name=?, description=?, price=?, category_id=?, stock=?, status=? WHERE id=?');
            $stmt->execute([$name, $desc, $price, $categoryId, $stock, $status, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE flowers SET name=?, description=?, price=?, image=?, category_id=?, stock=?, status=? WHERE id=?');
            $stmt->execute([$name, $desc, $price, $image, $categoryId, $stock, $status, $id]);
        }
        $msg = '鲜花更新成功'; $msgType = 'success';
    }
}

// 删除
if ($action === 'delete' && $id > 0) {
    $stmt = $pdo->prepare('DELETE FROM flowers WHERE id = ?');
    $stmt->execute([$id]);
    $msg = '鲜花已删除'; $msgType = 'success';
    $action = 'list';
}

// 编辑数据
$editData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM flowers WHERE id = ?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
}

// 列表查询
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$categoryFilter = $_GET['category_id'] ?? '';

$where = '1=1';
$params = [];
if ($categoryFilter !== '') {
    $where .= ' AND f.category_id = ?';
    $params[] = (int)$categoryFilter;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM flowers f WHERE $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $pdo->prepare("SELECT f.*, c.name AS category_name FROM flowers f JOIN categories c ON f.category_id = c.id WHERE $where ORDER BY f.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$flowers = $stmt->fetchAll();

$categories = getCategories();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>鲜花管理 — 后台</title>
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
                <li class="nav-item"><a class="nav-link active" href="flowers.php">鲜花管理</a></li>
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
    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show"><?= h($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12 mb-3">
            <button class="btn btn-success" data-bs-toggle="collapse" data-bs-target="#flowerForm">
                <i class="bi bi-plus-circle"></i> <?= $editData ? '编辑鲜花' : '添加鲜花' ?>
            </button>
            <?php if ($editData): ?>
            <a href="flowers.php" class="btn btn-outline-secondary">取消编辑</a>
            <?php endif; ?>
        </div>

        <!-- 表单 -->
        <div class="col-md-4 collapse <?= $editData ? 'show' : '' ?>" id="flowerForm">
            <div class="card shadow-sm mb-3">
                <div class="card-header"><strong><?= $editData ? '编辑鲜花' : '添加鲜花' ?></strong></div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="<?= $editData ? 'edit' : 'add' ?>" value="1">
                        <div class="mb-3">
                            <label class="form-label">鲜花名称</label>
                            <input type="text" name="name" class="form-control" value="<?= h($editData['name'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">分类</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">请选择</option>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= ($editData['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">价格 (元)</label>
                            <input type="number" name="price" class="form-control" step="0.01" value="<?= $editData['price'] ?? '' ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">库存</label>
                            <input type="number" name="stock" class="form-control" value="<?= $editData['stock'] ?? 100 ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">状态</label>
                            <select name="status" class="form-select">
                                <option value="on" <?= ($editData['status'] ?? '') === 'on' ? 'selected' : '' ?>>上架</option>
                                <option value="off" <?= ($editData['status'] ?? '') === 'off' ? 'selected' : '' ?>>下架</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">图片</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <?php if ($editData && $editData['image']): ?>
                            <small class="text-muted">当前图片: <?= h($editData['image']) ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">描述</label>
                            <textarea name="description" class="form-control" rows="3"><?= h($editData['description'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-success w-100"><?= $editData ? '保存修改' : '添加鲜花' ?></button>
                    </form>
                </div>
            </div>
        </div>

        <!-- 列表 -->
        <div class="<?= ($action === 'edit' || $editData) ? 'col-md-8' : 'col-12' ?>">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>鲜花列表 (<?= $total ?>)</strong>
                    <form method="get" class="d-flex">
                        <select name="category_id" class="form-select form-select-sm me-2" onchange="this.form.submit()">
                            <option value="">全部分类</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $categoryFilter == $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead><tr><th>ID</th><th>名称</th><th>分类</th><th>价格</th><th>库存</th><th>销量</th><th>状态</th><th>操作</th></tr></thead>
                        <tbody>
                            <?php foreach ($flowers as $f): ?>
                            <tr>
                                <td><?= $f['id'] ?></td>
                                <td><?= h($f['name']) ?></td>
                                <td><?= h($f['category_name']) ?></td>
                                <td>¥<?= number_format($f['price'], 2) ?></td>
                                <td><?= $f['stock'] ?></td>
                                <td><?= $f['sales'] ?></td>
                                <td><?= $f['status'] === 'on' ? '<span class="badge bg-success">上架</span>' : '<span class="badge bg-secondary">下架</span>' ?></td>
                                <td>
                                    <a href="?action=edit&id=<?= $f['id'] ?>" class="btn btn-outline-primary btn-sm">编辑</a>
                                    <a href="?action=delete&id=<?= $f['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('确定删除？')">删除</a>
                                </td>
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
                            <a class="page-link" href="?page=<?= $i ?>&category_id=<?= $categoryFilter ?>"><?= $i ?></a></li>
                        <?php endfor; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
