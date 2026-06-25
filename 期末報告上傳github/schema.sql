CREATE DATABASE IF NOT EXISTS cardloop
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cardloop;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS scheduled_jobs;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS bids;
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS notices;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(128) NOT NULL,
  role ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer',
  status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  trust_score INT NOT NULL DEFAULT 80,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL UNIQUE
);

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  seller_id INT NOT NULL,
  category_id INT NOT NULL,
  name VARCHAR(160) NOT NULL,
  artist VARCHAR(80) NOT NULL,
  description TEXT NOT NULL,
  price INT NOT NULL,
  stock INT NOT NULL DEFAULT 1,
  condition_label VARCHAR(60) NOT NULL,
  image_path VARCHAR(180) NOT NULL,
  status ENUM('active', 'pending_review', 'sold_out', 'removed') NOT NULL DEFAULT 'active',
  trust_score INT NOT NULL DEFAULT 80,
  market_low INT NOT NULL DEFAULT 0,
  market_high INT NOT NULL DEFAULT 0,
  is_auction TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES users(id),
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  buyer_id INT NOT NULL,
  status ENUM('created', 'paid_escrow', 'shipped', 'inspection', 'completed', 'disputed', 'refunded') NOT NULL DEFAULT 'created',
  payment_method VARCHAR(40) NOT NULL DEFAULT 'credit_card',
  total_amount INT NOT NULL,
  shipping_code VARCHAR(80),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (buyer_id) REFERENCES users(id)
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  seller_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (seller_id) REFERENCES users(id)
);

CREATE TABLE favorites (
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE bids (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  bidder_id INT NOT NULL,
  amount INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (bidder_id) REFERENCES users(id)
);

CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  content TEXT NOT NULL,
  risk_flag TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (sender_id) REFERENCES users(id),
  FOREIGN KEY (receiver_id) REFERENCES users(id)
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  reviewer_id INT NOT NULL,
  target_user_id INT NOT NULL,
  rating INT NOT NULL,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (reviewer_id) REFERENCES users(id),
  FOREIGN KEY (target_user_id) REFERENCES users(id)
);

CREATE TABLE notices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  content TEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT NOT NULL,
  product_id INT,
  message_id INT,
  reason VARCHAR(160) NOT NULL,
  status ENUM('open', 'reviewing', 'resolved', 'rejected') NOT NULL DEFAULT 'open',
  admin_note TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reporter_id) REFERENCES users(id),
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (message_id) REFERENCES messages(id)
);

CREATE TABLE scheduled_jobs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  schedule_label VARCHAR(80) NOT NULL,
  last_result VARCHAR(160) NOT NULL,
  last_run_at TIMESTAMP NULL
);

CREATE TABLE audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor_id INT,
  action VARCHAR(180) NOT NULL,
  detail TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (actor_id) REFERENCES users(id)
);

INSERT INTO users (username, email, password_hash, role, status, trust_score) VALUES
('user_1234567', 'buyer@example.com', SHA2('demo123', 256), 'buyer', 'active', 92),
('user1234', 'seller@example.com', SHA2('demo123', 256), 'seller', 'active', 96),
('admin', 'admin@example.com', SHA2('demo123', 256), 'admin', 'active', 100),
('risk_card99', 'risk@example.com', SHA2('demo123', 256), 'buyer', 'suspended', 41);

INSERT INTO categories (name) VALUES ('小卡'), ('周邊'), ('專輯');

INSERT INTO products
(seller_id, category_id, name, artist, description, price, stock, condition_label, image_path, status, trust_score, market_low, market_high, is_auction)
VALUES
(2, 1, 'SION WICHU Eros 小卡', 'NCT WISH', '官方通路購入，默認廠損，5/10 前出貨。', 788, 1, '近全新', 'assets/card-sion.png', 'active', 94, 720, 920, 0),
(2, 3, 'Ode to Love 專輯卡套組', 'NCT WISH', '拆售可，附購買小票。', 1250, 2, '已拆未使用', 'assets/album-ode.png', 'active', 91, 980, 1380, 1),
(2, 2, 'WISH 周邊壓克力立牌', 'NCT WISH', '盒況普通，可賣貨便。', 420, 3, '盒況普通', 'assets/standee.png', 'active', 88, 380, 520, 0),
(2, 1, 'SION lucky draw 特典卡', 'SION', '稀有特典卡，高單價商品需後台驗證。', 1680, 1, '需驗證', 'assets/lucky-draw.png', 'pending_review', 82, 1500, 2600, 1),
(2, 2, 'WICHU 官方娃包吊飾', 'NCT WISH', '官方未拆，保存良好。', 650, 4, '全新未拆', 'assets/keyring.png', 'active', 96, 580, 760, 0),
(2, 3, '電子專隨機卡交換組', 'NCT WISH', '大量拆封整理，可交換。', 360, 6, '拆封整理', 'assets/random-pack.png', 'active', 85, 300, 430, 0);

INSERT INTO bids (product_id, bidder_id, amount) VALUES
(4, 1, 2400),
(2, 1, 1000);

INSERT INTO orders (buyer_id, status, payment_method, total_amount, shipping_code) VALUES
(1, 'paid_escrow', 'credit_card', 788, NULL),
(1, 'inspection', 'convenience_store', 650, 'CL71120260605');

INSERT INTO order_items (order_id, product_id, seller_id, quantity, unit_price) VALUES
(1, 1, 2, 1, 788),
(2, 5, 2, 1, 650);

INSERT INTO favorites (user_id, product_id) VALUES (1, 1), (1, 4);

INSERT INTO messages (product_id, sender_id, receiver_id, content, risk_flag) VALUES
(1, 1, 2, '請問可以開賣貨便嗎？', 0),
(4, 4, 2, '可以私下匯款比較便宜嗎？', 1);

INSERT INTO reviews (order_id, reviewer_id, target_user_id, rating, content) VALUES
(2, 1, 2, 5, '包裝完整、出貨快速。');

INSERT INTO notices (title, content) VALUES
('認證賣家免手續費活動', '6/15 前完成認證賣家可免成交手續費。'),
('NCT WISH 專區更新', '新增官方專輯卡驗證標籤與價格雷達。');

INSERT INTO reports (reporter_id, product_id, reason, status, admin_note) VALUES
(1, 4, '價格暴漲與真偽疑慮', 'reviewing', '等待賣家補上購買證明。'),
(2, NULL, '聊天疑似站外交易', 'open', NULL);

INSERT INTO scheduled_jobs (name, schedule_label, last_result, last_run_at) VALUES
('付款逾期提醒', '每日 09:00', '成功 42 / 失敗 0', NOW()),
('出貨 SLA 掃描', '每 2 小時', '提醒 23 筆', NOW()),
('高風險交易偵測', '即時佇列', '攔截 3 筆', NOW()),
('報表資料彙整', '每日 02:00', '完成', NOW());

INSERT INTO audit_logs (actor_id, action, detail) VALUES
(3, '下架審核', 'SION lucky draw 特典卡進入 pending_review。'),
(NULL, '系統排程', '寄送付款提醒與出貨提醒。');
