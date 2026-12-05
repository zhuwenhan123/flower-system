# 🌸 花语鲜花预订配送管理系统

> 毕业设计作品 — 基于 PHP + MySQL 的鲜花在线预订与配送管理平台

## 技术栈

| 层级 | 技术 |
|------|------|
| 后端 | PHP 8.x（原生） |
| 数据库 | MySQL 5.7+ |
| 前端 | HTML5 + CSS3 + Bootstrap 5 + jQuery |
| 运行环境 | phpstudy（Apache + PHP + MySQL） |

## 功能清单

### 🏠 前台用户端
- ✅ 用户注册 / 登录 / 个人中心
- ✅ 鲜花分类浏览 + 关键词搜索 + 分页
- ✅ 鲜花详情查看
- ✅ 购物车（添加、修改数量、删除）
- ✅ 提交订单（收花人、配送地址、配送日期/时段、贺卡留言）
- ✅ 订单列表 + 订单详情 + 订单状态追踪
- ✅ 取消订单（恢复库存）
- ✅ 配送信息实时追踪

### 🔧 后台管理端
- ✅ 管理仪表盘（订单数、营收、用户数、销量排行统计）
- ✅ 鲜花分类管理（增删改查）
- ✅ 鲜花商品管理（增删改查 + 图片上传 + 上下架）
- ✅ 订单管理（状态流转：待付款→已付款→配送中→已送达→取消）
- ✅ 配送管理（指派配送员、更新配送状态）
- ✅ 用户管理（查看列表、重置密码、删除）

## 快速部署

### 1. 环境要求
- 安装 [phpstudy](https://www.xp.cn/)（Windows 集成环境）
- 确保 Apache + PHP 8.x + MySQL 正常运行

### 2. 部署步骤

```bash
# ① 将 flower-system 文件夹复制到 phpstudy 的 WWW 目录
#    例如：D:\phpstudy_pro\WWW\flower-system\

# ② 启动 phpstudy 的 Apache 和 MySQL 服务

# ③ 打开浏览器访问 phpMyAdmin
#    http://localhost/phpmyadmin
#    账号：root  密码：root（phpstudy 默认）

# ④ 在 phpMyAdmin 中导入 sql/install.sql

# ⑤ 如需修改数据库配置，编辑 config/database.php
```

### 3. 访问系统

| 入口 | 地址 |
|------|------|
| 前台首页 | `http://localhost/flower-system/` |
| 用户登录 | `http://localhost/flower-system/modules/user/login.php` |
| 管理员登录 | `http://localhost/flower-system/modules/admin/login.php` |

### 4. 测试账号

| 角色 | 用户名 | 密码 |
|------|--------|------|
| 管理员 | `admin` | `zhuwenhan123` |
| 普通用户 | `testuser` | `test123` |

## 项目结构

```
flower-system/
├── index.php                       # 首页
├── config/database.php             # 数据库配置
├── assets/                         # 静态资源
│   ├── css/style.css
│   ├── js/main.js
│   └── images/                     # 鲜花图片（上传目录）
├── includes/                       # 公共文件
│   ├── header.php                  # 前台头部+导航
│   ├── footer.php                  # 前台底部
│   ├── auth.php                    # 认证中间件
│   └── functions.php               # 公共函数库
├── modules/
│   ├── user/                       # 用户模块
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── profile.php
│   │   └── logout.php
│   ├── flower/                     # 鲜花浏览
│   │   ├── list.php
│   │   └── detail.php
│   ├── cart/                       # 购物车
│   │   ├── view.php
│   │   ├── add.php
│   │   ├── update.php
│   │   └── remove.php
│   ├── order/                      # 订单
│   │   ├── create.php
│   │   ├── list.php
│   │   ├── detail.php
│   │   └── cancel.php
│   ├── delivery/                   # 配送追踪
│   │   └── track.php
│   └── admin/                      # 后台管理
│       ├── index.php               # 仪表盘
│       ├── login.php               # 管理员登录
│       ├── categories.php          # 分类管理
│       ├── flowers.php             # 鲜花管理
│       ├── orders.php              # 订单管理
│       ├── delivery.php            # 配送管理
│       └── users.php               # 用户管理
├── sql/install.sql                 # 数据库安装脚本
└── README.md
```

## 数据库表设计

| 表名 | 说明 |
|------|------|
| `users` | 用户表（含角色字段区分普通用户/管理员） |
| `categories` | 鲜花分类表 |
| `flowers` | 鲜花商品表 |
| `cart` | 购物车表 |
| `orders` | 订单表 |
| `order_items` | 订单明细表 |
| `delivery` | 配送信息表 |

## 安全措施

- 🔒 密码使用 `bcrypt` 哈希存储（`password_hash` / `password_verify`）
- 🛡 SQL 注入防护：全部使用 PDO 预处理语句
- 🔐 XSS 防护：输出使用 `htmlspecialchars()`
- 👮 Session 身份认证 + 角色权限控制
- 📤 图片上传校验（类型+大小限制）

## 订单状态流转

```
pending（待付款）→ paid（已付款）→ shipped（配送中）→ delivered（已送达）
                   ↘ cancelled（已取消）
```

## License

本项目仅用于毕业设计，不用于商业用途。
