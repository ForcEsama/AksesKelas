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
    public const VOICES = ['female', 'male'];

    public function isAllowedForExternalProcessing(LearningMaterial $material): bool
    {
        if (! (bool) config('learning_material_audio.edge.enabled')) {
            return false;
        }

        if ((bool) config('learning_material_audio.edge.allow_all_published') && $material->status === 'published') {
            return true;
        }

        $materialId = (int) $material->getKey();
        $approvedFingerprint = config("learning_material_audio.edge.approved_content_fingerprints.{$materialId}");

        return in_array($materialId, config('learning_material_audio.edge.allowed_material_ids', []), true)
            && is_string($approvedFingerprint)
            && hash_equals($approvedFingerprint, $this->contentFingerprint($material));
    }

    /**
     * Fingerprints the text fields that were approved for external synthesis.
     */
    public function contentFingerprint(LearningMaterial $material): string
    {
        return hash('sha256', json_encode([
            (string) $material->title,
            (string) $material->description,
            (string) $material->body,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /**
     * Resolves or generates the cached MP3 path for a material and allowlisted voice key.
     *
     * @throws RuntimeException When spoken text is empty or audio synthesis fails.
     */
    public function resolveAudioFile(LearningMaterial $material, string $voiceKey, ?string $requestedText = null): string
    {
        $voices = config('learning_material_audio.edge.voices', []);
        if (! is_string($voices[$voiceKey] ?? null)) {
            throw new RuntimeException('Pilihan suara tidak valid.');
        }

        $voiceId = $voices[$voiceKey];
        $spokenText = $requestedText === null ? $this->buildSpokenText($material) : $this->normalizeRequestedText($requestedText);

        if ($spokenText === '') {
            throw new RuntimeException('Materi ini belum memiliki teks yang dapat dibacakan.');
        }
        if (mb_strlen($spokenText) > (int) config('learning_material_audio.edge.max_input_characters', 2600)) {
            throw new RuntimeException('Bagian teks terlalu panjang untuk dibacakan.');
        }

        $cacheDir = storage_path('app/private/'.trim((string) config('learning_material_audio.edge.cache_directory', 'tts'), '/\\'));
        File::ensureDirectoryExists($cacheDir);

        $revision = $material->updated_at?->toISOString() ?? '';
        $hash = hash('sha256', implode('|', [$material->id, $revision, $voiceId, $spokenText]));
        $targetPath = $cacheDir.DIRECTORY_SEPARATOR."material_{$material->id}_{$voiceKey}_{$hash}.mp3";

        if ($this->isValidAudioFile($targetPath)) {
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
            $process->setTimeout(max(5, (int) config('learning_material_audio.edge.timeout_seconds', 90)));
            $process->run();

            if (! $process->isSuccessful() || ! $this->isValidAudioFile($tempMediaPath)) {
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

    public function isReadableExcerpt(LearningMaterial $material, string $text): bool
    {
        $needle = $this->normalizeRequestedText($text);
        if ($needle === '' || mb_strlen($needle) > (int) config('learning_material_audio.edge.max_input_characters', 2600)) {
            return false;
        }

        $source = $this->normalizeRequestedText(implode("\n", array_filter([
            (string) $material->title,
            (string) $material->description,
            (string) $material->body,
        ])));

        return mb_stripos($source, $needle) !== false;
    }

    private function normalizeRequestedText(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    }

    private function isValidAudioFile(string $path): bool
    {
        if (! is_file($path)) {
            return false;
        }

        $size = filesize($path);
        $maximum = (int) config('learning_material_audio.edge.max_output_bytes', 10485760);
        if ($size === false || $size < 4 || $size > $maximum) {
            return false;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $header = fread($handle, 4);
        fclose($handle);

        return str_starts_with($header, 'ID3')
            || (strlen($header) >= 2 && ord($header[0]) === 0xFF && (ord($header[1]) & 0xE0) === 0xE0);
    }

    private function resolvePythonBinary(): string
    {
        $configuredBinary = config('learning_material_audio.edge.python_binary');
        if (is_string($configuredBinary) && $configuredBinary !== '' && is_file($configuredBinary)) {
            return $configuredBinary;
        }

        foreach (['/opt/tts-venv/bin/python', '/usr/bin/python3'] as $linuxCandidate) {
            if (is_file($linuxCandidate)) {
                return $linuxCandidate;
            }
        }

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

        $maxCharacters = (int) config('learning_material_audio.edge.max_input_characters', 2600);
        if (mb_strlen($normalized) > $maxCharacters) {
            $cut = mb_substr($normalized, 0, $maxCharacters);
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
