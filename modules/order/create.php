<?php
/**
 * 提交订单
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$pdo = getDB();
$userId = $_SESSION['user_id'];
$user = currentUser();

// 获取购物车
$stmt = $pdo->prepare('SELECT c.*, f.name, f.price, f.stock, f.status
                       FROM cart c JOIN flowers f ON c.flower_id = f.id
                       WHERE c.user_id = ?');
$stmt->execute([$userId]);
$items = $stmt->fetchAll();
$items = array_filter($items, function($i) { return $i['status'] === 'on'; });

if (empty($items)) {
    setMessage('error', '购物车是空的，请先选购鲜花');
    redirect('/flower-system/modules/cart/view.php');
}

$total = 0;
foreach ($items as $item) {
    if ($item['quantity'] > $item['stock']) {
        $item['quantity'] = $item['stock'];
    }
    $total += $item['price'] * $item['quantity'];
}

// 获取用户可用优惠券
$today = date('Y-m-d');
$stmt = $pdo->prepare('SELECT uc.id AS user_coupon_id, uc.coupon_id, c.title, c.type, c.value, c.min_amount, c.max_discount
    FROM user_coupons uc JOIN coupons c ON uc.coupon_id = c.id
    WHERE uc.user_id = ? AND uc.status = "unused" AND c.status = "on"
    AND c.start_date <= ? AND c.end_date >= ? AND c.min_amount <= ?');
$stmt->execute([$userId, $today, $today, $total]);
$availableCoupons = $stmt->fetchAll();

$discount = 0;
$selectedCouponId = null;
$selectedUserCouponId = null;
$error = '';

// 处理优惠券选择
$couponUserCouponId = $_POST['coupon_user_coupon_id'] ?? '';

if ($couponUserCouponId !== '' && $couponUserCouponId !== 'none') {
    // 查找并验证优惠券
    $stmt = $pdo->prepare('SELECT uc.id AS user_coupon_id, uc.coupon_id, c.title, c.type, c.value, c.min_amount, c.max_discount
        FROM user_coupons uc JOIN coupons c ON uc.coupon_id = c.id
        WHERE uc.id = ? AND uc.user_id = ? AND uc.status = "unused" AND c.status = "on"
        AND c.start_date <= ? AND c.end_date >= ?');
    $stmt->execute([$couponUserCouponId, $userId, $today, $today]);
    $applied = $stmt->fetch();

    if ($applied && $total >= $applied['min_amount']) {
        if ($applied['type'] === 'fixed') {
            $discount = $applied['value'];
        } else {
            $discount = round($total * $applied['value'] / 100, 2);
            if ($applied['max_discount'] > 0 && $discount > $applied['max_discount']) {
                $discount = $applied['max_discount'];
            }
        }
        if ($discount > $total) $discount = $total;
        $selectedCouponId = $applied['coupon_id'];
        $selectedUserCouponId = $applied['user_coupon_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiverName = trim($_POST['receiver_name'] ?? '');
    $receiverPhone = trim($_POST['receiver_phone'] ?? '');
    $deliveryAddress = trim($_POST['delivery_address'] ?? '');
    $deliveryDate = $_POST['delivery_date'] ?? '';
    $deliveryTime = $_POST['delivery_time'] ?? '';

    $errors = [];
    if ($receiverName === '') $errors[] = '请填写收花人姓名';
    if ($receiverPhone === '') $errors[] = '请填写收花人电话';
    if ($deliveryAddress === '') $errors[] = '请填写配送地址';
    if ($deliveryDate === '') $errors[] = '请选择配送日期';
    if ($deliveryTime === '') $errors[] = '请选择配送时段';
    if ($deliveryDate && $deliveryDate < date('Y-m-d')) $errors[] = '配送日期不能早于今天';

    // 校验时段有效性（今天则检查是否已过）
    if ($deliveryDate && $deliveryTime && !isTimeSlotValid($deliveryDate, $deliveryTime)) {
        $errors[] = '该配送时段今日已过期，请选择其他时段或日期';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // 创建订单（含优惠券信息）
            $orderNo = generateOrderNo();
            $stmt = $pdo->prepare('INSERT INTO orders (order_no, user_id, total_amount, discount_amount, coupon_id, status, receiver_name, receiver_phone, delivery_address, delivery_date, delivery_time, note) VALUES (?, ?, ?, ?, ?, "pending", ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$orderNo, $userId, $total, $discount, $selectedCouponId, $receiverName, $receiverPhone, $deliveryAddress, $deliveryDate, $deliveryTime, $note]);
            $orderId = $pdo->lastInsertId();

            // 创建订单明细 + 扣库存 + 增销量
            foreach ($items as $item) {
                $stmt = $pdo->prepare('INSERT INTO order_items (order_id, flower_id, quantity, price) VALUES (?, ?, ?, ?)');
                $stmt->execute([$orderId, $item['flower_id'], $item['quantity'], $item['price']]);

                $stmt = $pdo->prepare('UPDATE flowers SET stock = stock - ?, sales = sales + ? WHERE id = ?');
                $stmt->execute([$item['quantity'], $item['quantity'], $item['flower_id']]);
            }

            // 清空购物车
            $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = ?');
            $stmt->execute([$userId]);

            // 创建配送记录（含自动计算的预计送达时间）
            $estimatedTime = calcEstimatedTime($deliveryDate, $deliveryTime);
            $stmt = $pdo->prepare('INSERT INTO delivery (order_id, estimated_time) VALUES (?, ?)');
            $stmt->execute([$orderId, $estimatedTime]);

            // 标记优惠券已使用
            if ($selectedUserCouponId) {
                $stmt = $pdo->prepare("UPDATE user_coupons SET status = 'used', used_at = NOW() WHERE id = ?");
                $stmt->execute([$selectedUserCouponId]);
            }

            $pdo->commit();
            setMessage('success', '订单提交成功！订单编号：' . $orderNo);
            redirect('/flower-system/modules/order/detail.php?id=' . $orderId);

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = '订单提交失败，请重试';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<div class="container">
    <h3 class="mb-4"><i class="bi bi-credit-card"></i> 提交订单</h3>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="row">
        <!-- 订单商品 -->
        <div class="col-md-7">
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold">订单商品</div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr><th>鲜花</th><th>单价</th><th>数量</th><th>小计</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= h($item['name']) ?></td>
                                <td>¥<?= number_format($item['price'], 2) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td class="text-danger">¥<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="3" class="text-end fw-bold">合计：</td>
                                <td class="text-danger fw-bold fs-5">¥<?= number_format($total, 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- 配送信息 -->
        <div class="col-md-5">
            <!-- 优惠券选择 -->
            <div class="card shadow-sm mb-3">
                <div class="card-header fw-bold d-flex justify-content-between">
                    优惠券
                    <a href="/flower-system/modules/coupon/center.php" class="text-decoration-none small" target="_blank">领券中心 →</a>
                </div>
                <div class="card-body">
                    <?php if (empty($availableCoupons)): ?>
                    <p class="text-muted small mb-0">暂无可用优惠券，<a href="/flower-system/modules/coupon/center.php" target="_blank">去领取</a></p>
                    <?php else: ?>
                    <select name="coupon_user_coupon_id" id="couponSelect" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="none">不使用优惠券</option>
                        <?php foreach ($availableCoupons as $ac):
                            $sel = ($couponUserCouponId == $ac['user_coupon_id']) ? ' selected' : '';
                            $desc = $ac['type'] === 'fixed'
                                ? '满' . number_format($ac['min_amount'], 0) . '减' . number_format($ac['value'], 0)
                                : number_format($ac['value'], 0) . '%折扣';
                            if ($ac['type'] === 'percent' && $ac['max_discount'] > 0) {
                                $desc .= ' (上限¥' . number_format($ac['max_discount'], 0) . ')';
                            }
                        ?>
                        <option value="<?= $ac['user_coupon_id'] ?>"<?= $sel ?>><?= h($ac['title']) ?> — <?= $desc ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 金额汇总 -->
            <div class="card shadow-sm mb-3">
                <div class="card-header fw-bold">金额汇总</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1">
                        <span>商品总额</span>
                        <span>¥<?= number_format($total, 2) ?></span>
                    </div>
                    <?php if ($discount > 0): ?>
                    <div class="d-flex justify-content-between text-danger mb-1">
                        <span>优惠券抵扣</span>
                        <span>-¥<?= number_format($discount, 2) ?></span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold">
                        <span>应付金额</span>
                        <span class="text-danger fs-5">¥<?= number_format($total - $discount, 2) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header fw-bold">配送信息</div>
                <div class="card-body">
                    <form method="post" id="orderForm">
                        <div class="mb-3">
                            <label class="form-label">收花人姓名 <span class="text-danger">*</span></label>
                            <input type="text" name="receiver_name" class="form-control"
                                   value="<?= h($_POST['receiver_name'] ?? $user['real_name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">收花人电话 <span class="text-danger">*</span></label>
                            <input type="text" name="receiver_phone" class="form-control"
                                   value="<?= h($_POST['receiver_phone'] ?? $user['phone']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">配送地址 <span class="text-danger">*</span></label>
                            <textarea name="delivery_address" class="form-control" rows="2" required><?= h($_POST['delivery_address'] ?? $user['address']) ?></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">配送日期 <span class="text-danger">*</span></label>
                                <input type="date" name="delivery_date" id="delivery_date" class="form-control"
                                       value="<?= h($_POST['delivery_date'] ?? date('Y-m-d')) ?>"
                                       min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">配送时段 <span class="text-danger">*</span></label>
                                <select name="delivery_time" id="delivery_time" class="form-select" required
                                        data-selected="<?= h($_POST['delivery_time'] ?? '') ?>">
                                    <option value="">请选择时段</option>
                                    <option value="08:00-10:00">早间 8:00-10:00</option>
                                    <option value="10:00-12:00">上午 10:00-12:00</option>
                                    <option value="12:00-14:00">午间 12:00-14:00</option>
                                    <option value="14:00-16:00">下午 14:00-16:00</option>
                                    <option value="16:00-18:00">傍晚 16:00-18:00</option>
                                    <option value="18:00-20:00">晚间 18:00-20:00</option>
                                </select>
                                <small id="slot-warning" class="text-danger" style="display:none;">⚠ 今日所有时段已过，请选择明天或之后的日期</small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">贺卡留言</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="写下你想对TA说的话..."><?= h($_POST['note'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="bi bi-check2-circle"></i> 确认下单
                            <?php if ($discount > 0): ?>
                            <del class="text-light small">¥<?= number_format($total, 2) ?></del>
                            <span>¥<?= number_format($total - $discount, 2) ?></span>
                            <?php else: ?>
                            ¥<?= number_format($total, 2) ?>
                            <?php endif; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
