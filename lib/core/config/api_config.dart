/// Central runtime configuration for the admin dashboard.
///
/// Override the backend URL at build/run time, for example:
/// `flutter run -d chrome --dart-define=API_BASE_URL=http://192.168.1.10:8000`
class ApiConfig {
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://localhost:8000',
  );

  static const String defaultLocale = 'ar';

  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 20);
}
