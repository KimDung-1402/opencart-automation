<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\System\Library\Cart\Cart;
use Opencart\System\Library\Cart\Customer;
use Opencart\System\Library\Cart\Tax;
use Opencart\System\Library\Cart\Weight;

final class CartTest extends TestCase {
    private \Opencart\System\Engine\Registry $registry;
    private Cart $cart;

    protected function setUp(): void {
        $this->registry = OpenCartTestHelper::createLiveRegistry('phpunit_cart_isolated_01');
        $this->registry->set('customer', new Customer($this->registry));
        $tax = new Tax($this->registry);
        $tax->setShippingAddress(230, 3776);
        $tax->setPaymentAddress(230, 3776);
        $tax->setStoreAddress(230, 3776);
        $this->registry->set('tax', $tax);
        $this->registry->set('weight', new Weight($this->registry));
        $this->cart = new Cart($this->registry);
        $this->cart->clear();
    }

    protected function tearDown(): void {
        $this->cart->clear();
    }

    public function testEmptyCartInitialState(): void {
        $this->assertFalse($this->cart->hasProducts());
        $this->assertSame(0, $this->cart->countProducts());
        $this->assertEqualsWithDelta(0.0, $this->cart->getSubTotal(), 0.001);
        $this->assertEqualsWithDelta(0.0, $this->cart->getTotal(), 0.001);
        $this->assertEqualsWithDelta(0.0, $this->cart->getWeight(), 0.001);
        $this->assertFalse($this->cart->hasShipping());
        $this->assertFalse($this->cart->hasDownload());
        $this->assertFalse($this->cart->hasSubscription());
        $this->assertSame([], $this->cart->getSubscriptions());
        $this->assertTrue($this->cart->hasStock());
    }

    public function testAddUpdateCalculateTotalsAndRemoveProduct(): void {
        // iPhone: product_id=40, price=101.00, stock=970
        $this->cart->add(40, 2);
        $this->assertTrue($this->cart->hasProducts());
        $this->assertSame(2, $this->cart->countProducts());
        $this->assertTrue($this->cart->hasStock());
        $this->assertTrue($this->cart->hasShipping());
        $this->assertEqualsWithDelta(202.0, $this->cart->getSubTotal(), 0.01);
        $this->assertGreaterThanOrEqual(202.0, $this->cart->getTotal());
        $this->assertIsArray($this->cart->getTaxes());
        $this->assertGreaterThanOrEqual(0.0, $this->cart->getWeight());

        // Adding same product again increments quantity in DB (re-instantiate Cart to bypass in-memory $this->data cache)
        $this->cart->add(40, 1);
        $products = $this->cart->getProducts();
        $first = reset($products);
        $cartId = (int)$first['cart_id'];
        $this->assertTrue($this->cart->has($cartId));

        // Update quantity to 4 (new Cart instance simulates next HTTP request without stale in-memory cache)
        $this->cart->update($cartId, 4);
        $this->cart = new Cart($this->registry);
        $this->assertSame(4, $this->cart->countProducts());
        $this->assertEqualsWithDelta(404.0, $this->cart->getSubTotal(), 0.01);

        // Boundary stock exceeded (971 > 970) => hasStock() must be false!
        $this->cart->update($cartId, 971);
        $this->cart = new Cart($this->registry);
        $this->assertFalse($this->cart->hasStock());

        // Update quantity to 0 removes item automatically
        $this->cart->update($cartId, 0);
        $this->cart = new Cart($this->registry);
        $this->assertFalse($this->cart->hasProducts());
    }

    public function testAddWithExplicitRemoveAndPriceOverride(): void {
        $this->cart->add(43, 1, [], 0, true, 450.0);
        $products = $this->cart->getProducts();
        $this->assertCount(1, $products);
        $first = reset($products);
        $this->assertEqualsWithDelta(450.0, (float)$first['price'], 0.01);

        $this->cart->remove((int)$first['cart_id']);
        $this->assertFalse($this->cart->hasProducts());
    }
}
