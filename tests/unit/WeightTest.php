<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\System\Engine\Registry;
use Opencart\System\Engine\Config;
use Opencart\System\Library\Cart\Weight;

final class WeightTest extends TestCase {
    private Weight $weight;

    protected function setUp(): void {
        $registry = new Registry();
        $config = new Config();
        $config->set('config_language_id', 2);
        $registry->set('config', $config);
        $registry->set('db', new FakeDb(function (string $sql): array {
            return ['rows' => [
                ['weight_class_id' => '1', 'title' => 'Kilogram', 'unit' => 'kg', 'value' => 1.0],
                ['weight_class_id' => '2', 'title' => 'Gram', 'unit' => 'g', 'value' => 1000.0],
            ]];
        }));
        $this->weight = new Weight($registry);
    }

    public function testUtW1ConvertSameUnitBranchD1True(): void {
        $this->assertSame(2.5, $this->weight->convert(2.5, '1', '1'));
    }

    public function testUtW2ConvertKgToGramBranchD2TrueD3True(): void {
        $this->assertEqualsWithDelta(1500.0, $this->weight->convert(1.5, '1', '2'), 0.001);
    }

    public function testUtW3ConvertUnknownUnitsBranchD2FalseD3False(): void {
        $this->assertEqualsWithDelta(5.0, $this->weight->convert(5.0, '99', '88'), 0.001);
    }

    public function testUtW4ConvertValidFromInvalidToBranchD2TrueD3False(): void {
        $this->assertEqualsWithDelta(2.0, $this->weight->convert(2.0, '1', '88'), 0.001);
    }

    public function testFormatValidAndInvalidWeightClass(): void {
        $this->assertSame('1,234.50kg', $this->weight->format(1234.5, '1'));
        $this->assertSame('1,234.50', $this->weight->format(1234.5, '999'));
    }

    public function testGetUnitValidAndInvalid(): void {
        $this->assertSame('g', $this->weight->getUnit(2));
        $this->assertSame('', $this->weight->getUnit(999));
    }
}
