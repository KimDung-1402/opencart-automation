# -*- coding: utf-8 -*-
import time
from selenium.webdriver.common.by import By
from conftest import BASE_URL
from pages.storefront_page import StorefrontPage
from pages.cart_checkout_page import CartCheckoutPage
import messages as M


def test_tc11_add_iphone_to_cart_success(driver):
    sf = StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    alert = sf.get_alert_text()
    assert M.MSG_07_CART_ADDED_PREFIX in alert
    assert M.MSG_07_CART_ADDED_SUFFIX in alert


def test_tc12_add_product_missing_required_option(driver):
    sf = StorefrontPage(driver, BASE_URL).add_product_to_cart(30, 1)
    time.sleep(1.0)
    err_els = driver.find_elements(By.CSS_SELECTOR, ".invalid-feedback.d-block, #alert .alert-danger")
    combined = " ".join(e.text for e in err_els)
    assert M.MSG_13_OPTION_REQUIRED in combined


def test_tc13_update_cart_qty_min_1(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 2)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).update_first_item_qty(1)
    assert M.MSG_08_CART_UPDATED in cc.get_alert_text()


def test_tc14_update_cart_qty_nom_3(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).update_first_item_qty(3)
    assert M.MSG_08_CART_UPDATED in cc.get_alert_text()
    val = driver.find_element(By.CSS_SELECTOR, "#shopping-cart input[name='quantity']").get_attribute("value")
    assert val == "3"


def test_tc15_update_cart_qty_zero_empties_cart(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).update_first_item_qty(0).open_cart()
    assert M.MSG_10_CART_EMPTY in cc.body_text()


def test_tc16_update_cart_qty_negative_empties_cart(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).update_first_item_qty(-1).open_cart()
    assert M.MSG_10_CART_EMPTY in cc.body_text()


def test_tc17_remove_item_from_cart(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).remove_first_item().open_cart()
    assert M.MSG_10_CART_EMPTY in cc.body_text()


def test_tc19_update_cart_exceeding_stock_shows_warning(driver):
    StorefrontPage(driver, BASE_URL).add_product_to_cart(40, 1)
    time.sleep(0.8)
    cc = CartCheckoutPage(driver, BASE_URL).update_first_item_qty(971).open_cart()
    body = cc.body_text()
    assert "***" in body
    assert M.MSG_11_CART_OUT_OF_STOCK in body
