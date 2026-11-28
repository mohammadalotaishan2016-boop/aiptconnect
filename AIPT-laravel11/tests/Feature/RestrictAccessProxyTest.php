<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestrictAccessProxyTest extends TestCase
{
    use DatabaseTransactions;

    private const OFFICE_IP = '41.41.113.239';
    private const OUTSIDER_IP = '41.41.41.41';

    protected function setUp(): void
    {
        parent::setUp();
        config(['access_control.enabled' => true, 'trustedproxy.proxies' => null]);

        DB::table('access_control_allowed_ips')->delete();
        DB::table('access_control_allowed_ips')->insert([
            ['ip_rule' => '127.0.0.1', 'created_at' => now(), 'updated_at' => now()],
            ['ip_rule' => '::1', 'created_at' => now(), 'updated_at' => now()],
            ['ip_rule' => self::OFFICE_IP, 'created_at' => now(), 'updated_at' => now()],
        ]);
        Cache::flush();
    }

    private function getLogin(string $peer, ?string $forwardedFor = null)
    {
        $server = ['REMOTE_ADDR' => $peer];
        if ($forwardedFor !== null) {
            $server['HTTP_X_FORWARDED_FOR'] = $forwardedFor;
        }

        return $this->call('GET', '/login', [], [], [], $server);
    }

    public function test_allowed_peer_without_forwarded_header_passes()
    {
        $this->getLogin(self::OFFICE_IP)->assertOk();
    }

    public function test_spoofed_forwarded_header_from_untrusted_peer_is_ignored()
    {
        $this->getLogin(self::OUTSIDER_IP, '127.0.0.1')->assertForbidden();
        $this->getLogin(self::OUTSIDER_IP, self::OFFICE_IP)->assertForbidden();
    }

    public function test_forwarded_header_from_trusted_proxy_is_honoured()
    {
        config(['trustedproxy.proxies' => '127.0.0.1,::1']);

        $this->getLogin('127.0.0.1', self::OFFICE_IP)->assertOk();
        $this->getLogin('127.0.0.1', self::OUTSIDER_IP)->assertForbidden();
    }

    public function test_local_proxy_missing_from_trusted_proxies_fails_closed()
    {
        // The peer 127.0.0.1 is allow-listed; without TRUSTED_PROXIES every visitor
        // behind the local proxy would otherwise pass as 127.0.0.1.
        $this->getLogin('127.0.0.1', self::OUTSIDER_IP)->assertForbidden();
        $this->getLogin('::1', self::OFFICE_IP)->assertForbidden();
    }
}
