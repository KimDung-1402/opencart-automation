# -*- coding: utf-8 -*-
import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC
from .base_page import BasePage


class CartCheckoutPage(BasePage):
    def open_cart(self):
        return self.open("/index.php?route=checkout/cart&language=vi-vn")

    def open_checkout(self):
        return self.open("/index.php?route=checkout/checkout&language=vi-vn")

    def update_first_item_qty(self, qty):
        self.open_cart()
        inp = self.wait_visible((By.CSS_SELECTOR, "#shopping-cart input[name='quantity']"))
        inp.clear()
        inp.send_keys(str(qty))
        btn = self.wait_clickable((By.CSS_SELECTOR, "#shopping-cart button[type='submit'][formaction*='cart.edit'], #shopping-cart button.btn-primary"))
        self.js_click(btn)
        time.sleep(1.0)
        return self

    def remove_first_item(self):
        self.open_cart()
        btn = self.wait_clickable((By.CSS_SELECTOR, "#shopping-cart button[formaction*='cart.remove'], #shopping-cart a.btn-danger, #shopping-cart button.btn-danger"))
        self.js_click(btn)
        time.sleep(1.0)
        return self

    def select_shipping_method_flat(self):
        btn_open = self.wait_present((By.ID, "button-shipping-methods"))
        self.js_click(btn_open)
        WebDriverWait(self.driver, 10).until(
            EC.visibility_of_element_located((By.CSS_SELECTOR, "#modal-shipping input[name='shipping_method']"))
        )
        radio = self.driver.find_element(By.CSS_SELECTOR, "#modal-shipping input[name='shipping_method']")
        self.js_click(radio)
        btn_save = self.wait_present((By.ID, "button-shipping-method"))
        self.js_click(btn_save)
        time.sleep(1.0)

    def select_payment_method_cod(self):
        btn_open = self.wait_present((By.ID, "button-payment-methods"))
        self.js_click(btn_open)
        WebDriverWait(self.driver, 10).until(
            EC.visibility_of_element_located((By.CSS_SELECTOR, "#modal-payment input[name='payment_method']"))
        )
        radio = self.driver.find_element(By.CSS_SELECTOR, "#modal-payment input[name='payment_method']")
        self.js_click(radio)
        btn_save = self.wait_present((By.ID, "button-payment-method"))
        self.js_click(btn_save)
        time.sleep(1.0)

    def confirm_order(self):
        btn = self.wait_present((By.ID, "button-confirm"), timeout=12)
        self.js_click(btn)
        WebDriverWait(self.driver, 15).until(lambda d: "checkout/success" in d.current_url)
        return self
