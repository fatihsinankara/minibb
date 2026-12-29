<?php

namespace Tests\Feature\Auth;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HostTest extends TestCase
{
    public function test_only_the_exact_host_of_the_app_url_is_trusted(): void
    {
        config(['app.url' => 'https://forum.example.com/']);

        // Laravel skips enforcement in local and testing, so check the patterns the way Symfony applies them.
        $patterns = array_filter(app(TrustHosts::class)->hosts());
        $trusted = fn (string $host) => collect($patterns)->contains(fn (string $pattern) => preg_match('{'.$pattern.'}i', $host) === 1);

        $this->assertTrue($trusted('forum.example.com'));

        foreach (['evil.forum.example.com', 'forum.example.com.evil.test', 'forumxexample.com', 'evil.test'] as $host) {
            $this->assertFalse($trusted($host), $host);
        }
    }

    public function test_proxy_headers_are_believed_only_from_configured_proxies(): void
    {
        Route::get('/_ip', fn () => request()->ip());
        $ip = fn () => $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->get('/_ip', ['X-Forwarded-For' => '203.0.113.9'])->getContent();

        $this->assertSame('10.0.0.5', $ip());

        config(['app.trusted_proxies' => ' 10.0.0.0/24, 192.0.2.1']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('203.0.113.9', $ip());
    }
}
