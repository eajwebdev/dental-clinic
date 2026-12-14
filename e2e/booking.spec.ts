import AxeBuilder from '@axe-core/playwright';
import { Page, expect, test } from '@playwright/test';

async function expectAccessible(page: Page) {
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).exclude('iframe').analyze();
    expect(results.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target).join(', ')}`)).toEqual([]);
}

const settle = (page: Page) => page.waitForTimeout(350);

test('a patient books online, then cancels from the private link', async ({ page }, info) => {
    await page.goto('/');
    await page.getByRole('button', { name: 'Book Now' }).first().click();

    const dialog = page.getByRole('dialog');
    await dialog.getByRole('button', { name: /^Whitening/ }).click();
    await dialog
        .getByRole('button', { name: /Available/ })
        .last()
        .click();
    await dialog.getByRole('button', { name: /AM|PM/ }).and(dialog.locator(':enabled')).first().click();
    await settle(page);
    await expectAccessible(page);
    await dialog.getByRole('button', { name: 'Continue', exact: true }).click();

    await dialog.getByLabel('Full name').fill('Maria Santos');
    await dialog.getByLabel('Mobile number').fill('12345');
    await settle(page);
    await expectAccessible(page);
    await dialog.getByRole('button', { name: 'Review booking' }).click();
    await dialog.getByRole('checkbox').check();
    await dialog.getByRole('button', { name: 'Confirm booking' }).click();

    // The server rejects the number and the form returns to the right step.
    await expect(dialog.getByText('Enter an 11-digit mobile number')).toBeVisible();
    await dialog.getByLabel('Mobile number').fill(info.project.name === 'phone' ? '0917 123 4567' : '0918 123 4567');
    await dialog.getByRole('button', { name: 'Review booking' }).click();
    await settle(page);
    await expectAccessible(page);
    await dialog.getByRole('button', { name: 'Confirm booking' }).click();

    await expect(dialog.getByText(/ADC-\d{8}-\d{4}/)).toBeVisible();
    await settle(page);
    await page.screenshot({ path: `test-results/success-${info.project.name}.png` });
    await dialog.getByRole('link', { name: 'View or cancel this booking' }).click();

    await expect(page.getByRole('heading', { name: 'Your booking' })).toBeVisible();
    await expectAccessible(page);
    await page.getByRole('button', { name: 'Cancel this booking' }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Cancel booking' }).click();
    await expect(page.getByText('Your appointment is cancelled.')).toBeVisible();
});

test('the landing page is accessible and never scrolls sideways', async ({ page }) => {
    for (const width of [360, 768, 1024, 1440]) {
        await page.setViewportSize({ width, height: 800 });
        await page.goto('/');
        await expect(page.getByRole('button', { name: /Closed/ }).first()).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
    }
    await expectAccessible(page);
});

test('the calendar works with the keyboard', async ({ page }, info) => {
    test.skip(info.project.name === 'phone', 'Phones use the swipeable week strip.');
    await page.goto('/');
    const today = page.locator('[aria-current="date"]:visible');
    const date = await today.getAttribute('data-date');
    await today.focus();
    await page.keyboard.press('PageDown');
    await expect(page.locator(':focus')).not.toHaveAttribute('data-date', date!);
    await page.keyboard.press('ArrowRight');
    const moved = await page.locator(':focus').getAttribute('data-date');
    await page.keyboard.press('Enter');
    await expect(page.locator(`[data-date="${moved}"]:visible`)).toHaveAttribute('aria-pressed', 'true');
});
