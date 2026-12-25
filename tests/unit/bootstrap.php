<?php
declare(strict_types=1);

require_once '/var/www/html/config.php';
require_once '/var/www/html/vendor/autoload.php';
require_once DIR_SYSTEM . 'helper/utf8.php';
require_once DIR_SYSTEM . 'engine/autoloader.php';
require_once DIR_SYSTEM . 'engine/registry.php';
require_once DIR_SYSTEM . 'engine/config.php';
require_once DIR_SYSTEM . 'engine/model.php';

$autoloader = new \Opencart\System\Engine\Autoloader();
$autoloader->register('Opencart\Catalog', DIR_OPENCART . 'catalog/');
$autoloader->register('Opencart\Admin', DIR_OPENCART . 'admin/');
$autoloader->register('Opencart\System', DIR_SYSTEM);
$autoloader->register('Opencart\Extension', DIR_EXTENSION);

if (!function_exists('oc_strtolower')) {
    function oc_strtolower(string $string): string {
        return mb_strtolower($string, 'UTF-8');
    }
}

class FakeDb {
    /** @var callable */
    private $handler;
    public array $queries = [];
    public int $lastId = 100;

    public function __construct(callable $handler) {
        $this->handler = $handler;
    }
    public function query(string $sql): \stdClass {
        $this->queries[] = $sql;
        $res = ($this->handler)($sql);
        $obj = new \stdClass();
        $obj->rows = $res['rows'] ?? [];
        $obj->row = $res['row'] ?? ($obj->rows[0] ?? []);
        $obj->num_rows = $res['num_rows'] ?? count($obj->rows);
        return $obj;
    }
    public function escape(string $val): string {
        return addslashes($val);
    }
    public function getLastId(): int {
        return $this->lastId;
    }
}

class FakeSession {
    public array $data = [];
    private string $id;
    public function __construct(string $id = 'phpunit_sess_01') {
        $this->id = $id;
    }
    public function getId(): string {
        return $this->id;
    }
}

class FakeRequest {
    public array $server = ['REMOTE_ADDR' => '127.0.0.1'];
    public array $get = [];
    public array $post = [];
}

class OpenCartTestHelper {
    public static function createLiveRegistry(string $sessionId = 'phpunit_live_sess'): \Opencart\System\Engine\Registry {
        $registry = new \Opencart\System\Engine\Registry();
        $db = new \Opencart\System\Library\DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);
        $registry->set('db', $db);

        $config = new \Opencart\System\Engine\Config();
        $config->set('application', 'Catalog');
        $config->set('config_language_id', 2);
        $config->set('config_store_id', 0);
        $config->set('config_customer_group_id', 1);
        $config->set('config_country_id', 230);
        $config->set('config_zone_id', 3776);
        $config->set('config_tax_default', 'shipping');
        $config->set('config_tax_customer', 'shipping');
        $registry->set('config', $config);

        $registry->set('session', new FakeSession($sessionId));
        $registry->set('request', new FakeRequest());
        $registry->set('event', new \Opencart\System\Engine\Event($registry));
        $registry->set('cache', new \Opencart\System\Library\Cache('file'));
        $language = new \Opencart\System\Library\Language('vi-vn');
        $language->addPath(DIR_OPENCART . 'catalog/language/');
        $language->load('default');
        $registry->set('language', $language);
        $registry->set('load', new \Opencart\System\Engine\Loader($registry));
        return $registry;
    }
}
