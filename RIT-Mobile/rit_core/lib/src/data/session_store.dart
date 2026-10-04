import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Holds the server session cookie value. Never holds a password or PIN.
abstract class SessionStore {
  Future<String?> read();
  Future<void> write(String value);
  Future<void> clear();
}

class SecureSessionStore implements SessionStore {
  SecureSessionStore(this.name, {FlutterSecureStorage? storage}) : _storage = storage ?? const FlutterSecureStorage(aOptions: AndroidOptions(encryptedSharedPreferences: true));
  final String name;
  final FlutterSecureStorage _storage;
  String get _key => 'session_$name';

  @override
  Future<String?> read() => _storage.read(key: _key);
  @override
  Future<void> write(String value) => _storage.write(key: _key, value: value);
  @override
  Future<void> clear() => _storage.delete(key: _key);
}

class MemorySessionStore implements SessionStore {
  String? _v;
  @override
  Future<String?> read() async => _v;
  @override
  Future<void> write(String value) async => _v = value;
  @override
  Future<void> clear() async => _v = null;
}
