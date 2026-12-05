-- ============================================
-- 花语鲜花预订配送管理系统 — 数据库安装脚本
-- 使用方法：phpMyAdmin 中导入此文件
-- ============================================

CREATE DATABASE IF NOT EXISTS flower_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE flower_db;

-- --------------------------------------------
-- 1. 用户表
-- --------------------------------------------
DROP TABLE IF EXISTS delivery;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart;
DROP TABLE IF EXISTS flowers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    real_name VARCHAR(50) DEFAULT '',
    email VARCHAR(100) DEFAULT '',
    phone VARCHAR(20) DEFAULT '',
    address TEXT,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------
-- 2. 分类表
-- --------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------
-- 3. 鲜花表
-- --------------------------------------------
CREATE TABLE flowers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT 'default.jpg',
    category_id INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    sales INT NOT NULL DEFAULT 0,
    status ENUM('on','off') NOT NULL DEFAULT 'on',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------
-- 4. 购物车表
-- --------------------------------------------
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    flower_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (flower_id) REFERENCES flowers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------
-- 5. 订单表
-- --------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_no VARCHAR(32) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','paid','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
    receiver_name VARCHAR(50) NOT NULL,
    receiver_phone VARCHAR(20) NOT NULL,
    delivery_address TEXT NOT NULL,
    delivery_date DATE NOT NULL,
    delivery_time VARCHAR(20) NOT NULL DEFAULT '上午',
    note TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------
-- 6. 订单明细表
-- --------------------------------------------
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    flower_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (flower_id) REFERENCES flowers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------
-- 7. 配送表
-- --------------------------------------------
CREATE TABLE delivery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    delivery_person VARCHAR(50) DEFAULT '',
    delivery_phone VARCHAR(20) DEFAULT '',
    status ENUM('pending','picking','in_transit','delivered') NOT NULL DEFAULT 'pending',
    estimated_time DATETIME DEFAULT NULL,
    actual_time DATETIME DEFAULT NULL,
    remark TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 示例数据
-- ============================================

-- 管理员账号: admin / zhuwenhan123  (bcrypt)
-- 测试用户:   testuser / test123  (bcrypt)
INSERT INTO users (username, password, real_name, email, phone, address, role) VALUES
('admin',    '$2y$10$Fgh4B.X.INgW1GI3oJ.bG.RuxzYgIu3qye5RoOQOab92/dZqRK/k6', '系统管理员', 'admin@huayu.com', '13800000000', '北京市朝阳区花语大厦', 'admin'),
('testuser', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张三',      'zhangsan@qq.com', '13912345678', '北京市海淀区中关村大街1号', 'user');

-- 鲜花分类
INSERT INTO categories (name, description) VALUES
('玫瑰', '象征爱情与浪漫，适合表白、纪念日、情人节'),
('百合', '寓意纯洁与祝福，适合婚礼、探病、乔迁'),
('康乃馨', '代表感恩与母爱，适合母亲节、教师节、长辈生日'),
('向日葵', '传递阳光与希望，适合朋友生日、毕业、探病'),
('混搭花束', '多种花卉精心搭配，适合各种场合');

-- 鲜花商品（15+款）
INSERT INTO flowers (name, description, price, image, category_id, stock, sales, status) VALUES
-- 玫瑰类 (category_id = 1)
('99朵红玫瑰花束', '精选厄瓜多尔红玫瑰99朵，搭配满天星和绿叶，象征天长地久的爱情', 699.00, 'rose_99.jpg', 1, 50, 128, 'on'),
('33朵粉玫瑰花盒', '粉色戴安娜玫瑰花盒，搭配尤加利叶，浪漫优雅', 399.00, 'rose_33_box.jpg', 1, 80, 95, 'on'),
('11朵蓝玫瑰礼盒', '蓝色妖姬11朵，搭配白色满天星，神秘而高贵', 259.00, 'rose_11_blue.jpg', 1, 60, 67, 'on'),
('玫瑰花束混搭', '红玫瑰+香槟玫瑰混搭，配尤加利叶，温暖大气', 328.00, 'rose_mix.jpg', 1, 40, 53, 'on'),

-- 百合类 (category_id = 2)
('6头白百合花束', '新鲜白百合一束6头，花苞饱满，清香淡雅', 189.00, 'lily_white.jpg', 2, 45, 76, 'on'),
('粉百合+粉玫瑰混搭', '粉百合3头搭配粉玫瑰11朵，甜美温馨', 299.00, 'lily_pink_mix.jpg', 2, 35, 42, 'on'),
('百合康乃馨组合花篮', '白百合+粉色康乃馨组合，适合探望病人或长辈', 259.00, 'lily_carnation.jpg', 2, 30, 38, 'on'),

-- 康乃馨类 (category_id = 3)
('粉色康乃馨花束', '20支粉色康乃馨，搭配水晶草，温馨母亲节礼物', 168.00, 'carnation_pink.jpg', 3, 100, 210, 'on'),
('红色康乃馨礼盒', '红色康乃馨18支礼盒装，搭配绿叶，送给敬爱的老师', 198.00, 'carnation_red.jpg', 3, 75, 89, 'on'),
('多彩康乃馨混搭', '粉+红+黄康乃馨混搭花束，色彩缤纷', 178.00, 'carnation_colorful.jpg', 3, 60, 55, 'on'),

-- 向日葵类 (category_id = 4)
('向日葵花束', '5支大向日葵搭配尤加利叶，阳光灿烂', 199.00, 'sunflower_5.jpg', 4, 50, 67, 'on'),
('向日葵+雏菊混搭', '3支向日葵搭配白色雏菊，清新自然', 169.00, 'sunflower_daisy.jpg', 4, 40, 34, 'on'),
('向日葵毕业花束', '向日葵+香槟玫瑰混搭，前程似锦毕业礼', 239.00, 'sunflower_graduate.jpg', 4, 45, 88, 'on'),

-- 混搭花束类 (category_id = 5)
('韩式小清新花束', '洋桔梗+雏菊+尤加利叶韩式混搭，文艺感十足', 228.00, 'korean_style.jpg', 5, 55, 76, 'on'),
('豪华大花束', '玫瑰+百合+绣球+桔梗豪华搭配，重大节日首选', 599.00, 'luxury_big.jpg', 5, 25, 43, 'on'),
('永生花玻璃罩', '进口永生花玻璃罩礼盒，可保存3-5年', 399.00, 'eternal_glass.jpg', 5, 30, 102, 'on');

-- 示例订单
INSERT INTO orders (order_no, user_id, total_amount, status, receiver_name, receiver_phone, delivery_address, delivery_date, delivery_time, note, created_at) VALUES
('FL202606151430000001', 2, 699.00, 'delivered', '李女士', '13911112222', '北京市海淀区中关村大街1号', '2026-06-16', '上午', '生日快乐，永远爱你！', '2026-06-15 14:30:00'),
('FL202606200915000002', 2, 328.00, 'shipped',   '王小姐', '13633334444', '北京市西城区金融街8号', '2026-06-21', '下午', '纪念日快乐❤', '2026-06-20 09:15:00'),
('FL202606251600000003', 2, 168.00, 'paid',      '妈妈',   '13855556666', '北京市东城区王府井大街5号', '2026-06-28', '上午', '妈妈辛苦了，母亲节快乐！', '2026-06-25 16:00:00');

INSERT INTO order_items (order_id, flower_id, quantity, price) VALUES
(1, 1, 1, 699.00),
(2, 4, 1, 328.00),
(3, 8, 1, 168.00);

INSERT INTO delivery (order_id, delivery_person, delivery_phone, status, estimated_time, actual_time) VALUES
(1, '刘配送员', '13700001111', 'delivered',  '2026-06-16 11:00:00', '2026-06-16 10:30:00'),
(2, '陈配送员', '13700002222', 'in_transit', '2026-06-21 16:00:00', NULL),
(3, '', '', 'pending', NULL, NULL);
