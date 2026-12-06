<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_guest_can_open_the_public_homepage(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar')
            ->assertSee('inklusif')
            ->assertSee('Masuk ke akun sekolah')
            ->assertSee('images/illustrations/hero-student-learning.webp')
            ->assertSee('alt="Siswa sedang menulis di meja belajar dengan buku dan laptop."', false)
            ->assertSee('object-contain', false)
            ->assertSee('student-collaboration.png')
            ->assertSee(route('login'))
            ->assertSee('id="beranda"', false)
            ->assertSee('id="fitur"', false)
            ->assertSee('id="materi"', false)
            ->assertSee('id="panduan"', false)
            ->assertSee('aria-controls="menu-mobile"', false)
            ->assertSee('id="menu-mobile"', false)
            ->assertDontSee('—')
            ->assertDontSee('15K+')
            ->assertDontSee('Lorem ipsum');
    }

    public function test_signed_in_user_sees_a_dashboard_link_instead_of_a_login_button(): void
    {
        $user = new User();
        $user->id = 1;
        $user->name = 'Sinta Test';

        $this->actingAs($user, 'web')
            ->get('/')
            ->assertOk()
            ->assertSee('Buka dashboard')
            ->assertSee(route('auth.success'));
    }
}
