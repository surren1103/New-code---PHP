"""
Builds, from tools/menu_analysis.json (see analyze_menus.py):
  ../mobile_api/module_catalog.json   (used by mobile_api/modules.php)
  ../STAFF_MENU_AUDIT.md, ../ADMIN_MENU_AUDIT.md, ../API_MODULE_MATRIX.md (data part), tools/summary.json

Classes (every web menu row gets exactly one):
  A implemented and working in the app           B API exists, mobile screen still required
  C mobile API required (not built)              D not suitable for mobile
  G needs a backend / business decision (or intentionally excluded)
  Role flags are separate: E = admin-only web module, F = staff-only web module.
"""
import json
import os
import re

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..'))
D = json.load(open(os.path.join(HERE, 'menu_analysis.json')))

STAFF_NATIVE = {
    'dashboard.php': ('home', 'Replaced by the app Home screen: greeting, leave balance, latest announcements, shortcuts.'),
    'profile_update.php': ('profile', 'Own profile summary (name, designation, department, email, mobile). No pay/bank/identity data.'),
    'att_report.php': ('attendance', 'Own attendance for a payroll period using the web calendar logic and totals.'),
    'cancel_request.php': ('leave', 'Read-only "My requests" (pre-leave, post-leave, permission) + leave balance. Cancel/apply stay on the web.'),
    'payslip.php': ('payslip', 'List of own completed salary months only; viewing/downloading a payslip stays on the web (no amounts in the API).'),
    'account_edit.php': ('pin_change', 'Native Change PIN: current PIN, new PIN, confirmation. Server rules are shared with the web page (staff_pin_lib.php); the user signs in again afterwards.'),
    'defaulter_request.php': ('post_leave', 'Native Post-Leave: history and status of your own post-leave requests (type, days, your reason, approver comments). Raising a new post-leave request stays on the web portal until the server-side rules are exposed through a mobile API.'),
    'leave_request.php': ('pre_leave', 'Native Pre-Leave request: six steps (type, when, reason, server review, confirm, result). The leave type of every date is decided by the server (staff_leave_lib.php, shared with the web page).'),
    'circular.php': ('circulars', 'List of current general circulars with read flag; full text/attachment on the web.'),
    'help.php': ('help', 'Help text the administrator saved for staff (read-only; the same content the web Help page prints), shown natively as text. Links open in the browser.'),
}
ADMIN_NATIVE = {
    'dashboard.php': ('overview', 'Counts: active staff, staff by category, active announcements, pending request counts.'),
    'hrms_announcement_edit.php': ('announcements', 'Read-only list of active announcements (authoring/publishing stays on the web).'),
    'org_structure.php': ('org_chart', 'Organization chart (lazy tree, search, people).'),
    'staff_profile_export.php': ('staff_directory', 'Read-only staff directory (no contact, pay, bank or identity data).'),
    'staff_daily_attendance.php': ('daily_attendance', 'Read-only daily attendance by date/type (punch-based status).'),
}

RE_CONFIG = re.compile(r'(setup|config|master|import|_order|order\.|print_style|signature|cron|authentication|access|account|password|reset|special_day|dashboard_access|approval_setup|lession|subject_master|print_setup|attachment_(category|scategory)|committee_access|clear_icache|staff_help|photo_upload|photo_empty)', re.I)
RE_APPROVE = re.compile(r'(approve|approval|acknowledge|compensation|holiday_roster|calendar_(add|edit)|staff_cl_el|academic_calendar|att_time|att_transport|manual)', re.I)


def writes_list(a):
    return sorted(set(a.get('tables_inserted', []) + a.get('tables_updated', []) + a.get('tables_deleted', [])))


def classify(role, a):
    page = a.get('link') or ''
    nat = (STAFF_NATIVE if role == 'staff' else ADMIN_NATIVE).get(page)
    if nat and a.get('exists'):
        return 'A', nat[0], nat[1]
    if not page or not a.get('exists'):
        return 'D', None, 'The menu row points to a page that does not exist in this codebase (nothing to implement).'
    if role == 'admin' and (not a.get('enabled') or a.get('category_del') != '1' or a.get('del') != '1'):
        return 'G', None, 'Disabled in this deployment (menu not enabled or its category disabled); needs a decision before any mobile work.'
    if a.get('print_pdf'):
        return 'D', None, 'Produces a printed/PDF/Excel document layout; better on a desktop/browser.'
    cat = (a.get('category') or '')
    w = bool(a.get('writes'))
    if role == 'admin' and cat == 'Payroll':
        return 'G', None, 'Payroll: sensitive salary data/operations; mobile exposure needs an explicit backend authorisation decision.'
    if RE_CONFIG.search(page) or (role == 'admin' and cat in ('Settings', 'Admin')):
        return 'G', None, 'System configuration / accounts / permissions / master data: intentionally excluded from mobile (security-sensitive, high impact).'
    if RE_APPROVE.search(page) and w:
        return 'G', None, 'Approval/attendance-correction workflow with business rules; approving from mobile is a business decision.'
    if w and a.get('upload'):
        return 'D', None, 'Data entry with file upload; heavy form, not suited to the mobile app.'
    if w:
        extra = ' (soft-deletes records)' if a.get('soft_delete') or a.get('tables_deleted') else ''
        return 'C', None, 'Data-entry/edit form%s: needs a dedicated mobile write API reusing the web validation; not built.' % extra
    if role == 'staff' and cat in ('Library', 'Lecture Class', 'Exam', 'Affidavit', 'Planning'):
        return 'C', None, 'Read-only report/dashboard (%s): a mobile read API would be required; not built in this release.' % cat
    return 'C', None, 'Read-only report/list: a mobile read API would be required; not built in this release.'


def short(lst, n=5):
    return ', '.join(lst[:n]) + (' +%d' % (len(lst) - n) if len(lst) > n else '') if lst else '-'


def rows(role):
    out = []
    for a in D[role]:
        cls, key, reason = classify(role, a)
        a = dict(a)
        a['cls'], a['native'], a['reason'] = cls, key, reason
        out.append(a)
    return out


staff, admin = rows('staff'), rows('admin')

# ---- catalog for modules.php
cat = {'staff': {}, 'admin': {}}
for role, lst in (('staff', staff), ('admin', admin)):
    for a in lst:
        if a.get('link'):
            cat[role].setdefault(a['link'], {'native': a['native'], 'cls': a['cls'], 'reason': a['reason']})
json.dump(cat, open(os.path.join(ROOT, '..', 'mobile_api', 'module_catalog.json'), 'w'), indent=1)


def title(a):
    m, s = (a.get('main') or '').strip(), (a.get('sub') or '').strip()
    return m + (' / ' + s if s and s != m else '')


def md_escape(s):
    return str(s).replace('|', '/').replace('\n', ' ')


# ---- staff audit
L = []
L.append('# Staff web menu audit (RIT HRMS staff portal)\n')
L.append('Generated by `tools/analyze_menus.py` + `tools/build_catalog.py` from the real menu tables (`basic_st_admin_menu_ui_tb`, `admin_staff_menu_category_tb`) and a static read of each page\'s PHP source. Nothing was executed against production.\n')
tot = len(staff)
ca = sum(1 for a in staff if a['cls'] == 'A')
L.append('**Total staff web modules (menu rows): %d** | native in the app: **%d** | not native (excluded / web-only): **%d**\n' % (tot, ca, tot - ca))
L.append('Permission model: a staff member sees/opens a page only if `admin_staff_authentication_tb` has `authentication=1` for (their `staff_profile_tb.id`, the menu row id); a `Global` session bypasses; `dashboard.php` is open to every signed-in staff member. Rows with `del=2` are hidden from the web navigation but still permission-controlled. The mobile `modules.php` applies the same rule.\n')
L.append('Classes: A implemented · B API exists, screen required · C mobile API required · D not suitable for mobile · G business decision / intentionally excluded. All staff modules are staff-only (F).\n')
L.append('| # | Category | Menu | Web page | Menu id | Permission | API / AJAX used | Tables read | Tables written | R/W | Class | Mobile status |')
L.append('|---|---|---|---|---|---|---|---|---|---|---|---|')
for i, a in enumerate(staff, 1):
    perm = 'staff right on menu %s%s' % (a['ui_id'], ' (hidden in nav: del=2)' if a.get('del') == '2' else '')
    if a['link'] == 'dashboard.php':
        perm = 'every signed-in staff'
    rw = 'write' if a.get('writes') else 'read'
    ajax = short(a.get('ajax_endpoints', []), 3) if a.get('ajax_endpoints') else ('JSON in page' if a.get('json_output') else 'none (server-rendered)')
    status = ('**Native** – ' + a['reason']) if a['cls'] == 'A' else ('Web only – ' + a['reason'])
    L.append('| %d | %s | %s | `%s` | %s | %s | %s | %s | %s | %s | %s | %s |' % (i, md_escape(a['category']), md_escape(title(a)), a['link'], a['ui_id'], perm, md_escape(ajax), md_escape(short(a.get('tables_read', []))), md_escape(short(writes_list(a))), rw, a['cls'], md_escape(status)))
L.append('\n## Mobile-only additions (no web staff menu)\n')
L.append('| Module | Why it exists | Note |\n|---|---|---|')
L.append('| Announcements | The staff dashboard shows announcements to every staff member (`announcement_tb`). | Same backend rules as the web dashboard (published, in window, audience staff/both). |')
L.append('| Organization chart | Requested for the app; the staff web portal has **no** org-chart page (admin-only `org_structure.php`). | **Business decision (G):** staff get a reduced view (name, designation, department; no staff IDs). Confirm this is acceptable. |')
L.append('| Home | Replaces the web dashboard: greeting, leave balance, latest announcements, shortcuts. | Leave balance uses the same figures as the web dashboard. |')
open(os.path.join(ROOT, 'STAFF_MENU_AUDIT.md'), 'w', encoding='utf-8').write('\n'.join(L) + '\n')

# ---- admin audit
live = [a for a in admin if a['enabled'] and a['del'] == '1' and a.get('category_del') == '1']
A = []
A.append('# Admin web menu audit (RIT HRMS admin application)\n')
A.append('Generated from `basic_admin_menu_tb`, `admin_menu_category_tb` and a static read of each page\'s PHP source (plus the local files it includes). Nothing was executed against production.\n')
A.append('**Total admin web modules (menu rows): %d** — of which **%d are live** in this deployment (enabled, not deleted, category enabled) and %d are disabled/deleted rows. Native in the app: **%d**. Not native (excluded / web-only): **%d**.\n' % (len(admin), len(live), len(admin) - len(live), sum(1 for a in admin if a['cls'] == 'A'), len(admin) - sum(1 for a in admin if a['cls'] == 'A')))
A.append('Permission model: an administrator opens a page only if `authentication_tb` has `authentication=1` for (their `web_account_setup.id`, the menu row id) — `cis_admin_page_gate()` in `page_gate.php` and `sidebar.php`; `Global` accounts bypass. A page with no menu row was open to every admin (fixed for the announcement pages). The mobile `modules.php` applies the same rule. All admin modules are admin-only (E).\n')
A.append('Classes: A implemented · B API exists, screen required · C mobile API required · D not suitable · G business decision / intentionally excluded.\n')
A.append('## Summary by category\n')
A.append('| Category | Rows | Live | Native (A) | C | D | G |\n|---|---|---|---|---|---|---|')
cats = []
for a in admin:
    if a['category'] not in cats:
        cats.append(a['category'])
for c in cats:
    rs = [a for a in admin if a['category'] == c]
    lv = [a for a in rs if a in live]
    A.append('| %s | %d | %d | %d | %d | %d | %d |' % (c, len(rs), len(lv), sum(1 for a in rs if a['cls'] == 'A'), sum(1 for a in rs if a['cls'] == 'C'), sum(1 for a in rs if a['cls'] == 'D'), sum(1 for a in rs if a['cls'] == 'G')))
A.append('\n## Every admin menu row\n')
A.append('| # | Category | Main menu | Sub menu | Web page | Live | Row id | Tables written | R/W | Upload | Mail/SMS | Delete | Class | Mobile status / reason |')
A.append('|---|---|---|---|---|---|---|---|---|---|---|---|---|---|')
for i, a in enumerate(admin, 1):
    isl = a in live
    rw = 'write' if a.get('writes') else ('read' if a.get('exists') else '-')
    dele = 'yes' if (a.get('tables_deleted') or a.get('soft_delete')) else '-'
    status = ('**Native** – ' + a['reason']) if a['cls'] == 'A' else a['reason']
    A.append('| %d | %s | %s | %s | `%s` | %s | %s | %s | %s | %s | %s | %s | %s | %s |' % (i, md_escape(a['category']), md_escape(a['main']), md_escape(a['sub']), a['link'], 'yes' if isl else 'no', a['menu_row_id'], md_escape(short(writes_list(a), 3)), rw, 'yes' if a.get('upload') else '-', 'yes' if a.get('mail_sms') else '-', dele, a['cls'], md_escape(status)))
open(os.path.join(ROOT, 'ADMIN_MENU_AUDIT.md'), 'w', encoding='utf-8').write('\n'.join(A) + '\n')

# ---- summary
def counts(lst):
    c = {}
    for a in lst:
        c[a['cls']] = c.get(a['cls'], 0) + 1
    return c


summ = {'staff_total': len(staff), 'staff_counts': counts(staff), 'admin_total': len(admin), 'admin_live': len(live), 'admin_counts': counts(admin), 'admin_live_counts': counts(live),
        'admin_unique_pages': len({a['link'] for a in admin}), 'admin_missing_pages': sum(1 for a in admin if not a.get('exists'))}
json.dump(summ, open(os.path.join(HERE, 'summary.json'), 'w'), indent=1)
print(json.dumps(summ))
