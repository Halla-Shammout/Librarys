import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/auth_repository.dart';

class AuthController extends Notifier<AuthSession> {
  @override
  AuthSession build() => ref.watch(authRepositoryProvider).restore();

  Future<void> login({required String phone, required String password}) async {
    state = await ref.read(authRepositoryProvider).login(
          phone: phone.trim(),
          password: password,
        );
  }

  Future<void> logout() async {
    await ref.read(authRepositoryProvider).logout();
    state = const AuthSession();
  }
}

final authControllerProvider =
    NotifierProvider<AuthController, AuthSession>(AuthController.new);
