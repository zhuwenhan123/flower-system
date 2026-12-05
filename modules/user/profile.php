<?php
/**
 * 个人中心
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$pdo = getDB();
$user = currentUser();
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $realName = trim($_POST['real_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($newPassword !== '') {
        if (strlen($newPassword) < 6) {
            $error = '新密码至少6个字符';
        } else {
            $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('UPDATE users SET real_name=?, email=?, phone=?, address=?, password=? WHERE id=?');
            $stmt->execute([$realName, $email, $phone, $address, $hashed, $user['id']]);
            $success = '信息更新成功（含密码）';
        }
    }

    if (!isset($error)) {
        $stmt = $pdo->prepare('UPDATE users SET real_name=?, email=?, phone=?, address=? WHERE id=?');
        $stmt->execute([$realName, $email, $phone, $address, $user['id']]);
        $success = $success ?: '信息更新成功';
    }

    if ($success) {
        setMessage('success', $success);
        redirect('/flower-system/modules/user/profile.php');
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h3 class="mb-4"><i class="bi bi-person-circle"></i> 个人中心</h3>

            <div class="card shadow mb-4">
                <div class="card-header"><strong>基本信息</strong></div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= h($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">用户名</label>
                                <input class="form-control" value="<?= h($user['username']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">角色</label>
                                <input class="form-control" value="<?= $user['role'] === 'admin' ? '管理员' : '普通用户' ?>" disabled>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">真实姓名</label>
                                <input type="text" name="real_name" class="form-control"
                                       value="<?= h($_POST['real_name'] ?? $user['real_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">手机号</label>
                                <input type="text" name="phone" class="form-control"
                                       value="<?= h($_POST['phone'] ?? $user['phone']) ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">邮箱</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= h($_POST['email'] ?? $user['email']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">默认收货地址</label>
                            <textarea name="address" class="form-control" rows="2"><?= h($_POST['address'] ?? $user['address']) ?></textarea>
                        </div>
                        <hr>
                        <h6>修改密码（不修改请留空）</h6>
                        <div class="mb-3">
                            <input type="password" name="new_password" class="form-control" placeholder="输入新密码（至少6位）">
                        </div>
                        <button type="submit" class="btn btn-success">保存修改</button>
                    </form>
                </div>
            </div>

            <div class="card shadow">
                <div class="card-header"><strong>账号信息</strong></div>
                <div class="card-body">
                    <p class="mb-1">注册时间：<?= h($user['created_at']) ?></p>
                    <?php
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
                    $stmt->execute([$user['id']]);
                    $orderCount = $stmt->fetchColumn();
                    ?>
                    <p class="mb-0">累计订单：<?= $orderCount ?> 笔</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
