import 'dart:convert';

import 'package:http/http.dart' as http;

import 'api_exception.dart';
import 'app_config.dart';

/// Klien HTTP untuk API Laravel (Sanctum Bearer token).
class ApiClient {
  ApiClient({
    required this.baseUrl,
    this.token,
    http.Client? httpClient,
    this.onUpdateRequired,
  }) : _http = httpClient ?? http.Client();

  /// Contoh: http://10.0.2.2:8000/api untuk emulator Android.
  final String baseUrl;

  final http.Client _http;

  String? token;

  /// Dipanggil saat server membalas HTTP 426 (versi aplikasi tidak didukung).
  void Function(Map<String, dynamic> payload)? onUpdateRequired;

  Uri _uri(String path, [Map<String, dynamic>? query]) {
    final normalized = path.startsWith('/') ? path : '/$path';
    final uri = Uri.parse('$baseUrl$normalized');

    if (query == null || query.isEmpty) {
      return uri;
    }

    return uri.replace(
      queryParameters: query.map((key, value) => MapEntry(key, '$value')),
    );
  }

  Map<String, String> _headers({bool json = true}) {
    return {
      'Accept': 'application/json',
      if (json) 'Content-Type': 'application/json',
      'X-App-Version-Code': '${AppConfig.appVersionCode}',
      if (token != null) 'Authorization': 'Bearer $token',
    };
  }

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, dynamic>? query,
  }) async {
    final response = await _http.get(_uri(path, query), headers: _headers());
    return _decode(response);
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    final response = await _http.post(
      _uri(path),
      headers: _headers(),
      body: jsonEncode(body ?? <String, dynamic>{}),
    );

    return _decode(response);
  }

  Future<Map<String, dynamic>> delete(String path) async {
    final response = await _http.delete(_uri(path), headers: _headers());
    return _decode(response);
  }

  /// DELETE dengan body JSON (mis. untuk menyertakan token perangkat).
  Future<Map<String, dynamic>> deleteWithBody(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    final request = http.Request('DELETE', _uri(path))
      ..headers.addAll(_headers())
      ..body = jsonEncode(body ?? <String, dynamic>{});

    final streamed = await _http.send(request);
    final response = await http.Response.fromStream(streamed);

    return _decode(response);
  }

  /// Unggah banyak berkas dalam satu permintaan multipart.
  Future<Map<String, dynamic>> upload(
    String path, {
    required String fileField,
    required String filePath,
    Map<String, String> fields = const {},
  }) async {
    final request = http.MultipartRequest('POST', _uri(path))
      ..headers.addAll({
        'Accept': 'application/json',
        'X-App-Version-Code': '${AppConfig.appVersionCode}',
        if (token != null) 'Authorization': 'Bearer $token',
      })
      ..fields.addAll(fields);

    request.files.add(await http.MultipartFile.fromPath(fileField, filePath));

    final streamed = await request.send();
    final response = await http.Response.fromStream(streamed);

    return _decode(response);
  }

  Map<String, dynamic> _decode(http.Response response) {
    Map<String, dynamic> payload = <String, dynamic>{};

    if (response.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(utf8.decode(response.bodyBytes));
        if (decoded is Map<String, dynamic>) {
          payload = decoded;
        } else if (decoded is List) {
          payload = {'data': decoded};
        }
      } catch (_) {
        throw ApiException(
          'Respons server tidak dapat dibaca.',
          statusCode: response.statusCode,
        );
      }
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return payload;
    }

    if (response.statusCode == 426) {
      onUpdateRequired?.call(payload);
    }

    throw ApiException.fromPayload(payload, response.statusCode);
  }

  void close() => _http.close();
}
