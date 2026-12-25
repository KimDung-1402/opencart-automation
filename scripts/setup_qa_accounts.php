<?php
require '/var/www/html/config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT);
$db->set_charset('utf8mb4');

$admHash = password_hash('Admin@1234', PASSWORD_DEFAULT);
$chk = $db->query("SELECT user_id FROM oc_user WHERE username='qa_admin'")->fetch_assoc();
if (!$chk) {
    $st = $db->prepare("INSERT INTO oc_user (user_group_id, username, password, firstname, lastname, email, image, ip, status, date_added) VALUES (1, 'qa_admin', ?, 'QA', 'Automation', 'qa_admin@test.vn', '', '127.0.0.1', 1, NOW())");
    $st->bind_param('s', $admHash); $st->execute(); $st->close();
    echo "CREATED qa_admin\n";
} else {
    echo "EXISTS qa_admin (id={$chk['user_id']})\n";
}

$cHash = password_hash('Test@1234', PASSWORD_DEFAULT);
$chk2 = $db->query("SELECT customer_id FROM oc_customer WHERE email='lockout_test@test.vn'")->fetch_assoc();
if (!$chk2) {
    $st2 = $db->prepare("INSERT INTO oc_customer (customer_group_id, store_id, language_id, firstname, lastname, email, telephone, password, custom_field, newsletter, ip, status, safe, token, code, date_added) VALUES (1, 0, 2, 'Lockout', 'Tester', 'lockout_test@test.vn', '0909000111', ?, '', 0, '127.0.0.1', 1, 0, '', '', NOW())");
    $st2->bind_param('s', $cHash); $st2->execute(); $st2->close();
    echo "CREATED lockout_test@test.vn\n";
} else {
    echo "EXISTS lockout_test@test.vn (id={$chk2['customer_id']})\n";
}
$db->query("DELETE FROM oc_customer_login WHERE email='lockout_test@test.vn'");
echo "RESET lockout_test login attempts\n";
