import AxeBuilder from '@axe-core/playwright';
import { Page, expect, test } from '@playwright/test';

const PAGES = [
    '',
    '/bookings',
    '/calendar?view=day',
    '/calendar?view=week',
    '/calendar?view=month',
    '/patients',
    '/clock',
    '/inventory',
    '/sales',
    '/expenses',
    '/attendance',
    '/employees',
    '/schedule',
    '/doctors',
    '/services',
    '/gallery',
    '/users',
    '/activity',
    '/settings',
];

test.beforeEach(async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Email').fill('admin@example.com');
    await page.getByLabel('Password', { exact: true }).fill('e2e-password');
    await page.getByRole('button', { name: 'Log in' }).click();
    await page.waitForURL('**/admin');
});

async function availability(page: Page, month: string) {
    return (await (await page.request.get(`/availability?month=${month}`)).json()).days as {
        date: string;
        status: string;
        slots: { time: string; remaining: number }[];
    }[];
}

/** The demo seeder fills one day completely and leaves others free. */
async function findDay(page: Page, wanted: string, withBookings = false) {
    const now = new Date();
    for (const offset of [0, 1]) {
        const month = new Date(Date.UTC(now.getFullYear(), now.getMonth() + offset, 1)).toISOString().slice(0, 7);
        const day = (await availability(page, month)).find(
            (item) => item.status === wanted && item.slots.length > 0 && (!withBookings || item.slots[0].remaining < 2),
        );
        if (day) return day;
    }
    throw new Error(`No ${wanted} day in the demo data`);
}

test('every admin page is accessible and fits the screen', async ({ page }) => {
    test.setTimeout(90_000);
    for (const path of PAGES) {
        await page.goto(`/admin${path}`);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
        expect(results.violations.map((v) => `${path} ${v.id}: ${v.nodes.map((n) => n.target).join(', ')}`)).toEqual([]);
        expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
    }
});

test('staff can add a Messenger booking to a full day only after a warning', async ({ page }, info) => {
    const full = await findDay(page, 'full');
    const name = `Walk In ${info.project.name}`;
    await page.goto('/admin/bookings');
    await page.getByRole('button', { name: 'Add booking' }).click();

    const dialog = page.getByRole('dialog');
    await dialog.getByLabel('Date').fill(full.date);
    await dialog.getByLabel('Time').selectOption(full.slots[0].time);
    await dialog.getByLabel('Patient name').fill(name);
    await dialog.getByLabel('Mobile number').fill('0917 555 0101');
    await dialog.getByRole('button', { name: 'Add booking' }).click();

    await expect(dialog.getByText('This would go over your limit.')).toBeVisible();
    await dialog.getByRole('button', { name: 'Add anyway' }).click();
    await expect(dialog).toBeHidden();
    await page.goto(`/admin/bookings?search=${encodeURIComponent(name)}`);
    await expect(page.getByRole('link', { name })).toBeVisible();
});

test('dragging a booking to another time reschedules it', async ({ page }, info) => {
    test.skip(info.project.name === 'phone', 'Phones use the reschedule form instead');
    const day = await findDay(page, 'available', true);
    // Tall enough that nothing scrolls between pressing the mouse and moving it.
    await page.setViewportSize({ width: 1280, height: 1400 });
    await page.goto(`/admin/calendar?view=week&date=${day.date}`);

    const free = day.slots[day.slots.length - 1].time;
    const booking = page.locator(`[data-slot-cell^="${day.date}"] a`).first();
    const name = (await booking.innerText()).split('\n')[0];
    await booking.dragTo(page.locator(`[data-slot-cell="${day.date} ${free}"]`));
    await page.getByRole('dialog').getByRole('button', { name: 'Move booking' }).click();

    await expect(page.getByRole('dialog')).toBeHidden();
    await expect(page.locator(`[data-slot-cell="${day.date} ${free}"]`).getByText(name)).toBeVisible();
});

test('closing a day with bookings lists every patient first', async ({ page }, info) => {
    test.skip(info.project.name === 'phone', 'Changes shared data, so it runs once');
    const full = await findDay(page, 'full');
    await page.goto(`/admin/schedule?month=${full.date.slice(0, 7)}`);
    await page
        .getByRole('button', { name: new RegExp(`${Number(full.date.slice(8))}\\. Open`) })
        .first()
        .click();
    await page.getByLabel('Hours').selectOption('closed');
    await page.getByRole('button', { name: 'Save day' }).click();

    const dialog = page.getByRole('dialog');
    await expect(dialog.getByText('Some bookings no longer fit')).toBeVisible();
    expect(await dialog.getByRole('listitem').count()).toBeGreaterThan(5);
    await dialog.getByRole('button', { name: 'Go back' }).click();
    expect((await findDay(page, 'full')).date).toBe(full.date);
});

test('the month schedule exports as an image', async ({ page }, info) => {
    await page.goto('/admin/schedule');
    const download = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Export month as image' }).click();
    const file = await download;
    expect(file.suggestedFilename()).toMatch(/^alipan-schedule-\d{4}-\d{2}\.png$/);
    await file.saveAs(`test-results/poster-${info.project.name}.png`);
});

test('Messenger mode sends patients to Messenger with their chosen time', async ({ page, context }) => {
    await context.route('https://m.me/**', (route) => route.fulfill({ body: 'Messenger' }));
    await page.goto('/admin/settings');
    await page.getByText('Messenger', { exact: true }).click();
    await page.getByLabel('Messenger page name').fill('https://m.me/alipandental');
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.getByText('Settings saved.')).toBeVisible();

    await page.goto('/');
    await page.getByRole('button', { name: 'Book Now' }).first().click();
    const dialog = page.getByRole('dialog');
    await dialog.getByRole('button', { name: /^Whitening/ }).click();
    await dialog
        .getByRole('button', { name: /Available/ })
        .last()
        .click();
    await dialog.getByRole('button', { name: /AM|PM/ }).and(dialog.locator(':enabled')).first().click();
    await expect(dialog.getByRole('button', { name: 'Continue', exact: true })).toHaveCount(0);
    const popup = context.waitForEvent('page');
    await dialog.getByRole('button', { name: 'Continue in Messenger' }).click();
    const messenger = await popup;
    await messenger.waitForURL(/^https:\/\/m\.me\/alipandental/);
    expect(decodeURIComponent(messenger.url())).toContain('Whitening');

    await page.goto('/admin/settings');
    await page.getByText('Online', { exact: true }).click();
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.getByText('Settings saved.')).toBeVisible();
});

test('the time clock runs face detection and says when no face is seen', async ({ page }) => {
    test.setTimeout(90_000);
    await page.goto('/admin/clock');
    const scan = page.getByRole('button', { name: 'Scan my face' });
    // The models download and the camera starts before the button turns on.
    await expect(scan).toBeEnabled({ timeout: 60_000 });
    await scan.click();
    await expect(page.getByText('No face found. Look straight at the camera.')).toBeVisible({ timeout: 30_000 });
});

test('expenses and stock can be recorded', async ({ page }) => {
    await page.goto('/admin/expenses');
    await page.getByLabel('Amount (₱)').fill('1250');
    await page.getByLabel('What for').fill('E2E gloves');
    await page.getByRole('button', { name: 'Add expense' }).click();
    await expect(page.getByRole('button', { name: 'Edit E2E gloves' })).toBeVisible();

    await page.goto('/admin/inventory');
    await page.getByLabel('Item').fill('E2E cotton rolls');
    await page.getByLabel('On hand now').fill('10');
    await page.getByLabel('Warn at').fill('5');
    await page.getByRole('button', { name: 'Add item' }).click();
    await page.getByRole('button', { name: 'Update stock of E2E cotton rolls' }).click();
    await page.getByLabel('How many (pcs)').fill('6');
    await page.getByRole('dialog').getByRole('button', { name: 'Save' }).click();
    await expect(page.getByText('4 pcs').first()).toBeVisible();
    await expect(page.getByText('Low', { exact: true }).first()).toBeVisible();
});
