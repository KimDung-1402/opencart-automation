<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\Catalog\Model\Account\Address;

final class AddressModelTest extends TestCase {
    private Address $model;
    private array $createdIds = [];

    protected function setUp(): void {
        $registry = OpenCartTestHelper::createLiveRegistry();
        $cust = new \Opencart\System\Library\Cart\Customer($registry);
        $cust->login('khachhang1@test.vn', 'Test@1234');
        $registry->set('customer', $cust);
        $this->model = new Address($registry);
    }

    protected function tearDown(): void {
        foreach ($this->createdIds as $aid) {
            $this->model->deleteAddress($aid);
        }
        $this->createdIds = [];
    }

    public function testCrudAddressLifecycleOnCustomer1(): void {
        $initialCount = $this->model->getTotalAddresses(1);
        $this->assertGreaterThanOrEqual(1, $initialCount);

        $newId = $this->model->addAddress(1, [
            'firstname' => 'Unit', 'lastname' => 'Tester', 'company' => 'ICTU QA',
            'address_1' => 'So 10 Tran Duy Hung', 'address_2' => '', 'postcode' => '100000',
            'city' => 'Ha Noi', 'zone_id' => 3776, 'country_id' => 230,
            'custom_field' => [], 'default' => false
        ]);
        $this->createdIds[] = $newId;
        $this->assertGreaterThan(0, $newId);
        $this->assertSame($initialCount + 1, $this->model->getTotalAddresses(1));

        $fetched = $this->model->getAddress(1, $newId);
        $this->assertSame('Unit', $fetched['firstname']);
        $this->assertSame('Viet Nam', $fetched['country']);
        $this->assertSame('Ha Noi', $fetched['zone']);

        $this->model->editAddress($newId, [
            'firstname' => 'UnitEdited', 'lastname' => 'Tester', 'company' => 'ICTU QA',
            'address_1' => 'So 20 Cau Giay', 'address_2' => '', 'postcode' => '100000',
            'city' => 'Ha Noi', 'zone_id' => 3776, 'country_id' => 230,
            'custom_field' => [], 'default' => false
        ]);
        $edited = $this->model->getAddress(1, $newId);
        $this->assertSame('UnitEdited', $edited['firstname']);

        $all = $this->model->getAddresses(1);
        $this->assertArrayHasKey($newId, $all);

        $this->assertEmpty($this->model->getAddress(1, 999999));

        $this->model->deleteAddress($newId);
        $this->createdIds = [];
        $this->assertSame($initialCount, $this->model->getTotalAddresses(1));
    }
}
