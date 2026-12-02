<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class LearningMaterialFile implements ValidationRule
{
    public function __construct(private readonly string $contentType) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('File tidak dapat dibaca. Silakan unggah ulang.');

            return;
        }

        $mime = $value->getMimeType();
        $extension = strtolower($value->getClientOriginalExtension());
        $format = config('learning_materials.formats.'.$this->contentType, []);
        $extensionAllowed = in_array($extension, $format['extensions'] ?? [], true);
        $mimeAllowed = in_array($mime, $format['mime_types'] ?? [], true);
        $valid = match ($this->contentType) {
            'pdf' => $extensionAllowed && $mimeAllowed && $this->hasPdfSignature($value),
            'image' => $extensionAllowed && $mimeAllowed && $this->isSupportedImage($value, $mime),
            'video' => $extensionAllowed && $this->isSupportedVideo($value, $extension),
            default => false,
        };

        if (! $valid) {
            $fail('Isi file tidak sesuai dengan format materi yang dipilih.');
        }
    }

    private function hasPdfSignature(UploadedFile $file): bool
    {
        $handle = fopen($file->getRealPath(), 'rb');
        $signature = $handle === false ? false : fread($handle, 5);

        if (is_resource($handle)) {
            fclose($handle);
        }

        return $signature === '%PDF-';
    }

    private function isSupportedImage(UploadedFile $file, ?string $mime): bool
    {
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return false;
        }

        $image = @getimagesize($file->getRealPath());

        return is_array($image) && ($image['mime'] ?? null) === $mime;
    }

    private function isSupportedVideo(UploadedFile $file, string $extension): bool
    {
        $handle = fopen($file->getRealPath(), 'rb');
        $header = $handle === false ? false : fread($handle, 64);

        if (is_resource($handle)) {
            fclose($handle);
        }

        if ($extension === 'mp4') {
            return $this->hasMp4Brand($header);
        }

        return $extension === 'webm'
            && is_string($header)
            && str_starts_with($header, hex2bin('1A45DFA3'))
            && str_contains($header, 'webm');
    }

    private function hasMp4Brand(string|false $header): bool
    {
        if (! is_string($header) || strlen($header) < 12 || substr($header, 4, 4) !== 'ftyp') {
            return false;
        }

        return in_array(substr($header, 8, 4), ['isom', 'iso2', 'mp41', 'mp42', 'avc1', 'M4V ', 'dash'], true);
    }
}
