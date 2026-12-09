import 'dart:async';

import 'package:flutter/services.dart';

/// Android system speech bridge. Material text stays on-device.
class LocalSpeech {
  static const _channel = MethodChannel('akseskelas/local_speech');
  static const _events = EventChannel('akseskelas/local_speech_events');
  static Stream<String> get events =>
      _events.receiveBroadcastStream().map((event) => event as String);

  static Future<void> speak(String text, double rate, {int startAt = 0}) async {
    await _channel.invokeMethod<void>('speak', {
      'text': text,
      'rate': rate,
      'startAt': startAt,
    });
  }

  static Future<void> pause() => _channel.invokeMethod<void>('pause');
  static Future<void> resume() => _channel.invokeMethod<void>('resume');
  static Future<void> stop() async {
    try {
      await _channel.invokeMethod<void>('stop');
    } on MissingPluginException {
      // Widget tests and non-Android platforms have no native speech engine.
    } on PlatformException {
      // Disposal must not surface a stale native engine error.
    }
  }
}
