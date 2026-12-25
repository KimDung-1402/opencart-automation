# -*- coding: utf-8 -*-
import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select
from .base_page import BasePage


class StorefrontPage(BasePage):
    def open_home(self):
        return self.open("/")

    def open_category(self, path_id):
        return self.open(f"/index.php?route=product/category&language=vi-vn&path={path_id}")

    def open_product(self, product_id):
        return self.open(f"/index.php?route=product/product&language=vi-vn&product_id={product_id}")

    def search_header(self, keyword):
        self.open_home()
        inp = self.wait_visible((By.CSS_SELECTOR, "#search input[name='search']"))
        inp.clear()
        inp.send_keys(keyword)
        btn = self.wait_clickable((By.CSS_SELECTOR, "#search button"))
        self.js_click(btn)
        self.wait_visible((By.ID, "product-search"))
        return self

    def search_advanced(self, keyword, category_id=None, sub_cat=False, in_desc=False):
        self.open("/index.php?route=product/search&language=vi-vn")
        self.fill((By.ID, "input-search"), keyword)
        if category_id is not None:
            Select(self.wait_visible((By.ID, "input-category"))).select_by_value(str(category_id))
        if sub_cat:
            cb = self.wait_present((By.ID, "input-sub-category"))
            if not cb.is_selected():
                self.js_click(cb)
        if in_desc:
            cb = self.wait_present((By.ID, "input-description"))
            if not cb.is_selected():
                self.js_click(cb)
        self.js_click(self.wait_clickable((By.ID, "button-search")))
        time.sleep(0.8)
        return self

    def add_product_to_cart(self, product_id, qty=1):
        self.open_product(product_id)
        self.fill((By.ID, "input-quantity"), str(qty))
        self.js_click(self.wait_clickable((By.ID, "button-cart")))
        return self
