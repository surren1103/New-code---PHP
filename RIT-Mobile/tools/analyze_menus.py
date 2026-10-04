"""
Static audit of the RIT HRMS menus (read-only). Produces tools/menu_analysis.json.

For every menu row of the staff portal (basic_st_admin_menu_ui_tb) and the admin app (basic_admin_menu_tb) it reads the
real PHP source of the page (and the local files it includes) and extracts: tables read / written, AJAX/JSON use,
uploads, mail/SMS, destructive statements, gate calls. Nothing is executed and the database is only read.

    python tools/analyze_menus.py
"""
import json
import os
import re
import subprocess
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
MYSQL = 'C:/xampp/mysql/bin/mysql.exe'
DB = 'cisapp'


def q(sql):
    r = subprocess.run([MYSQL, '-u', 'root', DB, '-N', '-B', '-e', sql], capture_output=True, text=True, encoding='utf-8')
    if r.returncode:
        sys.exit(r.stderr)
    return [l.split('\t') for l in r.stdout.splitlines() if l.strip()]


TABLES = set(t[0].lower() for t in q("select table_name from information_schema.tables where table_schema='cisapp' and table_type='BASE TABLE'"))

RE_READ = re.compile(r'\b(?:FROM|JOIN)\s+`?([A-Za-z0-9_]+)`?', re.I)
RE_INS = re.compile(r'\bINSERT\s+(?:IGNORE\s+)?INTO\s+`?([A-Za-z0-9_]+)`?', re.I)
RE_UPD = re.compile(r'\bUPDATE\s+`?([A-Za-z0-9_]+)`?\s+(?:AS\s+\w+\s+)?SET\b', re.I)
RE_DEL = re.compile(r'\bDELETE\s+FROM\s+`?([A-Za-z0-9_]+)`?', re.I)
RE_INC = re.compile(r"(?:include|include_once|require|require_once)\s*\(?\s*['\"]([A-Za-z0-9_./-]+\.php)['\"]", re.I)
RE_SOFTDEL = re.compile(r'\bdel\s*=\s*[\'"]?0[\'"]?', re.I)


def read(path):
    try:
        return open(path, encoding='utf-8', errors='ignore').read()
    except OSError:
        return None


def analyse(base_dir, page):
    path = os.path.join(base_dir, page)
    src = read(path)
    out = {'page': page, 'exists': src is not None}
    if src is None:
        return out
    seen, queue, combined = {path}, [(path, src)], src
    files = [page]
    # one level of local includes (shared helpers and *_more.php AJAX parts)
    for _, s in list(queue):
        for inc in RE_INC.findall(s):
            p = os.path.normpath(os.path.join(base_dir, inc))
            if p not in seen and os.path.isfile(p) and os.path.basename(p) not in ('widget.php', 'header.php', 'sidebar.php', 'config.php', 'page_gate.php', 'log.php', 'password.php'):
                seen.add(p)
                t = read(p)
                if t:
                    combined += '\n' + t
                    files.append(os.path.relpath(p, base_dir).replace('\\', '/'))
    # the page's own local scripts (e.g. leave_request.js) and the PHP endpoints they call: forms often post through AJAX
    ajax_re = r"""(?:url\s*:|\.load\(|\.get\(|\.post\(|fetch\()\s*['"]([A-Za-z0-9_./-]+\.php)"""
    for js in sorted(set(re.findall(r"""src=['"]([A-Za-z0-9_./-]+\.js)(?:\?[^'"]*)?['"]""", src))):
        jp = os.path.normpath(os.path.join(base_dir, js))
        jt = read(jp) if os.path.isfile(jp) and 'assets' not in js and 'plugins' not in js else None
        if not jt or jp in seen:
            continue
        seen.add(jp)
        combined += '\n' + jt
        files.append(os.path.relpath(jp, base_dir).replace(os.sep, '/'))
        for ep in sorted(set(re.findall(ajax_re, jt))):
            pp = os.path.normpath(os.path.join(base_dir, ep))
            if pp not in seen and os.path.isfile(pp):
                seen.add(pp)
                et = read(pp)
                if et:
                    combined += '\n' + et
                    files.append(os.path.relpath(pp, base_dir).replace(os.sep, '/'))
    text = re.sub(r'/\*.*?\*/', '', combined, flags=re.S)
    text = re.sub(r'(?m)^\s*//.*$', '', text)
    rd = sorted({t.lower() for t in RE_READ.findall(text) if t.lower() in TABLES})
    ins = sorted({t.lower() for t in RE_INS.findall(text) if t.lower() in TABLES})
    upd = sorted({t.lower() for t in RE_UPD.findall(text) if t.lower() in TABLES})
    dele = sorted({t.lower() for t in RE_DEL.findall(text) if t.lower() in TABLES})
    ajax = sorted(set(re.findall(r"""(?:url\s*:|\.load\(|\.get\(|\.post\(|fetch\()\s*['"]([A-Za-z0-9_./?=&-]+\.php)""", text)))
    out.update({
        'lines': src.count('\n') + 1,
        'files': files,
        'tables_read': rd,
        'tables_inserted': ins,
        'tables_updated': upd,
        'tables_deleted': dele,
        'soft_delete': bool(RE_SOFTDEL.search(text)) and bool(upd),
        'writes': bool(ins or upd or dele),
        'post_handler': "REQUEST_METHOD" in text and "POST" in text,
        'ajax_endpoints': ajax,
        'json_output': 'json_encode' in text,
        'upload': '$_FILES' in text or 'move_uploaded_file' in text,
        'mail_sms': bool(re.search(r'mail\(|PHPMailer|sms_|whatsapp|curl_init', text, re.I)),
        'external_api': bool(re.search(r'curl_init|file_get_contents\(\s*[\'"]https?://', text)),
        'staff_gate': 'cis_staff_page_gate' in src,
        'admin_gate': 'cis_admin_page_gate' in src,
        'print_pdf': bool(re.search(r'window\.print|mpdf|tcpdf|fpdf|dompdf|PHPExcel|\.xls|excel', text, re.I)),
        'csrf': bool(re.search(r'csrf', text, re.I)),
    })
    return out


# ---------------------------------------------------------------- staff
staff_rows = q("""select c.id, c.category_name, u.id, u.main_menu_name, u.sub_menu_name, u.sub_menu_link, u.menu_enable, u.del, u.menu_id
  from basic_st_admin_menu_ui_tb u left join admin_staff_menu_category_tb c on c.id=u.category_id
  order by c.category_order, c.id, u.main_menu_order, u.sub_menu_order""")
staff = []
for cid, cname, uid, main, sub, link, en, dele, menu_id in staff_rows:
    a = analyse(os.path.join(ROOT, 'staff'), link) if link else {}
    a.update({'category_id': cid, 'category': cname, 'ui_id': uid, 'main': main, 'sub': sub, 'link': link, 'enabled': en == '1', 'del': dele, 'menu_id': menu_id})
    staff.append(a)

# ---------------------------------------------------------------- admin
admin_rows = q("""select c.id, c.category_name, c.del, m.id, m.main_menu_name, m.sub_menu_name, m.sub_menu_link, m.menu_enable, m.del
  from basic_admin_menu_tb m left join admin_menu_category_tb c on c.id=m.category_id
  order by c.category_order, c.id, m.main_menu_order, m.sub_menu_order, m.id""")
admin = []
cache = {}
for cid, cname, cdel, mid, main, sub, link, en, dele in admin_rows:
    if link not in cache:
        cache[link] = analyse(ROOT, link) if link else {}
    a = dict(cache[link])
    a.update({'category_id': cid, 'category': cname, 'category_del': cdel, 'menu_row_id': mid, 'main': main, 'sub': sub, 'link': link, 'enabled': en == '1', 'del': dele})
    admin.append(a)

json.dump({'staff': staff, 'admin': admin}, open(os.path.join(os.path.dirname(__file__), 'menu_analysis.json'), 'w'), indent=1)
print('staff rows', len(staff), '| admin rows', len(admin), '| pages missing: staff', sum(1 for s in staff if s.get('link') and not s.get('exists')), 'admin', sum(1 for a in admin if a.get('link') and not a.get('exists')))
