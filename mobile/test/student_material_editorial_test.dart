import 'package:akseskelas_mobile/student_material_editorial.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('ParsedMaterialBody parses all website sections and video metadata', () {
    const sampleBody = '''
[INFORMASI MATERI]
Jenjang: SMP Fase D · Kelas VIII

[TUJUAN PEMBELAJARAN]
- Memahami Teorema Pythagoras pada segitiga siku-siku.

[PENJELASAN MATERI]
Konsep Utama:
Pada segitiga siku-siku berlaku a² + b² = c².
Contoh 1: Jika a = 3 cm dan b = 4 cm, maka c = 5 cm.

[VIDEO PEMBELAJARAN]
Judul: Teorema Pythagoras SMP
Penyedia: Khan Academy Indonesia
URL: https://www.youtube.com/watch?v=dQw4w9WgXcQ
Bahasa: Bahasa Indonesia
Caption: Tersedia CC Bahasa Indonesia
Relevansi: Membahas pembuktian luas persegi.
Ringkasan: Penjelasan visual Teorema Pythagoras.

[KONSEP KUNCI & GLOSARIUM]
- Hipotenusa: Sisi miring segitiga siku-siku.

[RANGKUMAN & PERTANYAAN ULASAN]
1. Sebutkan rumus Teorema Pythagoras.

[REFERENSI KURIKULUM]
Buku Matematika SMP Kelas VIII Kemendikbudristek (SIBI).

[MODE SEDERHANA]
Segitiga siku-siku punya sisi paling panjang bernama sisi miring.

[SARAN VISUAL & MEDIA]
Gambar segitiga siku-siku dengan tiga persegi di setiap sisinya.
''';

    final parsed = ParsedMaterialBody.parse(sampleBody);
    expect(parsed, isNotNull);
    expect(parsed!.sections.keys, containsAll([
      'INFORMASI MATERI',
      'TUJUAN PEMBELAJARAN',
      'PENJELASAN MATERI',
      'VIDEO PEMBELAJARAN',
      'KONSEP KUNCI & GLOSARIUM',
      'RANGKUMAN & PERTANYAAN ULASAN',
      'REFERENSI KURIKULUM',
      'MODE SEDERHANA',
      'SARAN VISUAL & MEDIA',
    ]));
    expect(parsed.hasSimplified, isTrue);
    expect(parsed.hasVisualNotes, isTrue);
    expect(parsed.video, isNotNull);
    expect(parsed.video!.youtubeId, 'dQw4w9WgXcQ');
    expect(parsed.video!.provider, 'Khan Academy Indonesia');
  });

  test('ParsedMaterialVideo rejects non-HTTP URLs', () {
    const invalidVideo = '''
Judul: Tidak Valid
URL: javascript:alert(1)
''';
    expect(ParsedMaterialVideo.parse(invalidVideo), isNull);
  });
}
