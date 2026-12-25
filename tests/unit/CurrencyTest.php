<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\System\Library\Cart\Currency;

final class CurrencyTest extends TestCase {
    private Currency $currency;

    protected function setUp(): void {
        $registry = OpenCartTestHelper::createLiveRegistry();
        $this->currency = new Currency($registry);
    }

    public function testFormatPositiveNegativeAndUnformatted(): void {
        $this->assertSame('$106.00', $this->currency->format(106.0, 'USD'));
        $this->assertSame('$-15.50', $this->currency->format(-15.5, 'USD'));
        $this->assertSame('106', $this->currency->format(106.0, 'USD', 0, false));
        $this->assertSame('$200.00', $this->currency->format(100.0, 'USD', 2.0, true));
    }

    public function testConvertBetweenCurrenciesAndUnknown(): void {
        $eur = $this->currency->convert(100.0, 'USD', 'EUR');
        $this->assertGreaterThan(50.0, $eur);
        $this->assertEqualsWithDelta(100.0, $this->currency->convert(100.0, 'XXX', 'YYY'), 0.001);
    }

    public function testGettersValidAndInvalidCurrency(): void {
        $this->assertTrue($this->currency->has('USD'));
        $this->assertFalse($this->currency->has('ZZZ'));
        $this->assertGreaterThan(0, $this->currency->getId('USD'));
        $this->assertSame(0, $this->currency->getId('ZZZ'));
        $this->assertSame('$', $this->currency->getSymbolLeft('USD'));
        $this->assertSame('', $this->currency->getSymbolLeft('ZZZ'));
        $this->assertSame('€', $this->currency->getSymbolRight('EUR'));
        $this->assertSame('', $this->currency->getSymbolRight('ZZZ'));
        $this->assertSame('2', $this->currency->getDecimalPlace('USD'));
        $this->assertSame('0', $this->currency->getDecimalPlace('ZZZ'));
        $this->assertEqualsWithDelta(1.0, $this->currency->getValue('USD'), 0.0001);
        $this->assertEqualsWithDelta(0.0, $this->currency->getValue('ZZZ'), 0.0001);
    }
}
