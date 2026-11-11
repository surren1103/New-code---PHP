/*
 * Test helper (not a test): runs staff/defaulter_request.js - its own callDays() - against the Post-Leave form of a staff/defaulter_request.php response,
 * with a stand-in for the browser and jQuery, after ticking the radio buttons named in the scenario. The day preview (defaulter_request_more.php flag 1)
 * is answered with the response text given in the scenario. Prints what the staff member would see, as JSON.
 *   node _postleave_page_js.js <defaulter_request.js> <scenario.json>
 * scenario: { form: page HTML, preview: flag 1 response text, leave_apply: index|null, leave_types: index|null, od_types: index|null }
 * Used by postleave_reason_test.php.
 */
'use strict';
const fs = require('fs');
const vm = require('vm');
const src = fs.readFileSync(process.argv[2], 'utf8');
const sc = JSON.parse(fs.readFileSync(process.argv[3], 'utf8'));

// the form element tree: tags with their ancestors (tolerant of unclosed tags), enough for display / checked / innerHTML
const VOID = new Set(['input', 'br', 'img', 'hr', 'meta', 'link', 'source']);
const attr = (s, n) => { const m = s.match(new RegExp('\\b' + n + '\\s*=\\s*("([^"]*)"|\'([^\']*)\')', 'i')); return m ? (m[2] !== undefined ? m[2] : m[3]) : null; };
function parse(html) {
  const all = [], stack = [];
  const re = /<!--[\s\S]*?-->|<\/?([a-zA-Z][a-zA-Z0-9]*)\b([^>]*)>/g;
  let m;
  while ((m = re.exec(html))) {
    if (m[0].startsWith('<!--')) continue;
    const tag = m[1].toLowerCase();
    if (m[0][1] === '/') {
      const i = stack.map((e) => e.tag).lastIndexOf(tag);
      if (i >= 0) stack.length = i;
      continue;
    }
    const a = m[2];
    const style = attr(a, 'style') || '';
    const d = style.match(/display\s*:\s*([a-z-]+)/i);
    const el = { tag, id: attr(a, 'id'), name: attr(a, 'name'), type: (attr(a, 'type') || '').toLowerCase(), value: attr(a, 'value') || '', cls: attr(a, 'class') || '',
      maxlength: attr(a, 'maxlength'), checked: /\bchecked\b/i.test(a), disabled: false, style: { display: d ? d[1] : '' }, innerHTML: '', parents: stack.slice() };
    all.push(el);
    if (tag === 'textarea') { const e = html.indexOf('</textarea>', re.lastIndex); re.lastIndex = e < 0 ? html.length : e + 11; continue; }
    if (!VOID.has(tag) && !/\/$/.test(a.trim())) stack.push(el);
  }
  return all;
}
const els = parse(sc.form);
const byId = {};
for (const e of els) if (e.id && !byId[e.id]) byId[e.id] = e;
const extra = {};
const document = {
  getElementById: (id) => byId[id] || (extra[id] = extra[id] || { id, style: { display: '' }, innerHTML: '', value: '', parents: [] }),
  getElementsByName: (n) => els.filter((e) => e.name === n),
  querySelector: (q) => (q === '#submit_ref button' ? els.find((e) => e.tag === 'button' && e.parents.some((p) => p.id === 'submit_ref')) || null : null),
};
const calls = [];
const $ = () => ({ trigger() {}, serialize: () => '', on() {} });
$.ajax = (o) => { calls.push(String(o.data)); if (o.success) o.success(sc.preview); };
const ctx = vm.createContext({ document, $, jQuery: $, setTimeout: () => 0, window: {}, console });
vm.runInContext(src, ctx);

const pick = (name, i) => { if (i === null || i === undefined) return; const l = document.getElementsByName(name); l.forEach((e) => { e.checked = false; }); if (l[i]) l[i].checked = true; };
pick('leave_apply', sc.leave_apply); pick('leave_types', sc.leave_types); pick('od_types', sc.od_types);
ctx.callDays();

const shown = (e) => !!e && e.style.display !== 'none' && !/\bshide\b/.test(e.cls) && e.parents.every((p) => p.style.display !== 'none' && !/\bshide\b/.test(p.cls));
const reason = els.filter((e) => e.tag === 'textarea');
const lt = document.getElementById('leavetype_ref').innerHTML || '';
console.log(JSON.stringify({
  ltype_ref: shown(byId.ltype_ref), odtype_ref: shown(byId.odtype_ref), submit_ref: shown(byId.submit_ref),
  od_radios_shown: els.filter((e) => e.name === 'od_types').filter(shown).length,
  textareas: reason.map((e) => ({ name: e.name, shown: shown(e), maxlength: e.maxlength, inside: e.parents.map((p) => p.id).filter(Boolean) })),
  preview_calls: calls.length, preview_textareas: (lt.match(/<textarea\b/gi) || []).length, preview_rows: (lt.match(/name='leave_dt\[\]'/g) || []).length,
}));
