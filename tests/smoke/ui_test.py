"""Optional local UI test. Install Playwright and Chromium in a test environment."""
from pathlib import Path
import os
from playwright.sync_api import sync_playwright, expect

base = os.environ.get("STOCKDESK_TEST_URL", "http://127.0.0.1:8178").rstrip("/")
docs=Path(__file__).resolve().parents[2]/"docs"
docs.mkdir(exist_ok=True)
with sync_playwright() as p:
    launch={}
    if os.environ.get("STOCKDESK_CHROMIUM"): launch["executable_path"]=os.environ["STOCKDESK_CHROMIUM"]
    browser=p.chromium.launch(headless=True, **launch)
    page=browser.new_page(viewport={"width":1440,"height":900},device_scale_factor=1)
    errors=[]
    page.on("pageerror", lambda e: errors.append(str(e)))
    response=page.goto(base, wait_until="networkidle")
    assert response and response.ok
    expect(page.locator("#connection")).to_have_text("Database connected")
    expect(page.locator("#product-count")).to_have_text("6")
    print("PASS dashboard loads real database")
    page.locator("#search").fill("notebook")
    expect(page.locator("#products tr")).to_have_count(1)
    expect(page.locator("#products tr")).to_contain_text("Everyday notebook")
    page.locator("#search").fill("no-match")
    expect(page.locator("#products tr")).to_have_text("No matching products.")
    page.locator("#search").clear()
    expect(page.locator("#products tr")).to_have_count(6)
    print("PASS product search and empty results")
    before=int(page.locator("#unit-count").inner_text())
    page.locator("#customer").fill("Demo studio")
    page.locator(".line select").first.select_option("3")
    page.locator("#add-line").click()
    assert page.locator(".line").last.locator("option[value='3']").evaluate("(option) => option.disabled")
    page.locator(".line select").last.select_option("4")
    page.locator(".line input").first.fill("2")
    assert "327.00" in page.locator("#estimated-total").inner_text()
    page.locator("#submit").click()
    expect(page.locator("#feedback")).to_contain_text("saved.")
    expect(page.locator("#unit-count")).to_have_text(str(before-3))
    expect(page.locator("#order-history tr").first).to_contain_text("Demo studio")
    page.reload(wait_until="networkidle")
    expect(page.locator("#order-history tr").first).to_contain_text("Demo studio")
    expect(page.locator("#unit-count")).to_have_text(str(before-3))
    print("PASS multiple items, duplicate exclusion, client totals, submit, real persistence after reload")
    page.screenshot(path=str(docs/"stockdesk-desktop.png"), full_page=True)
    mobile=browser.new_page(viewport={"width":390,"height":844},device_scale_factor=1,is_mobile=True,has_touch=True)
    mobile.goto(base,wait_until="networkidle")
    expect(mobile.locator("#connection")).to_have_text("Database connected")
    assert mobile.evaluate("document.documentElement.scrollWidth <= innerWidth"), "Mobile page overflows viewport"
    mobile.screenshot(path=str(docs/"stockdesk-mobile.png"),full_page=True)
    print("PASS 390px mobile layout: no horizontal page overflow")
    assert not errors, errors
    print("PASS browser console: no uncaught page errors")
    browser.close()
