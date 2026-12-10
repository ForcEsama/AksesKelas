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
            'navigation' => self::SECTIONS,
            'monitoringNavigation' => self::MONITORING_SECTIONS,
            'admin' => $request->user(),
        ]);
    }
}
