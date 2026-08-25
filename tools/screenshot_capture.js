
const { chromium } = require('playwright');

const BASE = 'http://127.0.0.1:8899';
const OUT = __dirname + '/../docs/screenshots-full';

(async () => {
  const browser = await chromium.launch({ args: ['--no-sandbox'] });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  // 1. Login page
  await page.goto(`${BASE}/auth/login.php`);
  await page.waitForTimeout(300);
  await page.screenshot({ path: `${OUT}/01_login.png` });

  // 2. Log in
  await page.fill('#username', 'admin');
  await page.fill('#password', 'Admin@123');
  await page.click('button[type=submit]');
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${OUT}/02_dashboard.png`, fullPage: true });

  // 3. Books list
  await page.goto(`${BASE}/books/list.php`);
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${OUT}/03_books_list.png`, fullPage: true });

  // 4. Add book form
  await page.goto(`${BASE}/books/create.php`);
  await page.waitForLoadState('networkidle');
  await page.fill('#title', 'The Pragmatic Programmer');
  await page.fill('#author', 'David Thomas, Andrew Hunt');
  await page.fill('#isbn', '9780135957059');
  await page.fill('#category', 'Software Engineering');
  await page.fill('#publisher', 'Addison-Wesley');
  await page.fill('#publish_year', '2019');
  await page.fill('#shelf_location', 'A1-05');
  await page.fill('#total_copies', '2');
  await page.screenshot({ path: `${OUT}/04_add_book_form.png`, fullPage: true });
  await page.click('button[type=submit]');
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${OUT}/05_books_list_after_add.png`, fullPage: true });

  // 5. Edit book
  const editLink = await page.$('a:has-text("Edit")');
  await editLink.click();
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${OUT}/06_edit_book_form.png`, fullPage: true });

  // 6. Members list
  await page.goto(`${BASE}/members/list.php`);
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${OUT}/07_members_list.png`, fullPage: true });

  // 7. Add member form
  await page.goto(`${BASE}/members/create.php`);
  await page.waitForLoadState('networkidle');
  await page.fill('#full_name', 'Sanduni Rathnayake');
  await page.fill('#email', 'sanduni.r@example.com');
  await page.fill('#phone', '0765551234');
  await page.fill('#address', '22 Lake Road, Kurunegala');
  await page.screenshot({ path: `${OUT}/08_add_member_form.png`, fullPage: true });
  await page.click('button[type=submit]');
  await page.waitForLoadState('networkidle');

  // 8. Issue a book (loan create)
  await page.goto(`${BASE}/loans/create.php`);
  await page.waitForLoadState('networkidle');
  await page.selectOption('#book_id', { index: 1 });
  await page.selectOption('#member_id', { index: 1 });
  await page.screenshot({ path: `${OUT}/09_issue_book_form.png`, fullPage: true });
  await page.click('button[type=submit]');
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${OUT}/10_loans_list.png`, fullPage: true });

  // 9. Return book page
  const returnLink = await page.$('a:has-text("Return")');
  if (returnLink) {
    await returnLink.click();
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: `${OUT}/11_return_book.png`, fullPage: true });
    await page.click('button[type=submit]');
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: `${OUT}/12_loans_list_after_return.png`, fullPage: true });
  }

  // 10. Dashboard final
  await page.goto(`${BASE}/index.php`);
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${OUT}/13_dashboard_final.png`, fullPage: true });

  await browser.close();
  console.log('Screenshots captured successfully.');
})().catch(err => { console.error(err); process.exit(1); });
