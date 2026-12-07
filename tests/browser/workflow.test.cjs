'use strict';

const assert = require('node:assert/strict');
const { randomUUID } = require('node:crypto');
const { after, before, test } = require('node:test');
const { AxeBuilder } = require('@axe-core/playwright');
const { chromium } = require('playwright');

const baseUrl = process.env.TASKTRACK_TEST_URL;
const password = 'Fictional student password 12';
let browser;

before(async () => {
    assert.ok(baseUrl, 'Set TASKTRACK_TEST_URL to a server backed by an isolated test database.');
    const url = new URL(baseUrl);
    assert.ok(['127.0.0.1', 'localhost'].includes(url.hostname), 'The browser suite requires a local test server.');
    browser = await chromium.launch({
        executablePath: process.env.TASKTRACK_CHROMIUM_PATH,
        args: ['--disk-cache-size=1048576'],
    });
});

after(async () => {
    await browser?.close();
});

function route(name, parameters = {}) {
    const url = new URL('index.php', baseUrl);
    url.search = new URLSearchParams({ page: name, ...parameters });
    return url.toString();
}

function email() {
    return `browser-${randomUUID()}@example.test`;
}

async function register(page, address, secret = password) {
    await page.goto(route('register'));
    await page.getByLabel('Full name').fill('Fictional Student');
    await page.getByLabel('Email address').fill(address);
    await page.locator('#password').fill(secret);
    await page.getByLabel('Confirm password').fill(secret);
    await page.getByRole('button', { name: 'Create account' }).click();
}

async function login(page, address, secret = password) {
    await page.goto(route('login'));
    await page.getByLabel('Email address').fill(address);
    await page.locator('#password').fill(secret);
    await page.getByRole('button', { name: 'Log in', exact: true }).click();
}

function manilaDate(offsetDays) {
    const date = new Date(Date.now() + offsetDays * 24 * 60 * 60 * 1000);
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
    }).formatToParts(date);
    const fields = Object.fromEntries(parts.map(({ type, value }) => [type, value]));
    return `${fields.year}-${fields.month}-${fields.day}`;
}

async function addAssignment(page, values) {
    await page.goto(route('add'));
    await page.getByLabel('Title').fill(values.title);
    await page.getByLabel('Subject').fill(values.subject);
    await page.getByLabel('Due date').fill(values.due_date);
    await page.getByLabel('Status').selectOption(values.status);
    await page.getByLabel('Description').fill(values.description ?? '');
    await page.getByRole('button', { name: 'Save assignment' }).click();
    assert.equal(await page.getByRole('status').innerText(), 'Assignment added.');
}

async function assertCounts(page, expected) {
    for (const [metric, count] of Object.entries(expected)) {
        assert.equal(await page.locator(`[data-metric="${metric}"] dd`).innerText(), String(count));
    }
}

test('FR-01 and FR-02 registration, login, session renewal and logout', async () => {
    const page = await browser.newPage();
    const address = email();
    const invalidCredential = 'The email or password is incorrect.';
    try {
        await page.goto(route('dashboard'));
        assert.equal(page.url(), route('login'));
        assert.equal((await page.request.post(route('register'), { form: {} })).status(), 403);

        await register(page, address, 'abcdefghijk');
        assert.equal(await page.locator('#password-error').innerText(), 'Use 12 to 128 characters for your password.');
        assert.equal(await page.getByLabel('Email address').inputValue(), address);
        assert.equal(await page.locator('#password').inputValue(), '');
        const token = await page.locator('input[name="_csrf"]').inputValue();
        const mismatched = await page.request.post(route('register'), {
            form: { _csrf: token, name: 'Student', email: address, password, confirmation: 'different' },
        });
        assert.equal(mismatched.status(), 422);
        assert.match(await mismatched.text(), /Enter the same password again/);

        await register(page, address, 'abcdefghijkl');
        assert.equal(await page.getByRole('status').innerText(), 'Your account is ready. Log in to get started.');
        await register(page, address.toUpperCase());
        assert.equal(await page.locator('#email-error').innerText(), 'An account already uses this email address.');

        await login(page, email());
        assert.equal(await page.getByRole('alert').innerText(), invalidCredential);
        await login(page, address);
        assert.equal(await page.getByRole('alert').innerText(), invalidCredential);
        const [before] = await page.context().cookies();

        await login(page, address, 'abcdefghijkl');
        assert.equal(await page.getByRole('heading', { name: 'Dashboard', exact: true }).innerText(), 'Dashboard');
        const [after] = await page.context().cookies();
        assert.notEqual(after.value, before.value);
        assert.equal(after.httpOnly, true);
        assert.equal(after.sameSite, 'Lax');
        assert.equal((await page.request.get(route('logout'))).status(), 405);

        await page.getByRole('button', { name: 'Log out' }).click();
        assert.equal(page.url(), route('login'));
        await page.goto(route('assignments'));
        assert.equal(page.url(), route('login'));
    } finally {
        await page.context().close();
    }
});

test('FR-03 to FR-07 assignment CRUD, date boundaries, filters and ownership', async () => {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    const other = await browser.newPage();
    const address = email();
    const record = {
        title: "Mia's HTML <div> & notes", subject: 'Web', description: 'Read <div> examples.',
        due_date: manilaDate(-1), status: 'Pending',
    };
    try {
        await register(page, address);
        await login(page, address);
        await page.getByRole('link', { name: 'Add assignment', exact: true }).click();
        assert.equal((await page.request.post(route('add'), { form: record })).status(), 403);
        assert.equal((await page.request.post(route('add'), { form: { ...record, _csrf: 'invalid' } })).status(), 403);
        const token = await page.locator('.form-stack input[name="_csrf"]').inputValue();
        const invalid = await page.request.post(route('add'), {
            form: { ...record, _csrf: token, title: ' ', due_date: '2026-02-30', status: 'Overdue' },
        });
        assert.equal(invalid.status(), 422);
        assert.match(await invalid.text(), /Enter a valid due date/);

        await addAssignment(page, record);
        await addAssignment(page, { title: 'Due today', subject: 'Web', due_date: manilaDate(0), status: 'Pending' });
        await addAssignment(page, { title: 'Finished earlier', subject: 'Web', due_date: manilaDate(-1), status: 'Completed' });
        await addAssignment(page, { title: 'Due tomorrow', subject: 'Biology', due_date: manilaDate(1), status: 'In Progress' });
        await page.getByRole('link', { name: 'Dashboard', exact: true }).click();
        await assertCounts(page, { pending: 2, in_progress: 1, completed: 1, overdue: 1 });
        assert.deepEqual(await page.getByRole('rowheader').locator('a').allTextContents(), [record.title, 'Finished earlier', 'Due today', 'Due tomorrow']);
        assert.equal(await page.locator('tbody .overdue-indicator').count(), 1);

        await page.getByRole('combobox', { name: 'Subject' }).selectOption('Web');
        await page.getByRole('combobox', { name: 'Status' }).selectOption('Pending');
        await page.getByRole('button', { name: 'Apply filters' }).click();
        assert.equal(await page.getByRole('rowheader').count(), 2);
        await assertCounts(page, { overdue: 1, in_progress: 1 });
        await page.getByRole('combobox', { name: 'Status' }).selectOption('In Progress');
        await page.getByRole('button', { name: 'Apply filters' }).click();
        assert.equal(await page.getByRole('heading', { name: 'No matching assignments' }).count(), 1);
        await page.getByRole('link', { name: 'Clear filters' }).first().click();
        assert.equal(await page.getByRole('rowheader').count(), 4);

        await page.getByRole('link', { name: record.title, exact: true }).click();
        assert.equal(await page.getByRole('heading', { level: 1 }).innerText(), record.title);
        assert.equal(await page.locator('.description-text').innerText(), record.description);
        assert.equal(await page.locator('.description-text div').count(), 0);
        const id = new URL(page.url()).searchParams.get('id');

        const otherAddress = email();
        await register(other, otherAddress);
        await login(other, otherAddress);
        await assertCounts(other, { pending: 0, in_progress: 0, completed: 0, overdue: 0 });
        assert.deepEqual(await other.locator('#filter-subject option').allTextContents(), ['All subjects']);
        for (const name of ['assignment', 'edit', 'delete']) {
            assert.equal((await other.request.get(route(name, { id }))).status(), 404);
        }
        const otherToken = await other.locator('.nav-account input[name="_csrf"]').inputValue();
        for (const name of ['edit', 'delete']) {
            assert.equal((await other.request.post(route(name, { id }), { form: { ...record, _csrf: otherToken } })).status(), 404);
        }

        await page.getByRole('link', { name: 'Edit assignment' }).click();
        await page.getByLabel('Status').selectOption('Completed');
        await page.getByRole('button', { name: 'Save changes' }).click();
        assert.equal(await page.getByRole('status').innerText(), 'Assignment updated.');
        await page.reload();
        await page.getByRole('link', { name: 'Dashboard', exact: true }).click();
        await assertCounts(page, { pending: 1, in_progress: 1, completed: 2, overdue: 0 });
        await page.getByRole('button', { name: 'Log out' }).click();
        await login(page, address);
        await assertCounts(page, { completed: 2 });

        await page.getByRole('link', { name: `Delete ${record.title}`, exact: true }).click();
        assert.equal(await page.getByRole('heading', { name: 'Delete assignment?' }).count(), 1);
        assert.equal(await page.locator('.confirmation-copy strong').innerText(), record.title);
        await page.getByRole('link', { name: 'Cancel', exact: true }).click();
        assert.equal(await page.getByRole('link', { name: record.title, exact: true }).count(), 1);
        await page.getByRole('link', { name: `Delete ${record.title}`, exact: true }).click();
        await page.getByRole('button', { name: 'Delete assignment', exact: true }).click();
        assert.equal(await page.getByRole('status').innerText(), 'Assignment deleted.');
        assert.equal((await page.request.get(route('assignment', { id }))).status(), 404);
        await page.getByRole('link', { name: 'Dashboard', exact: true }).click();
        await assertCounts(page, { pending: 1, in_progress: 1, completed: 1, overdue: 0 });
    } finally {
        await page.context().close();
        await other.context().close();
    }
});

test('Responsive layouts, keyboard navigation, axe, and operation without JavaScript', async () => {
    const context = await browser.newContext();
    const page = await context.newPage();
    try {
        const address = email();
        await register(page, address);
        for (const width of [360, 390, 768, 1440]) {
            await page.setViewportSize({ width, height: 900 });
            for (const name of ['login', 'register']) {
                await page.goto(route(name));
                await assertFitsViewport(page, `${name} at ${width}px`);
            }
        }
        await assertAccessible(page, 'Registration');
        await page.goto(route('login'));
        await assertAccessible(page, 'Login');

        await login(page, address);
        const title = 'A'.repeat(150);
        await addAssignment(page, { title, subject: '課'.repeat(100), due_date: manilaDate(-1), status: 'In Progress', description: 'B'.repeat(2000) });
        const detail = await page.getByRole('link', { name: title, exact: true }).getAttribute('href');
        const id = new URL(detail, baseUrl).searchParams.get('id');
        for (const width of [360, 390, 768, 1440]) {
            await page.setViewportSize({ width, height: 900 });
            for (const name of ['dashboard', 'assignments', 'add', 'assignment', 'edit', 'delete']) {
                await page.goto(route(name, { id }));
                await assertFitsViewport(page, `${name} at ${width}px`);
                if (width === 390 || width === 1440) {
                    await assertAccessible(page, `${name} at ${width}px`);
                }
                if (name === 'dashboard') {
                    const columns = await page.locator('.summary-grid').evaluate(grid => getComputedStyle(grid).gridTemplateColumns.split(' ').length);
                    assert.equal(columns, width < 768 ? 1 : width < 992 ? 2 : 4);
                }
            }
        }

        await page.setViewportSize({ width: 390, height: 900 });
        await page.goto(route('dashboard'));
        await page.keyboard.press('Tab');
        assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Skip to content');
        const toggle = page.getByRole('button', { name: 'Menu' });
        await toggle.focus();
        await page.keyboard.press('Enter');
        assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
        await page.getByRole('link', { name: 'Dashboard', exact: true }).focus();
        await page.keyboard.press('Escape');
        assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
        assert.equal(await page.evaluate(() => document.activeElement.classList.contains('nav-toggle')), true);

        const noJs = await browser.newPage({ javaScriptEnabled: false, storageState: await page.context().storageState(), viewport: { width: 390, height: 900 } });
        try {
            await noJs.goto(route('delete', { id }));
            assert.equal(await noJs.getByRole('navigation', { name: 'Main navigation' }).isVisible(), true);
            await noJs.getByRole('link', { name: 'Cancel', exact: true }).focus();
            await Promise.all([noJs.waitForURL(route('assignments')), noJs.keyboard.press('Enter')]);
            await noJs.getByRole('link', { name: title, exact: true }).waitFor();
        } finally {
            await noJs.context().close();
        }
    } finally {
        await context.close();
    }
});

async function assertFitsViewport(page, label) {
    await page.locator('h1').waitFor();
    const widths = await page.evaluate(() => ({ content: document.documentElement.scrollWidth, viewport: window.innerWidth }));
    assert.ok(widths.content <= widths.viewport, `${label} overflows (${widths.content} > ${widths.viewport})`);
}

async function assertAccessible(page, label) {
    const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const violations = result.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }));
    assert.deepEqual(violations, [], `Accessibility violations on ${label}`);
}
