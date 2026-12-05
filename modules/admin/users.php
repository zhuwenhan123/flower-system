<?php
/**
 * 后台 — 用户管理
 */
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$pdo = getDB();
$msg = $msgType = '';

// 重置密码
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $userId = (int)($_POST['user_id'] ?? 0);
    $newPassword = $_POST['new_password'] ?? '';
    if (strlen($newPassword) >= 6) {
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ? AND role = "user"');
        $stmt->execute([$hashed, $userId]);
        $msg = '密码已重置'; $msgType = 'success';
    } else {
        $msg = '密码至少6位'; $msgType = 'danger';
    }
}

// 删除用户
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $userId = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "user"');
    $stmt->execute([$userId]);
    $msg = '用户已删除'; $msgType = 'success';
}

// 列表
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS order_count FROM users u WHERE u.role = 'user' ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute();
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户管理 — 后台</title>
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
                <li class="nav-item"><a class="nav-link" href="bargains.php">砍价管理</a></li>
                <li class="nav-item"><a class="nav-link active" href="users.php">用户管理</a></li>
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

    <div class="card shadow-sm">
        <div class="card-header"><strong>用户列表 (<?= $total ?>)</strong></div>
        <div class="card-body p-0">
            <table class="table table-hover table-striped mb-0">
                <thead><tr><th>ID</th><th>用户名</th><th>真实姓名</th><th>手机号</th><th>邮箱</th><th>地址</th><th>订单数</th><th>注册时间</th><th>操作</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= h($u['username']) ?></td>
                        <td><?= h($u['real_name']) ?></td>
                        <td><?= h($u['phone']) ?></td>
                        <td><small><?= h($u['email']) ?></small></td>
                        <td><small><?= h($u['address']) ?></small></td>
                        <td><?= $u['order_count'] ?></td>
                        <td><small><?= h($u['created_at']) ?></small></td>
                        <td>
                            <!-- 重置密码 -->
                            <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#resetPwd<?= $u['id'] ?>">重置密码</button>
                            <a href="?action=delete&id=<?= $u['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('确定删除该用户？其订单数据将保留')">删除</a>

                            <!-- 重置密码 Modal -->
                            <div class="modal fade" id="resetPwd<?= $u['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <form method="post">
                                            <div class="modal-header">
                                                <h6 class="modal-title">重置密码 — <?= h($u['username']) ?></h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="reset_password" value="1">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <input type="text" name="new_password" class="form-control" placeholder="输入新密码（至少6位）" required>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" class="btn btn-warning btn-sm">确认重置</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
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
                <li class="page-item <?= $i == $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
                <?php endfor; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
