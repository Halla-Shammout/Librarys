/// Normalized error surfaced by the data layer to UI controllers.
class ApiException implements Exception {
  const ApiException({
    required this.message,
    this.statusCode,
    this.errors = const {},
  });

  final String message;
  final int? statusCode;
  final Map<String, dynamic> errors;

  /// First validation message returned by the backend, if any.
  String? get firstValidationError {
    for (final value in errors.values) {
      if (value is List && value.isNotEmpty) {
        return value.first.toString();
      }
      if (value is String && value.isNotEmpty) {
        return value;
      }
    }
    return null;
  }

  @override
  String toString() => 'ApiException($statusCode): $message';
}
