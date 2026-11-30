# LLM AI Gateway Dashboard (SWE30009 Project)

A PHP web application for choosing LLM plans, with Selenium tests that run automatically on GitHub Actions.

![Ubuntu tests](https://github.com/YOUR-USERNAME/YOUR-REPO/actions/workflows/test-ubuntu.yml/badge.svg)
![Windows tests](https://github.com/YOUR-USERNAME/YOUR-REPO/actions/workflows/test-windows.yml/badge.svg)

## Run the tests locally

1. Start the site: `php -S localhost:8000` (from the repository folder), or use XAMPP.
2. Install Selenium: `pip install -r requirements.txt`
3. Run: `python tests/test_cases_result.py`

Set `BASE_URL` if the site is not at `http://localhost/swt/project/model.php`.