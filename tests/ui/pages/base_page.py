# -*- coding: utf-8 -*-
import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC


class BasePage:
    def __init__(self, driver, base_url="http://localhost:8080"):
        self.driver = driver
        self.base_url = base_url.rstrip("/")
        self.wait = WebDriverWait(driver, 12)

    def open(self, path="/"):
        url = path if path.startswith("http") else f"{self.base_url}{path}"
        self.driver.get(url)
        return self

    def wait_visible(self, locator, timeout=12):
        return WebDriverWait(self.driver, timeout).until(EC.visibility_of_element_located(locator))

    def wait_present(self, locator, timeout=12):
        return WebDriverWait(self.driver, timeout).until(EC.presence_of_element_located(locator))

    def wait_clickable(self, locator, timeout=12):
        return WebDriverWait(self.driver, timeout).until(EC.element_to_be_clickable(locator))

    def js_click(self, el):
        self.driver.execute_script("arguments[0].scrollIntoView({block:'center'});", el)
        time.sleep(0.15)
        self.driver.execute_script("arguments[0].click();", el)

    def fill(self, locator, text):
        el = self.wait_visible(locator)
        el.clear()
        if text:
            el.send_keys(text)
        return el

    def select_value(self, locator, value):
        el = self.wait_visible(locator)
        Select(el).select_by_value(str(value))

    def select_text(self, locator, text):
        el = self.wait_visible(locator)
        Select(el).select_by_visible_text(text)

    def get_alert_text(self, timeout=8):
        el = WebDriverWait(self.driver, timeout).until(
            EC.visibility_of_element_located((By.CSS_SELECTOR, "#alert .alert"))
        )
        return el.text.strip()

    def body_text(self):
        return self.wait_present((By.TAG_NAME, "body")).text
