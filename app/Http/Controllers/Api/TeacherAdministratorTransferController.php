<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdministratorTransfer;
use App\Models\AdminMfaFactor;
use App\Services\AdministratorTransferService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TeacherAdministratorTransferController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->requireSchema();
        $teacher = $request->user();
        $items = AdministratorTransfer::query()
            ->with(['initiator:id,name', 'school:id,name'])
            ->where('recipient_user_id', $teacher->id)
            ->whereIn('status', ['pending', 'accepted'])
            ->where('expires_at', '>', now())
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (AdministratorTransfer $transfer): array => [
                'id' => $transfer->id,
                'status' => $transfer->status,
                'reason' => $transfer->reason,
                'school' => $transfer->school?->name,
                'initiator' => $transfer->initiator?->name,
                'expires_at' => $transfer->expires_at?->toIso8601String(),
                'mfa_ready' => AdminMfaFactor::query()->where('user_id', $teacher->id)->whereNotNull('enabled_at')->exists(),
            ]);

        return ApiResponse::success('Permintaan pengalihan untuk akun ini berhasil diambil.', $items);
    }

    public function beginMfaEnrollment(Request $request, int $transfer, AdministratorTransferService $transfers): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:255']]);
        $result = $transfers->beginRecipientMfaEnrollment($this->findTransfer($transfer), $request->user(), $data['password']);

        return ApiResponse::success('Pendaftaran authenticator siap. Pindai QR, lalu konfirmasi kode satu kali.', $result)
            ->header('Cache-Control', 'no-store, private');
    }

    public function confirmMfaEnrollment(Request $request, int $transfer, AdministratorTransferService $transfers): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ]);
        $result = $transfers->confirmRecipientMfaEnrollment($this->findTransfer($transfer), $request->user(), $data['password'], $data['code']);

        return ApiResponse::success('MFA aktif. Simpan recovery code sekarang; kode hanya ditampilkan sekali.', $result)
            ->header('Cache-Control', 'no-store, private');
    }

    public function accept(Request $request, int $transfer, AdministratorTransferService $transfers): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'min:6', 'max:32'],
            'accepted' => ['required', 'accepted'],
        ]);
        $result = $transfers->accept($this->findTransfer($transfer), $request->user(), $data['password'], $data['code']);

        return ApiResponse::success('Pengalihan diterima. Administrator masih harus menyelesaikan konfirmasi akhir.', [
            'id' => $result->id,
            'status' => $result->status,
            'accepted_at' => $result->accepted_at?->toIso8601String(),
        ]);
    }

    private function findTransfer(int $id): AdministratorTransfer
    {
        $this->requireSchema();

        return AdministratorTransfer::query()->findOrFail($id);
    }

    private function requireSchema(): void
    {
        abort_unless(Schema::hasTable('administrator_transfers'), 503, 'Skema pengalihan administrator belum diterapkan.');
    }
}
