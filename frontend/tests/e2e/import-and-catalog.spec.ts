import { expect, test } from '@playwright/test';
import { importSummary, productDetail, products } from './helpers/mock-data';

test('import page upload, summary rendering, catalog list and detail navigation', async ({ page }) => {
  let importRequestSeen = false;

  await page.route('**/*', async (route) => {
    const url = new URL(route.request().url());
    if (url.pathname === '/api/import') {
      importRequestSeen = true;
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify(importSummary),
      });
      return;
    }

    if (url.pathname === '/api/products/1') {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify(productDetail),
      });
      return;
    }

    if (url.pathname === '/api/products') {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify(products),
      });
      return;
    }

    await route.fallback();
  });

  await page.goto('/import');
  await expect(page.getByRole('heading', { name: 'Import Products from XLSX' })).toBeVisible();

  const fileInput = page.locator('input[type="file"]');
  await fileInput.setInputFiles({
    name: 'valid-import.xlsx',
    mimeType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    buffer: Buffer.from('dummy'),
  });

  await page.getByRole('button', { name: 'Start Import' }).click();
  await expect
    .poll(() => importRequestSeen, {
      timeout: 5000,
      message: 'Import request should be sent',
    })
    .toBeTruthy();
  await expect(page.getByRole('heading', { name: 'Import Summary' })).toBeVisible();
  await expect(page.getByText('Inserted: 2')).toBeVisible();
  await expect(page.getByText('Updated: 1')).toBeVisible();
  await expect(page.getByText('Skipped: 0')).toBeVisible();
  await expect(page.getByText('IMAGE_DOWNLOAD_FAILED')).toBeVisible();

  await page.getByRole('link', { name: 'Open catalog list' }).click();
  await expect(page).toHaveURL(/\/products$/);
  await expect(page.getByRole('heading', { name: 'Products' })).toBeVisible();
  await expect(page.getByText('E2E Product')).toBeVisible();

  await page.getByRole('link', { name: 'Open' }).click();
  await expect(page).toHaveURL(/\/products\/1$/);
  await expect(page.getByRole('heading', { name: 'E2E Product' })).toBeVisible();
  await expect(page.getByText('Color')).toBeVisible();
  await expect(page.getByText('Black')).toBeVisible();
  await expect(page.getByText('https://cdn.example/e2e.jpg')).toBeVisible();
});
