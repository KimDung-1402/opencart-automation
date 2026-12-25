<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\System\Engine\Registry;
use Opencart\System\Library\Cart\User;

final class UserTest extends TestCase {
    private function makeUser(array $rowsByMatch, ?int $sessionUserId = null): array {
        $registry = new Registry();
        $sess = new FakeSession();
        if ($sessionUserId !== null) {
            $sess->data['user_id'] = $sessionUserId;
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
        return [new User($registry), $sess, $db];
    }

    public function testLoginValidBcryptAndPermissions(): void {
        $hash = password_hash('Admin@1234', PASSWORD_DEFAULT);
        $perms = json_encode(['access' => ['catalog/product', 'sale/order'], 'modify' => ['catalog/product']]);
        $userRow = ['user_id' => 1, 'username' => 'admin', 'user_group_id' => 1, 'email' => 'admin@test.vn', 'password' => $hash];
        $grpRow = ['permission' => $perms];

        [$user, $sess] = $this->makeUser([
            'FROM `oc_user`' => ['rows' => [$userRow], 'row' => $userRow],
            'FROM `oc_user_group`' => ['rows' => [$grpRow], 'row' => $grpRow],
        ]);
        $this->assertTrue($user->login('admin', 'Admin@1234'));
        $this->assertTrue($user->isLogged());
        $this->assertSame(1, $user->getId());
        $this->assertSame('admin', $user->getUserName());
        $this->assertSame(1, $user->getGroupId());
        $this->assertSame('admin@test.vn', $user->getEmail());
        $this->assertTrue($user->hasPermission('access', 'catalog/product'));
        $this->assertFalse($user->hasPermission('modify', 'sale/order'));
        $this->assertFalse($user->hasPermission('unknown_key', 'catalog/product'));

        $user->logout();
        $this->assertFalse($user->isLogged());
        $this->assertArrayNotHasKey('user_id', $sess->data);
    }

    public function testLoginLegacySha1Md5AndFailure(): void {
        $salt = 'xyz987654';
        $sha1Pw = sha1($salt . sha1($salt . sha1('legpass')));
        $grpRow = ['permission' => json_encode(['access' => ['common/dashboard']])];

        [$u1] = $this->makeUser([
            'FROM `oc_user`' => ['rows' => [['user_id' => 2, 'username' => 'u1', 'user_group_id' => 1, 'email' => 'u1@t.vn', 'salt' => $salt, 'password' => $sha1Pw]]],
            'FROM `oc_user_group`' => ['rows' => [$grpRow]],
        ]);
        $this->assertTrue($u1->login('u1', 'legpass'));
        $this->assertFalse($u1->login('u1', 'badpass'));

        [$u2] = $this->makeUser([
            'FROM `oc_user`' => ['rows' => [['user_id' => 3, 'username' => 'u2', 'user_group_id' => 1, 'email' => 'u2@t.vn', 'password' => md5('md5adm')]]],
            'FROM `oc_user_group`' => ['rows' => [$grpRow]],
        ]);
        $this->assertTrue($u2->login('u2', 'md5adm'));

        [$u3] = $this->makeUser([]);
        $this->assertFalse($u3->login('ghost', '1234'));
    }

    public function testConstructorSessionRestoreAndInvalidLogout(): void {
        $grpRow = ['permission' => json_encode(['access' => ['sale/order']])];
        $userRow = ['user_id' => 1, 'username' => 'admin', 'user_group_id' => 1, 'email' => 'admin@test.vn'];
        [$uOk] = $this->makeUser([
            'FROM `oc_user`' => ['rows' => [$userRow]],
            'FROM `oc_user_group`' => ['rows' => [$grpRow]],
        ], 1);
        $this->assertTrue($uOk->isLogged());
        $this->assertTrue($uOk->hasPermission('access', 'sale/order'));

        [$uBad, $sess] = $this->makeUser([], 777);
        $this->assertFalse($uBad->isLogged());
        $this->assertArrayNotHasKey('user_id', $sess->data);
    }
}
