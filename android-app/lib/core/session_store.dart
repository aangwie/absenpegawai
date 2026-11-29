import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import '../models/user.dart';

/// Penyimpanan lokal token & profil pegawai (bertahan setelah aplikasi ditutup).
class SessionStore {
  static const _tokenKey = 'auth_token';
  static const _userKey = 'auth_user';
  static const _baseUrlKey = 'api_base_url';

  SharedPreferences? _prefs;

  Future<SharedPreferences> get _store async =>
      _prefs ??= await SharedPreferences.getInstance();

  Future<String?> readToken() async => (await _store).getString(_tokenKey);

  Future<User?> readUser() async {
    final raw = (await _store).getString(_userKey);
    if (raw == null || raw.isEmpty) {
      return null;
    }

    try {
      final decoded = jsonDecode(raw);
      return decoded is Map<String, dynamic> ? User.fromJson(decoded) : null;
    } catch (_) {
      return null;
    }
  }

  Future<void> save({required String token, required User user}) async {
    final store = await _store;
    await store.setString(_tokenKey, token);
    await store.setString(_userKey, jsonEncode(user.toJson()));
  }

  Future<void> saveUser(User user) async {
    final store = await _store;
    await store.setString(_userKey, jsonEncode(user.toJson()));
  }

  Future<String?> readBaseUrl() async => (await _store).getString(_baseUrlKey);

  Future<void> saveBaseUrl(String baseUrl) async {
    final store = await _store;
    await store.setString(_baseUrlKey, baseUrl);
  }

  Future<void> clear() async {
    final store = await _store;
    await store.remove(_tokenKey);
    await store.remove(_userKey);
  }
}
