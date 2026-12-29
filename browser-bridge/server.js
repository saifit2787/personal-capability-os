'use strict';

const http = require('http');
const fs = require('fs');
const { chromium } = require('playwright-core');

const PORT = Number(process.env.BROWSER_BRIDGE_PORT || 4097);
const HOST = process.env.BROWSER_BRIDGE_HOST || '127.0.0.1';
const TOKEN = String(process.env.BROWSER_BRIDGE_TOKEN || '').trim();
const HEADLESS = ['1', 'true', 'yes'].includes(String(process.env.BROWSER_BRIDGE_HEADLESS || '0').toLowerCase());
const MAX_SNAPSHOT = Math.max(1000, Number(process.env.BROWSER_BRIDGE_MAX_SNAPSHOT_CHARS || 4000));
const ACTION_TIMEOUT = Math.max(3000, Number(process.env.BROWSER_BRIDGE_ACTION_TIMEOUT_MS || 15000));
const NAV_TIMEOUT = Math.max(5000, Number(process.env.BROWSER_BRIDGE_NAV_TIMEOUT_MS || 30000));
const MAX_BODY = 1024 * 1024;
const MAX_ELEMENTS = 80;

if (!TOKEN) {
  console.error('BROWSER_BRIDGE_TOKEN wajib diisi.');
  process.exit(1);
}

function chromePath() {
  if (process.env.BROWSER_BRIDGE_CHROME && fs.existsSync(process.env.BROWSER_BRIDGE_CHROME)) {
    return process.env.BROWSER_BRIDGE_CHROME;
  }

  const candidates = [
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
  ];

  return candidates.find((candidate) => fs.existsSync(candidate)) || null;
}

let browser = null;
let context = null;
let page = null;
const refs = new Map();

async function ensurePage() {
  if (browser && browser.isConnected() && page && !page.isClosed()) {
    return page;
  }

  refs.clear();
  if (browser && browser.isConnected()) {
    try {
      await browser.close();
    } catch (e) {
      // abaikan browser yang sudah tertutup
    }
  }

  const executablePath = chromePath();
  if (!executablePath) {
    throw new Error('Chrome/Edge tidak ditemukan. Atur BROWSER_BRIDGE_CHROME.');
  }

  browser = await chromium.launch({
    executablePath,
    headless: HEADLESS,
    args: ['--window-size=1280,900'],
  });
  context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  page = await context.newPage();
  page.setDefaultTimeout(ACTION_TIMEOUT);
  page.setDefaultNavigationTimeout(NAV_TIMEOUT);

  return page;
}

async function closeBrowser() {
  refs.clear();
  const current = browser;
  browser = null;
  context = null;
  page = null;
  if (current) {
    try {
      await current.close();
    } catch (e) {
      // abaikan
    }
  }
}

async function snapshot() {
  const p = await ensurePage();
  refs.clear();

  const url = p.url();
  const title = await p.title().catch(() => '');
  const handles = await p.$$(
    'a, button, input, textarea, select, [role="button"], [role="link"], [contenteditable="true"]'
  );

  const lines = [];
  let index = 0;
  for (const handle of handles) {
    if (index >= MAX_ELEMENTS) {
      break;
    }

    let visible = false;
    try {
      visible = await handle.isVisible();
    } catch (e) {
      continue;
    }
    if (!visible) {
      continue;
    }

    let info = null;
    try {
      info = await handle.evaluate((el) => {
        const clean = (value) => String(value || '').replace(/\s+/g, ' ').trim();
        const tag = el.tagName.toLowerCase();
        return {
          tag,
          type: el.getAttribute('type') || '',
          name: el.getAttribute('name') || '',
          id: el.id || '',
          placeholder: el.getAttribute('placeholder') || '',
          aria: el.getAttribute('aria-label') || '',
          text: clean(el.innerText || el.value || '').slice(0, 80),
          href: tag === 'a' ? (el.getAttribute('href') || '').slice(0, 120) : '',
          disabled: Boolean(el.disabled) || el.getAttribute('aria-disabled') === 'true',
          options: tag === 'select'
            ? Array.from(el.options).slice(0, 8).map((option) => clean(option.textContent))
            : [],
        };
      });
    } catch (e) {
      continue;
    }

    index += 1;
    const ref = 'e' + index;
    refs.set(ref, handle);

    let desc = '<' + info.tag + (info.type && info.tag === 'input' ? ' type=' + info.type : '') + '>';
    if (info.text) {
      desc += ' "' + info.text + '"';
    }

    const hints = [];
    if (info.placeholder) hints.push('placeholder=' + info.placeholder);
    if (info.aria) hints.push('aria=' + info.aria);
    if (info.name) hints.push('name=' + info.name);
    if (info.id) hints.push('id=' + info.id);
    if (info.href) hints.push('href=' + info.href);
    if (info.disabled) hints.push('disabled');
    if (info.options.length) hints.push('opsi=' + info.options.join('|'));
    if (hints.length) {
      desc += ' [' + hints.join('; ') + ']';
    }
    lines.push(ref + ' ' + desc);
  }

  const rawText = await p.evaluate(() => {
    return (document.body?.innerText || '')
      .replace(/[ \t]+/g, ' ')
      .replace(/\n{3,}/g, '\n\n')
      .trim();
  }).catch(() => '');

  const elementsBudget = Math.max(500, Math.floor(MAX_SNAPSHOT * 0.65));
  const textBudget = Math.max(200, MAX_SNAPSHOT - elementsBudget - 200);

  let elements = '';
  for (const line of lines) {
    if ((elements + line + '\n').length > elementsBudget) {
      break;
    }
    elements += line + '\n';
  }

  return {
    ok: true,
    url,
    title,
    elements: elements.trim(),
    text: rawText.slice(0, textBudget),
  };
}

async function resolveTarget(p, args) {
  if (args.ref) {
    const handle = refs.get(String(args.ref));
    if (!handle) {
      throw new Error('Ref tidak ditemukan; panggil browser_snapshot dulu.');
    }
    return handle;
  }

  if (args.selector) {
    const locator = p.locator(String(args.selector)).first();
    await locator.waitFor({ state: 'visible', timeout: ACTION_TIMEOUT });
    return locator;
  }

  if (args.text) {
    const locator = p.getByText(String(args.text), { exact: false }).first();
    await locator.waitFor({ state: 'visible', timeout: ACTION_TIMEOUT });
    return locator;
  }

  throw new Error('Sertakan ref, selector, atau text.');
}

async function openPage(args) {
  const raw = String(args.url || '').trim();
  let parsed;
  try {
    parsed = new URL(raw);
  } catch (e) {
    throw new Error('URL tidak valid.');
  }
  if (!['http:', 'https:'].includes(parsed.protocol)) {
    throw new Error('Hanya URL http/https yang diizinkan.');
  }

  const p = await ensurePage();
  await p.goto(parsed.toString(), { waitUntil: 'domcontentloaded', timeout: NAV_TIMEOUT });
  await p.waitForLoadState('load', { timeout: 5000 }).catch(() => {});
  return snapshot();
}

async function clickTarget(args) {
  const p = await ensurePage();
  const target = await resolveTarget(p, args);
  await target.click({ timeout: ACTION_TIMEOUT });
  await p.waitForLoadState('domcontentloaded', { timeout: 5000 }).catch(() => {});
  return snapshot();
}

async function fillTarget(args) {
  const p = await ensurePage();
  if (typeof args.value !== 'string' && typeof args.value !== 'number') {
    throw new Error('value wajib berupa teks.');
  }

  const target = await resolveTarget(p, args);
  const tag = await target.evaluate((el) => el.tagName.toLowerCase()).catch(() => '');
  if (tag === 'select') {
    await target.selectOption(String(args.value), { timeout: ACTION_TIMEOUT });
  } else {
    await target.fill(String(args.value), { timeout: ACTION_TIMEOUT });
  }

  return {
    ok: true,
    filled: true,
    url: p.url(),
    title: await p.title().catch(() => ''),
  };
}

function sendJson(res, status, data) {
  const body = JSON.stringify(data);
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Content-Length': Buffer.byteLength(body),
  });
  res.end(body);
}

const server = http.createServer((req, res) => {
  if (req.method === 'GET' && req.url === '/health') {
    return sendJson(res, 200, { ok: true, service: 'pcos-browser-bridge' });
  }

  const auth = String(req.headers.authorization || '');
  if (auth !== 'Bearer ' + TOKEN) {
    return sendJson(res, 401, { ok: false, error: 'Unauthorized' });
  }

  let body = '';
  req.on('data', (chunk) => {
    body += chunk;
    if (body.length > MAX_BODY) {
      req.destroy();
    }
  });
  req.on('end', async () => {
    try {
      let args = {};
      if (body.trim()) {
        args = JSON.parse(body);
        if (!args || typeof args !== 'object' || Array.isArray(args)) {
          throw new Error('Body harus objek JSON.');
        }
      }

      if (req.method === 'POST' && req.url === '/open') {
        return sendJson(res, 200, await openPage(args));
      }
      if (req.method === 'POST' && req.url === '/snapshot') {
        return sendJson(res, 200, await snapshot());
      }
      if (req.method === 'POST' && req.url === '/click') {
        return sendJson(res, 200, await clickTarget(args));
      }
      if (req.method === 'POST' && req.url === '/fill') {
        return sendJson(res, 200, await fillTarget(args));
      }
      if (req.method === 'POST' && req.url === '/close') {
        await closeBrowser();
        return sendJson(res, 200, { ok: true, closed: true });
      }

      return sendJson(res, 404, { ok: false, error: 'Endpoint tidak dikenal.' });
    } catch (e) {
      return sendJson(res, 422, { ok: false, error: String(e && e.message ? e.message : e) });
    }
  });
});

server.listen(PORT, HOST, () => {
  console.log(`[${new Date().toISOString()}] pcos-browser-bridge listening on http://${HOST}:${PORT}`);
});

async function shutdown() {
  await closeBrowser();
  server.close(() => process.exit(0));
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);
