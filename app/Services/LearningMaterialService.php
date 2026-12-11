<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

class LearningMaterialService
{
    public function __construct(
        private readonly LearningMaterialAccess $access,
        private readonly EmergencyContentAccess $emergencyContent,
    ) {}

    public function teacherList(User $teacher, array $filters): LengthAwarePaginator
    {
        $query = LearningMaterial::query()
            ->whereIn('class_subject_id', $this->access->teacherMappings($teacher)->select('id'))
            ->whereHas('classSubject.classroom', function (Builder $class) use ($teacher, $filters): void {
                $class->where('school_id', $teacher->school_id);

                if (isset($filters['class_id'])) {
                    $class->whereKey($filters['class_id']);
                }
            })
            ->with(['classSubject.subject:id,code,name', 'attachments' => fn (Relation $files): Relation => $files->orderBy('id')])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (isset($filters['class_subject_id'])) {
            $query->where('class_subject_id', $filters['class_subject_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $this->paginate($query, $filters, teacherId: (int) $teacher->id);
    }

    public function studentList(User $student, array $filters): LengthAwarePaginator
    {
        $class = $this->access->studentClass($student)['class'];
        $query = LearningMaterial::query()
            ->where('status', 'published')
            ->with(['classSubject.subject:id,code,name', 'attachments' => fn (Relation $files): Relation => $files->orderBy('id')])
            ->orderByDesc('published_at')
            ->orderByDesc('id');
        $this->emergencyContent->excludeRestricted($query, 'material', 'learning_materials.id');

        if ($class !== null) {
            $subjectIds = collect($class['subjects'])->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $query->whereHas('classSubject', function (Builder $mapping) use ($class, $subjectIds, $filters): void {
                $mapping->where('class_id', $class['id'])
                    ->where('school_id', $class['school']['id'])
                    ->where('is_active', true)
                    ->whereIn('subject_id', $subjectIds);

                if (isset($filters['subject_id'])) {
                    $mapping->where('subject_id', $filters['subject_id']);
                }
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        return $this->paginate($query, $filters, forStudent: true);
    }

    public function create(User $teacher, array $data): LearningMaterial
    {
        $mapping = $this->access->teacherMappings($teacher)
            ->whereKey($data['class_subject_id'])
            ->first();

        abort_unless($mapping, 403, 'Anda tidak ditugaskan pada kelas mata pelajaran ini.');

        return DB::transaction(function () use ($teacher, $mapping, $data): LearningMaterial {
            $lockedMapping = ClassSubject::query()->lockForUpdate()->findOrFail($mapping->id);
            abort_unless(
                $this->access->teacherMappings($teacher)->whereKey($lockedMapping->id)->exists(),
                403,
                'Penugasan Guru pada kelas ini sudah tidak aktif.',
            );

            $material = new LearningMaterial(collect($data)->except('class_subject_id')->all());
            $material->school_id = $lockedMapping->school_id;
            $material->class_subject_id = $lockedMapping->id;
            $material->created_by = $teacher->id;
            $material->status = 'draft';
            $material->published_at = null;
            $material->save();

            return $this->loadPayloadRelations($material);
        });
    }

    public function update(User $teacher, LearningMaterial $material, array $data): LearningMaterial
    {
        return DB::transaction(function () use ($teacher, $material, $data): LearningMaterial {
            $locked = LearningMaterial::query()->lockForUpdate()->findOrFail($material->id);
            abort_unless($this->access->teacherCanManage($teacher, $locked), 403);
            abort_if($locked->status === 'archived', 409, 'Materi yang diarsipkan tidak dapat diubah.');

            if (isset($data['content_type']) && $data['content_type'] !== $locked->content_type) {
                if ($locked->status !== 'draft' || $locked->attachments()->exists()) {
                    throw ValidationException::withMessages([
                        'content_type' => 'Format hanya dapat diubah pada draft yang belum memiliki lampiran.',
                    ]);
                }

                if ($data['content_type'] !== 'text') {
                    $locked->body = null;
                }

                if ($data['content_type'] !== 'link') {
                    $locked->external_url = null;
                }
            }

            $locked->fill($data);
            $locked->save();

            return $this->loadPayloadRelations($locked->fresh());
        });
    }

    public function publish(User $teacher, LearningMaterial $material): LearningMaterial
    {
        return DB::transaction(function () use ($teacher, $material): LearningMaterial {
            $locked = LearningMaterial::query()->lockForUpdate()->findOrFail($material->id);
            abort_unless($this->access->teacherCanManage($teacher, $locked), 403);
            abort_if($locked->status !== 'draft', 409, 'Hanya materi draft yang dapat dipublikasikan.');

            $complete = match ($locked->content_type) {
                'text' => filled(trim((string) $locked->body)),
                'link' => $this->isSafeHttpUrl($locked->external_url),
                'pdf', 'image', 'video' => $locked->attachments()->exists(),
                default => false,
            };

            abort_unless($complete, 422, 'Lengkapi isi atau lampiran materi sebelum publikasi.');

            $locked->update(['status' => 'published', 'published_at' => now()]);

            return $this->loadPayloadRelations($locked->fresh());
        });
    }

    public function archive(User $teacher, LearningMaterial $material): LearningMaterial
    {
        return DB::transaction(function () use ($teacher, $material): LearningMaterial {
            $locked = LearningMaterial::query()->lockForUpdate()->findOrFail($material->id);
            abort_unless($this->access->teacherCanManage($teacher, $locked), 403);
            abort_if($locked->status === 'archived', 409, 'Materi sudah diarsipkan.');
            $locked->update(['status' => 'archived']);

            return $this->loadPayloadRelations($locked->fresh());
        });
    }

    public function attach(User $teacher, LearningMaterial $material, UploadedFile $file): LearningMaterialAttachment
    {
        abort_unless(in_array($material->content_type, ['pdf', 'image', 'video'], true), 422, 'Format materi ini tidak menerima lampiran file.');
        abort_unless($this->access->teacherCanManage($teacher, $material), 403);
        abort_if($material->status === 'archived', 409, 'Materi yang diarsipkan tidak dapat diubah.');

        $diskName = config('learning_materials.disk');
        abort_unless($diskName === 'local', 500, 'Disk private materi belum dikonfigurasi.');
        $path = $file->store('learning-materials/'.$material->school_id.'/'.$material->id, $diskName);

        if (! is_string($path) || $path === '') {
            abort(500, 'File tidak dapat disimpan.');
        }

        try {
            return DB::transaction(function () use ($teacher, $material, $file, $diskName, $path): LearningMaterialAttachment {
                $locked = LearningMaterial::query()->lockForUpdate()->findOrFail($material->id);
                abort_unless($this->access->teacherCanManage($teacher, $locked), 403);
                abort_if($locked->status === 'archived', 409, 'Materi yang diarsipkan tidak dapat diubah.');

                $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?: 'lampiran';
                $originalName = mb_substr($originalName, 0, 255);

                return $locked->attachments()->create([
                    'disk' => $diskName,
                    'file_path' => $path,
                    'original_name' => $originalName,
                    'mime_type' => $this->storedMimeType($locked->content_type, $file),
                    'file_size' => $file->getSize(),
                ]);
            });
        } catch (\Throwable $exception) {
            $disk = Storage::disk($diskName);
            if (! $disk->delete($path) && $disk->exists($path)) {
                throw new \RuntimeException('Upload gagal dan file sementara tidak dapat dibersihkan.', previous: $exception);
            }

            throw $exception;
        }
    }

    public function removeAttachment(User $teacher, LearningMaterial $material, LearningMaterialAttachment $attachment): void
    {
        DB::transaction(function () use ($teacher, $material, $attachment): void {
            $lockedMaterial = LearningMaterial::query()->lockForUpdate()->findOrFail($material->id);
            abort_unless((int) $attachment->learning_material_id === (int) $lockedMaterial->id, 404);
            abort_unless($this->access->teacherCanManage($teacher, $lockedMaterial), 403);
            abort_if($lockedMaterial->status === 'archived', 409, 'Materi yang diarsipkan tidak dapat diubah.');

            LearningMaterialAttachment::query()
                ->whereKey($attachment->id)
                ->lockForUpdate()
                ->firstOrFail()
                ->delete();
        });
    }

    public function streamStudentAttachment(
        User $student,
        LearningMaterial $material,
        LearningMaterialAttachment $attachment,
    ): BinaryFileResponse {
        abort_unless((int) $attachment->learning_material_id === (int) $material->id, 404);
        $this->emergencyContent->assertAccessible('material', $material->id);
        abort_unless($this->access->studentCanRead($student, $material), 403);
        abort_unless($attachment->disk === config('learning_materials.disk'), 404);
        abort_if(str_contains($attachment->file_path, '..'), 404);

        $disk = Storage::disk($attachment->disk);
        $path = realpath($disk->path($attachment->file_path));
        $root = realpath($disk->path(''));
        $root = $root === false ? false : rtrim($root, DIRECTORY_SEPARATOR);
        abort_unless($path && $root && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path), 404);

        $response = response()->file($path, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $attachment->original_name,
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
        ]);
        $response->setPrivate();
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function payload(LearningMaterial $material, bool $forStudent = false, ?int $teacherId = null): array
    {
        if ($forStudent) {
            $this->emergencyContent->assertAccessible('material', $material->id);
        }
        $material->loadMissing(['classSubject.subject:id,code,name', 'attachments' => fn (Relation $query): Relation => $query->orderBy('id')]);

        $payload = [
            'id' => $material->id,
            'title' => $material->title,
            'description' => $material->description,
            'content_type' => $material->content_type,
            'body' => $material->body,
            'external_url' => $material->external_url,
            'status' => $material->status,
            'published_at' => $material->published_at?->toISOString(),
            'subject' => [
                'id' => $material->classSubject?->subject?->id,
                'code' => $material->classSubject?->subject?->code,
                'name' => $material->classSubject?->subject?->name,
            ],
            'attachments' => $material->attachments->map(fn (LearningMaterialAttachment $file): array => [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'file_size' => $file->file_size,
            ])->values()->all(),
        ];

        $revision = null;
        if (Schema::hasTable('learning_material_revisions')) {
            $revisionQuery = $material->revisions();
            if ($forStudent) {
                $revisionQuery->where('review_status', 'approved')
                    ->where('source_hash', hash('sha256', (string) $material->body));
            }
            $revision = $revisionQuery->first();
        }
        if ($revision && hash_equals($revision->source_hash, hash('sha256', (string) $material->body))) {
            if ($forStudent) {
                if ($revision->review_status === 'approved' && $material->status === 'published') {
                    $payload['simplified_body'] = $revision->simplified_body;
                }
            } elseif ($teacherId !== null && (int) $revision->generated_by === $teacherId) {
                $payload['inclusive_content'] = [
                    'revision_id' => $revision->id,
                    'revision' => $revision->revision,
                    'simplified_body' => $revision->simplified_body,
                    'review_status' => $revision->review_status,
                    'approved_at' => $revision->approved_at?->toISOString(),
                ];
            }
        }

        return $payload;
    }

    private function paginate(Builder $query, array $filters, bool $forStudent = false, ?int $teacherId = null): LengthAwarePaginator
    {
        $page = $query->paginate((int) ($filters['per_page'] ?? 15));
        $page->getCollection()->transform(fn (LearningMaterial $material): array => $this->payload($material, $forStudent, $teacherId));

        return $page;
    }

    private function loadPayloadRelations(LearningMaterial $material): LearningMaterial
    {
        return $material->load(['classSubject.subject:id,code,name', 'attachments' => fn (Relation $query): Relation => $query->orderBy('id')]);
    }

    private function isSafeHttpUrl(?string $url): bool
    {
        return is_string($url)
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }

    private function storedMimeType(string $contentType, UploadedFile $file): string
    {
        return match ($contentType) {
            'pdf' => config('learning_materials.formats.pdf.mime_types.0', 'application/pdf'),
            'image' => $file->getMimeType() ?: 'application/octet-stream',
            'video' => config(
                'learning_materials.formats.video.mime_types.'.(strtolower($file->getClientOriginalExtension()) === 'webm' ? 1 : 0),
                'application/octet-stream',
            ),
            default => 'application/octet-stream',
        };
    }
}
