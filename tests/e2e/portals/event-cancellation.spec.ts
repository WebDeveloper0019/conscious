import { test, expect, assertNoPHPErrors } from '../utils/fixtures';

test.describe('event featured and cancellation controls', () => {
  test('public featured banner comes from the next featured event', async ({ page, goto }) => {
    const response = await page.request.get('/api/public/events.php?per_page=6');
    expect(response.ok()).toBeTruthy();
    const data = await response.json();
    expect(data.featured_event).toBeTruthy();
    await goto('/events/');
    await expect(page.locator('#ce-featured-title')).toHaveText(data.featured_event.title);
    await expect(page.locator('#ce-featured-link')).toHaveAttribute('href', new RegExp(encodeURIComponent(data.featured_event.id)));
    await assertNoPHPErrors(page);
  });

  test('admin sees cancellation impact and refund approval workspace without cancelling', async ({ page }) => {
    const login = await page.request.post('/api/admin/auth/login.php', {
      data: { email: 'admin.demo@conscious.test', password: 'DemoAdmin#2026!' },
    });
    expect(login.ok()).toBeTruthy();
    const list = await page.request.get('/api/admin/events.php?page=1&per_page=10');
    const listData = await list.json();
    expect(listData.events.length).toBeGreaterThan(0);
    const event = listData.events[0];
    await page.goto('/admin/events/' + encodeURIComponent(event.id));
    await expect(page.locator('#aer-title')).toHaveText(event.title);
    await page.getByRole('button', { name: 'Refunds' }).click();
    await expect(page.getByRole('heading', { name: 'Cancellation refunds' })).toBeVisible();
    await page.getByRole('button', { name: 'Cancel' }).click();
    await expect(page.getByRole('heading', { name: 'Cancel this event safely' })).toBeVisible();
    await expect(page.getByText('No automatic refunds:')).toBeVisible();
    await expect(page.locator('#aer-cancel-summary')).toContainText('Confirmed bookings');
    await page.locator('#aer-cancel-modal').evaluate((dialog: HTMLDialogElement) => dialog.close());
    await assertNoPHPErrors(page);
  });
});
