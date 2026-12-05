<?php
/**
 * 用户注册
 */
require_once __DIR__ . '/../../includes/header.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $realName = trim($_POST['real_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // 验证
    $errors = [];
    if (mb_strlen($username) < 3) $errors[] = '用户名至少3个字符';
    if (mb_strlen($password) < 6) $errors[] = '密码至少6个字符';
    if ($password !== $password2) $errors[] = '两次密码不一致';
    if ($realName === '') $errors[] = '请输入真实姓名';

    if (empty($errors)) {
        $pdo = getDB();
        // 检查用户名是否已存在
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = '用户名已被注册';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password, real_name, email, phone, address) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$username, $hashed, $realName, $email, $phone, $address]);

            setMessage('success', '注册成功！请登录');
            redirect('/flower-system/modules/user/login.php');
        }
    }
    $error = implode('<br>', $errors);
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4"><i class="bi bi-person-plus"></i> 用户注册</h3>

                    <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">用户名 <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control"
                                       value="<?= h($_POST['username'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">真实姓名 <span class="text-danger">*</span></label>
                                <input type="text" name="real_name" class="form-control"
                                       value="<?= h($_POST['real_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">密码 <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">确认密码 <span class="text-danger">*</span></label>
                                <input type="password" name="password2" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">邮箱</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= h($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">手机号</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?= h($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">收货地址</label>
                            <textarea name="address" class="form-control" rows="2"><?= h($_POST['address'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-success w-100">注 册</button>
                    </form>
                    <p class="text-center mt-3 mb-0">
                        已有账号？<a href="/flower-system/modules/user/login.php">立即登录</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
