# -*- coding: utf-8 -*-
import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from .base_page import BasePage


class AccountPage(BasePage):
    def open_login(self):
        return self.open("/index.php?route=account/login&language=vi-vn")

    def open_register(self):
        return self.open("/index.php?route=account/register&language=vi-vn")

    def login(self, email, password):
        self.open_login()
        self.fill((By.ID, "input-email"), email)
        self.fill((By.ID, "input-password"), password)
        btn = self.wait_clickable((By.CSS_SELECTOR, "#form-login button[type='submit']"))
        self.js_click(btn)
        time.sleep(1.0)
        return self

    def register(self, firstname, lastname, email, password, agree=True):
        self.open_register()
        self.fill((By.ID, "input-firstname"), firstname)
        self.fill((By.ID, "input-lastname"), lastname)
        self.fill((By.ID, "input-email"), email)
        self.fill((By.ID, "input-password"), password)
        cb = self.wait_present((By.CSS_SELECTOR, "input[name='agree']"))
        if agree and not cb.is_selected():
            self.js_click(cb)
        elif not agree and cb.is_selected():
            self.js_click(cb)
        btn = self.wait_clickable((By.CSS_SELECTOR, "#form-register button[type='submit']"))
        self.js_click(btn)
        time.sleep(1.2)
        return self
