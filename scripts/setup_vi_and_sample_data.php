<?php
/**
 * Idempotent OpenCart 4.0.2.3 Vietnamese Localization (vi-vn) & Sample Data Seeder
 * Runs inside opencart-web container via: php /tmp/setup_vi_and_sample_data.php
 */
require_once '/var/www/html/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT);
$db->set_charset('utf8mb4');
$p = DB_PREFIX;

echo "=== 1. REGISTER VIETNAMESE LANGUAGE (vi-vn) ===\n";
$res = $db->query("SELECT language_id FROM {$p}language WHERE code = 'vi-vn'");
if ($row = $res->fetch_assoc()) {
    $vi_id = (int)$row['language_id'];
    $db->query("UPDATE {$p}language SET name='Tiếng Việt', locale='vi-VN,vi_VN.UTF-8,vi_VN,vi', extension='', sort_order=1, status=1 WHERE language_id={$vi_id}");
    echo "Updated existing vi-vn language_id={$vi_id}\n";
} else {
    $db->query("INSERT INTO {$p}language (name, code, locale, extension, sort_order, status) VALUES ('Tiếng Việt', 'vi-vn', 'vi-VN,vi_VN.UTF-8,vi_VN,vi', '', 1, 1)");
    $vi_id = (int)$db->insert_id;
    echo "Inserted new vi-vn language_id={$vi_id}\n";
}
$db->query("UPDATE {$p}language SET sort_order=2 WHERE code='en-gb'");

echo "=== 2. UPDATE STORE SETTINGS TO vi-vn ===\n";
$settings = [
    'config_language' => 'vi-vn',
    'config_language_admin' => 'vi-vn',
    'config_name' => 'Cửa hàng OpenCart VN',
    'config_meta_title' => 'Cửa hàng OpenCart VN',
];
$stmt = $db->prepare("UPDATE {$p}setting SET value = ? WHERE store_id = 0 AND code = 'config' AND `key` = ?");
foreach ($settings as $k => $v) {
    $stmt->bind_param('ss', $v, $k);
    $stmt->execute();
    echo "Setting {$k} = {$v}\n";
}
$stmt->close();

echo "=== 3. CLONE DESCRIPTION & LOOKUP TABLES TO language_id={$vi_id} ===\n";
$skip_tables = [
    "{$p}language", "{$p}customer", "{$p}customer_search", "{$p}gdpr",
    "{$p}order", "{$p}subscription", "{$p}translation"
];
$tbl_res = $db->query("SELECT table_name AS tbl_name FROM information_schema.columns WHERE table_schema = '" . $db->real_escape_string(DB_DATABASE) . "' AND column_name = 'language_id' ORDER BY table_name");
while ($trow = $tbl_res->fetch_assoc()) {
    $tbl = $trow['tbl_name'];
    if (in_array($tbl, $skip_tables, true)) {
        continue;
    }
    // Check if already populated for vi_id
    $cnt_res = $db->query("SELECT COUNT(*) AS c FROM `{$tbl}` WHERE language_id = {$vi_id}");
    $existing = (int)$cnt_res->fetch_assoc()['c'];
    if ($existing > 0) {
        echo "  [SKIP] {$tbl} already has {$existing} rows for language_id={$vi_id}\n";
        continue;
    }
    // Get columns excluding AUTO_INCREMENT primary key (if any, e.g. banner_image_id, seo_url_id)
    $col_res = $db->query("SELECT column_name AS col_name, extra AS col_extra FROM information_schema.columns WHERE table_schema = '" . $db->real_escape_string(DB_DATABASE) . "' AND table_name = '" . $db->real_escape_string($tbl) . "' ORDER BY ordinal_position");
    $insert_cols = [];
    $select_cols = [];
    $preserve_pk_tables = [
        "{$p}order_status", "{$p}stock_status", "{$p}return_status",
        "{$p}return_action", "{$p}return_reason", "{$p}subscription_status"
    ];
    while ($crow = $col_res->fetch_assoc()) {
        $cname = $crow['col_name'];
        if (stripos((string)$crow['col_extra'], 'auto_increment') !== false && !in_array($tbl, $preserve_pk_tables, true)) {
            continue;
        }
        $insert_cols[] = "`{$cname}`";
        if ($cname === 'language_id') {
            $select_cols[] = (string)$vi_id;
        } else {
            $select_cols[] = "`{$cname}`";
        }
    }
    $sql = "INSERT IGNORE INTO `{$tbl}` (" . implode(',', $insert_cols) . ") SELECT " . implode(',', $select_cols) . " FROM `{$tbl}` WHERE language_id = 1";
    $db->query($sql);
    echo "  [CLONED] {$tbl}: inserted {$db->affected_rows} rows\n";
}

echo "=== 4. TRANSLATE DB STATUSES, CATEGORIES & INFORMATION FOR language_id={$vi_id} ===\n";
$order_statuses = [
    1 => 'Chờ xử lý',
    2 => 'Đang xử lý',
    3 => 'Đã giao hàng',
    5 => 'Hoàn thành',
    7 => 'Đã hủy',
    8 => 'Từ chối',
    9 => 'Hủy hoàn tác',
    10 => 'Thất bại',
    11 => 'Đã hoàn tiền',
    12 => 'Đã đảo ngược',
    13 => 'Bồi hoàn',
    14 => 'Hết hạn',
    15 => 'Đã tiếp nhận',
    16 => 'Vô hiệu hóa',
];
$st = $db->prepare("UPDATE {$p}order_status SET name = ? WHERE order_status_id = ? AND language_id = ?");
foreach ($order_statuses as $osid => $osname) {
    $st->bind_param('sii', $osname, $osid, $vi_id);
    $st->execute();
}
$st->close();

$stock_statuses = [
    5 => 'Hết hàng',
    6 => '2-3 ngày',
    7 => 'Còn hàng',
    8 => 'Đặt trước',
];
$st = $db->prepare("UPDATE {$p}stock_status SET name = ? WHERE stock_status_id = ? AND language_id = ?");
foreach ($stock_statuses as $ssid => $ssname) {
    $st->bind_param('sii', $ssname, $ssid, $vi_id);
    $st->execute();
}
$st->close();

$st = $db->prepare("UPDATE {$p}customer_group_description SET name = 'Khách hàng mặc định', description = 'Nhóm khách hàng tiêu chuẩn' WHERE customer_group_id = 1 AND language_id = ?");
$st->bind_param('i', $vi_id);
$st->execute();
$st->close();

$cat_map = [
    'Desktops' => 'Máy tính để bàn',
    'Laptops &amp; Notebooks' => 'Laptop &amp; Notebook',
    'Components' => 'Linh kiện',
    'Tablets' => 'Máy tính bảng',
    'Software' => 'Phần mềm',
    'Phones &amp; PDAs' => 'Điện thoại &amp; PDA',
    'Cameras' => 'Máy ảnh',
    'MP3 Players' => 'Máy nghe nhạc MP3',
    'Monitors' => 'Màn hình',
    'Printers' => 'Máy in',
    'Scanners' => 'Máy quét',
    'Web Cameras' => 'Webcam',
    'Mice and Trackballs' => 'Chuột máy tính',
];
$st = $db->prepare("UPDATE {$p}category_description SET name = ? WHERE language_id = ? AND name = ?");
foreach ($cat_map as $en => $vi) {
    $st->bind_param('sis', $vi, $vi_id, $en);
    $st->execute();
}
$st->close();

$info_map = [
    'About Us' => 'Giới thiệu',
    'Delivery Information' => 'Thông tin giao hàng',
    'Privacy Policy' => 'Chính sách bảo mật',
    'Terms &amp; Conditions' => 'Điều khoản sử dụng',
];
$st = $db->prepare("UPDATE {$p}information_description SET title = ? WHERE language_id = ? AND title = ?");
foreach ($info_map as $en => $vi) {
    $st->bind_param('sis', $vi, $vi_id, $en);
    $st->execute();
}
$st->close();

echo "=== 5. SEED SAMPLE VIETNAMESE CUSTOMERS ===\n";
$vn_country_id = 230;
$find_zone = function(string $like) use ($db, $p, $vn_country_id): array {
    $s = $db->prepare("SELECT zone_id, name FROM {$p}zone WHERE country_id = ? AND name LIKE ? LIMIT 1");
    $s->bind_param('is', $vn_country_id, $like);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    if ($r) return [(int)$r['zone_id'], $r['name']];
    $r2 = $db->query("SELECT zone_id, name FROM {$p}zone WHERE country_id = {$vn_country_id} LIMIT 1")->fetch_assoc();
    return [(int)$r2['zone_id'], $r2['name']];
};

$z_hn = $find_zone('%Ha Noi%');
$z_hcm = $find_zone('%Ho Chi Minh%');
$z_tn = $find_zone('%Thai Nguyen%');

$customers_data = [
    [
        'firstname' => 'Minh Anh', 'lastname' => 'Nguyễn', 'email' => 'khachhang1@test.vn',
        'telephone' => '0912345678', 'address_1' => 'Số 15 Xuân Thủy, Cầu Giấy',
        'city' => 'Hà Nội', 'postcode' => '100000', 'zone' => $z_hn
    ],
    [
        'firstname' => 'Quốc Bảo', 'lastname' => 'Trần', 'email' => 'khachhang2@test.vn',
        'telephone' => '0987654321', 'address_1' => 'Số 120 Nguyễn Huệ, Quận 1',
        'city' => 'TP. Hồ Chí Minh', 'postcode' => '700000', 'zone' => $z_hcm
    ],
    [
        'firstname' => 'Thu Hà', 'lastname' => 'Lê', 'email' => 'khachhang3@test.vn',
        'telephone' => '0905112233', 'address_1' => 'Đường Z115, Quyết Thắng',
        'city' => 'Thái Nguyên', 'postcode' => '250000', 'zone' => $z_tn
    ],
];

$pw_hash = password_hash('Test@1234', PASSWORD_DEFAULT);
$customer_ids = [];
foreach ($customers_data as $c) {
    $chk = $db->prepare("SELECT customer_id FROM {$p}customer WHERE email = ?");
    $chk->bind_param('s', $c['email']);
    $chk->execute();
    $erow = $chk->get_result()->fetch_assoc();
    $chk->close();
    if ($erow) {
        $cid = (int)$erow['customer_id'];
        echo "  [SKIP] Customer {$c['email']} already exists (id={$cid})\n";
    } else {
        $ins = $db->prepare(
            "INSERT INTO {$p}customer (customer_group_id, store_id, language_id, firstname, lastname, email, telephone, password, custom_field, newsletter, ip, status, safe, token, code, date_added)
             VALUES (1, 0, ?, ?, ?, ?, ?, ?, '', 1, '127.0.0.1', 1, 0, '', '', NOW())"
        );
        $ins->bind_param('isssss', $vi_id, $c['firstname'], $c['lastname'], $c['email'], $c['telephone'], $pw_hash);
        $ins->execute();
        $cid = (int)$db->insert_id;
        $ins->close();

        $insa = $db->prepare(
            "INSERT INTO {$p}address (customer_id, firstname, lastname, company, address_1, address_2, city, postcode, country_id, zone_id, custom_field, `default`)
             VALUES (?, ?, ?, '', ?, '', ?, ?, ?, ?, '', 1)"
        );
        $zid = $c['zone'][0];
        $insa->bind_param('isssssii', $cid, $c['firstname'], $c['lastname'], $c['address_1'], $c['city'], $c['postcode'], $vn_country_id, $zid);
        $insa->execute();
        $aid = (int)$db->insert_id;
        $insa->close();
        echo "  [ADDED] Customer {$c['email']} (id={$cid}, address_id={$aid}, zone={$c['zone'][1]})\n";
    }
    $customer_ids[$c['email']] = $cid;
}

echo "=== 6. SEED SAMPLE ORDERS ===\n";
$ord_cnt = (int)$db->query("SELECT COUNT(*) AS c FROM {$p}order")->fetch_assoc()['c'];
if ($ord_cnt > 0) {
    echo "  [SKIP] oc_order already has {$ord_cnt} orders\n";
} else {
    // Load sample products
    $prod_rows = [];
    $pr = $db->query("SELECT p.product_id, pd.name, p.model, p.price FROM {$p}product p JOIN {$p}product_description pd ON p.product_id=pd.product_id WHERE pd.language_id={$vi_id} AND p.product_id IN (40, 43, 30, 47)");
    while ($r = $pr->fetch_assoc()) {
        $prod_rows[(int)$r['product_id']] = $r;
    }

    $sample_orders = [
        ['customer_idx' => 0, 'product_id' => 40, 'qty' => 1, 'status_id' => 1, 'comment' => 'Giao hàng giờ hành chính'],
        ['customer_idx' => 0, 'product_id' => 43, 'qty' => 1, 'status_id' => 2, 'comment' => 'Đơn hàng đang đóng gói'],
        ['customer_idx' => 1, 'product_id' => 47, 'qty' => 2, 'status_id' => 5, 'comment' => 'Khách đã nhận hàng và thanh toán COD'],
        ['customer_idx' => 2, 'product_id' => 30, 'qty' => 1, 'status_id' => 7, 'comment' => 'Khách yêu cầu hủy đơn'],
    ];

    $pay_json = json_encode(['name' => 'Thanh toán khi nhận hàng (COD)', 'code' => 'cod.cod'], JSON_UNESCAPED_UNICODE);
    $ship_json = json_encode(['name' => 'Phí vận chuyển cố định', 'code' => 'flat.flat', 'cost' => 5.0, 'tax_class_id' => 0], JSON_UNESCAPED_UNICODE);

    foreach ($sample_orders as $idx => $so) {
        $c = $customers_data[$so['customer_idx']];
        $cid = $customer_ids[$c['email']];
        $addr = $db->query("SELECT address_id FROM {$p}address WHERE customer_id={$cid} LIMIT 1")->fetch_assoc();
        $aid = (int)$addr['address_id'];
        $prod = $prod_rows[$so['product_id']] ?? reset($prod_rows);
        $qty = (int)$so['qty'];
        $unit_price = (float)$prod['price'];
        $sub_total = $unit_price * $qty;
        $shipping_cost = 5.0000;
        $grand_total = $sub_total + $shipping_cost;
        $z_id = $c['zone'][0];
        $z_name = $c['zone'][1];
        $status_id = (int)$so['status_id'];
        $comment = $so['comment'];
        $store_name = 'Cửa hàng OpenCart VN';
        $store_url = 'http://localhost:8080/';
        $country_name = 'Viet Nam';
        $inv_prefix = 'INV-2026-00';
        $days_ago = 4 - $idx;

        $ins_o = $db->prepare(
            "INSERT INTO {$p}order (
                subscription_id, invoice_no, invoice_prefix, transaction_id, store_id, store_name, store_url,
                customer_id, customer_group_id, firstname, lastname, email, telephone, custom_field,
                payment_address_id, payment_firstname, payment_lastname, payment_company, payment_address_1, payment_address_2,
                payment_city, payment_postcode, payment_country, payment_country_id, payment_zone, payment_zone_id,
                payment_address_format, payment_custom_field, payment_method,
                shipping_address_id, shipping_firstname, shipping_lastname, shipping_company, shipping_address_1, shipping_address_2,
                shipping_city, shipping_postcode, shipping_country, shipping_country_id, shipping_zone, shipping_zone_id,
                shipping_address_format, shipping_custom_field, shipping_method,
                comment, total, order_status_id, affiliate_id, commission, marketing_id, tracking,
                language_id, language_code, currency_id, currency_code, currency_value,
                ip, forwarded_ip, user_agent, accept_language, date_added, date_modified
            ) VALUES (
                0, 0, ?, '', 0, ?, ?,
                ?, 1, ?, ?, ?, ?, '',
                ?, ?, ?, '', ?, '',
                ?, ?, ?, ?, ?, ?,
                '', '', ?,
                ?, ?, ?, '', ?, '',
                ?, ?, ?, ?, ?, ?,
                '', '', ?,
                ?, ?, ?, 0, 0.0000, 0, '',
                ?, 'vi-vn', 2, 'USD', 1.00000000,
                '127.0.0.1', '', 'Mozilla/5.0', 'vi-VN,vi;q=0.9', DATE_SUB(NOW(), INTERVAL ? DAY), NOW()
            )"
        );
        $ins_o->bind_param(
            'sssissssissssssisisissssssisissdiii',
            $inv_prefix, $store_name, $store_url,
            $cid, $c['firstname'], $c['lastname'], $c['email'], $c['telephone'],
            $aid, $c['firstname'], $c['lastname'], $c['address_1'],
            $c['city'], $c['postcode'], $country_name, $vn_country_id, $z_name, $z_id,
            $pay_json,
            $aid, $c['firstname'], $c['lastname'], $c['address_1'],
            $c['city'], $c['postcode'], $country_name, $vn_country_id, $z_name, $z_id,
            $ship_json,
            $comment, $grand_total, $status_id, $vi_id, $days_ago
        );
        $ins_o->execute();
        $oid = (int)$db->insert_id;
        $ins_o->close();

        // oc_order_product
        $ins_op = $db->prepare(
            "INSERT INTO {$p}order_product (order_id, product_id, master_id, name, model, quantity, price, total, tax, reward)
             VALUES (?, ?, 0, ?, ?, ?, ?, ?, 0.0000, 0)"
        );
        $pid = (int)$prod['product_id'];
        $ins_op->bind_param('iissidd', $oid, $pid, $prod['name'], $prod['model'], $qty, $unit_price, $sub_total);
        $ins_op->execute();
        $ins_op->close();

        // oc_order_total
        $totals = [
            ['opencart', 'sub_total', 'Tạm tính', $sub_total, 1],
            ['opencart', 'shipping', 'Phí vận chuyển cố định', $shipping_cost, 3],
            ['opencart', 'total', 'Tổng cộng', $grand_total, 9],
        ];
        $ins_ot = $db->prepare("INSERT INTO {$p}order_total (order_id, extension, code, title, value, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($totals as $t) {
            $ins_ot->bind_param('isssdi', $oid, $t[0], $t[1], $t[2], $t[3], $t[4]);
            $ins_ot->execute();
        }
        $ins_ot->close();

        // oc_order_history
        $ins_oh = $db->prepare("INSERT INTO {$p}order_history (order_id, order_status_id, notify, comment, date_added) VALUES (?, ?, 0, ?, NOW())");
        $ins_oh->bind_param('iis', $oid, $status_id, $comment);
        $ins_oh->execute();
        $ins_oh->close();

        echo "  [ADDED] Order #{$oid}: {$c['email']} | {$prod['name']} x{$qty} | total=\${$grand_total} | status_id={$status_id}\n";
    }
}

echo "=== 7. CLEAR CACHE ===\n";
$cache_dir = DIR_CACHE;
if (is_dir($cache_dir)) {
    foreach (glob($cache_dir . 'cache.*') as $f) {
        @unlink($f);
    }
}
echo "DONE!\n";
