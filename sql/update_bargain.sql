-- ============================================
-- 花语鲜花 — 砍价系统增量 SQL
-- ============================================
USE flower_db;

DROP TABLE IF EXISTS bargain_helpers;
DROP TABLE IF EXISTS bargain_orders;
DROP TABLE IF EXISTS bargains;

-- 1. 砍价活动表
CREATE TABLE bargains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flower_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    original_price DECIMAL(10,2) NOT NULL,
    min_price DECIMAL(10,2) NOT NULL,
    max_cut DECIMAL(10,2) NOT NULL DEFAULT 10.00,
    min_cut DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    helper_limit INT NOT NULL DEFAULT 20,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('on','off') NOT NULL DEFAULT 'on',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (flower_id) REFERENCES flowers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. 用户砍价订单
CREATE TABLE bargain_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bargain_id INT NOT NULL,
    current_price DECIMAL(10,2) NOT NULL,
    helper_count INT NOT NULL DEFAULT 0,
    status ENUM('bargaining','done','failed') NOT NULL DEFAULT 'bargaining',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expired_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (bargain_id) REFERENCES bargains(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. 帮砍记录
CREATE TABLE bargain_helpers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bargain_order_id INT NOT NULL,
    helper_user_id INT NOT NULL,
    cut_amount DECIMAL(10,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bargain_order_id) REFERENCES bargain_orders(id),
    FOREIGN KEY (helper_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 示例数据：3个砍价活动
INSERT INTO bargains (flower_id, title, original_price, min_price, max_cut, min_cut, helper_limit, start_date, end_date, status) VALUES
(1,  '99朵红玫瑰花束疯狂砍', 699.00, 299.00, 30.00, 5.00,  30, '2026-07-01', '2026-09-30', 'on'),
(15, '豪华大花束低价抢',     599.00, 199.00, 20.00, 3.00,  25, '2026-07-01', '2026-09-30', 'on'),
(14, '韩式小清新花束限时砍', 228.00, 99.00,  15.00, 2.00,  15, '2026-07-01', '2026-08-31', 'on');
