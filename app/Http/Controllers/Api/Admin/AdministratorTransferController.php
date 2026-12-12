<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdministratorTransfer;
use App\Services\AdministratorTransferService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class AdministratorTransferController extends Controller
{
    public function eligibility(Request $request, AdministratorTransferService $transfers): JsonResponse
    {
        return ApiResponse::success('Kelayakan pengalihan administrator berhasil diperiksa.', $transfers->eligibility($request->user()));
    }

    public function index(Request $request): JsonResponse
    {
        $this->requireSchema();

        $items = AdministratorTransfer::query()
            ->with(['recipient:id,name', 'school:id,name'])
            ->where('initiated_by', $request->user()->id)
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (AdministratorTransfer $transfer): array => $this->serialize($transfer));

        return ApiResponse::success('Riwayat pengalihan administrator berhasil diambil.', $items);
    }

    public function preview(Request $request, AdministratorTransferService $transfers): JsonResponse
    {
        $data = $request->validate([
            'recipient_user_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        return ApiResponse::success('Dampak pengalihan berhasil dihitung.', $transfers->preview($request->user(), $data['recipient_user_id'], $data['reason']));
    }

    public function store(Request $request, AdministratorTransferService $transfers): JsonResponse
    {
        $data = $request->validate([
            'recipient_user_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'preview_hash' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
        ]);
        [$type, $identifier] = $this->credentialContext($request);
        $transfer = $transfers->create(
            $request->user(),
            $data['recipient_user_id'],
            $data['reason'],
            $data['preview_hash'],
            $data['step_up_grant'],
            $type,
            $identifier,
        );

        return ApiResponse::success('Permintaan pengalihan menunggu penerimaan Guru.', $this->serialize($transfer), 201);
    }

    public function execute(Request $request, int $transfer, AdministratorTransferService $transfers): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
        ]);
        [$type, $identifier] = $this->credentialContext($request);
        $completed = $transfers->complete($this->findTransfer($transfer), $request->user(), $data['step_up_grant'], $type, $identifier);

        return ApiResponse::success('Administrator berhasil dialihkan. Kedua akun telah dikeluarkan dari sesi aktif.', $this->serialize($completed));
    }

    public function cancel(Request $request, int $transfer, AdministratorTransferService $transfers): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
        ]);
        [$type, $identifier] = $this->credentialContext($request);
        $transfers->cancel($this->findTransfer($transfer), $request->user(), $data['step_up_grant'], $type, $identifier);

        return ApiResponse::success('Permintaan pengalihan dibatalkan.');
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

    private function serialize(AdministratorTransfer $transfer): array
    {
        return [
            'id' => $transfer->id,
            'status' => $transfer->status,
            'reason' => $transfer->reason,
            'preview_hash' => $transfer->preview_hash,
            'school' => $transfer->school?->name,
            'recipient' => ['id' => $transfer->recipient_user_id, 'name' => $transfer->recipient?->name],
            'expires_at' => $transfer->expires_at?->toIso8601String(),
            'accepted_at' => $transfer->accepted_at?->toIso8601String(),
            'closed_at' => $transfer->closed_at?->toIso8601String(),
        ];
    }

    /** Bind the step-up proof to the session or token that authenticated this request. */
    private function credentialContext(Request $request): array
    {
        $token = $request->user()->currentAccessToken();

        return $token instanceof PersonalAccessToken
            ? ['api_token', (string) $token->getKey()]
            : ['web_session', (string) $request->session()->getId()];
    }
}
