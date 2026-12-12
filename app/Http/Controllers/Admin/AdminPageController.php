<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPageController extends Controller
{
    private const SECTIONS = [
        'overview' => [
            'label' => 'Ringkasan',
            'title' => 'Ringkasan sekolah',
            'description' => 'Pantau akun dan data akademik dalam satu tempat.',
        ],
        'students' => [
            'label' => 'Siswa',
            'title' => 'Akun siswa',
            'description' => 'Buat, perbarui, dan kendalikan akses akun siswa.',
        ],
        'teachers' => [
            'label' => 'Guru',
            'title' => 'Akun guru',
            'description' => 'Kelola akun guru dan status aksesnya.',
        ],
        'classes' => [
            'label' => 'Kelas',
            'title' => 'Data kelas',
            'description' => 'Atur kelas, penugasan guru, siswa, dan mata pelajaran.',
        ],
        'subjects' => [
            'label' => 'Mata pelajaran',
            'title' => 'Mata pelajaran',
            'description' => 'Kelola daftar mata pelajaran untuk setiap sekolah.',
        ],
        'academic-years' => [
            'label' => 'Tahun ajaran',
            'title' => 'Tahun ajaran',
            'description' => 'Tentukan periode aktif dan tahun ajaran berjalan.',
        ],
        'profile' => [
            'label' => 'Profil saya',
            'title' => 'Profil administrator',
            'description' => 'Perbarui nama yang ditampilkan pada akun administrator.',
        ],
        'security' => [
            'label' => 'Keamanan akun',
            'title' => 'Keamanan akun administrator',
            'description' => 'Tinjau MFA, sesi aktif, dan catatan keamanan akun.',
        ],
        'audit-log' => [
            'label' => 'Log audit',
            'title' => 'Log audit administrator',
            'description' => 'Riwayat tindakan keamanan yang dicatat server.',
        ],
        'sessions' => [
            'label' => 'Sesi saya',
            'title' => 'Sesi dan token saya',
            'description' => 'Tinjau aktivitas sesi Website dan token API akun ini.',
        ],
        'system-config' => [
            'label' => 'Konfigurasi sistem',
            'title' => 'Konfigurasi sistem',
            'description' => 'Pengaturan yang mengubah perilaku sistem menunggu daftar opsi dan audit perubahan yang disetujui.',
        ],
        'emergency-content' => [
            'label' => 'Kontrol konten darurat',
            'title' => 'Kontrol konten darurat',
            'description' => 'Pembatasan konten belum dapat diaktifkan sebelum seluruh jalur Website, API, lampiran, dan audio memeriksa status yang sama.',
        ],
        'emergency-activity' => [
            'label' => 'Aktivitas darurat',
            'title' => 'Aktivitas darurat',
            'description' => 'Tinjau pembatasan konten, publikasi, dan pembatalan notifikasi yang tercatat server.',
        ],
        'emergency-notifications' => [
            'label' => 'Notifikasi darurat',
            'title' => 'Notifikasi darurat',
            'description' => 'Publikasi ditahan sampai cakupan penerima, status baca, pembatalan, dan audit penerimaan tersedia.',
        ],
        'administrator-transfer' => [
            'label' => 'Pengalihan administrator',
            'title' => 'Pengalihan administrator',
            'description' => 'Alur yang disetujui memerlukan kelayakan Guru satu sekolah, penerimaan dengan MFA, pratinjau dampak, dan konfirmasi Administrator dengan step-up.',
        ],
    ];

    private const MONITORING_SECTIONS = [
        'monitoring-students' => [
            'label' => 'Pantau siswa',
            'title' => 'Monitoring siswa',
            'description' => 'Lihat status akun dan kelas aktif siswa tanpa mengubah data.',
        ],
        'monitoring-teachers' => [
            'label' => 'Pantau guru',
            'title' => 'Monitoring guru',
            'description' => 'Lihat status akun dan kelas yang diampu guru tanpa mengubah data.',
        ],
    ];

    public function show(Request $request, ?string $section = null): View
    {
        $section ??= 'overview';

        $pages = self::SECTIONS + self::MONITORING_SECTIONS;
        abort_unless(isset($pages[$section]), 404);

        return view('admin.index', [
            'section' => $section,
            'page' => $pages[$section],
            'navigation' => array_diff_key(self::SECTIONS, array_flip([
                'security', 'audit-log', 'sessions', 'system-config', 'emergency-content',
                'emergency-notifications', 'emergency-activity', 'administrator-transfer',
            ])),
            'securityNavigation' => array_intersect_key(self::SECTIONS, array_flip([
                'security', 'audit-log', 'sessions', 'system-config', 'emergency-content',
                'emergency-notifications', 'emergency-activity', 'administrator-transfer',
            ])),
            'monitoringNavigation' => self::MONITORING_SECTIONS,
            'admin' => $request->user(),
        ]);
    }
}
