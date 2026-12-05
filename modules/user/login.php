<?php
/**
 * 用户登录
 */
require_once __DIR__ . '/../../includes/header.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = '请填写所有字段';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $redirect = $_GET['redirect'] ?? '/flower-system/index.php';
            redirect($redirect);
        } else {
            $error = '用户名或密码错误';
        }
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4"><i class="bi bi-person-check"></i> 用户登录</h3>

                    <?php if ($error): ?>
                    <div class="alert alert-danger"><?= h($error) ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">用户名</label>
                            <input type="text" name="username" class="form-control"
                                   value="<?= h($_POST['username'] ?? '') ?>" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">密码</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">登 录</button>
                    </form>
                    <p class="text-center mt-3 mb-0">
                        还没有账号？<a href="/flower-system/modules/user/register.php">立即注册</a>
                    </p>
                    <p class="text-center mt-2">
                        <a href="/flower-system/modules/admin/login.php" class="text-muted small">管理员入口</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
