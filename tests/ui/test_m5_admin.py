# -*- coding: utf-8 -*-
import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait, Select
from selenium.webdriver.support import expected_conditions as EC
from conftest import BASE_URL, ADMIN_URL, ADMIN_USER, ADMIN_PASS
from pages.admin_page import AdminPage
from pages.account_page import AccountPage
import messages as M


def test_tc47_admin_login_valid(driver):
    adm = AdminPage(driver, ADMIN_URL).login(ADMIN_USER, ADMIN_PASS)
    assert adm.user_token != ""
    assert M.MSG_33_ADMIN_DASHBOARD in adm.body_text()


def test_tc48_admin_login_invalid_and_no_token_redirect(driver):
    adm = AdminPage(driver, ADMIN_URL).login(ADMIN_USER, "WrongAdminPass999")
    assert M.MSG_33_ADMIN_LOGIN_FAILED in adm.get_alert_text()
    driver.get(f"{ADMIN_URL.rstrip('/')}/index.php?route=catalog/product")
    assert "input-username" in driver.page_source


def test_tc49_and_tc52_admin_product_create_filter_edit_delete(driver):
    adm = AdminPage(driver, ADMIN_URL).login(ADMIN_USER, ADMIN_PASS)
    uniq = str(int(time.time()))
    pname = f"Laptop QA {uniq}"
    pmodel = f"QA-LAP-{uniq[-4:]}"
    pseo = f"laptop-qa-{uniq}"

    # TC-49: Create product
    adm.open_route("catalog/product.form")
    adm.fill((By.ID, "input-name-2"), pname)
    adm.fill((By.ID, "input-meta-title-2"), f"Meta {pname}")
    # Also fill language 1 (en-gb) required fields so OpenCart multi-lang validation passes
    if driver.find_elements(By.ID, "input-name-1"):
        adm.js_click(driver.find_element(By.CSS_SELECTOR, "a[href='#language-1']"))
        adm.fill((By.ID, "input-name-1"), pname)
        adm.fill((By.ID, "input-meta-title-1"), f"Meta {pname}")
    # Tab Data
    adm.js_click(driver.find_element(By.CSS_SELECTOR, "a[href='#tab-data']"))
    adm.fill((By.ID, "input-model"), pmodel)
    adm.fill((By.ID, "input-price"), "250")
    adm.fill((By.ID, "input-quantity"), "15")
    # Tab SEO
    adm.js_click(driver.find_element(By.CSS_SELECTOR, "a[href='#tab-seo']"))
    if driver.find_elements(By.ID, "input-keyword-0-2"):
        adm.fill((By.ID, "input-keyword-0-2"), pseo)
    if driver.find_elements(By.ID, "input-keyword-0-1"):
        adm.fill((By.ID, "input-keyword-0-1"), f"{pseo}-en")
    adm.js_click(adm.wait_clickable((By.CSS_SELECTOR, "button[form='form-product']")))
    assert M.MSG_34_ADMIN_PRODUCT_SUCCESS in adm.get_alert_text()

    # TC-52: Filter & delete created QA product to keep DB clean
    adm.open_route("catalog/product")
    adm.fill((By.ID, "input-name"), pname)
    adm.js_click(adm.wait_clickable((By.ID, "button-filter")))
    time.sleep(1.0)
    assert pname in adm.body_text()
    cb = adm.wait_present((By.CSS_SELECTOR, "#form-product tbody input[name='selected[]']"))
    adm.js_click(cb)
    adm.js_click(adm.wait_clickable((By.CSS_SELECTOR, "button[form='form-product'].btn-danger")))
    try:
        WebDriverWait(driver, 4).until(EC.alert_is_present())
        driver.switch_to.alert.accept()
    except Exception:
        pass
    assert M.MSG_34_ADMIN_PRODUCT_SUCCESS in adm.get_alert_text()


def test_tc50_admin_product_empty_required_fields_bva(driver):
    adm = AdminPage(driver, ADMIN_URL).login(ADMIN_USER, ADMIN_PASS)
    adm.open_route("catalog/product.form")
    adm.js_click(adm.wait_clickable((By.CSS_SELECTOR, "button[form='form-product']")))
    assert M.MSG_35_ADMIN_FORM_WARNING in adm.get_alert_text()


def test_tc53_admin_order_list_and_filter(driver):
    adm = AdminPage(driver, ADMIN_URL).login(ADMIN_USER, ADMIN_PASS)
    adm.open_route("sale/order")
    Select(adm.wait_visible((By.ID, "input-order-status"))).select_by_value("1")
    adm.js_click(adm.wait_clickable((By.ID, "button-filter")))
    time.sleep(1.0)
    body = adm.body_text()
    assert "Minh Anh" in body


def test_tc54_admin_update_order_status_via_internal_api(driver):
    adm = AdminPage(driver, ADMIN_URL).login(ADMIN_USER, ADMIN_PASS)
    adm.open_route("sale/order.info", "&order_id=1")
    Select(adm.wait_visible((By.ID, "input-order-status"))).select_by_value("2")
    adm.fill((By.ID, "input-history"), "Cập nhật trạng thái qua kiểm thử tự động TC-54")
    adm.js_click(adm.wait_clickable((By.ID, "button-history")))
    alert = adm.get_alert_text(timeout=12)
    assert M.MSG_36_ADMIN_ORDER_SUCCESS in alert

    # Restore Order #1 back to Pending (1) so baseline sample state stays consistent
    time.sleep(0.6)
    Select(adm.wait_visible((By.ID, "input-order-status"))).select_by_value("1")
    adm.fill((By.ID, "input-history"), "Khôi phục trạng thái mẫu sau TC-54")
    adm.js_click(adm.wait_clickable((By.ID, "button-history")))
    adm.get_alert_text(timeout=12)
