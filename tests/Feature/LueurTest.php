<?php

namespace Tests\Feature;

use App\Http\Middleware\Admin;
use App\Protocols\ClashMeta;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class LueurTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'v2board.server_token' => 'local-test',
            'v2board.show_info_to_server_enable' => 1
        ]);
        DB::statement('CREATE TABLE v2_server_lueur (
            id INTEGER PRIMARY KEY, group_id TEXT, name TEXT, host TEXT, port TEXT, server_port INTEGER,
            parent_id INTEGER, rate TEXT, show INTEGER DEFAULT 0, sort INTEGER, created_at INTEGER, updated_at INTEGER
        )');
        DB::statement('CREATE TABLE v2_user (
            id INTEGER PRIMARY KEY, token TEXT, uuid TEXT, group_id INTEGER, transfer_enable INTEGER,
            u INTEGER, d INTEGER, expired_at INTEGER, banned INTEGER, speed_limit INTEGER, device_limit INTEGER
        )');
        DB::table('v2_user')->insert([
            'id' => 42, 'token' => 'test-sub', 'uuid' => '12345678-1234-4234-9234-123456789042',
            'group_id' => 1, 'transfer_enable' => 1000, 'u' => 12, 'd' => 34, 'banned' => 0
        ]);
    }

    public function testIndependentNode()
    {
        $this->withoutMiddleware(Admin::class);
        $path = config('v2board.secure_path', config('v2board.frontend_admin_path', hash('crc32b', config('app.key'))));
        $url = "/api/v1/{$path}/server/lueur";
        $node = [
            'name' => 'Test', 'host' => 'example.org', 'port' => '443', 'server_port' => '2049',
            'group_id' => ['1'], 'rate' => 1, 'show' => 1
        ];
        $this->postJson("$url/save", ['port' => '1-2', 'server_port' => 65536] + $node)
            ->assertJsonValidationErrors(['port', 'server_port']);
        $this->postJson("$url/save", ['rate' => '0.333', 'host' => str_repeat('港', 86)] + $node)
            ->assertJsonValidationErrors(['rate', 'host']);
        $this->postJson("$url/save", ['rate' => '1.25'] + $node)->assertOk();
        $this->postJson("$url/save", ['id' => 1, 'parent_id' => '1'] + $node)->assertJsonValidationErrors('parent_id');
        $this->postJson("$url/copy", ['id' => 1])->assertOk();
        $this->assertDatabaseHas('v2_server_lueur', ['id' => 2, 'show' => 0]);
        $query = 'node_type=lueur&node_id=1&token=local-test';
        $this->getJson("/api/v1/server/UniProxy/config?$query")->assertJsonPath('server_port', 2049);
        $this->getJson("/api/v1/server/UniProxy/user?$query")->assertJsonPath('users.0.id', 42);
        $this->postJson("$url/save", ['id' => 2, 'parent_id' => 1] + $node)->assertOk();
        $this->postJson("$url/save", ['id' => 1, 'parent_id' => 2] + $node)->assertJsonValidationErrors('parent_id');
        $this->postJson("$url/save", $node)->assertOk();
        $this->postJson("$url/save", ['id' => 1, 'parent_id' => 3] + $node)->assertStatus(422);
        $this->postJson("$url/drop", ['id' => 3])->assertOk();
        $this->postJson("$url/drop", ['id' => 1])->assertStatus(422);
        $this->postJson("$url/drop", ['id' => 2])->assertOk();
        $this->assertDatabaseCount('v2_server_lueur', 1);
    }

    public function testLueurAccess()
    {
        $url = '/api/v1/client/subscribe?flag=lueur&token=';
        $this->getJson($url . 'invalid')->assertForbidden();
        $this->getJson($url)->assertForbidden();
        DB::table('v2_user')->update(['u' => 966]);
        $this->getJson($url . 'test-sub')->assertForbidden();
    }

    public function testMerakiSubscription()
    {
        $node = ['name' => '香港 : 01', 'host' => 'example.org', 'port' => '443', 'server_port' => 2049];
        DB::table('v2_server_lueur')->insert([
            ['show' => 1, 'group_id' => '["1"]'] + $node,
            ['show' => 0, 'group_id' => '[1]'] + $node,
            ['show' => 1, 'group_id' => '[2]'] + $node
        ]);
        $url = '/api/v1/client/subscribe?token=test-sub';
        $direct = $this->get("$url&flag=lueur")->assertOk();
        $windows = $this->get("$url&flag=meta&types=lueur")->assertOk();
        $android = $this->get("$url&flag=meta", ['User-Agent' => 'Meraki/1.0'])->assertOk();
        $this->assertNotSame($windows->getContent(), $android->getContent());
        foreach ([$direct, $windows, $android] as $response) {
            $response->assertHeader('subscription-userinfo', 'upload=12; download=34; total=1000; expire=');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $raw = base64_decode($response->getContent(), true);
            $key = sodium_crypto_pwhash(
                32, ClashMeta::MERAKI_PASSWORD, substr($raw, 0, 16), 2, 65536 * 1024, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
            );
            $yaml = openssl_decrypt(substr($raw, 28, -16), 'aes-256-gcm', $key, OPENSSL_RAW_DATA,
                substr($raw, 16, 12), substr($raw, -16));
            $this->assertSame([[
                'name' => '香港 : 01', 'type' => 'lueur', 'server' => 'example.org', 'port' => 443,
                'key' => hash('sha256', '12345678-1234-4234-9234-123456789042'), 'udp' => false
            ]], Yaml::parse($yaml)['proxies']);
        }
    }
}
