# -*- coding: utf-8 -*-
import csv
import os
import time
import pytest
from selenium.webdriver.common.by import By
from conftest import BASE_URL
from pages.account_page import AccountPage
import messages as M


def load_login_rows():
    p = os.path.join(os.path.dirname(__file__), "data", "login_data.csv")
    with open(p, encoding="utf-8") as f:
        return list(csv.DictReader(f))


def _uniq_email(prefix):
    return f"{prefix}_{int(time.time()*1000)}@test.vn"


def test_tc32_register_valid_account_nom_10(driver):
    acc = AccountPage(driver, BASE_URL).register("An", "Phạm", _uniq_email("reg_ok"), "Pass@12345", agree=True)
    assert "account/success" in driver.current_url
    assert M.MSG_25_ACCOUNT_CREATED in acc.body_text()


def test_tc33_register_duplicate_email(driver):
    acc = AccountPage(driver, BASE_URL).register("An", "Phạm", "khachhang1@test.vn", "Pass@12345", agree=True)
    assert M.MSG_26_EMAIL_EXISTS in acc.get_alert_text()


def test_tc34_register_invalid_email_format(driver):
    acc = AccountPage(driver, BASE_URL).register("An", "Phạm", "khonghople@domain", "Pass@12345", agree=True)
    # Bypass HTML5 client validation if needed to test server-side validation
    err_txt = driver.find_element(By.ID, "error-email").text
    assert M.MSG_27_EMAIL_INVALID in err_txt or "account/register" in driver.current_url


def test_tc35_register_empty_firstname_lastname(driver):
    AccountPage(driver, BASE_URL).register("", "", _uniq_email("empty_name"), "Pass@12345", agree=True)
    assert "Tên phải có độ dài từ 1 đến 32 ký tự!" in driver.find_element(By.ID, "error-firstname").text
    assert "Họ phải có độ dài từ 1 đến 32 ký tự!" in driver.find_element(By.ID, "error-lastname").text


def test_tc36_register_without_privacy_agree(driver):
    acc = AccountPage(driver, BASE_URL).register("An", "Phạm", _uniq_email("no_agree"), "Pass@12345", agree=False)
    assert M.MSG_29_AGREE_REQUIRED in acc.get_alert_text()


def test_tc37_register_password_bva_min_minus_3(driver):
    AccountPage(driver, BASE_URL).register("An", "Phạm", _uniq_email("pw3"), "Ab1", agree=True)
    assert M.MSG_28_PASSWORD_LEN in driver.find_element(By.ID, "error-password").text


def test_tc38_register_password_bva_min_4(driver):
    acc = AccountPage(driver, BASE_URL).register("An", "Phạm", _uniq_email("pw4"), "Ab12", agree=True)
    assert "account/success" in driver.current_url
    assert M.MSG_25_ACCOUNT_CREATED in acc.body_text()


def test_tc39_register_password_bva_max_ui_20(driver):
    acc = AccountPage(driver, BASE_URL).register("An", "Phạm", _uniq_email("pw20"), "Abcd1234567890123456", agree=True)
    assert "account/success" in driver.current_url
    assert M.MSG_25_ACCOUNT_CREATED in acc.body_text()


def test_tc40_register_password_bva_21_detects_real_bug_R06(driver):
    # HONEST REAL BUG DETECTION (R-06):
    # UI spec error_password states 4..20 chars, so 21 chars MUST be rejected with MSG_28.
    # OpenCart 4.0.2.3 register.php L196 actually checks > 40, so it erroneously accepts 21 chars!
    AccountPage(driver, BASE_URL).register("An", "Phạm", _uniq_email("pw21_r06"), "Abcd12345678901234567", agree=True)
    err_els = driver.find_elements(By.ID, "error-password")
    err_txt = err_els[0].text if err_els else ""
    assert M.MSG_28_PASSWORD_LEN in err_txt, (
        f"[REAL BUG R-06 DETECTED] Expected rejection '{M.MSG_28_PASSWORD_LEN}' for 21-char password, "
        f"but OpenCart 4.0.2.3 accepted it and redirected to {driver.current_url} (register.php L196 validates > 40 instead of > 20)."
    )


def test_tc41_register_password_bva_max_php_plus_41(driver):
    AccountPage(driver, BASE_URL).register("An", "Phạm", _uniq_email("pw41"), "a" * 41, agree=True)
    assert M.MSG_28_PASSWORD_LEN in driver.find_element(By.ID, "error-password").text


@pytest.mark.parametrize("row", load_login_rows(), ids=lambda r: r["tc_id"])
def test_tc42_43_login_data_driven(driver, row):
    acc = AccountPage(driver, BASE_URL).login(row["email"], row["password"])
    if row["expect_success"] == "true":
        assert "customer_token=" in driver.current_url
        assert M.MSG_32_MY_ACCOUNT in acc.body_text()
    else:
        assert M.MSG_30_LOGIN_FAILED in acc.get_alert_text()


def test_tc44_login_lockout_after_5_failed_attempts_isolated(driver):
    # Uses isolated account lockout_test@test.vn so khachhang1@test.vn is never locked
    acc = AccountPage(driver, BASE_URL)
    last_alert = ""
    for i in range(7):
        acc.login("lockout_test@test.vn", f"WrongPass_{i}")
        last_alert = acc.get_alert_text()
        if M.MSG_31_LOGIN_LOCKED in last_alert:
            break
    assert M.MSG_31_LOGIN_LOCKED in last_alert, (
        f"[REAL BUG R-02 DETECTED] Expected lockout alert '{M.MSG_31_LOGIN_LOCKED}' after >5 failed attempts, "
        f"but received '{last_alert}' (catalog/controller/account/login.php L133-146 lacks `if (!$json)` guard, "
        f"so failed login overwrites error_attempts with error_login)."
    )


def test_tc46_customer_order_history_isolation(driver):
    acc = AccountPage(driver, BASE_URL).login("khachhang1@test.vn", "Test@1234")
    tok = driver.current_url.split("customer_token=")[-1].split("&")[0]
    acc.open(f"/index.php?route=account/order&language=vi-vn&customer_token={tok}")
    body = acc.body_text()
    assert "Lịch sử đơn hàng" in body
    assert "#1" in body
    assert "#2" in body
    assert "#3" not in body
    assert "#4" not in body
