import { test, expect, assertNoPHPErrors, assertNoHorizontalScroll } from '../utils/fixtures';

test.describe('professional blog management', () => {
  test.beforeEach(async ({ page }) => {
    const login = await page.request.post('/api/admin/auth/login.php', {
      data: { email: 'admin.demo@conscious.test', password: 'DemoAdmin#2026!' },
    });
    expect(login.ok()).toBeTruthy();
  });

  test('admin blog list is live, paginated and linked to separate screens', async ({ page }) => {
    await page.goto('/admin/blogs');
    await expect(page.getByRole('heading', { name: 'Blog management' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Conscious Journal' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Create story', exact: true })).toHaveAttribute('href', '/conscious/admin/blogs/new');
    await expect(page.locator('#ab-count')).not.toHaveText('Loading records…');
    await assertNoPHPErrors(page);
    await assertNoHorizontalScroll(page);
  });

  test('separate article editor exposes content, publication and image controls', async ({ page }) => {
    await page.goto('/admin/blogs/new');
    await expect(page.getByRole('heading', { name: 'Create blog post' })).toBeVisible();
    await expect(page.getByLabel('Article title *')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Structured content' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Paragraph' })).toBeVisible();
    await expect(page.getByLabel('Status *')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Cover image' })).toBeVisible();
    await assertNoPHPErrors(page);
    await assertNoHorizontalScroll(page);
  });

  test('public journal renders database-backed stories', async ({ page }) => {
    const response = await page.request.get('/api/admin/blogs.php?per_page=1');
    expect(response.ok()).toBeTruthy();
    const data = await response.json();
    await page.goto('/blog');
    await expect(page.getByRole('heading', { name: 'Latest stories' })).toBeVisible();
    if (data.posts.length) {
      await expect(page.locator('.ci-story-card')).toHaveCount(data.stats.published);
    }
    await assertNoPHPErrors(page);
    await assertNoHorizontalScroll(page);
  });
});
