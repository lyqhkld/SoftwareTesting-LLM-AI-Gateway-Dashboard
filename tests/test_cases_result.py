import base64
import csv
import os
import sys
import time
from decimal import Decimal, InvalidOperation
from pathlib import Path

from selenium import webdriver
from selenium.common.exceptions import (
    StaleElementReferenceException,
    TimeoutException,
    WebDriverException,
)
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait

# settings
ROOT = Path(__file__).resolve().parent
CSV_FILE = ROOT / "test_cases.csv"
SHOT_DIR = ROOT / "screenshots"
SHOT_PREFIX = "tests/screenshots"  # only used for the text printed in the console

BASE_URL = os.getenv("BASE_URL", "http://localhost/swt/project/model.php")
HEADLESS = os.getenv("HEADLESS", "0") == "1"
PAUSE = os.getenv("PAUSE", "0") == "1"
REPORT_DIR = os.getenv("REPORT_DIR", "")
NUM_MODELS = 8
LINE = "-" * 75

# (a) read CSV
def load_cases(path):
    """Read the CSV. The 8 columns just before 'Batch' are the model quantities."""
    if not path.exists():
        sys.exit("ERROR: test case file not found: " + str(path))

    with open(path, newline="", encoding="utf-8-sig") as f:
        rows = list(csv.reader(f))

    header = [h.strip() for h in rows[0]]
    needed = ["ID", "Strategy", "Batch",
              "Expected_Subtotal", "Expected_SST", "Expected_Total"]
    missing = [h for h in needed if h not in header]
    if missing:
        sys.exit("ERROR: CSV is missing column(s): " + ", ".join(missing))

    col = {name: header.index(name) for name in needed}
    first_qty = col["Batch"] - NUM_MODELS
    if first_qty < 0:
        sys.exit("ERROR: expected " + str(NUM_MODELS) + " quantity columns before 'Batch'")

    cases = []
    for r in rows[1:]:
        if not any(cell.strip() for cell in r):
            continue  # skip blank lines
        case_id = r[col["ID"]].strip()
        cases.append({
            "number": case_id.upper().replace("TC", ""),
            "strategy": r[col["Strategy"]].strip(),
            "qty": [c.strip() for c in r[first_qty:col["Batch"]]],
            "batch": r[col["Batch"]].strip().lower() in ("1", "yes", "y", "true"),
            "expected": {
                "subtotal": r[col["Expected_Subtotal"]].strip(),
                "sst": r[col["Expected_SST"]].strip(),
                "total": r[col["Expected_Total"]].strip(),
            },
        })
    return cases

# helpers
def to_decimal(text):
    """'RM1,234.50' -> Decimal('1234.50'); returns None if it is not a number."""
    try:
        return Decimal(text.replace("RM", "").replace(",", "").strip())
    except InvalidOperation:
        return None

def make_driver():
    opts = Options()
    opts.add_argument("--window-size=1400,1200")
    if HEADLESS:
        opts.add_argument("--headless=new")
        opts.add_argument("--no-sandbox")
        opts.add_argument("--disable-dev-shm-usage")
    return webdriver.Chrome(options=opts)

def save_cart_shot(driver, case):
    """Save a full-page screenshot (header to footer) of the cart page."""
    path = SHOT_DIR / ("testcase" + case["number"] + "_cart.png")
    try:
        # Chrome DevTools: capture the whole page height, not just the visible part
        metrics = driver.execute_cdp_cmd("Page.getLayoutMetrics", {})
        size = metrics.get("cssContentSize") or metrics["contentSize"]
        data = driver.execute_cdp_cmd("Page.captureScreenshot", {
            "format": "png",
            "captureBeyondViewport": True,
            "clip": {"x": 0, "y": 0,
                     "width": size["width"], "height": size["height"], "scale": 1},
        })
        path.write_bytes(base64.b64decode(data["data"]))
    except (WebDriverException, KeyError):
        driver.save_screenshot(str(path))  # fallback: visible area only

# (c) to (d) run one case
def run_case(driver, case):
    wait = WebDriverWait(driver, 10)

    # Start every case with a fresh session so the cart is empty
    driver.get(BASE_URL)
    driver.delete_all_cookies()
    driver.get(BASE_URL)  # (c) open the web app
    wait.until(EC.element_to_be_clickable((By.ID, "calc-btn")))

    for n, qty in enumerate(case["qty"], start=1):  # (d) feed the test case
        field = driver.find_element(By.ID, "qty-" + str(n))
        field.clear()
        field.send_keys(qty)

    def set_batch(d):
        toggle = d.find_element(By.ID, "batch-toggle")
        if toggle.is_selected() != case["batch"]:
            d.find_element(By.CSS_SELECTOR, "label.switch").click()
        return toggle.is_selected() == case["batch"]

    wait.until(set_batch)

    driver.find_element(By.ID, "calc-btn").click()  # click Calculate Usage

    # Wait for either the cart page or an error message, tolerating the page change that makes old element references stale.
    def cart_or_error(d):
        try:
            if "cart.php" in d.current_url:
                return True
            return d.find_element(By.ID, "error-msg").text.strip() != ""
        except StaleElementReferenceException:
            return False

    wait.until(cart_or_error)

    if "cart.php" not in driver.current_url:
        error_text = driver.find_element(By.ID, "error-msg").text.strip()
        return {"note": "validation error: " + error_text}
    if driver.find_elements(By.ID, "empty-msg"):
        return {"note": "cart is empty"}

    actual = {
        "subtotal": driver.find_element(By.ID, "subtotal").text,
        "sst": driver.find_element(By.ID, "sst").text,
        "total": driver.find_element(By.ID, "cart-total").text,
    }
    save_cart_shot(driver, case)  # evidence: final bill
    actual["screenshot"] = True
    return actual

# (e) compare
def judge(expected, actual):
    """Return (passed, reason). Subtotal, SST and total must all match."""
    if "note" in actual:
        return False, actual["note"]
    wrong = []
    for key in ["subtotal", "sst", "total"]:
        if to_decimal(actual[key]) != to_decimal(expected[key]):
            wrong.append(key + " expected RM" + expected[key] +
                        ", got " + actual[key].replace("RM", ""))
    return len(wrong) == 0, "; ".join(wrong)

# (f) print the result
def show(case, passed, actual, reason, seconds):
    if "total" in actual:
        actual_total = "RM" + actual["total"].replace("RM", "")
    else:
        actual_total = "N/A"

    print(LINE)
    print("Test Case " + case["number"] + ": " + case["strategy"])
    if case["batch"]:
        print("Batch API discount: Enabled")
    else:
        print("Batch API discount: Disabled")
    print("Expected Total: RM" + case["expected"]["total"])
    print("Actual Total: " + actual_total)
    if passed:
        print("Status: ✓ Passed")
    else:
        print("Status: ✗ Failed")
        print("Reason: " + reason)
    print("Duration: %.3f seconds" % seconds)
    print("")
    if "screenshot" in actual:
        print("# Cart screenshot saved: " + SHOT_PREFIX + "/testcase" + case["number"] + "_cart.png")
    else:
        print("# Cart screenshot saved: not available (cart page was not reached)")
    print(LINE)
    print("")

# (g) generate HTML report
def write_report(results, report_dir):
    """Write an HTML test report if REPORT_DIR is set."""
    report_path = Path(report_dir) / "test_report.html"
    report_path.parent.mkdir(parents=True, exist_ok=True)

    passed_count = sum(1 for r in results if r["passed"])
    failed_count = len(results) - passed_count
    total_time = sum(r["seconds"] for r in results)

    rows = ""
    for r in results:
        status = "Passed" if r["passed"] else "Failed"
        colour = "#2e7d32" if r["passed"] else "#c62828"
        reason = r["reason"] if not r["passed"] else ""
        actual_total = r["actual_total"].replace("RM", "") if r["actual_total"] != "N/A" else "N/A"
        rows += (
            "<tr>"
            f"<td>TC{r['number']}</td>"
            f"<td>{r['strategy']}</td>"
            f"<td>{'Enabled' if r['batch'] else 'Disabled'}</td>"
            f"<td>RM{actual_total}</td>"
            f"<td style='color:{colour};font-weight:bold'>{status}</td>"
            f"<td>{r['seconds']:.3f}</td>"
            f"<td>{reason}</td>"
            "</tr>"
        )

    html = f"""<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <title>Selenium Test Report</title>

        <style>
            body {{ font-family: Arial, sans-serif; margin: 40px; }}
            h1 {{ color: #333; }}
            .summary {{ background: #f5f5f5; padding: 15px; border-radius: 5px; margin-bottom: 20px; }}
            table {{ border-collapse: collapse; width: 100%; }}
            th, td {{ border: 1px solid #ccc; padding: 8px; text-align: left; }}
            th {{ background: #f5f5f5; }}
            .passed {{ color: #2e7d32; font-weight: bold; }}
            .failed {{ color: #c62828; font-weight: bold; }}
        </style>
    </head>

    <body>
        <h1>Selenium Test Report - LLM AI Gateway Dashboard</h1>
        <div class="summary">
            <p><b>Total Tests:</b> {len(results)} | <b>Passed:</b> {passed_count} | <b>Failed:</b> {failed_count} | <b>Total Execution Time:</b> {total_time:.3f} seconds</p>
        </div>

        <table>
            <tr>
                <th>Test Case</th>
                <th>Strategy</th>
                <th>Batch API</th>
                <th>Actual Total</th>
                <th>Status</th>
                <th>Duration (s)</th>
                <th>Failure Reason</th>
            </tr>
            {rows}
        </table>
    </body>
</html>"""
    report_path.write_text(html, encoding="utf-8")
    print(f"Report written to: {report_path}")

# main
def main():
    try:
        sys.stdout.reconfigure(encoding="utf-8")  # so the tick symbols print on Windows
    except (AttributeError, ValueError):
        pass

    cases = load_cases(CSV_FILE)
    SHOT_DIR.mkdir(exist_ok=True)

    try:
        driver = make_driver()  # (b) launch browser
    except WebDriverException as err:
        sys.exit("ERROR: could not start Chrome: " + str(err.msg))

    passed_count = 0
    started = time.time()
    results = []
    try:
        for case in cases:  # (g) repeat for all cases
            t0 = time.time()
            actual = None
            passed, reason = False, ""
            for attempt in range(2):  # retry once on transient Chrome errors
                try:
                    actual = run_case(driver, case)
                    passed, reason = judge(case["expected"], actual)
                    break
                except (WebDriverException, TimeoutException, RuntimeError) as err:
                    detail = str(err).splitlines()[0] if str(err) else ""
                    if attempt == 0 and ("does not belong to the document" in detail
                                         or "unhandled inspector error" in detail):
                        print(f"Transient Chrome error on TC{case['number']}, retrying...")
                        time.sleep(1)
                        continue
                    actual = {"note": "test could not run (" + type(err).__name__ + ": " + detail + ")"}
                    passed, reason = False, actual["note"]
                    break
            seconds = time.time() - t0

            show(case, passed, actual, reason, seconds)
            results.append({
                "number": case["number"],
                "strategy": case["strategy"],
                "batch": case["batch"],
                "passed": passed,
                "reason": reason,
                "seconds": seconds,
                "actual_total": actual.get("total", "N/A"),
            })
            if passed:
                passed_count += 1
            if PAUSE:
                input("Take your console screenshot, then press Enter to continue...")
    finally:
        driver.quit()

    if REPORT_DIR:
        write_report(results, REPORT_DIR)

    failed_count = len(cases) - passed_count
    print("Summary: " + str(passed_count) + "/" + str(len(cases)) + " passed, " +
          str(failed_count) + " failed (%.3f seconds in total)" % (time.time() - started))
    if failed_count > 0:
        sys.exit(1)

if __name__ == "__main__":
    main()