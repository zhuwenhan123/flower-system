-- ============================================
-- 花语鲜花 — 优惠券功能增量 SQL
-- 在已有 flower_db 基础上执行
-- ============================================
USE flower_db;

-- 1. 修改 orders 表：追加优惠券字段
ALTER TABLE orders ADD discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER total_amount;
ALTER TABLE orders ADD coupon_id INT DEFAULT NULL AFTER discount_amount;

-- 2. 优惠券模板表
DROP TABLE IF EXISTS user_coupons;
DROP TABLE IF EXISTS coupons;

CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL COMMENT '优惠券名称',
    code VARCHAR(30) DEFAULT '' COMMENT '兑换码(留空=直接领取)',
    type ENUM('fixed','percent') NOT NULL DEFAULT 'fixed' COMMENT 'fixed=满减, percent=折扣',
    value DECIMAL(10,2) NOT NULL COMMENT '面值(元)或折扣率(%)',
    min_amount DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '最低消费金额',
    max_discount DECIMAL(10,2) DEFAULT 0 COMMENT '折扣类封顶金额',
    total_count INT NOT NULL DEFAULT 100 COMMENT '发行总量',
    used_count INT NOT NULL DEFAULT 0 COMMENT '已使用数量',
    start_date DATE NOT NULL COMMENT '有效期开始',
    end_date DATE NOT NULL COMMENT '有效期结束',
    status ENUM('on','off') NOT NULL DEFAULT 'on',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. 用户领券记录表
CREATE TABLE user_coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    coupon_id INT NOT NULL,
    status ENUM('unused','used','expired') NOT NULL DEFAULT 'unused',
    claimed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (coupon_id) REFERENCES coupons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. 示例优惠券数据
INSERT INTO coupons (title, code, type, value, min_amount, max_discount, total_count, used_count, start_date, end_date, status) VALUES
('新人满减券', 'WELCOME20', 'fixed', 20.00, 99.00, 0, 500, 15, '2026-06-01', '2026-12-31', 'on'),
('618年中大促', 'HH618', 'fixed', 50.00, 199.00, 0, 200, 28, '2026-06-15', '2026-06-30', 'on'),
('全场9折券', '', 'percent', 10.00, 0, 50.00, 100, 12, '2026-06-01', '2026-08-31', 'on'),
('盛夏8折券', 'SUMMER20', 'percent', 20.00, 299.00, 100.00, 50, 8, '2026-07-01', '2026-08-31', 'on');

-- 给 testuser 预发两张券
INSERT INTO user_coupons (user_id, coupon_id, status) VALUES
(2, 1, 'unused'),
(2, 3, 'unused');
