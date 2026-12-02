<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_login_page_renders_the_email_and_password_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke AksesKelas')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false);
    }

    public function test_website_login_requires_email_and_password(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_temporary_authentication_page_requires_a_session(): void
    {
        $this->get('/auth/success')->assertRedirect('/login');
    }

    public function test_api_login_rejects_an_invalid_payload(): void
    {
        $this->postJson('/api/login', [
            'email' => 'invalid-email',
            'password' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'data', 'errors']);
    }

    public function test_api_authentication_errors_use_the_standard_data_envelope(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized()
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'data']);

        $this->getJson('/api/contract-test-route-that-does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'data']);

        Route::get('/api/contract-test-server-error', function () {
            throw new \RuntimeException('Internal details must not be returned.');
        });

        $this->getJson('/api/contract-test-server-error')
            ->assertInternalServerError()
            ->assertJsonPath('message', 'Terjadi kesalahan pada server.')
            ->assertJsonPath('data', null)
            ->assertJsonMissing(['message' => 'Internal details must not be returned.']);
    }
}
