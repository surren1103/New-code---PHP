import '../core/errors.dart';

Map<String, dynamic> _asMap(Object? v, String what) {
  if (v is Map<String, dynamic>) return v;
  throw ApiException(ApiErrorKind.malformed, 'Expected an object for $what');
}

List<dynamic> _asList(Object? v, String what) {
  if (v == null) return const [];
  if (v is List) return v;
  throw ApiException(ApiErrorKind.malformed, 'Expected a list for $what');
}

String _s(Object? v) => v == null ? '' : v.toString();
int _i(Object? v) => v is int ? v : int.tryParse(_s(v)) ?? 0;

class UserSession {
  const UserSession({required this.role, required this.name, required this.modules, this.staffId, this.username, this.isGlobal = false});
  final String role; // 'staff' | 'admin'
  final String name;
  final String? staffId;
  final String? username;
  final bool isGlobal;
  final Map<String, bool> modules;

  bool can(String module) => modules[module] == true;

  factory UserSession.fromJson(Object? json) {
    final m = _asMap(json, 'me');
    final role = _s(m['role']);
    if (role != 'staff' && role != 'admin') throw ApiException(ApiErrorKind.malformed, 'Unknown role');
    final mods = <String, bool>{};
    final raw = m['modules'];
    if (raw is Map) raw.forEach((k, v) => mods[k.toString()] = v == true);
    return UserSession(
      role: role,
      name: _s(m['name']),
      staffId: m['staff_id']?.toString(),
      username: m['username']?.toString(),
      isGlobal: m['is_global'] == true,
      modules: mods,
    );
  }
}

enum Priority { normal, important, urgent }

class Announcement {
  const Announcement({required this.id, required this.title, required this.message, required this.priority, required this.posted, required this.expires, this.linkUrl, this.linkLabel, this.hasAttachment = false});
  final int id;
  final String title;
  final String message;
  final Priority priority;
  final String posted;
  final String expires;
  final String? linkUrl;
  final String? linkLabel;
  final bool hasAttachment;

  factory Announcement.fromJson(Object? json) {
    final m = _asMap(json, 'announcement');
    final p = _s(m['priority']);
    final link = m['link_url'];
    return Announcement(
      id: _i(m['id']),
      title: _s(m['title']),
      message: _s(m['message']),
      priority: p == 'urgent' ? Priority.urgent : (p == 'important' ? Priority.important : Priority.normal),
      posted: _s(m['posted']),
      expires: _s(m['expires']),
      linkUrl: link is String && link.isNotEmpty ? link : null,
      linkLabel: m['link_label']?.toString(),
      hasAttachment: m['has_attachment'] == true,
    );
  }

  static List<Announcement> listFrom(Object? json) {
    final m = _asMap(json, 'announcements response');
    return _asList(m['announcements'], 'announcements').map(Announcement.fromJson).toList();
  }
}

class OrgNode {
  const OrgNode({required this.key, required this.department, required this.designation, required this.childCount, required this.memberCount, this.level = 0});
  final String key;
  final String department;
  final String designation;
  final int childCount;
  final int memberCount;
  final int level;

  factory OrgNode.fromJson(Object? json) {
    final m = _asMap(json, 'node');
    final key = _s(m['key']);
    if (!RegExp(r'^\d+___\d+$').hasMatch(key)) throw ApiException(ApiErrorKind.malformed, 'Bad node key');
    return OrgNode(key: key, department: _s(m['department']), designation: _s(m['designation']), childCount: _i(m['child_count']), memberCount: _i(m['member_count']), level: _i(m['level']));
  }
}

class OrgMember {
  const OrgMember({required this.pid, required this.name, required this.designation, required this.department, required this.hasPhoto, this.staffId});
  final int pid;
  final String name;
  final String designation;
  final String department;
  final bool hasPhoto;
  final String? staffId; // only ever present for admins

  factory OrgMember.fromJson(Object? json) {
    final m = _asMap(json, 'member');
    return OrgMember(pid: _i(m['pid']), name: _s(m['name']), designation: _s(m['designation']), department: _s(m['department']), hasPhoto: m['has_photo'] == true, staffId: m['staff_id']?.toString());
  }
}

class OrgRoots {
  const OrgRoots({required this.organization, required this.configured, required this.roots});
  final String organization;
  final bool configured;
  final List<OrgNode> roots;

  factory OrgRoots.fromJson(Object? json) {
    final m = _asMap(json, 'org roots');
    return OrgRoots(organization: _s(m['organization']), configured: m['configured'] == true, roots: _asList(m['roots'], 'roots').map(OrgNode.fromJson).toList());
  }
}

class MemberPage {
  const MemberPage({required this.members, required this.hasMore});
  final List<OrgMember> members;
  final bool hasMore;
  factory MemberPage.fromJson(Object? json) {
    final m = _asMap(json, 'members');
    return MemberPage(members: _asList(m['members'], 'members').map(OrgMember.fromJson).toList(), hasMore: m['has_more'] == true);
  }
}

class OrgSearchResult {
  const OrgSearchResult({required this.nodes, required this.members});
  final List<OrgNode> nodes;
  final List<OrgMember> members;
  bool get isEmpty => nodes.isEmpty && members.isEmpty;
  factory OrgSearchResult.fromJson(Object? json) {
    final m = _asMap(json, 'search');
    return OrgSearchResult(nodes: _asList(m['nodes'], 'nodes').map(OrgNode.fromJson).toList(), members: _asList(m['members'], 'members').map(OrgMember.fromJson).toList());
  }
}
