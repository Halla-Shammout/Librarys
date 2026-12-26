import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:library_management_admin/core/network/api_client.dart';
import 'package:library_management_admin/core/network/api_exception.dart';

class _StubAdapter implements HttpClientAdapter {
  _StubAdapter(this.statusCode, this.body, this.capturedOptions);

  final int statusCode;
  final Map<String, dynamic> body;
  final List<RequestOptions> capturedOptions;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    capturedOptions.add(options);
    return ResponseBody(
      Stream.value(Uint8List.fromList(utf8.encode(jsonEncode(body)))),
      statusCode,
      headers: {
        'content-type': ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  test('adds locale and bearer token, and unwraps data payload', () async {
    final captured = <RequestOptions>[];
    final client = ApiClient(
      baseUrl: 'http://localhost:8000',
      localeProvider: () => 'en',
      tokenProvider: () => 'test-token',
    );
    client.dio.httpClientAdapter = _StubAdapter(200, {
      'data': [
        {'id': 1, 'is_active': true, 'translations': []},
      ],
    }, captured);

    final response = await client.get('/api/dashboard/admin/libraries');
    expect(captured.single.queryParameters['locale'], 'en');
    expect(captured.single.headers['Authorization'], 'Bearer test-token');
    expect(asMapList(response.data).single['id'], 1);
  });

  test('converts 422 validation responses into ApiException', () async {
    final captured = <RequestOptions>[];
    final client = ApiClient(
      baseUrl: 'http://localhost:8000',
      localeProvider: () => 'ar',
      tokenProvider: () => null,
    );
    client.dio.httpClientAdapter = _StubAdapter(422, {
      'message': 'The given data was invalid.',
      'errors': {
        'phone': ['رقم الهاتف مطلوب'],
      },
    }, captured);

    expect(
      () => client.post('/api/dashboard/admin/libraries', data: {}),
      throwsA(
        isA<ApiException>()
            .having((e) => e.statusCode, 'statusCode', 422)
            .having(
              (e) => e.firstValidationError,
              'firstValidationError',
              'رقم الهاتف مطلوب',
            ),
      ),
    );
  });
}
