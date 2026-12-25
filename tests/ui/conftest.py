# -*- coding: utf-8 -*-
import os
import time
import base64
import pytest
from selenium import webdriver
from selenium.webdriver.chrome.options import Options

BASE_URL = os.environ.get("OPENCART_BASE_URL", "http://localhost:8080")
ADMIN_URL = os.environ.get("OPENCART_ADMIN_URL", f"{BASE_URL}/admin/")
ADMIN_USER = os.environ.get("OPENCART_ADMIN_USER", "qa_admin")
ADMIN_PASS = os.environ.get("OPENCART_ADMIN_PASS", "Admin@1234")
SCREENSHOT_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "..", "reports", "selenium_screenshots"))


@pytest.fixture(scope="session")
def browser():
    os.makedirs(SCREENSHOT_DIR, exist_ok=True)
    opts = Options()
    opts.add_argument("--headless=new")
    opts.add_argument("--window-size=1366,900")
    opts.add_argument("--no-sandbox")
    opts.add_argument("--disable-dev-shm-usage")
    opts.add_argument("--disable-gpu")
    opts.add_argument("--lang=vi-VN")
    driver = webdriver.Chrome(options=opts)
    driver.set_page_load_timeout(25)
    yield driver
    driver.quit()


@pytest.fixture(scope="function")
def driver(browser):
    browser.delete_all_cookies()
    yield browser


@pytest.hookimpl(hookwrapper=True)
def pytest_runtest_makereport(item, call):
    outcome = yield
    rep = outcome.get_result()
    if rep.when == "call" and rep.failed:
        drv = item.funcargs.get("driver") or item.funcargs.get("browser")
        if drv is not None:
            os.makedirs(SCREENSHOT_DIR, exist_ok=True)
            safe_name = "".join(c if c.isalnum() or c in "_-" else "_" for c in item.name)
            path = os.path.join(SCREENSHOT_DIR, f"FAIL_{safe_name}.png")
            try:
                drv.save_screenshot(path)
                pytest_html = item.config.pluginmanager.getplugin("html")
                if pytest_html is not None:
                    with open(path, "rb") as f:
                        b64 = base64.b64encode(f.read()).decode("ascii")
                    extras = getattr(rep, "extras", [])
                    extras.append(pytest_html.extras.image(b64, mime_type="image/png"))
                    rep.extras = extras
            except Exception:
                pass
