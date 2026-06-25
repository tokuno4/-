<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$action = $_POST['action'] ?? '';
$productId = (int) ($_POST['product_id'] ?? 0);

if ($action === 'favorite') {
    execute_sql('INSERT IGNORE INTO favorites (user_id, product_id) VALUES (?, ?)', [$user['id'], $productId]);
    redirect_to('index.php');
}

if ($action === 'cart') {
    $_SESSION['cart'] ??= [];
    $_SESSION['cart'][] = $productId;
    redirect_to('member.php');
}

if ($action === 'checkout') {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        redirect_to('member.php');
    }

    $placeholders = implode(',', array_fill(0, count($cart), '?'));
    $items = rows("SELECT * FROM products WHERE id IN ($placeholders)", $cart);
    $total = array_sum(array_map(fn(array $item): int => (int) $item['price'], $items));

    execute_sql('INSERT INTO orders (buyer_id, status, payment_method, total_amount) VALUES (?, "paid_escrow", ?, ?)', [
        $user['id'],
        $_POST['payment_method'] ?? 'credit_card',
        $total,
    ]);
    $orderId = (int) db()->lastInsertId();

    foreach ($items as $item) {
        execute_sql(
            'INSERT INTO order_items (order_id, product_id, seller_id, quantity, unit_price) VALUES (?, ?, ?, 1, ?)',
            [$orderId, $item['id'], $item['seller_id'], $item['price']]
        );
        execute_sql('UPDATE products SET stock = GREATEST(stock - 1, 0) WHERE id = ?', [$item['id']]);
    }

    execute_sql('INSERT INTO audit_logs (actor_id, action, detail) VALUES (?, ?, ?)', [
        $user['id'],
        '建立訂單',
        '訂單 #' . $orderId . ' 已進入平台代收流程',
    ]);
    $_SESSION['cart'] = [];
    redirect_to('member.php');
}

if ($action === 'bid') {
    execute_sql('INSERT INTO bids (product_id, bidder_id, amount) VALUES (?, ?, ?)', [
        $productId,
        $user['id'],
        (int) $_POST['amount'],
    ]);
    redirect_to('product.php?id=' . $productId);
}

if ($action === 'message') {
    $product = row('SELECT seller_id FROM products WHERE id = ?', [$productId]);
    $content = trim($_POST['content'] ?? '');
    $risk = preg_match('/LINE|line|賴|賴ID|賣貨便|匯款|私下|私訊|站外|轉帳|加我|私聊/i', $content) ? 1 : 0;
    execute_sql(
        'INSERT INTO messages (product_id, sender_id, receiver_id, content, risk_flag) VALUES (?, ?, ?, ?, ?)',
        [$productId, $user['id'], $product['seller_id'] ?? $user['id'], $content, $risk]
    );
    if ($risk === 1) {
        execute_sql('INSERT INTO reports (reporter_id, product_id, reason, status) VALUES (?, ?, ?, "open")', [
            $user['id'],
            $productId,
            '聊天疑似站外交易',
        ]);
    }
    redirect_to('product.php?id=' . $productId);
}

if ($action === 'report') {
    execute_sql('INSERT INTO reports (reporter_id, product_id, reason, status) VALUES (?, ?, ?, "open")', [
        $user['id'],
        $productId,
        trim($_POST['reason'] ?? '未填寫'),
    ]);
    redirect_to('product.php?id=' . $productId);
}

if ($action === 'create_product') {
    require_role(['seller', 'admin']);
    $imagePath = 'assets/new-listing.png';
    $upload = $_FILES['product_image'] ?? null;

    if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($upload['error'] !== UPLOAD_ERR_OK) {
            exit('圖片上傳失敗，請重新選擇圖片。');
        }

        if (($upload['size'] ?? 0) > 3 * 1024 * 1024) {
            exit('圖片大小不可超過 3MB。');
        }

        $tmpPath = $upload['tmp_name'];
        $info = getimagesize($tmpPath);
        $allowed = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_GIF => 'gif',
        ];

        if (!$info || !isset($allowed[$info[2]])) {
            exit('只允許上傳 JPG、PNG、WebP 或 GIF 圖片。');
        }

        $uploadDir = __DIR__ . '/assets/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileName = 'product_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$info[2]];
        $targetPath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            exit('圖片儲存失敗，請確認 assets/uploads 可寫入。');
        }

        $imagePath = 'assets/uploads/' . $fileName;
    }

    execute_sql(
        'INSERT INTO products (seller_id, category_id, name, artist, description, price, stock, condition_label, image_path, status, trust_score, market_low, market_high, is_auction)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "active", 86, ?, ?, ?)',
        [
            $user['id'],
            (int) $_POST['category_id'],
            trim($_POST['name']),
            trim($_POST['artist']),
            trim($_POST['description']),
            (int) $_POST['price'],
            (int) $_POST['stock'],
            trim($_POST['condition_label']),
            $imagePath,
            max(1, (int) $_POST['price'] - 120),
            (int) $_POST['price'] + 260,
            isset($_POST['is_auction']) ? 1 : 0,
        ]
    );
    redirect_to('seller.php');
}

redirect_to('index.php');
