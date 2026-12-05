<?php
/**
 * 鲜花列表 — 分类筛选 + 搜索 + 分页
 */
require_once __DIR__ . '/../../includes/header.php';

$pdo = getDB();
$categories = getCategories();

$categoryId = $_GET['category_id'] ?? '';
$keyword = trim($_GET['keyword'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// 构建查询
$where = ["f.status = 'on'"];
$params = [];

if ($categoryId !== '') {
    $where[] = 'f.category_id = ?';
    $params[] = (int)$categoryId;
}
if ($keyword !== '') {
    $where[] = '(f.name LIKE ? OR f.description LIKE ?)';
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

$whereClause = implode(' AND ', $where);
$countSql = "SELECT COUNT(*) FROM flowers f WHERE $whereClause";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$sql = "SELECT f.*, c.name AS category_name FROM flowers f
        JOIN categories c ON f.category_id = c.id
        WHERE $whereClause
        ORDER BY f.id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$flowers = $stmt->fetchAll();

// 分类名称
$currentCategoryName = '';
if ($categoryId) {
    foreach ($categories as $c) {
        if ($c['id'] == $categoryId) { $currentCategoryName = $c['name']; break; }
    }
}
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item active"><?= $currentCategoryName ? h($currentCategoryName) : '全部鲜花' ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- 侧边栏 — 分类 -->
        <div class="col-md-3 mb-4">
            <div class="card shadow-sm">
                <div class="card-header fw-bold">鲜花分类</div>
                <div class="list-group list-group-flush">
                    <a href="list.php" class="list-group-item list-group-item-action <?= $categoryId === '' ? 'active' : '' ?>">
                        全部鲜花
                    </a>
                    <?php foreach ($categories as $cat): ?>
                    <a href="list.php?category_id=<?= $cat['id'] ?>"
                       class="list-group-item list-group-item-action <?= $categoryId == $cat['id'] ? 'active' : '' ?>">
                        <?= h($cat['name']) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- 商品列表 -->
        <div class="col-md-9">
            <!-- 搜索栏 -->
            <form method="get" class="mb-4">
                <?php if ($categoryId): ?>
                <input type="hidden" name="category_id" value="<?= h($categoryId) ?>">
                <?php endif; ?>
                <div class="input-group">
                    <input type="text" name="keyword" class="form-control" placeholder="搜索鲜花..."
                           value="<?= h($keyword) ?>">
                    <button class="btn btn-success"><i class="bi bi-search"></i> 搜索</button>
                </div>
            </form>

            <?php if ($keyword): ?>
            <p class="text-muted">搜索 "<strong><?= h($keyword) ?></strong>" 共找到 <?= $total ?> 件商品</p>
            <?php endif; ?>

            <?php if (empty($flowers)): ?>
            <div class="text-center py-5">
                <span style="font-size: 4rem;">🔍</span>
                <h4 class="text-muted">没有找到相关鲜花</h4>
                <a href="list.php" class="btn btn-outline-success">查看全部鲜花</a>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($flowers as $f):
                    $emojis = ['🌹','💐','🌸','🌺','🌻','🌷','🥀','💮','🏵️','🌼','🌾','💠','🪷','🎀','💝'];
                    $emoji = $emojis[$f['id'] % count($emojis)];
                ?>
                <div class="col-lg-3 col-md-4 col-6 mb-4">
                    <a href="detail.php?id=<?= $f['id'] ?>" class="text-decoration-none">
                        <div class="card flower-card h-100 shadow-sm">
                            <div class="flower-img-wrap">
                                <span class="flower-emoji"><?= $emoji ?></span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h6 class="card-title text-truncate text-dark"><?= h($f['name']) ?></h6>
                                <p class="text-muted small mb-1"><?= h($f['category_name']) ?></p>
                                <p class="text-danger fw-bold fs-5 mb-2">¥<?= number_format($f['price'], 2) ?></p>
                                <p class="text-muted small">已售 <?= $f['sales'] ?> 件</p>
                                <span class="btn btn-outline-success btn-sm w-100 mt-auto">查看详情</span>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- 分页 -->
            <?php if ($totalPages > 1): ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center">
                    <?php
                    $queryParams = [];
                    if ($categoryId) $queryParams[] = 'category_id=' . $categoryId;
                    if ($keyword) $queryParams[] = 'keyword=' . urlencode($keyword);
                    $queryStr = $queryParams ? '&' . implode('&', $queryParams) : '';
                    ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?><?= $queryStr ?>">上一页</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?><?= $queryStr ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?><?= $queryStr ?>">下一页</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
