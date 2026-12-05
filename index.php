<?php
/**
 * 首页 — 鲜花展示
 */
require_once __DIR__ . '/includes/header.php';

// 获取各分类推荐鲜花（每个分类取销量最高的4款）
$pdo = getDB();
$categories = getCategories();
$hotFlowers = $pdo->query('SELECT f.*, c.name AS category_name FROM flowers f JOIN categories c ON f.category_id = c.id WHERE f.status = "on" ORDER BY f.sales DESC LIMIT 8')->fetchAll();
?>
</main><!-- 关闭 header 中的 main 标签 -->

<!-- 轮播横幅 -->
<div id="heroCarousel" class="carousel slide mb-5 hero-carousel" data-bs-ride="carousel" data-bs-interval="5000">
    <div class="carousel-indicators">
        <button data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
        <button data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
        <button data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
    </div>
    <div class="carousel-inner">
        <!-- 第1屏 -->
        <div class="carousel-item active hero-slide hero-slide-1">
            <div class="hero-overlay"></div>
            <div class="hero-particles"></div>
            <div class="container h-100 d-flex align-items-center position-relative" style="z-index:1;">
                <div class="row w-100 align-items-center">
                    <div class="col-lg-6 text-white animate-fade-up">
                        <span class="badge bg-white text-danger mb-3 px-3 py-2 rounded-pill">🔥 热销爆款</span>
                        <h1 class="display-3 fw-bold mb-3" style="text-shadow: 0 4px 20px rgba(0,0,0,0.2);">浪漫玫瑰花束</h1>
                        <p class="lead mb-4 opacity-90">99朵精选厄瓜多尔红玫瑰，搭配满天星<br>传递最真挚的爱意，让TA感受你的用心</p>
                        <div class="d-flex gap-3">
                            <a href="/flower-system/modules/flower/detail.php?id=1" class="btn btn-light btn-lg px-4 shadow-lg">
                                <i class="bi bi-heart-fill text-danger"></i> 立即查看
                            </a>
                            <a href="/flower-system/modules/flower/list.php" class="btn btn-outline-light btn-lg px-4">浏览更多 →</a>
                        </div>
                    </div>
                    <div class="col-lg-6 text-center d-none d-lg-block">
                        <span class="hero-flower-icon animate-float">🌹</span>
                    </div>
                </div>
            </div>
        </div>
        <!-- 第2屏 -->
        <div class="carousel-item hero-slide hero-slide-2">
            <div class="hero-overlay"></div>
            <div class="container h-100 d-flex align-items-center position-relative" style="z-index:1;">
                <div class="row w-100 align-items-center">
                    <div class="col-lg-6 text-white">
                        <span class="badge bg-warning text-dark mb-3 px-3 py-2 rounded-pill">🌻 毕业季推荐</span>
                        <h1 class="display-3 fw-bold mb-3" style="text-shadow: 0 4px 20px rgba(0,0,0,0.2);">阳光向日葵</h1>
                        <p class="lead mb-4 opacity-90">把阳光和希望送到你身边<br>毕业季最好的祝福，前程似锦</p>
                        <div class="d-flex gap-3">
                            <a href="/flower-system/modules/flower/list.php?category_id=4" class="btn btn-warning btn-lg px-4 shadow-lg text-dark">
                                <i class="bi bi-sun-fill"></i> 浏览更多
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-6 text-center d-none d-lg-block">
                        <span class="hero-flower-icon animate-float" style="animation-delay: 0.5s;">🌻</span>
                    </div>
                </div>
            </div>
        </div>
        <!-- 第3屏 -->
        <div class="carousel-item hero-slide hero-slide-3">
            <div class="hero-overlay"></div>
            <div class="container h-100 d-flex align-items-center position-relative" style="z-index:1;">
                <div class="row w-100 align-items-center">
                    <div class="col-lg-6 text-white">
                        <span class="badge bg-white text-purple mb-3 px-3 py-2 rounded-pill" style="color:#7c3aed;">🎀 新潮韩式</span>
                        <h1 class="display-3 fw-bold mb-3" style="text-shadow: 0 4px 20px rgba(0,0,0,0.2);">韩式混搭花束</h1>
                        <p class="lead mb-4 opacity-90">洋桔梗+雏菊+尤加利叶<br>新潮设计，让每一份礼物都与众不同</p>
                        <div class="d-flex gap-3">
                            <a href="/flower-system/modules/flower/list.php?category_id=5" class="btn btn-light btn-lg px-4 shadow-lg" style="color:#7c3aed;">
                                <i class="bi bi-stars"></i> 探索更多
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-6 text-center d-none d-lg-block">
                        <span class="hero-flower-icon animate-float" style="animation-delay: 1s;">💐</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <button class="carousel-control-prev" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon rounded-circle p-3" style="background-color:rgba(0,0,0,0.3);"></span>
    </button>
    <button class="carousel-control-next" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon rounded-circle p-3" style="background-color:rgba(0,0,0,0.3);"></span>
    </button>
</div>

<div class="container">
    <!-- 快捷功能入口（实时数据） -->
    <?php
    $bargainCount = $pdo->query("SELECT COUNT(*) FROM bargains WHERE status='on' AND start_date <= CURDATE() AND end_date >= CURDATE()")->fetchColumn();
    $couponCount = $pdo->query("SELECT COUNT(*) FROM coupons WHERE status='on' AND start_date <= CURDATE() AND end_date >= CURDATE()")->fetchColumn();
    $flowerCount = $pdo->query("SELECT COUNT(*) FROM flowers WHERE status='on'")->fetchColumn();
    $orderCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    ?>
    <div class="row text-center mb-5 g-4">
        <div class="col-xl-3 col-md-6">
            <a href="/flower-system/modules/bargain/index.php" class="text-decoration-none">
                <div class="card border-0 h-100 quick-action-card" style="border-top: 4px solid #e63946;">
                    <div class="card-body py-4">
                        <span class="action-badge bg-danger">🔥 <?= $bargainCount ?>个活动</span>
                        <div class="action-icon text-danger mx-auto my-3">🪓</div>
                        <h5 class="fw-bold text-dark">砍价专区</h5>
                        <p class="text-muted small mb-2">好友帮砍·低价入手</p>
                        <span class="btn btn-danger btn-sm rounded-pill px-4">立即开砍 →</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-md-6">
            <a href="/flower-system/modules/coupon/center.php" class="text-decoration-none">
                <div class="card border-0 h-100 quick-action-card" style="border-top: 4px solid #f59e0b;">
                    <div class="card-body py-4">
                        <span class="action-badge bg-warning text-dark">🎫 <?= $couponCount ?>张可领</span>
                        <div class="action-icon text-warning mx-auto my-3">🎟️</div>
                        <h5 class="fw-bold text-dark">领券中心</h5>
                        <p class="text-muted small mb-2">满减折扣·下单立省</p>
                        <span class="btn btn-warning btn-sm rounded-pill px-4 text-dark">去领券 →</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-md-6">
            <a href="/flower-system/modules/flower/list.php" class="text-decoration-none">
                <div class="card border-0 h-100 quick-action-card" style="border-top: 4px solid #2d6a4f;">
                    <div class="card-body py-4">
                        <span class="action-badge bg-success">🌸 <?= $flowerCount ?>款在售</span>
                        <div class="action-icon text-success mx-auto my-3">💐</div>
                        <h5 class="fw-bold text-dark">鲜花商城</h5>
                        <p class="text-muted small mb-2">精选鲜花·分类选购</p>
                        <span class="btn btn-success btn-sm rounded-pill px-4">去选购 →</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-md-6">
            <a href="/flower-system/modules/order/list.php" class="text-decoration-none">
                <div class="card border-0 h-100 quick-action-card" style="border-top: 4px solid #3b82f6;">
                    <div class="card-body py-4">
                        <span class="action-badge bg-primary">📦 今日<?= $orderCount ?>单</span>
                        <div class="action-icon text-primary mx-auto my-3">📋</div>
                        <h5 class="fw-bold text-dark">订单追踪</h5>
                        <p class="text-muted small mb-2">实时状态·配送进度</p>
                        <span class="btn btn-primary btn-sm rounded-pill px-4">查订单 →</span>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- 热销鲜花 -->
    <h3 class="mb-4"><i class="bi bi-fire text-danger"></i> 热销推荐</h3>
    <div class="row">
        <?php foreach ($hotFlowers as $f): ?>
        <div class="col-md-3 col-6 mb-4">
            <a href="/flower-system/modules/flower/detail.php?id=<?= $f['id'] ?>" class="text-decoration-none">
                <div class="card flower-card h-100 shadow-sm">
                    <div class="flower-img-wrap">
                        <span class="flower-emoji">
                            <?php
                            $emojis = ['🌹','💐','🌸','🌺','🌻','🌷','🥀','💮','🏵️','🌼','🌾','💠','🪷','🎀','💝'];
                            echo $emojis[$f['id'] % count($emojis)];
                            ?>
                        </span>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title text-truncate text-dark"><?= h($f['name']) ?></h6>
                        <p class="text-muted small mb-1"><?= h($f['category_name']) ?></p>
                        <p class="text-danger fw-bold fs-5 mb-2">¥<?= number_format($f['price'], 2) ?></p>
                        <p class="text-muted small">已售 <?= $f['sales'] ?> 件</p>
                        <span class="btn btn-outline-success btn-sm mt-auto">查看详情</span>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- 分类浏览 -->
    <h3 class="mb-4 mt-4"><i class="bi bi-grid"></i> 按分类浏览</h3>
    <div class="row">
        <?php foreach ($categories as $cat):
            $emojis = ['🌹','🪷','💗','🌻','💐'];
            $catEmoji = $emojis[$cat['id'] % count($emojis)];
        ?>
        <div class="col-md-4 col-sm-6 mb-3">
            <a href="/flower-system/modules/flower/list.php?category_id=<?= $cat['id'] ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm category-card">
                    <div class="card-body text-center py-4">
                        <span style="font-size: 3rem;"><?= $catEmoji ?></span>
                        <h5 class="mt-2 text-dark"><?= h($cat['name']) ?></h5>
                        <p class="text-muted small mb-0"><?= h($cat['description']) ?></p>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
