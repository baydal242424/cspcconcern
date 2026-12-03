<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Google is sent back to the address the site was opened on.
 *
 * The college's server was set to student-concern.cspc.edu.ph, a domain it
 * was never given, while serving concern.cspc.edu.ph. Every sign-in went to
 * Google naming the wrong callback, and Google refused all of them with
 * redirect_uri_mismatch. The callback now follows the request, so a stale
 * setting on the server cannot break sign-in.
 */
class GoogleComesBackToTheAddressInUseTest extends TestCase
{
    private function redirectUriFor(string $url, array $headers = []): string
    {
        $target = $this->withHeaders($headers)->get($url)->headers->get('Location');
        parse_str((string) parse_url($target, PHP_URL_QUERY), $query);

        return $query['redirect_uri'] ?? '';
    }

    /** The exact situation on the college's server. */
    public function test_a_wrong_domain_in_the_setting_does_not_reach_google(): void
    {
        config(['services.google.redirect' => 'https://student-concern.cspc.edu.ph/auth/google/callback']);

        $this->assertSame(
            'https://concern.cspc.edu.ph/auth/google/callback',
            $this->redirectUriFor('https://concern.cspc.edu.ph/auth/google/redirect'),
        );
    }

    /** Behind the college's proxy, which ends https before the app sees it. */
    public function test_https_is_kept_behind_the_proxy(): void
    {
        $this->assertSame(
            'https://concern.cspc.edu.ph/auth/google/callback',
            $this->redirectUriFor('http://concern.cspc.edu.ph/auth/google/redirect', ['X-Forwarded-Proto' => 'https']),
        );
    }

    /** The other two places the system runs are unchanged. */
    public function test_localhost_and_laravel_cloud_get_their_own_address(): void
    {
        $this->assertSame(
            'http://localhost:8001/auth/google/callback',
            $this->redirectUriFor('http://localhost:8001/auth/google/redirect'),
        );

        $this->assertSame(
            'https://cspcconcern.laravel.cloud/auth/google/callback',
            $this->redirectUriFor('https://cspcconcern.laravel.cloud/auth/google/redirect'),
        );
    }
}
