# LLM AI Gateway Dashboard (SWE30009 Project)

A PHP web application for choosing LLM plans, with Selenium functional tests that run automatically on GitHub Actions.

![Ubuntu tests](https://github.com/lyqhkld/SoftwareTesting-LLM-AI-Gateway-Dashboard/actions/workflows/test-ubuntu.yml/badge.svg)
![Windows tests](https://github.com/lyqhkld/SoftwareTesting-LLM-AI-Gateway-Dashboard/actions/workflows/test-windows.yml/badge.svg)

## About

This project tests the LLM AI Gateway Dashboard web application. The test script reads test cases from `tests/test_cases.csv`, drives the site in Chrome using Selenium, and reports whether each case passed or failed.

## Requirements

- PHP 8 or later
- Python 3
- Google Chrome
- Selenium (installed from `requirements.txt`)

## Run the tests locally

1. Start the site from the repository folder:

   ```powershell
   php -S localhost:8000
   ```

   Or use XAMPP and place the project in `htdocs/swt/project/`.

2. Install Selenium:

   ```powershell
   pip install -r requirements.txt
   ```

3. Tell the script where the site is.

   With `php -S`, run:

   ```powershell
   $env:BASE_URL="http://localhost:8000/model.php"
   ```

   With XAMPP, the script's default address is already correct, so you can skip this step.

4. Run the tests:

   ```powershell
   python tests/test_cases_result.py
   ```

5. To run Chrome without opening a window, set:

   ```powershell
   $env:HEADLESS="1"
   ```

## Run the tests on GitHub Actions

The tests run manually from the Actions tab:

- **Ubuntu:** `.github/workflows/test-ubuntu.yml`
- **Windows:** `.github/workflows/test-windows.yml`

Each workflow checks out the code, sets up Python, installs dependencies, verifies the browser, driver and PHP, starts a PHP web server, and runs the Selenium test script. The workflows use a 30-minute timeout and are triggered with `workflow_dispatch`. [140]

## Project structure

```text
model.php
cart.php
includes/
assets/
tests/
  test_cases.csv
  test_cases_result.py
requirements.txt
README.md
.github/workflows/
  test-ubuntu.yml
  test-windows.yml
```

## Notes

- The test script reads `BASE_URL` and `HEADLESS` from environment variables.
- Test screenshots are saved to `tests/screenshots/` and are ignored by Git.
- The Windows badge shows no status until `test-windows.yml` is added and has run once.