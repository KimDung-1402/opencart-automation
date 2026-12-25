<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\System\Engine\Registry;
use Opencart\System\Engine\Config;
use Opencart\System\Library\Cart\Customer;

final class CustomerTest extends TestCase {
    private function makeCustomer(array $rowsByMatch, ?int $sessionCustomerId = null): array {
        $registry = new Registry();
        $config = new Config();
        $config->set('config_language_id', 2);
        $registry->set('config', $config);
        $sess = new FakeSession();
        if ($sessionCustomerId !== null) {
            $sess->data['customer_id'] = $sessionCustomerId;
        }
        $registry->set('session', $sess);
        $registry->set('request', new FakeRequest());
        $db = new FakeDb(function (string $sql) use ($rowsByMatch): array {
            foreach ($rowsByMatch as $needle => $result) {
                if (str_contains($sql, $needle)) {
                    return $result;
                }
            }
            return ['rows' => [], 'row' => []];
        });
        $registry->set('db', $db);
        return [new Customer($registry), $sess, $db];
    }

    public function testUtC1LoginBcryptValidSetsSessionAndGetters(): void {
        $hash = password_hash('Test@1234', PASSWORD_DEFAULT);
        $row = [
            'customer_id' => 1, 'firstname' => 'Minh Anh', 'lastname' => 'Nguyễn',
            'customer_group_id' => 1, 'email' => 'khachhang1@test.vn',
            'telephone' => '0912345678', 'newsletter' => 1, 'password' => $hash
        ];
        [$cust, $sess] = $this->makeCustomer([
            'FROM `oc_customer`' => ['rows' => [$row], 'row' => $row],
            'FROM `oc_address`' => ['rows' => [['address_id' => 10]], 'row' => ['address_id' => 10]],
            'oc_customer_transaction' => ['rows' => [['total' => 50.0]], 'row' => ['total' => 50.0]],
            'oc_customer_reward' => ['rows' => [['total' => 120]], 'row' => ['total' => 120]],
        ]);
        $this->assertTrue($cust->login('khachhang1@test.vn', 'Test@1234'));
        $this->assertTrue($cust->isLogged());
        $this->assertSame(1, $cust->getId());
        $this->assertSame('Minh Anh', $cust->getFirstName());
        $this->assertSame('Nguyễn', $cust->getLastName());
        $this->assertSame(1, $cust->getGroupId());
        $this->assertSame('khachhang1@test.vn', $cust->getEmail());
        $this->assertSame('0912345678', $cust->getTelephone());
        $this->assertTrue($cust->getNewsletter());
        $this->assertSame(10, $cust->getAddressId());
        $this->assertEqualsWithDelta(50.0, $cust->getBalance(), 0.001);
        $this->assertEqualsWithDelta(120.0, $cust->getRewardPoints(), 0.001);
        $this->assertSame(1, $sess->data['customer_id']);

        $cust->logout();
        $this->assertFalse($cust->isLogged());
        $this->assertSame(0, $cust->getId());
    }

    public function testUtC2LoginLegacySha1WithSaltTriggersRehash(): void {
        $salt = 'abc123456';
        $sha1Pw = sha1($salt . sha1($salt . sha1('oldpw')));
        $row = [
            'customer_id' => 2, 'firstname' => 'Legacy', 'lastname' => 'User',
            'customer_group_id' => 1, 'email' => 'legacy@test.vn',
            'telephone' => '0900', 'newsletter' => 0, 'salt' => $salt, 'password' => $sha1Pw
        ];
        [$cust, , $db] = $this->makeCustomer(['FROM `oc_customer`' => ['rows' => [$row], 'row' => $row]]);
        $this->assertTrue($cust->login('legacy@test.vn', 'oldpw'));
        $this->assertTrue(array_reduce($db->queries, fn($c, $q) => $c || str_contains($q, 'UPDATE `oc_customer` SET `password`'), false));
    }

    public function testUtC3LoginLegacySha1WrongPasswordReturnsFalse(): void {
        $salt = 'abc123456';
        $sha1Pw = sha1($salt . sha1($salt . sha1('oldpw')));
        $row = [
            'customer_id' => 2, 'firstname' => 'Legacy', 'lastname' => 'User',
            'customer_group_id' => 1, 'email' => 'legacy@test.vn',
            'telephone' => '0900', 'newsletter' => 0, 'salt' => $salt, 'password' => $sha1Pw
        ];
        [$cust] = $this->makeCustomer(['FROM `oc_customer`' => ['rows' => [$row], 'row' => $row]]);
        $this->assertFalse($cust->login('legacy@test.vn', 'wrong'));
    }

    public function testUtC4LoginLegacyMd5TriggersRehash(): void {
        $row = [
            'customer_id' => 3, 'firstname' => 'Md5', 'lastname' => 'User',
            'customer_group_id' => 1, 'email' => 'md5user@test.vn',
            'telephone' => '0901', 'newsletter' => 0, 'password' => md5('md5pw')
        ];
        [$cust, , $db] = $this->makeCustomer(['FROM `oc_customer`' => ['rows' => [$row], 'row' => $row]]);
        $this->assertTrue($cust->login('md5user@test.vn', 'md5pw'));
        $this->assertTrue(array_reduce($db->queries, fn($c, $q) => $c || str_contains($q, 'UPDATE `oc_customer` SET `password`'), false));
    }

    public function testUtC5LoginOverrideAndUnknownCustomer(): void {
        $row = [
            'customer_id' => 4, 'firstname' => 'Over', 'lastname' => 'Ride',
            'customer_group_id' => 1, 'email' => 'override@test.vn',
            'telephone' => '0902', 'newsletter' => 0, 'password' => 'anything'
        ];
        [$cust] = $this->makeCustomer(['FROM `oc_customer`' => ['rows' => [$row], 'row' => $row]]);
        $this->assertTrue($cust->login('override@test.vn', '', true));

        [$custMissing] = $this->makeCustomer([]);
        $this->assertFalse($custMissing->login('nobody@test.vn', 'Test@1234'));
    }

    public function testConstructorRestoresValidSessionAndLogsOutMissing(): void {
        $row = [
            'customer_id' => 1, 'firstname' => 'Minh Anh', 'lastname' => 'Nguyễn',
            'customer_group_id' => 1, 'email' => 'khachhang1@test.vn',
            'telephone' => '0912345678', 'newsletter' => 1
        ];
        [$cust] = $this->makeCustomer(['FROM `oc_customer`' => ['rows' => [$row], 'row' => $row]], 1);
        $this->assertTrue($cust->isLogged());

        [$custInvalid, $sess] = $this->makeCustomer([], 999);
        $this->assertFalse($custInvalid->isLogged());
        $this->assertArrayNotHasKey('customer_id', $sess->data);
    }
}
