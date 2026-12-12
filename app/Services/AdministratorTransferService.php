<?php

namespace App\Services;

use App\Models\AdministratorTransfer;
use App\Models\AdminMfaFactor;
use App\Models\ClassMember;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PragmaRX\Google2FA\Google2FA;

class AdministratorTransferService
{
    private const EXPIRES_MINUTES = 1440;

    public function __construct(
        private readonly AdminStepUpService $stepUp,
        private readonly AdminMfaService $mfa,
        private readonly AdminAuditLogger $audit,
        private readonly Google2FA $totp,
    ) {}

    public function eligibility(User $admin): array
    {
        $year = $this->currentYear($admin->school_id);
        $formerAdminEligible = $this->hasCurrentTeacherAssignment($admin, $year);
        $schemaAvailable = Schema::hasTable('administrator_transfers');
        $sessionStoreAvailable = $this->databaseSessionStoreAvailable();

        $recipients = collect();
        if ($admin->school_id && $year) {
            $recipients = User::query()
                ->where('school_id', $admin->school_id)
                ->where('is_active', true)
                ->whereHas('userRoles.role', fn ($query) => $query->where('slug', 'teacher'))
                ->whereHas('classMemberships', fn ($query) => $this->activeTeacherMembership($query, $admin->school_id, $year))
                ->orderBy('name')
                ->get(['id', 'name', 'school_id'])
                ->map(fn (User $teacher): array => [
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'mfa_ready' => AdminMfaFactor::query()->where('user_id', $teacher->id)->whereNotNull('enabled_at')->exists(),
                ]);
        }

        return [
            'available' => (bool) ($schemaAvailable && $sessionStoreAvailable && $admin->is_active && $admin->hasRole('admin') && $admin->school_id && $year && $formerAdminEligible && $recipients->isNotEmpty()),
            'schema_available' => $schemaAvailable,
            'former_admin_transition_eligible' => $formerAdminEligible,
            'reason_code' => ! $schemaAvailable
                ? 'TRANSFER_SCHEMA_PENDING'
                : (! $admin->is_active || ! $admin->hasRole('admin')
                    ? 'ADMIN_ACCOUNT_UNAVAILABLE'
                    : (! $admin->school_id || ! $year
                        ? 'CURRENT_SCHOOL_YEAR_UNAVAILABLE'
                        : (! $formerAdminEligible
                            ? 'FORMER_ADMIN_TEACHER_ELIGIBILITY_REQUIRED'
                            : (! $recipients->isNotEmpty()
                                ? 'NO_ELIGIBLE_RECIPIENT'
                                : (! $sessionStoreAvailable ? 'SESSION_REVOCATION_UNAVAILABLE' : null))))),
            'school_id' => $admin->school_id,
            'academic_year_id' => $year?->id,
            'recipients' => $recipients,
        ];
    }

    public function preview(User $admin, int $recipientId, string $reason): array
    {
        $this->requireRevocableSessionStore();
        $recipient = $this->eligibleRecipient($admin, $recipientId);
        $year = $this->currentYear($admin->school_id);
        abort_unless($this->hasCurrentTeacherAssignment($admin, $year), 409, 'Administrator belum memenuhi syarat transisi menjadi Guru.');

        $data = [
            'initiated_by' => (int) $admin->id,
            'recipient_user_id' => (int) $recipient->id,
            'school_id' => (int) $admin->school_id,
            'academic_year_id' => (int) $year->id,
            'reason' => trim($reason),
            'former_admin_teacher_assignments' => $this->teacherAssignmentCount($admin, $year),
            'recipient_teacher_assignments' => $this->teacherAssignmentCount($recipient, $year),
            'sessions_and_tokens_revoked_for_both' => true,
            'academic_assignments_preserved' => true,
        ];

        return [
            'preview_hash' => $this->fingerprint($data),
            'recipient' => ['id' => $recipient->id, 'name' => $recipient->name],
            'school_id' => $admin->school_id,
            'academic_year_id' => $year->id,
            'former_admin_transition' => 'admin_to_teacher',
            'recipient_transition' => 'teacher_to_admin',
            'session_and_token_revocation' => 'both_accounts',
            'preserves_academic_assignments' => true,
            'expires_in_minutes' => self::EXPIRES_MINUTES,
        ];
    }

    public function create(
        User $admin,
        int $recipientId,
        string $reason,
        string $previewHash,
        string $grant,
        string $credentialType,
        string $credentialIdentifier,
    ): AdministratorTransfer {
        $this->requireTransferSchema();
        $this->requireRevocableSessionStore();

        return DB::transaction(function () use ($admin, $recipientId, $reason, $previewHash, $grant, $credentialType, $credentialIdentifier): AdministratorTransfer {
            $lockedAdmin = User::query()->lockForUpdate()->findOrFail($admin->id);
            $recipient = User::query()->lockForUpdate()->findOrFail($recipientId);
            $preview = $this->preview($lockedAdmin, $recipient->id, $reason);
            abort_unless(hash_equals($preview['preview_hash'], $previewHash), 409, 'Data kelayakan berubah. Tinjau pratinjau kembali.');

            AdministratorTransfer::query()
                ->where('active_lock', 1)
                ->where('expires_at', '<=', now())
                ->update(['active_lock' => null, 'status' => 'expired', 'closed_at' => now(), 'updated_at' => now()]);
            abort_if(AdministratorTransfer::query()->where('active_lock', 1)->exists(), 409, 'Sudah ada pengalihan administrator yang masih aktif.');

            $this->stepUp->consume(
                $lockedAdmin,
                $credentialType,
                $credentialIdentifier,
                $grant,
                'admin.transfer.request',
                'administrator_transfer',
                $recipient->id,
                ['preview_hash' => $previewHash],
            );

            $transfer = AdministratorTransfer::query()->create([
                'initiated_by' => $lockedAdmin->id,
                'recipient_user_id' => $recipient->id,
                'school_id' => $lockedAdmin->school_id,
                'status' => 'pending',
                'reason' => trim($reason),
                'impact_snapshot' => collect($preview)->except(['preview_hash'])->all(),
                'preview_hash' => $previewHash,
                'active_lock' => 1,
                'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
            ]);

            $this->audit->record($lockedAdmin, 'admin.transfer.requested', 'success', 'administrator_transfer', $transfer->id, metadata: ['reason_code' => 'ADMINISTRATOR_TRANSFER']);

            return $transfer->load('recipient:id,name', 'school:id,name');
        });
    }

    public function accept(AdministratorTransfer $transfer, User $recipient, string $password, string $code): AdministratorTransfer
    {
        $this->requireTransferSchema();

        return DB::transaction(function () use ($transfer, $recipient, $password, $code): AdministratorTransfer {
            $locked = AdministratorTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $teacher = User::query()->lockForUpdate()->findOrFail($recipient->id);
            abort_unless((int) $locked->recipient_user_id === (int) $teacher->id, 404);
            $this->assertOpenTransfer($locked, 'pending');
            $this->assertTeacherEligibility($teacher, (int) $locked->school_id);
            abort_unless(Hash::check($password, $teacher->password), 403, 'Kata sandi tidak sesuai.');

            $factor = AdminMfaFactor::query()->where('user_id', $teacher->id)->lockForUpdate()->first();
            abort_unless($factor?->enabled_at, 409, 'Aktifkan MFA sebelum menerima pengalihan.');
            abort_unless($this->mfa->consumeFreshTotp($factor, $code), 403, 'Kode authenticator tidak valid atau sudah digunakan.');

            $locked->forceFill(['status' => 'accepted', 'accepted_at' => now()])->save();
            $this->audit->record($teacher, 'admin.transfer.accepted', 'success', 'administrator_transfer', $locked->id, metadata: ['reason_code' => 'RECIPIENT_ACCEPTED']);

            return $locked->fresh(['initiator:id,name', 'recipient:id,name', 'school:id,name']);
        });
    }

    public function beginRecipientMfaEnrollment(AdministratorTransfer $transfer, User $teacher, string $password): array
    {
        $locked = $this->recipientTransfer($transfer, $teacher);
        abort_unless(Hash::check($password, $teacher->password), 403, 'Kata sandi tidak sesuai.');

        $factor = AdminMfaFactor::query()->firstOrCreate(['user_id' => $teacher->id]);
        abort_if($factor->enabled_at, 409, 'MFA sudah aktif untuk akun ini.');

        if (! $factor->pending_secret_encrypted || ! $factor->pending_expires_at?->isFuture()) {
            $secret = $this->totp->generateSecretKey(32);
            $factor->forceFill([
                'pending_secret_encrypted' => Crypt::encryptString($secret),
                'pending_expires_at' => now()->addMinutes(10),
            ])->save();
        } else {
            $secret = Crypt::decryptString($factor->pending_secret_encrypted);
        }

        $uri = $this->totp->getQRCodeUrl('AksesKelas', $teacher->email, $secret);
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(240, 8),
            new SvgImageBackEnd,
        ));

        return [
            'secret' => $secret,
            'qr_svg' => $writer->writeString($uri),
            'expires_at' => $factor->pending_expires_at?->toIso8601String(),
            'transfer_id' => $locked->id,
        ];
    }

    public function confirmRecipientMfaEnrollment(AdministratorTransfer $transfer, User $teacher, string $password, string $code): array
    {
        $this->requireTransferSchema();

        return DB::transaction(function () use ($transfer, $teacher, $password, $code): array {
            $lockedTransfer = AdministratorTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $lockedTeacher = User::query()->lockForUpdate()->findOrFail($teacher->id);
            $this->assertOpenTransfer($lockedTransfer, 'pending');
            abort_unless((int) $lockedTransfer->recipient_user_id === (int) $lockedTeacher->id, 404);
            $this->assertTeacherEligibility($lockedTeacher, (int) $lockedTransfer->school_id);
            abort_unless(Hash::check($password, $lockedTeacher->password), 403, 'Kata sandi tidak sesuai.');

            $factor = AdminMfaFactor::query()->where('user_id', $lockedTeacher->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $factor->enabled_at && $factor->pending_secret_encrypted && $factor->pending_expires_at?->isFuture(), 409, 'Permintaan enrollment MFA kedaluwarsa atau tidak tersedia.');

            $secret = Crypt::decryptString($factor->pending_secret_encrypted);
            $oldStep = $factor->last_totp_step ?? ($this->totp->getTimestamp() - 2);
            $step = $this->totp->verifyKeyNewer($secret, $code, $oldStep, 1);
            abort_unless(is_int($step), 422, 'Kode authenticator tidak valid atau sudah digunakan.');

            $factor->forceFill([
                'secret_encrypted' => Crypt::encryptString($secret),
                'pending_secret_encrypted' => null,
                'pending_expires_at' => null,
                'enabled_at' => now(),
                'last_totp_step' => $step,
            ])->save();

            $recoveryCodes = [];
            foreach (range(1, 10) as $_) {
                $plain = strtoupper(bin2hex(random_bytes(8)));
                $recoveryCodes[] = implode('-', str_split($plain, 4));
                $factor->recoveryCodes()->create(['code_hash' => Hash::make($plain)]);
            }

            $this->audit->record($lockedTeacher, 'admin.transfer.recipient_mfa_enabled', 'success', 'administrator_transfer', $lockedTransfer->id, metadata: ['reason_code' => 'RECIPIENT_MFA_READY']);

            return ['enabled' => true, 'recovery_codes' => $recoveryCodes];
        });
    }

    public function cancel(AdministratorTransfer $transfer, User $admin, string $grant, string $credentialType, string $credentialIdentifier): void
    {
        DB::transaction(function () use ($transfer, $admin, $grant, $credentialType, $credentialIdentifier): void {
            $locked = AdministratorTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            abort_unless((int) $locked->initiated_by === (int) $admin->id, 404);
            $this->assertOpenTransfer($locked, ['pending', 'accepted']);
            $this->stepUp->consume($admin, $credentialType, $credentialIdentifier, $grant, 'admin.transfer.cancel', 'administrator_transfer', $locked->id, ['preview_hash' => $locked->preview_hash]);
            $locked->forceFill(['status' => 'cancelled', 'active_lock' => null, 'closed_at' => now()])->save();
            $this->audit->record($admin, 'admin.transfer.cancelled', 'success', 'administrator_transfer', $locked->id, metadata: ['reason_code' => 'ADMINISTRATOR_TRANSFER']);
        });
    }

    public function complete(
        AdministratorTransfer $transfer,
        User $admin,
        string $grant,
        string $credentialType,
        string $credentialIdentifier,
    ): AdministratorTransfer {
        $this->requireTransferSchema();
        $this->requireRevocableSessionStore();

        return DB::transaction(function () use ($transfer, $admin, $grant, $credentialType, $credentialIdentifier): AdministratorTransfer {
            $locked = AdministratorTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            abort_unless((int) $locked->initiated_by === (int) $admin->id, 404);
            $this->assertOpenTransfer($locked, 'accepted');

            $users = User::query()->whereKey([$locked->initiated_by, $locked->recipient_user_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $formerAdmin = $users->get($locked->initiated_by);
            $newAdmin = $users->get($locked->recipient_user_id);
            abort_unless($formerAdmin && $newAdmin && $formerAdmin->is_active && $formerAdmin->hasRole('admin'), 409, 'Administrator saat ini tidak lagi memenuhi syarat.');
            $this->assertTeacherEligibility($newAdmin, (int) $locked->school_id);
            abort_unless((int) $formerAdmin->school_id === (int) $locked->school_id, 409, 'Sekolah Administrator berubah setelah pratinjau.');
            $year = $this->currentYear($locked->school_id);
            abort_unless($this->hasCurrentTeacherAssignment($formerAdmin, $year), 409, 'Administrator lama tidak memiliki penugasan Guru aktif untuk transisi.');

            $factor = AdminMfaFactor::query()->where('user_id', $newAdmin->id)->lockForUpdate()->first();
            abort_unless($factor?->enabled_at, 409, 'MFA penerima belum aktif.');

            $this->stepUp->consume($formerAdmin, $credentialType, $credentialIdentifier, $grant, 'admin.transfer.execute', 'administrator_transfer', $locked->id, ['preview_hash' => $locked->preview_hash]);

            $roles = DB::table('roles')->whereIn('slug', ['admin', 'teacher'])->pluck('id', 'slug');
            abort_unless(isset($roles['admin'], $roles['teacher']), 409, 'Role sistem tidak tersedia.');
            $adminAssignment = DB::table('user_roles')->where('user_id', $formerAdmin->id)->lockForUpdate()->first();
            $teacherAssignment = DB::table('user_roles')->where('user_id', $newAdmin->id)->lockForUpdate()->first();
            abort_unless($adminAssignment && (int) $adminAssignment->role_id === (int) $roles['admin'], 409, 'Role Administrator berubah.');
            abort_unless($teacherAssignment && (int) $teacherAssignment->role_id === (int) $roles['teacher'], 409, 'Role Guru penerima berubah.');

            $this->audit->record($formerAdmin, 'admin.transfer.completed', 'success', 'administrator_transfer', $locked->id, metadata: ['reason_code' => 'ADMINISTRATOR_TRANSFER']);
            $this->changeRole($formerAdmin, (int) $roles['admin'], (int) $roles['teacher'], $formerAdmin->id);
            $this->changeRole($newAdmin, (int) $roles['teacher'], (int) $roles['admin'], $formerAdmin->id);

            $this->revokeAccess($formerAdmin);
            $this->revokeAccess($newAdmin);

            $activeAdmins = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->where('roles.slug', 'admin')->count();
            abort_unless($activeAdmins === 1, 409, 'Transisi tidak menghasilkan tepat satu Administrator aktif.');

            $locked->forceFill(['status' => 'completed', 'active_lock' => null, 'closed_at' => now()])->save();

            return $locked->fresh(['initiator:id,name', 'recipient:id,name', 'school:id,name']);
        });
    }

    private function changeRole(User $user, int $oldRoleId, int $newRoleId, int $actorId): void
    {
        $assignment = DB::table('user_roles')->where('user_id', $user->id)->where('role_id', $oldRoleId)->lockForUpdate()->first();
        abort_unless($assignment, 409, 'Assignment role berubah sebelum transisi.');

        DB::table('user_roles')->where('id', $assignment->id)->update(['role_id' => $newRoleId, 'updated_at' => now()]);
        DB::table('user_role_histories')->insert([
            'user_id' => $user->id,
            'old_role_id' => $oldRoleId,
            'new_role_id' => $newRoleId,
            'changed_by' => $actorId,
            'changed_at' => now(),
            'reason' => 'ADMINISTRATOR_TRANSFER',
            'created_at' => now(),
        ]);
    }

    private function revokeAccess(User $user): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        DB::table('admin_auth_challenges')->where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now(), 'updated_at' => now()]);
        DB::table('admin_verified_credentials')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
        DB::table('admin_step_up_grants')->where('user_id', $user->id)->whereNull('consumed_at')->update(['consumed_at' => now(), 'updated_at' => now()]);
    }

    private function eligibleRecipient(User $admin, int $recipientId): User
    {
        $year = $this->currentYear($admin->school_id);
        abort_unless($admin->school_id && $year, 409, 'Sekolah Administrator belum memiliki tahun ajaran aktif.');

        $recipient = User::query()->whereKey($recipientId)->where('school_id', $admin->school_id)->where('is_active', true)
            ->whereHas('userRoles.role', fn ($query) => $query->where('slug', 'teacher'))
            ->whereHas('classMemberships', fn ($query) => $this->activeTeacherMembership($query, $admin->school_id, $year))
            ->first();

        abort_unless($recipient, 404, 'Guru penerima tidak tersedia untuk pengalihan ini.');

        return $recipient;
    }

    private function assertTeacherEligibility(User $teacher, int $schoolId): void
    {
        $year = $this->currentYear($schoolId);
        abort_unless(
            $teacher->is_active
            && (int) $teacher->school_id === $schoolId
            && $teacher->hasRole('teacher')
            && $this->hasCurrentTeacherAssignment($teacher, $year),
            409,
            'Akun Guru tidak lagi memenuhi syarat pengalihan.',
        );
    }

    private function currentYear(?int $schoolId): ?object
    {
        if (! $schoolId) {
            return null;
        }

        return DB::table('academic_years')->where('school_id', $schoolId)->where('is_current', true)->where('is_active', true)->first(['id', 'name']);
    }

    private function hasCurrentTeacherAssignment(User $user, ?object $year): bool
    {
        return $year && $this->teacherAssignmentCount($user, $year) > 0;
    }

    private function teacherAssignmentCount(User $user, ?object $year): int
    {
        if (! $year || ! $user->school_id) {
            return 0;
        }

        return ClassMember::query()
            ->where('user_id', $user->id)
            ->where('member_role', 'teacher')
            ->where('is_active', true)
            ->where('school_id', $user->school_id)
            ->where('academic_year_id', $year->id)
            ->whereHas('classroom', fn ($query) => $query->where('school_id', $user->school_id)->where('academic_year_id', $year->id)->where('is_active', true))
            ->count();
    }

    private function activeTeacherMembership($query, int $schoolId, object $year): void
    {
        $query->where('member_role', 'teacher')
            ->where('is_active', true)
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $year->id)
            ->whereHas('classroom', fn ($classQuery) => $classQuery->where('school_id', $schoolId)->where('academic_year_id', $year->id)->where('is_active', true));
    }

    private function recipientTransfer(AdministratorTransfer $transfer, User $teacher): AdministratorTransfer
    {
        $this->requireTransferSchema();
        $locked = AdministratorTransfer::query()->whereKey($transfer->id)->where('recipient_user_id', $teacher->id)->firstOrFail();
        $this->assertOpenTransfer($locked, 'pending');
        $this->assertTeacherEligibility($teacher, (int) $locked->school_id);

        return $locked;
    }

    private function assertOpenTransfer(AdministratorTransfer $transfer, string|array $statuses): void
    {
        $statuses = (array) $statuses;
        abort_unless(in_array($transfer->status, $statuses, true) && (int) $transfer->active_lock === 1 && $transfer->expires_at?->isFuture(), 409, 'Pengalihan tidak lagi aktif atau telah kedaluwarsa.');
    }

    private function requireTransferSchema(): void
    {
        abort_unless(Schema::hasTable('administrator_transfers'), 503, 'Skema pengalihan administrator belum diterapkan.');
    }

    private function requireRevocableSessionStore(): void
    {
        $connection = config('session.connection') ?: config('database.default');
        $table = config('session.table', 'sessions');
        $available = config('session.driver') === 'database'
            && $connection === config('database.default')
            && is_string($table)
            && Schema::hasTable($table)
            && Schema::hasColumn($table, 'user_id');

        abort_unless($available, 409, 'Pengalihan memerlukan penyimpanan sesi database yang dapat dicabut secara atomik.');
    }

    private function databaseSessionStoreAvailable(): bool
    {
        $connection = config('session.connection') ?: config('database.default');
        $table = config('session.table', 'sessions');

        try {
            return config('session.driver') === 'database'
                && $connection === config('database.default')
                && is_string($table)
                && Schema::hasTable($table)
                && Schema::hasColumn($table, 'user_id');
        } catch (\Throwable) {
            return false;
        }
    }

    private function fingerprint(array $data): string
    {
        ksort($data);

        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
