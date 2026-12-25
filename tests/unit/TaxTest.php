<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\System\Engine\Registry;
use Opencart\System\Engine\Config;
use Opencart\System\Library\Cart\Tax;

final class TaxTest extends TestCase {
    private function makeTaxWithRules(): Tax {
        $registry = new Registry();
        $config = new Config();
        $config->set('config_customer_group_id', 1);
        $registry->set('config', $config);
        $registry->set('db', new FakeDb(function (string $sql): array {
            if (str_contains($sql, 'FROM `oc_tax_rule`')) {
                if (str_contains($sql, "tr1.`based` = 'shipping'")) {
                    return ['rows' => [[
                        'tax_class_id' => 9, 'tax_rate_id' => 86, 'name' => 'VAT 10%',
                        'rate' => 10.0, 'type' => 'P', 'priority' => 1
                    ]]];
                }
                if (str_contains($sql, "tr1.`based` = 'payment'")) {
                    return ['rows' => [[
                        'tax_class_id' => 9, 'tax_rate_id' => 87, 'name' => 'Eco Tax $2',
                        'rate' => 2.0, 'type' => 'F', 'priority' => 2
                    ]]];
                }
                if (str_contains($sql, "tr1.`based` = 'store'")) {
                    return ['rows' => [[
                        'tax_class_id' => 10, 'tax_rate_id' => 88, 'name' => 'Store Tax 5%',
                        'rate' => 5.0, 'type' => 'P', 'priority' => 1
                    ]]];
                }
            }
            if (str_contains($sql, 'FROM `oc_tax_rate`')) {
                if (str_contains($sql, "'86'")) {
                    return ['rows' => [['name' => 'VAT 10%']]];
                }
                return ['rows' => []];
            }
            return ['rows' => []];
        }));
        return new Tax($registry);
    }

    public function testCalculateGetTaxAndGetRatesAllAddressBases(): void {
        $tax = $this->makeTaxWithRules();
        $tax->setShippingAddress(230, 3776);
        $tax->setPaymentAddress(230, 3776);
        $tax->setStoreAddress(230, 3776);

        // 100 + 10% (10) + Fixed (2) = 112
        $this->assertEqualsWithDelta(112.0, $tax->calculate(100.0, 9, true), 0.001);
        $this->assertEqualsWithDelta(100.0, $tax->calculate(100.0, 9, false), 0.001);
        $this->assertEqualsWithDelta(12.0, $tax->getTax(100.0, 9), 0.001);
        $this->assertEqualsWithDelta(5.0, $tax->getTax(100.0, 10), 0.001);

        $rates = $tax->getRates(100.0, 9);
        $this->assertCount(2, $rates);
        $this->assertSame('VAT 10%', $tax->getRateName(86));
        $this->assertSame('', $tax->getRateName(999));

        $tax->clear();
        $this->assertEqualsWithDelta(0.0, $tax->getTax(100.0, 9), 0.001);
    }
}
