// REAL client <-> REAL PHP server (local disposable test container). Not part of the normal test run.
//   flutter test test_local/pin_change_e2e_test.dart --dart-define=RIT_ORIGIN=http://127.0.0.1:8099 \
//     --dart-define=RIT_TEST_ID=<staff id> --dart-define=RIT_TEST_SECRET=<current PIN>
// The PIN is changed and changed back, so the test account ends with its original PIN.
import 'package:flutter_test/flutter_test.dart';
import 'package:rit_core/rit_core.dart';

const origin = String.fromEnvironment('RIT_ORIGIN');
const id = String.fromEnvironment('RIT_TEST_ID');
const pin = String.fromEnvironment('RIT_TEST_SECRET');

ApiClient client() => ApiClient(config: AppConfig(role: AppRole.staff, origin: origin), store: MemorySessionStore());

void main() {
  test('sign in, change the PIN on the real server, sign in with the new PIN, change it back', () async {
    expect(origin, isNotEmpty);
    const other = '7391';
    final a = client();
    await a.signIn(id, pin);
    final repo = StaffRepository(a);

    // rejected requests: nothing changes
    await expectLater(repo.changePin(oldPin: '0000', newPin: other, confirmPin: other), throwsA(isA<ApiException>().having((e) => e.code, 'code', 'incorrect_pin')));
    await expectLater(repo.changePin(oldPin: pin, newPin: other, confirmPin: '1111'), throwsA(isA<ApiException>().having((e) => e.fields.keys, 'fields', contains('confirm_pin'))));
    await expectLater(repo.changePin(oldPin: pin, newPin: 'abcd', confirmPin: 'abcd'), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.validation)));

    // the real change
    final msg = await repo.changePin(oldPin: pin, newPin: other, confirmPin: other);
    expect(msg, contains('PIN changed'));

    // old PIN no longer signs in, the new one does
    await expectLater(client().signIn(id, pin), throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.invalidCredentials)));
    final b = client();
    await b.signIn(id, other);
    await StaffRepository(b).changePin(oldPin: other, newPin: pin, confirmPin: pin);
    await client().signIn(id, pin); // original PIN works again
    await a.signOut();
    await b.signOut();
  });
}
