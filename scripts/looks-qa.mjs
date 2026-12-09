// Looks QA sweep (phase 3, task 7). Runs against a local Playground with the scratch QA switches:
//   /wp-admin/?tt_look=KEY  /wp-admin/?tt_features=on|off|reset  /wp-admin/?tt_menu=long|short|normal
//   /wp-admin/?tt_open=1 (leave coming-soon mode)  /wp-admin/?tt_force_open=1 (take orders whatever the hour)
//   cookie tt_guest=1 renders as a logged-out customer.
// Usage: NODE_PATH=<dir with playwright> node scripts/looks-qa.mjs [sweep|menus|journey|perf|all]
// Env: BASE (default http://127.0.0.1:9410), OUT (default ~/AI/outputs/Inkfire/takeaway-os-ready/phase-3/qa),
//      LOOKS (comma list), WIDTHS (comma list), FEATURES (on,off).
import { createRequire } from 'node:module'
import { mkdirSync, readdirSync, writeFileSync } from 'node:fs'
import { homedir } from 'node:os'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const require = createRequire(import.meta.url)
const { chromium } = require('playwright')
const BASE = process.env.BASE || 'http://127.0.0.1:9410'
const OUT = process.env.OUT || join(homedir(), 'AI/outputs/Inkfire/takeaway-os-ready/phase-3/qa')
const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const ALL_LOOKS = readdirSync(join(ROOT, 'takeaway-theme/assets/looks')).filter(f => f.endsWith('.json') && !['ui.json', 'roles-fixtures.json'].includes(f)).map(f => f.replace('.json', '')).sort()
const LOOKS = process.env.LOOKS ? process.env.LOOKS.split(',') : ALL_LOOKS
const WIDTHS = (process.env.WIDTHS || '375,768,1440').split(',').map(Number)
const FEATURES = (process.env.FEATURES || 'on,off').split(',')
const mode = process.argv[2] || 'all'
mkdirSync(OUT, { recursive: true })

const browser = await chromium.launch({ channel: 'chrome', headless: true })
const admin = await browser.newContext()
const admin_page = await admin.newPage()
const host = new URL(BASE).hostname

async function guest(width, extra = {}) {
  const ctx = await browser.newContext({ viewport: { width, height: width < 600 ? 812 : 900 }, ...extra })
  await ctx.addCookies([{ name: 'tt_guest', value: '1', domain: host, path: '/' }])
  return ctx
}
async function switchTo(query) {
  const res = await admin_page.goto(`${BASE}/wp-admin/?${query}`, { waitUntil: 'domcontentloaded', timeout: 120000 })
  const text = await admin_page.textContent('body').catch(() => '')
  if (!/applied|Features|Menu|open/i.test(text || '')) throw new Error(`Switch ${query} failed: ${res && res.status()} ${String(text).slice(0, 120)}`)
}

// Everything checked on one rendered page.
async function inspect(page) {
  return page.evaluate(() => {
    const visible = el => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none' }
    const out = { overflow: document.documentElement.scrollWidth - innerWidth, cutCover: [], emptyHeadings: [], deadLinks: [], brokenImages: [], tinyTargets: 0 }
    for (const img of document.images) {
      const s = getComputedStyle(img)
      if (/-cut\.|_cut|cutout/i.test(img.currentSrc || img.src) && s.objectFit === 'cover' && visible(img)) out.cutCover.push(img.src.split('/').pop())
      if (img.complete && img.naturalWidth === 0 && visible(img) && img.src) out.brokenImages.push(img.src.split('/').pop())
    }
    for (const h of document.querySelectorAll('h1,h2,h3,h4,h5,h6')) {
      if (visible(h) && !h.textContent.trim() && !h.querySelector('img[alt]:not([alt=""]),svg[aria-label]') && !h.getAttribute('aria-label')) out.emptyHeadings.push(h.className || h.tagName)
    }
    for (const a of document.querySelectorAll('a')) {
      const href = a.getAttribute('href')
      if (visible(a) && (href === null || href === '' || href === '#')) out.deadLinks.push((a.textContent.trim() || a.getAttribute('aria-label') || a.className).slice(0, 40))
    }
    out.h1 = document.querySelectorAll('h1').length
    return out
  })
}

async function visit(ctx, path, label, shot) {
  const page = await ctx.newPage()
  const errors = []
  page.on('console', m => { if (m.type() === 'error' && !/favicon|Failed to load resource: the server responded with a status of 404/.test(m.text())) errors.push(m.text().slice(0, 200)) })
  page.on('pageerror', e => errors.push('pageerror: ' + e.message.slice(0, 200)))
  const res = await page.goto(BASE + path, { waitUntil: 'load', timeout: 120000 })
  await page.waitForTimeout(600)
  if (label === 'basket') {
    const add = page.locator('button.item').first()
    if (await add.count()) { await add.click({ timeout: 5000 }).catch(() => {}); await page.waitForTimeout(1200) }
    const bag = page.locator('[data-action="open-bag"]:visible').first()
    if (await bag.count()) { await bag.click({ timeout: 5000 }).catch(() => {}); await page.waitForTimeout(800) }
  }
  const found = await inspect(page)
  if (shot) await page.screenshot({ path: shot })
  await page.close()
  return { status: res ? res.status() : 0, errors, ...found }
}

function problems(r) {
  const p = []
  if (r.status !== 200) p.push(`HTTP ${r.status}`)
  if (r.overflow > 1) p.push(`sideways scroll ${r.overflow}px`)
  if (r.errors.length) p.push(`console: ${r.errors.join(' | ')}`)
  if (r.cutCover.length) p.push(`cut-out cropped: ${r.cutCover.join(', ')}`)
  if (r.emptyHeadings.length) p.push(`empty headings: ${r.emptyHeadings.join(', ')}`)
  if (r.deadLinks.length) p.push(`dead links: ${r.deadLinks.join(', ')}`)
  if (r.brokenImages.length) p.push(`broken images: ${r.brokenImages.join(', ')}`)
  if (r.h1 !== 1) p.push(`${r.h1} h1 elements`)
  return p
}

const report = []
function log(line) { console.log(line); report.push(line) }

async function sweep() {
  await switchTo('tt_open=1')
  await switchTo('tt_force_open=1')
  await switchTo('tt_menu=normal')
  for (const features of FEATURES) {
    await switchTo('tt_features=' + features)
    log(`\n## Features ${features}`)
    for (const look of LOOKS) {
      await switchTo('tt_look=' + look)
      for (const width of WIDTHS) {
        const ctx = await guest(width)
        for (const [label, path] of [['home', '/'], ['menu', '/menu/'], ['basket', '/menu/']]) {
          const shot = features === 'on' && label === 'home' ? join(OUT, `${look}-${width}.png`) : null
          const r = await visit(ctx, path, label, shot)
          const p = problems(r)
          log(`${p.length ? 'FAIL' : 'ok  '} ${look} ${width} ${label}${p.length ? ' — ' + p.join('; ') : ''}`)
        }
        await ctx.close()
      }
    }
  }
  await switchTo('tt_features=reset')
}

async function menus() {
  await switchTo('tt_features=reset')
  log('\n## Menu sizes')
  for (const size of ['long', 'short', 'normal']) {
    await switchTo('tt_menu=' + size)
    for (const look of ['burger', 'neon', 'curry']) {
      await switchTo('tt_look=' + look)
      for (const width of [375, 1440]) {
        const ctx = await guest(width)
        for (const [label, path] of [['home', '/'], ['menu', '/menu/']]) {
          const r = await visit(ctx, path, label, size !== 'normal' ? join(OUT, `menu-${size}-${look}-${label}-${width}.png`) : null)
          const p = problems(r)
          log(`${p.length ? 'FAIL' : 'ok  '} ${size}${size === 'normal' ? ' (no photos)' : ''} ${look} ${width} ${label}${p.length ? ' — ' + p.join('; ') : ''}`)
        }
        await ctx.close()
      }
    }
  }
  await switchTo('tt_menu=normal')
}

async function journey() {
  await switchTo('tt_force_open=1')
  await switchTo('tt_look=burger')
  log('\n## Keyboard, reduced motion and phone journey (burger)')
  // Keyboard: every focus stop shows an outline.
  const ctx = await guest(1440)
  const page = await ctx.newPage()
  await page.goto(BASE + '/menu/', { waitUntil: 'load' })
  const stops = []
  for (let i = 0; i < 90; i++) {
    await page.keyboard.press('Tab')
    stops.push(await page.evaluate(() => {
      const el = document.activeElement
      if (!el || el === document.body) return null
      const s = getComputedStyle(el)
      const ring = (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || /rgb|#/.test(s.boxShadow) && s.boxShadow !== 'none'
      return { dish: el.matches('button.item'), name: (el.getAttribute('aria-label') || el.textContent || String(el.className)).trim().replace(/\s+/g, ' ').slice(0, 40), ring }
    }))
  }
  const missing = stops.filter(s => s && !s.ring)
  const reachedAdd = stops.some(s => s && s.dish)
  log(`${missing.length ? 'FAIL' : 'ok  '} keyboard: ${stops.filter(Boolean).length} focus stops, ${missing.length} without a visible ring${missing.length ? ' — ' + missing.map(m => m.name).join(', ') : ''}; add to basket reachable: ${reachedAdd}`)
  await ctx.close()

  // Reduced motion: nothing animates.
  const rm = await guest(1440, { reducedMotion: 'reduce' })
  const rp = await rm.newPage()
  await rp.goto(BASE + '/', { waitUntil: 'load' })
  await rp.waitForTimeout(1500)
  const running = await rp.evaluate(() => document.getAnimations().filter(a => a.playState === 'running' && a.effect && a.effect.getTiming().duration > 50).map(a => (a.animationName || a.constructor.name) + ' on ' + (a.effect.target && (a.effect.target.className || a.effect.target.tagName))))
  const videos = await rp.evaluate(() => [...document.querySelectorAll('video')].filter(v => !v.paused).length)
  log(`${running.length || videos ? 'FAIL' : 'ok  '} reduced motion: ${running.length} running animations, ${videos} playing videos${running.length ? ' — ' + running.slice(0, 6).join(', ') : ''}`)
  await rm.close()

  // Phone journey: menu → basket → checkout.
  // Signed in: Playground's automatic sign-in redirects Store API calls, so a guest's cart nonce fails here.
  // The taps are the same for a guest; check a real logged-out checkout on a normal host.
  const ph = await browser.newContext({ viewport: { width: 375, height: 812 }, isMobile: true, hasTouch: true })
  const pp = await ph.newPage()
  await pp.goto(BASE + '/menu/', { waitUntil: 'load' })
  let steps = 0
  // The whole dish card is the add button; the + is decoration.
  await pp.locator('button.item').first().click(); steps++
  await pp.waitForTimeout(1500)
  const opened = await pp.evaluate(() => [...document.querySelectorAll('a[href*="checkout"]')].some(a => a.getBoundingClientRect().width > 0))
  if (!opened) { await pp.locator('[data-action="open-bag"]:visible').first().click(); steps++; await pp.waitForTimeout(800) }
  const checkout = pp.locator('a[href*="checkout"]:visible').first()
  const hasCheckout = await checkout.count()
  if (hasCheckout) { await checkout.click(); steps++; await pp.waitForLoadState('load') }
  const onCheckout = /checkout/.test(pp.url())
  await pp.screenshot({ path: join(OUT, 'journey-checkout-375.png') })
  log(`${onCheckout && steps <= 3 ? 'ok  ' : 'FAIL'} phone journey: ${steps} taps, ended on ${pp.url().replace(BASE, '')}`)
  await ph.close()
}

async function perf() {
  await switchTo('tt_look=burger')
  log('\n## LCP and CLS (burger, mobile emulation, 4x CPU)')
  const results = []
  for (let run = 0; run < 3; run++) {
    const ctx = await guest(375, { isMobile: true, hasTouch: true, deviceScaleFactor: 3 })
    const page = await ctx.newPage()
    const cdp = await ctx.newCDPSession(page)
    await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 })
    await page.addInitScript(() => {
      window.__lcp = 0; window.__cls = 0
      new PerformanceObserver(l => { for (const e of l.getEntries()) window.__lcp = e.startTime }).observe({ type: 'largest-contentful-paint', buffered: true })
      new PerformanceObserver(l => { for (const e of l.getEntries()) if (!e.hadRecentInput) window.__cls += e.value }).observe({ type: 'layout-shift', buffered: true })
    })
    await page.goto(BASE + '/', { waitUntil: 'load', timeout: 120000 })
    await page.waitForTimeout(3000)
    await page.mouse.wheel(0, 1200)
    await page.waitForTimeout(1500)
    results.push(await page.evaluate(() => ({ lcp: Math.round(window.__lcp), cls: Number(window.__cls.toFixed(3)) })))
    await ctx.close()
  }
  log(`runs: ${results.map(r => `LCP ${r.lcp} ms, CLS ${r.cls}`).join(' | ')} (local Playground, no network throttling)`)
}

try {
  if (mode === 'sweep' || mode === 'all') await sweep()
  if (mode === 'menus' || mode === 'all') await menus()
  if (mode === 'journey' || mode === 'all') await journey()
  if (mode === 'perf' || mode === 'all') await perf()
} finally {
  writeFileSync(join(OUT, `report-${mode}.txt`), report.join('\n') + '\n')
  await browser.close()
}
