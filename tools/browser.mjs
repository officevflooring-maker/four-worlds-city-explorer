// Opens pages in a hidden Chrome, does things there and takes pictures. Used by tools/make-classroom-pictures.sh, and for
// checking pages by hand on every screen size:
//   node tools/browser.mjs steps.json
// steps.json: { "base": "http://127.0.0.1:8104", "jobs": [ { "name": "home", "path": "/", "w": 390, "h": 844, "mobile": true, "steps": [ ... ] } ] }
// A job can also have "dpr" (pixel density), "init" (script to run before the page's own), "block" (addresses to refuse,
// for example the live site's counter: ["*/c/v*", "*/c/e*"]) and "reduce" (reduced motion).
// Steps: {"js": "code", "label": "..", "quiet": true}   {"eq": "code", "is": value, "label": ".."}   {"has": "code", "in": "text"}
//   {"click": "selector"}   {"tap": [x, y]}   {"key": "Enter"}   {"type": "text"}   {"drag": [[x, y], [x, y]]}   {"wait": 300}
//   {"shot": "file.png", "full": true, "scale": 0.5, "clip": {x, y, width, height}}   {"print": "file.pdf"}   {"media": "print"}
//   "clear": true with a shot leaves the page's background out (for pictures on nothing)
//   {"size": [w, h]}   {"save": "file.png", "from": "code that gives a data: address"}
// Files are saved next to steps.json. It prints what the page itself complains about, and ends with code 2 when a check fails.
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync, readFileSync, mkdirSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname, resolve } from 'node:path';

const cfg = JSON.parse(readFileSync(process.argv[2], 'utf8'));
const out = resolve(cfg.out || dirname(process.argv[2]));
mkdirSync(out, { recursive: true });
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const dir = mkdtempSync(join(tmpdir(), 'atlas-cdp-'));
const port = 9300 + Math.floor(Math.random() * 500);
const proc = spawn(CHROME, ['--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${dir}`, '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', '--force-color-profile=srgb', '--mute-audio', 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ver;
for (let i = 0; i < 60; i++) { try { ver = await (await fetch(`http://127.0.0.1:${port}/json/version`)).json(); break; } catch { await sleep(250); } }
if (!ver) { console.error('Chrome did not start'); proc.kill(); process.exit(1); }

const open = (url) => new Promise((ok, no) => { const ws = new WebSocket(url); ws.onopen = () => ok(ws); ws.onerror = no; });
async function page() {
  const t = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT' })).json();
  const ws = await open(t.webSocketDebuggerUrl);
  let id = 0; const pend = new Map(); const evs = [];
  const waits = [];
  ws.onmessage = (m) => {
    const d = JSON.parse(m.data);
    if (d.id) { const p = pend.get(d.id); pend.delete(d.id); d.error ? p.no(new Error(d.error.message)) : p.ok(d.result); return; }
    evs.push(d);
    for (let i = waits.length - 1; i >= 0; i--) if (waits[i].m === d.method) { waits[i].ok(d.params); waits.splice(i, 1); }
  };
  const send = (method, params = {}) => new Promise((ok, no) => { const n = ++id; pend.set(n, { ok, no }); ws.send(JSON.stringify({ id: n, method, params })); });
  const once = (m, ms = 20000) => new Promise((ok) => { waits.push({ m, ok }); setTimeout(() => ok(null), ms); });
  return { send, once, evs, close: async () => { try { await fetch(`http://127.0.0.1:${port}/json/close/${t.id}`); } catch {} ws.close(); } };
}

let bad = 0;
for (const j of cfg.jobs) {
  const p = await page();
  await p.send('Page.enable'); await p.send('Runtime.enable'); await p.send('Log.enable'); await p.send('Network.enable');
  if (j.block) await p.send('Network.setBlockedURLs', { urls: j.block });
  const w = j.w || 1366, h = j.h || 768;
  await p.send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: j.dpr || 1, mobile: !!j.mobile });
  if (j.mobile) await p.send('Emulation.setTouchEmulationEnabled', { enabled: true, maxTouchPoints: 5 });
  const feats = [];
  if (j.dark) feats.push({ name: 'prefers-color-scheme', value: 'dark' });
  if (j.reduce) feats.push({ name: 'prefers-reduced-motion', value: 'reduce' });
  if (feats.length) await p.send('Emulation.setEmulatedMedia', { features: feats });
  if (j.init) await p.send('Page.addScriptToEvaluateOnNewDocument', { source: j.init });
  const loaded = p.once('Page.loadEventFired');
  await p.send('Page.navigate', { url: (/^(https?|file):/.test(j.path) ? '' : cfg.base) + j.path });
  await loaded; await sleep(j.settle ?? 700);
  const run = async (js) => {
    const r = await p.send('Runtime.evaluate', { expression: js, awaitPromise: true, returnByValue: true, userGesture: true });
    if (r.exceptionDetails) { bad++; return 'JS ERROR: ' + (r.exceptionDetails.exception?.description || r.exceptionDetails.text); }
    return r.result.value;
  };
  for (const s of j.steps || [{ shot: j.name + '.png', full: j.full }]) {
    if (s.wait) await sleep(s.wait);
    if (s.media !== undefined) await p.send('Emulation.setEmulatedMedia', { media: s.media });
    if (s.size) await p.send('Emulation.setDeviceMetricsOverride', { width: s.size[0], height: s.size[1], deviceScaleFactor: j.dpr || 1, mobile: !!j.mobile });
    if (s.js) { const v = await run(s.js); if (v !== undefined && v !== null && !s.quiet) console.log(`[${j.name}] ${s.label ? s.label + ': ' : ''}${typeof v === 'string' ? v : JSON.stringify(v)}`); }
    if (s.click || s.tap) {
      let x, y;
      if (s.tap) [x, y] = s.tap;
      else {
        const b = await run(`(()=>{const e=document.querySelector(${JSON.stringify(s.click)}); if(!e) return null; e.scrollIntoView({block:'center',behavior:'instant'}); const r=e.getBoundingClientRect(); return [r.left+r.width/2,r.top+r.height/2]})()`);
        if (!b) { console.log(`[${j.name}] no element ${s.click}`); bad++; continue; }
        [x, y] = b;
      }
      if (j.mobile) {
        await p.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x, y }] });
        await p.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
      } else {
        await p.send('Input.dispatchMouseEvent', { type: 'mouseMoved', x, y });
        await p.send('Input.dispatchMouseEvent', { type: 'mousePressed', x, y, button: 'left', clickCount: 1 });
        await p.send('Input.dispatchMouseEvent', { type: 'mouseReleased', x, y, button: 'left', clickCount: 1 });
      }
      await sleep(s.after ?? 250);
    }
    if (s.drag) {
      // {"drag": [[x,y] or "js expression giving [x,y]", ...points]}: press at the first point, move through the rest, release (hold: true keeps it pressed)
      const pts = [];
      for (const q of s.drag) { const v = Array.isArray(q) ? q : await run(q); if (!Array.isArray(v)) { bad++; console.log(`[${j.name}] FAIL no point for ${q}: ${v}`); pts.length = 0; break; } pts.push(v); }
      if (!pts.length) continue;
      const [x0, y0] = pts[0];
      const mv = async (x, y, b) => j.mobile ? p.send('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [{ x, y }] }) : p.send('Input.dispatchMouseEvent', { type: 'mouseMoved', x, y, button: b ? 'left' : 'none', buttons: b ? 1 : 0 });
      if (j.mobile) await p.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x: x0, y: y0 }] });
      else { await mv(x0, y0, false); await p.send('Input.dispatchMouseEvent', { type: 'mousePressed', x: x0, y: y0, button: 'left', buttons: 1, clickCount: 1 }); }
      let [cx, cy] = [x0, y0];
      for (const [x, y] of pts.slice(1)) { const n = s.fast ? 2 : 12; for (let i = 1; i <= n; i++) { await mv(cx + (x - cx) * i / n, cy + (y - cy) * i / n, true); await sleep(s.fast ? 5 : 16); } cx = x; cy = y; }
      if (s.hold) await sleep(150);
      else if (j.mobile) await p.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
      else await p.send('Input.dispatchMouseEvent', { type: 'mouseReleased', x: cx, y: cy, button: 'left', buttons: 0, clickCount: 1 });
      await sleep(s.after ?? 250);
    }
    if (s.release) { await p.send('Input.dispatchMouseEvent', { type: 'mouseReleased', x: s.release[0], y: s.release[1], button: 'left', buttons: 0, clickCount: 1 }); await sleep(250); }
    if (s.key) {
      const map = { Tab: 9, Enter: 13, Escape: 27, ArrowLeft: 37, ArrowUp: 38, ArrowRight: 39, ArrowDown: 40, Delete: 46, ' ': 32 };
      const vk = map[s.key] || s.key.toUpperCase().charCodeAt(0);
      const base = { key: s.key, code: s.code || (s.key.length === 1 && s.key !== ' ' ? 'Key' + s.key.toUpperCase() : s.key === ' ' ? 'Space' : s.key), windowsVirtualKeyCode: vk, nativeVirtualKeyCode: vk, modifiers: s.mod || 0 };
      await p.send('Input.dispatchKeyEvent', { type: 'keyDown', ...base, text: s.key === 'Enter' ? '\r' : s.key.length === 1 ? s.key : undefined });
      await p.send('Input.dispatchKeyEvent', { type: 'keyUp', ...base });
      await sleep(s.after ?? 120);
    }
    if (s.type) { await p.send('Input.insertText', { text: s.type }); await sleep(100); }
    if (s.shot) {
      const opt = { format: s.shot.endsWith('.jpg') ? 'jpeg' : 'png' };
      if (s.full) {
        // load lazy pictures first
        await run(`(async()=>{for(let y=0;y<document.documentElement.scrollHeight;y+=innerHeight*0.8){scrollTo({top:y,behavior:'instant'});await new Promise(r=>setTimeout(r,60));}scrollTo({top:0,behavior:'instant'});await new Promise(r=>setTimeout(r,200));})()`);
        const m = await p.send('Page.getLayoutMetrics');
        const H = Math.min(Math.ceil(m.cssContentSize.height), s.max || 16000);
        opt.clip = { x: 0, y: 0, width: w, height: H, scale: s.scale || 1 }; opt.captureBeyondViewport = true;
      }
      if (s.clip) { opt.clip = { scale: 1, ...s.clip }; opt.captureBeyondViewport = true; }
      if (s.clear) await p.send('Emulation.setDefaultBackgroundColorOverride', { color: { r: 0, g: 0, b: 0, a: 0 } });
      const r = await p.send('Page.captureScreenshot', opt);
      writeFileSync(join(out, s.shot), Buffer.from(r.data, 'base64'));
      console.log(`[${j.name}] saved ${s.shot}`);
    }
    if (s.save) { const v = await run(s.from); if (typeof v === 'string' && !v.startsWith('JS ERROR')) { writeFileSync(join(out, s.save), Buffer.from(v.split(',').pop(), 'base64')); console.log(`[${j.name}] saved ${s.save}`); } else { bad++; console.log(`[${j.name}] nothing to save: ${v}`); } }
    if (s.eq) { const v = await run(s.eq); const ok = JSON.stringify(v) === JSON.stringify(s.is); if (!ok) bad++; console.log(`[${j.name}] ${ok ? 'ok  ' : 'FAIL'} ${s.label || s.eq}${ok ? '' : ': got ' + JSON.stringify(v) + ' want ' + JSON.stringify(s.is)}`); }
    if (s.has) { const v = String(await run(s.has)); const ok = v.includes(s.in); if (!ok) bad++; console.log(`[${j.name}] ${ok ? 'ok  ' : 'FAIL'} ${s.label || s.has}${ok ? '' : ': ' + v}`); }
    if (s.print) {
      const r = await p.send('Page.printToPDF', { printBackground: true, preferCSSPageSize: true, ...(s.opt || {}) });
      writeFileSync(join(out, s.print), Buffer.from(r.data, 'base64'));
      console.log(`[${j.name}] saved ${s.print}`);
    }
  }
  // problems the page itself reported
  for (const e of p.evs) {
    if (e.method === 'Runtime.exceptionThrown') { bad++; console.log(`[${j.name}] EXCEPTION ${e.params.exceptionDetails.exception?.description || e.params.exceptionDetails.text}`); }
    if (e.method === 'Log.entryAdded' && ['error', 'warning'].includes(e.params.entry.level)) console.log(`[${j.name}] ${e.params.entry.level}: ${e.params.entry.text} ${e.params.entry.url || ''}`);
    if (e.method === 'Runtime.consoleAPICalled' && ['error', 'warning'].includes(e.params.type)) console.log(`[${j.name}] console.${e.params.type}: ${e.params.args.map((a) => a.value ?? a.description).join(' ')}`);
  }
  await p.close();
}
proc.kill();
await sleep(600);
try { rmSync(dir, { recursive: true, force: true }); } catch {}
process.exit(bad ? 2 : 0);
