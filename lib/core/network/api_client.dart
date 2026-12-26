import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/api_config.dart';
import '../storage/app_preferences.dart';
import 'api_exception.dart';

/// Single Dio instance for the whole dashboard.
/// Reads the current token/locale lazily so it never goes stale after login,
/// logout or a language switch.
class ApiClient {
  ApiClient({
    required String baseUrl,
    required String Function() localeProvider,
    required String? Function() tokenProvider,
  }) {
    dio = Dio(
      BaseOptions(
        baseUrl: baseUrl,
        connectTimeout: ApiConfig.connectTimeout,
        receiveTimeout: ApiConfig.receiveTimeout,
        responseType: ResponseType.json,
        headers: {'Accept': 'application/json'},
      ),
    );

    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          options.queryParameters.putIfAbsent('locale', () => localeProvider());
          final token = tokenProvider();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
      ),
    );

    if (kDebugMode) {
      dio.interceptors.add(
        LogInterceptor(requestBody: true, responseBody: true),
      );
    }
  }

  late final Dio dio;

  /// Wraps every request so the UI always receives a normalized `ApiException`.
  Future<Response> get(String path, {Map<String, dynamic>? queryParameters}) =>
      _guard(() => dio.get(path, queryParameters: queryParameters));

  Future<Response> post(String path, {Object? data}) =>
      _guard(() => dio.post(path, data: data));

  Future<Response> patch(String path, {Object? data}) =>
      _guard(() => dio.patch(path, data: data));

  Future<Response> _guard(Future<Response> Function() request) async {
    try {
      return await request();
    } on DioException catch (e) {
      throw _mapError(e);
    }
  }

  ApiException _mapError(DioException error) {
    final response = error.response;
    final status = response?.statusCode;
    final body = response?.data;

    if (body is Map) {
      final map = mapOf(body);
      final message = (map['message'] ?? map['error'] ?? map['detail'])
          ?.toString();
      final errors = mapOf(map['errors']);
      return ApiException(
        message: (message != null && message.isNotEmpty)
            ? message
            : _defaultMessage(status, error),
        statusCode: status,
        errors: errors,
      );
    }

    if (status == 401) {
      return ApiException(
        message: 'Session expired. Please sign in again.',
        statusCode: status,
      );
    }

    return ApiException(
      message: _defaultMessage(status, error),
      statusCode: status,
    );
  }

  String _defaultMessage(int? status, DioException error) {
    switch (status) {
      case 401:
        return 'Unauthenticated. Please sign in again.';
      case 403:
        return 'You do not have permission to perform this action.';
      case 404:
        return 'The requested resource was not found.';
      case 422:
        return 'Please check the entered data.';
      case 500:
        return 'Server error. Please try again later.';
      default:
        if (error.type == DioExceptionType.connectionTimeout ||
            error.type == DioExceptionType.receiveTimeout ||
            error.type == DioExceptionType.connectionError) {
          return 'Cannot reach the server. Check API_BASE_URL and try again.';
        }
        return 'Something went wrong. Please try again.';
    }
  }
}

/// Safely converts any decoded JSON object into a `Map<String, dynamic>`.
Map<String, dynamic> mapOf(Object? value) {
  if (value is Map) {
    return value.map((k, v) => MapEntry(k.toString(), v));
  }
  return {};
}

/// Unwraps common API envelopes (`{data: ...}`, `{result: ...}` or raw body).
Object? unwrapPayload(Object? body) {
  final map = mapOf(body);
  if (map.isNotEmpty) {
    for (final key in ['data', 'result']) {
      if (map.containsKey(key)) return map[key];
    }
  }
  return body;
}

List<Map<String, dynamic>> asMapList(Object? body) {
  final payload = unwrapPayload(body);
  final list = payload is List
      ? payload
      : (mapOf(payload)['data'] is List
            ? mapOf(payload)['data'] as List
            : const []);
  return list.map(mapOf).where((e) => e.isNotEmpty).toList();
}

Map<String, dynamic> asMap(Object? body) => mapOf(unwrapPayload(body));

final apiClientProvider = Provider<ApiClient>((ref) {
  final prefs = ref.watch(appPreferencesProvider);
  return ApiClient(
    baseUrl: ApiConfig.baseUrl,
    localeProvider: () => prefs.locale,
    tokenProvider: () => prefs.token,
  );
});
