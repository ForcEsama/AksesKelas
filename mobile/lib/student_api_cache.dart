/// Lightweight, token-scoped in-memory Stale-While-Revalidate (SWR) cache
/// for student API GET responses so switching pages renders instantly without
/// blocking full-screen loading spinners.
class StudentApiCache {
  StudentApiCache._();

  static const Duration defaultTtl = Duration(minutes: 3);
  static const int _maxEntries = 48;

  static final Map<String, _CacheEntry> _store = <String, _CacheEntry>{};

  static String _key(String token, Uri uri) => '${token.hashCode}:${uri.toString()}';

  /// Returns cached JSON map if present and not expired.
  static Map<String, dynamic>? get(
    String token,
    Uri uri, {
    Duration ttl = defaultTtl,
  }) {
    final entry = _store[_key(token, uri)];
    if (entry == null) return null;
    if (DateTime.now().difference(entry.storedAt) > ttl) {
      _store.remove(_key(token, uri));
      return null;
    }
    return entry.value;
  }

  /// Stores a JSON map under the token-scoped URI key.
  static void set(String token, Uri uri, Map<String, dynamic> value) {
    if (_store.length >= _maxEntries) {
      _store.remove(_store.keys.first);
    }
    _store[_key(token, uri)] = _CacheEntry(value, DateTime.now());
  }

  /// Invalidates all entries whose URI contains [pathFragment].
  static void invalidateMatching(String token, String pathFragment) {
    final prefix = '${token.hashCode}:';
    _store.removeWhere(
      (k, _) => k.startsWith(prefix) && k.contains(pathFragment),
    );
  }

  /// Clears the entire cache (call on logout / session invalidation).
  static void clear() => _store.clear();
}

class _CacheEntry {
  const _CacheEntry(this.value, this.storedAt);

  final Map<String, dynamic> value;
  final DateTime storedAt;
}
