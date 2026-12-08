<?php

namespace App\Services;

use App\Models\LearningMaterial;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Generates and caches Indonesian neural TTS audio (MP3) for learning materials
 * using edge-tts so every browser plays the same Indonesian voice.
 */
class LearningMaterialAudioService
{
    /** @var array<string, string> */
    public const VOICES = [
        'female' => 'id-ID-GadisNeural',
        'male' => 'id-ID-ArdiNeural',
    ];

    private const MAX_SPOKEN_CHARS = 2600;

    /**
     * Resolves or generates the cached MP3 path for a material and allowlisted voice key.
     *
     * @throws RuntimeException When spoken text is empty or audio synthesis fails.
     */
    public function resolveAudioFile(LearningMaterial $material, string $voiceKey): string
    {
        if (! array_key_exists($voiceKey, self::VOICES)) {
            throw new RuntimeException('Pilihan suara tidak valid.');
        }

        $voiceId = self::VOICES[$voiceKey];
        $spokenText = $this->buildSpokenText($material);

        if ($spokenText === '') {
            throw new RuntimeException('Materi ini belum memiliki teks yang dapat dibacakan.');
        }

        $cacheDir = storage_path('app/private/tts');
        File::ensureDirectoryExists($cacheDir);

        $hash = substr(hash('sha256', $material->id.'|'.$voiceId.'|'.$spokenText), 0, 20);
        $targetPath = $cacheDir.DIRECTORY_SEPARATOR."material_{$material->id}_{$voiceKey}_{$hash}.mp3";

        if (is_file($targetPath) && filesize($targetPath) > 0) {
            return $targetPath;
        }

        $tempBase = $cacheDir.DIRECTORY_SEPARATOR.'tmp_'.bin2hex(random_bytes(8));
        $tempTextPath = $tempBase.'.txt';
        $tempMediaPath = $tempBase.'.mp3';

        try {
            File::put($tempTextPath, $spokenText);

            $env = array_merge(getenv() ?: [], [
                'PYTHONUTF8' => '1',
                'PYTHONIOENCODING' => 'utf-8',
            ]);

            $process = new Process(
                [
                    $this->resolvePythonBinary(),
                    base_path('scripts/tts_synthesize.py'),
                    $voiceId,
                    $tempTextPath,
                    $tempMediaPath,
                ],
                null,
                $env
            );
            $process->setInput(null);
            $process->disableOutput();
            $process->setTimeout(90);
            $process->run();

            if (! $process->isSuccessful() || ! is_file($tempMediaPath) || filesize($tempMediaPath) === 0) {
                throw new RuntimeException('Audio materi belum dapat dibuat saat ini. Periksa koneksi internet server lalu coba lagi.');
            }

            if (! @rename($tempMediaPath, $targetPath)) {
                File::copy($tempMediaPath, $targetPath);
                @unlink($tempMediaPath);
            }

            return $targetPath;
        } finally {
            @unlink($tempTextPath);
            @unlink($tempMediaPath);
        }
    }

    private function resolvePythonBinary(): string
    {
        foreach (glob('C:/laragon/bin/python/*/python.exe') ?: [] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return 'python';
    }

    /**
     * Builds natural Indonesian spoken text from a material while normalizing math notation.
     */
    public function buildSpokenText(LearningMaterial $material): string
    {
        $rawBody = (string) ($material->body ?? '');
        $sections = $this->parseSections($rawBody);

        if ($sections !== []) {
            $selectedBody = implode(". \n", array_filter([
                isset($sections['TUJUAN PEMBELAJARAN']) ? 'Tujuan pembelajaran. '.$sections['TUJUAN PEMBELAJARAN'] : null,
                isset($sections['PENJELASAN MATERI']) ? 'Pembahasan materi. '.$sections['PENJELASAN MATERI'] : null,
                isset($sections['RANGKUMAN & PERTANYAAN ULASAN']) ? 'Rangkuman. '.$sections['RANGKUMAN & PERTANYAAN ULASAN'] : null,
            ]));
        } else {
            $selectedBody = $rawBody;
        }

        $cleanedBody = preg_replace('/https?:\/\/\S+/i', '', $selectedBody) ?? $selectedBody;

        $combined = trim(implode(". \n", array_filter([
            trim((string) $material->title),
            trim((string) $material->description),
            trim($cleanedBody),
        ])));

        if ($combined === '') {
            return '';
        }

        $normalized = str_replace(
            ['!=', '>=', '<=', '->', '≠', '≥', '≤', '×', '÷', '°C', 'π', '²', '³', '→', '−', ' > ', ' < '],
            [
                ' tidak sama dengan ',
                ' lebih besar atau sama dengan ',
                ' lebih kecil atau sama dengan ',
                ' menghasilkan ',
                ' tidak sama dengan ',
                ' lebih besar atau sama dengan ',
                ' lebih kecil atau sama dengan ',
                ' kali ',
                ' bagi ',
                ' derajat Celsius ',
                ' pi ',
                ' kuadrat ',
                ' kubik ',
                ' menghasilkan ',
                ' minus ',
                ' lebih besar dari ',
                ' lebih kecil dari ',
            ],
            $combined
        );

        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
        $normalized = trim($normalized);

        if (mb_strlen($normalized) > self::MAX_SPOKEN_CHARS) {
            $cut = mb_substr($normalized, 0, self::MAX_SPOKEN_CHARS);
            $lastPeriod = mb_strrpos($cut, '.');
            $normalized = $lastPeriod !== false && $lastPeriod > 1500
                ? mb_substr($cut, 0, $lastPeriod + 1)
                : $cut;
        }

        return $normalized;
    }

    /**
     * @return array<string, string>
     */
    private function parseSections(string $body): array
    {
        if (! preg_match_all('/^\[([A-Z0-9 &\/\-]+)\]\s*$/m', $body, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $sections = [];
        $count = count($matches[0]);
        for ($i = 0; $i < $count; $i++) {
            $key = trim($matches[1][$i][0]);
            $start = $matches[0][$i][1] + strlen($matches[0][$i][0]);
            $end = $i + 1 < $count ? $matches[0][$i + 1][1] : strlen($body);
            $sections[$key] = trim(substr($body, $start, $end - $start));
        }

        return $sections;
    }
}
