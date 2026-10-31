/*
 * Test helper (not a test): runs the generation script of a stipend_generate_payroll.php response - its own generatePayroll() / callCupdate() - against
 * the hidden inputs of that response, with a stand-in for the browser and jQuery, and prints the AJAX request URLs it sends, in order, as JSON.
 * Every request is answered at once the way the page expects (an empty row), so the script walks through all listed students and ends with the flag 2 request.
 *   node _stipend_page_js.js <file with the page HTML>
 * Used by stipend_payroll_security_test.php (mixed UG / PG academic years).
 */
'use strict';
const fs = require('fs');
const vm = require('vm');
const html = fs.readFileSync(process.argv[2], 'utf8');
const ent = (s) => s.replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
const inputs = [];
for (const m of html.matchAll(/<input\b[^>]*>/gi)) {
  const a = {};
  for (const x of m[0].matchAll(/\b(name|id|value)\s*=\s*"([^"]*)"/gi)) a[x[1].toLowerCase()] = ent(x[2]);
  inputs.push({ name: a.name, id: a.id, value: a.value === undefined ? '' : a.value, style: {} });
}
const block = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)].map((m) => m[1]).find((s) => s.includes('function generatePayroll'));
if (!block) { process.stdout.write(JSON.stringify({ error: 'no generatePayroll() in the page' })); process.exit(0); }
const urls = [];
const stub = () => { const o = {}; for (const k of ['html', 'css', 'val', 'appendTo', 'change', 'multipleSelect', 'show', 'hide']) o[k] = () => o; o.ready = () => o; return o; };
const $ = (x) => (typeof x === 'function' ? undefined : stub());   // $(function () {...}) - the Category list widget - is not needed here
$.ajax = (o) => { urls.push(o.url); if (o.success) o.success(String(o.url).includes('flag=1') ? '[""]' : '[1]'); };
const document = {
  getElementsByName: (n) => inputs.filter((e) => e.name === n),
  getElementById: (id) => inputs.find((e) => e.id === id) || { value: '', style: {} },
};
const ctx = vm.createContext({ $, jQuery: $, document, window: {}, console, parseInt, JSON });
vm.runInContext(block, ctx);
vm.runInContext('generatePayroll(0);', ctx);
process.stdout.write(JSON.stringify({ urls }));
