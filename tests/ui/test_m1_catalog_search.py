# -*- coding: utf-8 -*-
import csv
import os
import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select
from conftest import BASE_URL
from pages.storefront_page import StorefrontPage
import messages as M


def load_search_rows():
    p = os.path.join(os.path.dirname(__file__), "data", "search_data.csv")
    with open(p, encoding="utf-8") as f:
        return list(csv.DictReader(f))


def test_tc01_valid_category_displays_products(driver):
    page = StorefrontPage(driver, BASE_URL).open_category(20)
    h2 = page.wait_visible((By.CSS_SELECTOR, "#content h2")).text
    assert "Máy tính để bàn" in h2
    assert len(driver.find_elements(By.CSS_SELECTOR, "#product-list .product-thumb")) > 0


def test_tc02_invalid_category_not_found(driver):
    page = StorefrontPage(driver, BASE_URL).open_category(99999)
    assert M.MSG_01_CATEGORY_NOT_FOUND in page.body_text()


def test_tc03_sort_price_asc_and_list_grid_toggle(driver):
    page = StorefrontPage(driver, BASE_URL).open_category(20)
    sel = Select(page.wait_visible((By.ID, "input-sort")))
    for opt in sel.options:
        if "p.price" in (opt.get_attribute("value") or "") and "ASC" in (opt.get_attribute("value") or ""):
            sel.select_by_visible_text(opt.text)
            break
    page.wait_visible((By.ID, "product-list"))
    page.js_click(page.wait_clickable((By.ID, "button-list")))
    assert "product-list" in driver.find_element(By.ID, "product-list").get_attribute("class")
    page.js_click(page.wait_clickable((By.ID, "button-grid")))
    assert "product-list" not in driver.find_element(By.ID, "product-list").get_attribute("class")


def test_tc04_empty_category_software(driver):
    page = StorefrontPage(driver, BASE_URL).open_category(17)
    assert M.MSG_02_CATEGORY_EMPTY in page.body_text()


def test_tc05_product_detail_iphone_in_stock(driver):
    page = StorefrontPage(driver, BASE_URL).open_product(40)
    txt = page.body_text()
    assert "iPhone" in txt
    assert "product 11" in txt
    assert M.MSG_03_IN_STOCK in txt


def test_tc06_invalid_product_not_found(driver):
    page = StorefrontPage(driver, BASE_URL).open_product(99999)
    assert M.MSG_04_PRODUCT_NOT_FOUND in page.body_text()


@pytest.mark.parametrize("row", load_search_rows(), ids=lambda r: r["tc_id"])
def test_tc07_08_09_search_data_driven(driver, row):
    page = StorefrontPage(driver, BASE_URL).search_header(row["keyword"])
    assert M.MSG_05_SEARCH_TITLE in driver.title
    body = page.body_text()
    if row["expect_found"] == "true":
        assert row["expected_text"] in body
    else:
        assert M.MSG_06_SEARCH_NO_RESULT in body


def test_tc10_advanced_search_category_and_description(driver):
    page = StorefrontPage(driver, BASE_URL).search_advanced("Intel", category_id=18, sub_cat=True, in_desc=True)
    assert M.MSG_05_SEARCH_TITLE in driver.title
    assert len(driver.find_elements(By.CSS_SELECTOR, "#product-list .product-thumb")) > 0
