# -*- coding: utf-8 -*-
import re
import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC
from .base_page import BasePage


class AdminPage(BasePage):
    def __init__(self, driver, admin_url="http://localhost:8080/admin/"):
        super().__init__(driver, admin_url)
        self.admin_url = admin_url.rstrip("/")
        self.user_token = ""

    def open_login(self):
        self.driver.get(self.admin_url + "/")
        return self

    def login(self, username, password):
        self.open_login()
        self.fill((By.ID, "input-username"), username)
        self.fill((By.ID, "input-password"), password)
        self.js_click(self.wait_clickable((By.CSS_SELECTOR, "#form-login button[type='submit']")))
        time.sleep(1.2)
        m = re.search(r"user_token=([a-zA-Z0-9]+)", self.driver.current_url)
        if m:
            self.user_token = m.group(1)
        return self

    def open_route(self, route, extra=""):
        url = f"{self.admin_url}/index.php?route={route}&user_token={self.user_token}{extra}"
        self.driver.get(url)
        return self
