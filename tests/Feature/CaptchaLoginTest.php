<?php

namespace Tests\Feature;

use Tests\TestCase;

class CaptchaLoginTest extends TestCase
{
    public function test_login_page_has_captcha_and_generates_captcha_session(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="captcha"', false)
            ->assertSee(route('captcha.generate'), false);

        $this->get(route('captcha.generate'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->assertNotEmpty(session('captcha_code'));
    }

    public function test_login_rejects_invalid_captcha(): void
    {
        $this->withSession(['captcha_code' => 'ABC123'])
            ->from(route('login'))
            ->post(route('login.process'), [
                'email' => 'admin@example.test',
                'password' => 'password',
                'captcha' => 'WRONG1',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('captcha');
    }
}
