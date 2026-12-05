<?php
/**
 * 砍价成功 → 下单购买（对接现有下单逻辑）
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$orderId = (int)($_GET['order_id'] ?? 0);
$userId = $_SESSION['user_id'];
$user = currentUser();
$pdo = getDB();

// 获取砍价订单
$stmt = $pdo->prepare('SELECT bo.*, b.flower_id, b.title, f.name AS flower_name, f.price AS flower_price
    FROM bargain_orders bo JOIN bargains b ON bo.bargain_id = b.id
    JOIN flowers f ON b.flower_id = f.id
    WHERE bo.id = ? AND bo.user_id = ? AND bo.status = "done"');
$stmt->execute([$orderId, $userId]);
$bargainOrder = $stmt->fetch();

if (!$bargainOrder) {
    setMessage('error', '砍价订单不存在或未完成');
    redirect('/flower-system/modules/bargain/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiverName = trim($_POST['receiver_name'] ?? '');
    $receiverPhone = trim($_POST['receiver_phone'] ?? '');
    $deliveryAddress = trim($_POST['delivery_address'] ?? '');
    $deliveryDate = $_POST['delivery_date'] ?? '';
    $deliveryTime = $_POST['delivery_time'] ?? '';
    $note = trim($_POST['note'] ?? '');

    $errors = [];
    if ($receiverName === '') $errors[] = '请填写收花人姓名';
    if ($receiverPhone === '') $errors[] = '请填写收花人电话';
    if ($deliveryAddress === '') $errors[] = '请填写配送地址';
    if ($deliveryDate === '') $errors[] = '请选择配送日期';
    if ($deliveryTime === '') $errors[] = '请选择配送时段';
    if ($deliveryDate && $deliveryDate < date('Y-m-d')) $errors[] = '配送日期不能早于今天';

    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    } else {
        $pdo->beginTransaction();
        try {
            $orderNo = generateOrderNo();
            $price = $bargainOrder['current_price'];

            // 创建订单
            $stmt = $pdo->prepare('INSERT INTO orders (order_no, user_id, total_amount, discount_amount, status, receiver_name, receiver_phone, delivery_address, delivery_date, delivery_time, note) VALUES (?, ?, ?, ?, "pending", ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$orderNo, $userId, $price, 0, $receiverName, $receiverPhone, $deliveryAddress, $deliveryDate, $deliveryTime, $note]);
            $newOrderId = $pdo->lastInsertId();

            // 创建订单明细
            $stmt = $pdo->prepare('INSERT INTO order_items (order_id, flower_id, quantity, price) VALUES (?, ?, 1, ?)');
            $stmt->execute([$newOrderId, $bargainOrder['flower_id'], $price]);

            // 扣库存 + 增销量
            $stmt = $pdo->prepare('UPDATE flowers SET stock = stock - 1, sales = sales + 1 WHERE id = ?');
            $stmt->execute([$bargainOrder['flower_id']]);

            // 创建配送记录
            $estimatedTime = calcEstimatedTime($deliveryDate, $deliveryTime);
            $stmt = $pdo->prepare('INSERT INTO delivery (order_id, estimated_time) VALUES (?, ?)');
            $stmt->execute([$newOrderId, $estimatedTime]);

            // 删除砍价订单
            $stmt = $pdo->prepare('DELETE FROM bargain_helpers WHERE bargain_order_id = ?');
            $stmt->execute([$orderId]);
            $stmt = $pdo->prepare('DELETE FROM bargain_orders WHERE id = ?');
            $stmt->execute([$orderId]);

            $pdo->commit();
            setMessage('success', "砍价下单成功！订单编号：{$orderNo}，成交价 ¥{$price}");
            redirect('/flower-system/modules/order/detail.php?id=' . $newOrderId);

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = '下单失败，请重试';
        }
    }
}
?>

<div class="container">
    <h4 class="mb-4">🪓 砍价成功！确认下单</h4>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-5">
            <div class="card shadow-sm mb-4 border-success">
                <div class="card-header bg-success text-white"><strong>砍价结果</strong></div>
                <div class="card-body text-center">
                    <h5><?= h($bargainOrder['flower_name']) ?></h5>
                    <p class="text-muted"><?= h($bargainOrder['title']) ?></p>
                    <div class="my-3">
                        <span class="text-muted text-decoration-line-through fs-5">原价 ¥<?= number_format($bargainOrder['flower_price'], 2) ?></span>
                        <br>
                        <span class="text-danger fw-bold" style="font-size: 2.5rem;">成交价 ¥<?= number_format($bargainOrder['current_price'], 2) ?></span>
                    </div>
                    <p class="text-success fw-bold">🎉 已砍掉 ¥<?= number_format($bargainOrder['flower_price'] - $bargainOrder['current_price'], 2) ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header fw-bold">配送信息</div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">收花人</label>
                            <input type="text" name="receiver_name" class="form-control" value="<?= h($user['real_name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">电话</label>
                            <input type="text" name="receiver_phone" class="form-control" value="<?= h($user['phone']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">配送地址</label>
                            <textarea name="delivery_address" class="form-control" rows="2" required><?= h($user['address']) ?></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label">配送日期</label>
                                <input type="date" name="delivery_date" class="form-control" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">配送时段</label>
                                <select name="delivery_time" class="form-select" required>
                                    <option value="08:00-10:00">早间 8:00-10:00</option>
                                    <option value="10:00-12:00">上午 10:00-12:00</option>
                                    <option value="12:00-14:00">午间 12:00-14:00</option>
                                    <option value="14:00-16:00">下午 14:00-16:00</option>
                                    <option value="16:00-18:00">傍晚 16:00-18:00</option>
                                    <option value="18:00-20:00">晚间 18:00-20:00</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">贺卡留言</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="写下你想对TA说的话..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger btn-lg w-100">
                            <i class="bi bi-bag-check"></i> 确认下单 ¥<?= number_format($bargainOrder['current_price'], 2) ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
