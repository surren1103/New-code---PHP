import 'dart:async';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:rit_core/rit_core.dart';

ApiErrorKind kindOf(Object e) => ApiClient.classifyTransportError(e).kind;

void main() {
  group('transport error classification (no more blanket "No internet connection")', () {
    test('DNS failure', () {
      expect(kindOf(const SocketException('Failed host lookup: \'cis.ritchennai.edu.in\'', osError: OSError('No address associated with hostname', 7))), ApiErrorKind.dns);
      expect(kindOf(http.ClientException('Failed host lookup: \'x\'')), ApiErrorKind.dns);
    });
    test('TLS / certificate failure', () {
      expect(kindOf(const HandshakeException('Handshake error in client')), ApiErrorKind.tls);
      expect(kindOf(const TlsException('CERTIFICATE_VERIFY_FAILED')), ApiErrorKind.tls);
    });
    test('connection refused and connect timeout are "unreachable", not "no internet"', () {
      expect(kindOf(const SocketException('Connection refused', osError: OSError('Connection refused', 111))), ApiErrorKind.unreachable);
      expect(kindOf(const SocketException('Connection failed', osError: OSError('', 10061))), ApiErrorKind.unreachable);
      expect(kindOf(const SocketException('Connection timed out', osError: OSError('Connection timed out', 110))), ApiErrorKind.unreachable);
    });
    test('network unreachable stays "no internet"', () {
      expect(kindOf(const SocketException('Network is unreachable', osError: OSError('Network is unreachable', 101))), ApiErrorKind.network);
      expect(kindOf(http.ClientException('Connection closed before full header was received')), ApiErrorKind.network);
    });
    test('timeout', () {
      expect(kindOf(TimeoutException('t')), ApiErrorKind.timeout);
    });
    test('each kind has its own user message', () {
      final msgs = {
        for (final k in [ApiErrorKind.network, ApiErrorKind.dns, ApiErrorKind.tls, ApiErrorKind.unreachable, ApiErrorKind.timeout, ApiErrorKind.server, ApiErrorKind.serverUnavailable]) k: ApiException(k, 'x').userMessage
      };
      expect(msgs.values.toSet().length, msgs.length, reason: 'every cause must read differently');
      expect(msgs[ApiErrorKind.dns]!.toLowerCase(), isNot(contains('no internet connection')));
      expect(msgs[ApiErrorKind.tls]!.toLowerCase(), contains('secure connection'));
    });
    test('csrf failure is explained', () {
      expect(ApiException(ApiErrorKind.forbidden, 'Forbidden', code: 'csrf_failed').userMessage, contains('security check'));
    });
    test('transient kinds are retryable, auth and validation are not', () {
      for (final k in [ApiErrorKind.network, ApiErrorKind.dns, ApiErrorKind.unreachable, ApiErrorKind.timeout, ApiErrorKind.serverUnavailable]) {
        expect(ApiException(k, 'x').isRetryable, isTrue, reason: '$k');
      }
      for (final k in [ApiErrorKind.tls, ApiErrorKind.unauthenticated, ApiErrorKind.forbidden, ApiErrorKind.validation]) {
        expect(ApiException(k, 'x').isRetryable, isFalse, reason: '$k');
      }
    });
  });

  group('app version comes from package metadata', () {
    test('AppInfo formatting', () {
      expect(const AppInfo(version: '1.0.0', build: '1').display, '1.0.0 (build 1)');
      expect(const AppInfo(version: '2.1.0', build: '').display, '2.1.0');
      expect(AppInfo.unknown.isKnown, isFalse);
      expect(AppInfo.unknown.display, '');
    });
    test('holder publishes the loaded value', () async {
      final h = AppInfoHolder(Future.value(const AppInfo(version: '3.0.0', build: '7')));
      var notified = 0;
      h.addListener(() => notified++);
      await Future<void>.delayed(Duration.zero);
      expect(h.value.version, '3.0.0');
      expect(notified, 1);
      h.dispose();
    });
  });
}
