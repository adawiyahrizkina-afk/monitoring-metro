<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_security_policy_disallows_inline_scripts_and_styles(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self' 'nonce-", $policy);
        $this->assertStringContainsString("script-src-attr 'none'", $policy);
        $this->assertStringContainsString("style-src 'self'", $policy);
        $this->assertStringContainsString("style-src-attr 'none'", $policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
    }

    public function test_inline_scripts_receive_the_response_nonce_and_inline_styles_are_removed(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $policy = $response->headers->get('Content-Security-Policy');
        $nonceMatches = preg_match("/script-src 'self' 'nonce-([^']+)'/", $policy, $matches);

        $this->assertSame(1, $nonceMatches);
        $this->assertStringContainsString('nonce="'.$matches[1].'"', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $response->getContent());
    }
}
