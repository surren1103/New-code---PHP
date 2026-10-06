// Fixtures for the module screens (shapes copied from the real mobile_api responses).

Map<String, dynamic> mod(String title, String? page, String? native, {String cls = 'A', String? reason}) =>
    {'menu_id': page == null ? null : 1, 'title': title, 'page': page, 'native': native, 'class': cls, 'reason': reason};

const _printReason = 'Produces a printed/PDF/Excel document layout; better on a desktop/browser.';
const _formReason = 'Data-entry/edit form: needs a dedicated mobile write API reusing the web validation; not built.';
const _readReason = 'Read-only report/list: a mobile read API would be required; not built in this release.';
const _payrollReason = 'Payroll: sensitive salary data/operations; mobile exposure needs an explicit backend authorisation decision.';

Map<String, dynamic> staffModulesJson({bool preLeave = true, bool leave = true, bool profile = true, bool attendance = true, bool payslip = true, bool circulars = true, bool announcements = true, bool orgChart = true, bool web = true, bool postLeave = false, bool help = false}) => {
      'ok': true,
      'role': 'staff',
      'is_global': false,
      'total_live_menu_rows': 42,
      'permitted_rows': 9,
      'categories': [
        {'name': 'Dashboard', 'modules': [mod('Dashboard', 'dashboard.php', 'home')]},
        if (profile || web)
          {
            'name': 'Profile',
            'modules': [if (profile) mod('Profile', 'profile_update.php', 'profile'), if (web) mod('Pin Change', 'account_edit.php', 'pin_change')]
          },
        if (attendance) {'name': 'Attendance', 'modules': [mod('Attendance', 'att_report.php', 'attendance')]},
        if (payslip) {'name': 'Payslip', 'modules': [mod('Payslip', 'payslip.php', 'payslip')]},
        if (circulars) {'name': 'Circular & MOM', 'modules': [mod('Circular', 'circular.php', 'circulars')]},
        if (leave || web || preLeave || postLeave)
          {
            'name': 'Leave Requests',
            'modules': [if (preLeave) mod('Pre-Leave Request', 'leave_request.php', 'pre_leave'), if (postLeave) mod('Post-Leave Request', 'defaulter_request.php', 'post_leave') else if (web) mod('Post-Leave Request', 'defaulter_request.php', null, cls: 'D', reason: _printReason), if (leave) mod('Cancel Request', 'cancel_request.php', 'leave')]
          },
        if (announcements) {'name': 'Announcements', 'modules': [mod('Announcements', null, 'announcements')]},
        if (orgChart) {'name': 'Organization', 'modules': [mod('Organization chart', null, 'org_chart')]},
        if (help) {'name': 'Help', 'modules': [mod('Help', 'help.php', 'help')]},
      ],
    };

Map<String, dynamic> adminModulesJson({bool overview = true, bool announcements = true, bool orgChart = true, bool directory = true, bool daily = true}) => {
      'ok': true,
      'role': 'admin',
      'is_global': true,
      'total_live_menu_rows': 136,
      'permitted_rows': 136,
      'categories': [
        {'name': 'Dashboard', 'modules': [if (overview) mod('Dashboard', 'dashboard.php', 'overview'), mod('Log Dashboard', 'log_dashboard.php', null, cls: 'C', reason: _readReason)]},
        {
          'name': 'Staff',
          'modules': [
            if (directory) mod('Staff Report', 'staff_profile_export.php', 'staff_directory'),
            if (orgChart) mod('Org. Chart', 'org_structure.php', 'org_chart'),
            mod('Staff Profile / New Profile', 'staff_profile_add.php', null, cls: 'C', reason: _formReason),
          ]
        },
        {'name': 'Staff Att.', 'modules': [if (daily) mod('Daily Attendance', 'staff_daily_attendance.php', 'daily_attendance')]},
        {'name': 'Payroll', 'modules': [mod('Payroll Close', 'payroll_close.php', null, cls: 'G', reason: _payrollReason)]},
        {'name': 'Notification', 'modules': [if (announcements) mod('HRMS Announcements / Manage', 'hrms_announcement_edit.php', 'announcements')]},
      ],
    };

Map<String, dynamic> profileJson() => {
      'ok': true,
      'profile': {
        'staff_id': '10024',
        'name': 'Ms Test Person',
        'gender': 'Female',
        'date_of_birth': '1990-05-17',
        'joined': '2016-01-28',
        'email': 'test@example.org',
        'mobile': '9000000000',
        'category': 'RIT - Academic',
        'assignments': [
          {'department': 'CCE', 'designation': 'Assistant Professor', 'since': '2016-01-28'}
        ],
      }
    };

Map<String, dynamic> attendanceJson({String from = '2026-09-26', String to = '2026-09-30'}) => {
      'ok': true,
      'from': from,
      'to': to,
      'current_cycle': {'from': '2026-09-26', 'to': '2026-10-25'},
      'days': [
        {'date': '2026-09-26', 'applicable': true, 'future': false, 'status': 'A', 'forenoon': 'a', 'afternoon': 'a', 'holiday': false, 'note': 'Unauthorized: Ab', 'status_label': 'Absent', 'in': null, 'out': null},
        {'date': '2026-09-27', 'applicable': true, 'future': false, 'status': 'P', 'forenoon': 'p', 'afternoon': 'p', 'holiday': false, 'note': '', 'status_label': 'Present', 'in': '09:02 am', 'out': '06:14 pm'},
        {'date': '2026-09-28', 'applicable': true, 'future': false, 'status': 'H', 'forenoon': 'h', 'afternoon': 'h', 'holiday': true, 'note': 'Weekly Off', 'status_label': 'Holiday', 'in': null, 'out': null},
        {'date': '2026-09-29', 'applicable': false},
      ],
      'totals': {'working_days': 2, 'present': 1, 'leave': 0, 'absent': 1, 'late': 0, 'permission': 0},
    };

Map<String, dynamic> leaveJson({bool empty = false, bool richPostLeave = false}) => {
      'ok': true,
      'as_of': '2026-10-04',
      'balance': {'casual': 6, 'earned': 0, 'on_duty': 5, 'off': 0, 'total': 11},
      'requests': {
        'leave': empty
            ? []
            : [
                {
                  'ref': 'LR6',
                  'type': 'Personal',
                  'from': '2026-09-05',
                  'to': '2026-09-05',
                  'status': 0,
                  'status_label': 'Pending',
                  'comments': '',
                  'reason': '',
                  'dates': [
                    {'date': '2026-09-05', 'session': 'fullday', 'requested': 'CL', 'granted': null}
                  ]
                }
              ],
        'post_leave': empty
            ? []
            : richPostLeave
                ? [
                {
                  'ref': 'PL3',
                  'type': 'Absent - Personal',
                  'from': '2026-09-01',
                  'to': '2026-09-02',
                  'from_session': 'FN',
                  'to_session': 'AN',
                  'status': 1,
                  'status_label': 'Approved',
                  'comments': 'ok',
                  'reason': 'Was unwell, forgot to apply',
                  'dates': [
                    {'date': '2026-09-01', 'session': 'fullday', 'requested': 'CL', 'granted': null},
                    {'date': '2026-09-02', 'session': 'forenoon', 'requested': 'LOP', 'granted': null}
                  ]
                },
                {'ref': 'PL4', 'type': 'Late', 'from': '2026-09-05', 'to': '2026-09-05', 'from_session': '', 'to_session': '', 'status': 0, 'status_label': 'Pending', 'comments': '', 'reason': '', 'dates': []}
                  ]
                : [{'ref': 'PL3', 'type': 'CL', 'from': '2026-09-01', 'to': '2026-09-02', 'from_session': 'FN', 'to_session': 'AN', 'status': 1, 'status_label': 'Approved', 'comments': 'ok'}],
        'permission': empty ? [] : [{'ref': 'PR9', 'type': 'Personal', 'from': '2026-09-10 10:00:00', 'to': '2026-09-10 11:00:00', 'status': 2, 'status_label': 'Rejected', 'comments': ''}],
      },
    };

Map<String, dynamic> payslipsJson({bool empty = false}) => {
      'ok': true,
      'payslips': empty ? [] : [{'month': '2026-08-01', 'label': 'August 2026'}, {'month': '2026-07-01', 'label': 'July 2026'}]
    };

Map<String, dynamic> circularsJson({bool empty = false}) => {
      'ok': true,
      'circulars': empty ? [] : [{'id': 5, 'title': 'HR - Festival holidays', 'from': '2026-10-01 09:00:00', 'until': '2026-10-31 18:00:00', 'read': false, 'has_attachment': true}, {'id': 4, 'title': 'Fee circular', 'from': '2026-09-01 09:00:00', 'until': '2026-10-31 18:00:00', 'read': true, 'has_attachment': false}]
    };

Map<String, dynamic> overviewJson() => {
      'ok': true,
      'as_of': '2026-10-04 08:00:00',
      'active_staff': 453,
      'staff_by_category': [{'name': 'RIT - Academic', 'count': 279}],
      'active_announcements': 3,
      'pending': {'leave_requests': 2, 'post_leave_requests': 1, 'permission_requests': 4},
    };

Map<String, dynamic> staffListJson({int page = 0, bool more = false}) => {
      'ok': true,
      'page': page,
      'has_more': more,
      'staff': [
        for (var i = 0; i < 3; i++) {'pid': page * 10 + i, 'staff_id': '1000$i', 'name': 'Ms Person ${page}_$i', 'designation': 'Professor', 'department': 'CCE', 'category': 'RIT - Academic', 'has_photo': false}
      ],
    };

Map<String, dynamic> dailyJson({int page = 0, bool more = false}) => {
      'ok': true,
      'date': '2026-10-03',
      'type': 'Teaching',
      'page': page,
      'has_more': more,
      'staff': [
        {'staff_id': '10036', 'name': 'Mr Daily One', 'designation': 'Professor', 'department': 'CCE', 'in': '09:01', 'out': '17:05', 'forenoon': 'p', 'afternoon': 'p', 'status': 'P'}
      ],
    };
