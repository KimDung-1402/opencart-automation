# -*- coding: utf-8 -*-
import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC
from conftest import BASE_URL
from pages.storefront_page import StorefrontPage
from pages.cart_checkout_page import CartCheckoutPage
from pages.account_page import AccountPage
import messages as M


def test_tc21_checkout_empty_cart_redirects_to_cart(driver):
    cc = CartCheckoutPage(driver, BASE_URL).open_checkout()
    assert "checkout/cart" in driver.current_url
    assert M.MSG_10_CART_EMPTY in cc.body_text()


def test_tc22_checkout_blocked_when_out_of_stock(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.7)
    cc = CartCheckoutPage(driver, BASE_URL).update_first_item_qty(971)
    cc.open_checkout()
    assert "checkout/cart" in driver.current_url
    assert M.MSG_11_CART_OUT_OF_STOCK in cc.body_text()


def test_tc23_member_checkout_complete_cod_flat(driver):
    AccountPage(driver, BASE_URL).login("khachhang1@test.vn", "Test@1234")
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).open_checkout()
    assert M.MSG_14_CHECKOUT_TITLE in cc.body_text()

    # Select existing shipping address (triggers AJAX load)
    addr_sel = Select(cc.wait_visible((By.ID, "input-shipping-address")))
    if len(addr_sel.options) > 1:
        addr_sel.select_by_index(1)
        time.sleep(1.0)

    cc.select_shipping_method_flat()
    cc.select_payment_method_cod()
    cc.confirm_order()
    assert M.MSG_24_ORDER_PLACED in cc.body_text()


def test_tc24_guest_checkout_complete_danang_zone(driver):
    # Note: product_id=40 (iPhone) has shipping=1 in oc_product, whereas MacBook (43) has shipping=0
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).open_checkout()
    # Select Guest Checkout
    cc.js_click(cc.wait_present((By.ID, "input-guest")))
    time.sleep(0.4)
    cc.fill((By.ID, "input-firstname"), "Hoàng")
    cc.fill((By.ID, "input-lastname"), "Phạm")
    cc.fill((By.ID, "input-email"), f"guest_{int(time.time())}@test.vn")
    cc.fill((By.ID, "input-shipping-address-1"), "Số 88 Bạch Đằng")
    cc.fill((By.ID, "input-shipping-city"), "Đà Nẵng")
    cc.fill((By.ID, "input-shipping-postcode"), "550000")
    Select(cc.wait_visible((By.ID, "input-shipping-country"))).select_by_value("230")
    WebDriverWait(driver, 10).until(
        lambda d: len(Select(d.find_element(By.ID, "input-shipping-zone")).options) > 1
    )
    Select(driver.find_element(By.ID, "input-shipping-zone")).select_by_value("3767")  # Da Nang (R-07 safe)
    cc.js_click(cc.wait_clickable((By.ID, "button-register")))
    alert = cc.get_alert_text()
    assert M.MSG_15_GUEST_SAVED in alert
    time.sleep(0.8)

    cc.select_shipping_method_flat()
    cc.select_payment_method_cod()
    cc.confirm_order()
    assert M.MSG_24_ORDER_PLACED in cc.body_text()


def _prep_guest_form(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.7)
    cc = CartCheckoutPage(driver, BASE_URL).open_checkout()
    cc.js_click(cc.wait_present((By.ID, "input-guest")))
    time.sleep(0.3)
    cc.fill((By.ID, "input-firstname"), "Test")
    cc.fill((By.ID, "input-lastname"), "Guest")
    cc.fill((By.ID, "input-email"), f"guest_val_{int(time.time())}@test.vn")
    cc.fill((By.ID, "input-shipping-postcode"), "100000")
    Select(cc.wait_visible((By.ID, "input-shipping-country"))).select_by_value("230")
    WebDriverWait(driver, 10).until(
        lambda d: len(Select(d.find_element(By.ID, "input-shipping-zone")).options) > 1
    )
    return cc


def test_tc25_checkout_address_too_short_min_minus(driver):
    cc = _prep_guest_form(driver)
    cc.fill((By.ID, "input-shipping-address-1"), "ab")
    cc.fill((By.ID, "input-shipping-city"), "Hà Nội")
    Select(driver.find_element(By.ID, "input-shipping-zone")).select_by_value("3776")
    cc.js_click(cc.wait_clickable((By.ID, "button-register")))
    time.sleep(1.0)
    err = driver.find_element(By.ID, "error-shipping-address-1").text
    assert M.MSG_17_ADDRESS_LEN in err


def test_tc26_checkout_city_too_short_min_minus(driver):
    cc = _prep_guest_form(driver)
    cc.fill((By.ID, "input-shipping-address-1"), "Số 10 Xuân Thủy")
    cc.fill((By.ID, "input-shipping-city"), "A")
    Select(driver.find_element(By.ID, "input-shipping-zone")).select_by_value("3776")
    cc.js_click(cc.wait_clickable((By.ID, "button-register")))
    time.sleep(1.0)
    err = driver.find_element(By.ID, "error-shipping-city").text
    assert M.MSG_18_CITY_LEN in err


def test_tc27_checkout_missing_zone_validation(driver):
    cc = _prep_guest_form(driver)
    cc.fill((By.ID, "input-shipping-address-1"), "Số 10 Xuân Thủy")
    cc.fill((By.ID, "input-shipping-city"), "Hà Nội")
    Select(driver.find_element(By.ID, "input-shipping-zone")).select_by_value("")
    cc.js_click(cc.wait_clickable((By.ID, "button-register")))
    time.sleep(1.0)
    err = driver.find_element(By.ID, "error-shipping-zone").text
    assert M.MSG_19_ZONE_REQUIRED in err
