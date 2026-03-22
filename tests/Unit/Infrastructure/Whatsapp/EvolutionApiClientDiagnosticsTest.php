<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Whatsapp;

use App\Infrastructure\Whatsapp\EvolutionApiClient;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class EvolutionApiClientDiagnosticsTest extends TestCase
{
    public function test_list_groups_normalizes_successful_response(): void
    {
        Http::fake([
            'https://evolution.test/group/fetchAllGroups/*' => Http::response([
                [
                    'id' => '120363000000000000@g.us',
                    'subject' => 'Grupo NA',
                    'participants' => [['id' => '1'], ['id' => '2']],
                ],
            ], 200),
        ]);

        config([
            'whatsapp.enabled' => true,
            'whatsapp.evolution.base_url' => 'https://evolution.test',
            'whatsapp.evolution.instance' => 'na-podcast',
            'whatsapp.evolution.token' => 'token',
        ]);

        $client = new EvolutionApiClient($this->app->make(HttpFactory::class));
        $result = $client->listGroups();

        $this->assertTrue($result['success']);
        $this->assertSame(200, $result['status_code']);
        $this->assertCount(1, $result['groups']);
        $this->assertSame('120363000000000000@g.us', $result['groups'][0]['group_id']);
        $this->assertSame('Grupo NA', $result['groups'][0]['name']);
        $this->assertSame(2, $result['groups'][0]['participants_count']);
    }

    public function test_list_groups_returns_failure_on_upstream_error(): void
    {
        Http::fake([
            'https://evolution.test/group/fetchAllGroups/*' => Http::response(['error' => 'unauthorized'], 401),
        ]);

        config([
            'whatsapp.enabled' => true,
            'whatsapp.evolution.base_url' => 'https://evolution.test',
            'whatsapp.evolution.instance' => 'na-podcast',
            'whatsapp.evolution.token' => 'bad-token',
        ]);

        $client = new EvolutionApiClient($this->app->make(HttpFactory::class));
        $result = $client->listGroups();

        $this->assertFalse($result['success']);
        $this->assertSame(401, $result['status_code']);
        $this->assertSame('unauthorized', $result['error']);
        $this->assertSame([], $result['groups']);
    }

    public function test_check_connection_state_returns_success(): void
    {
        Http::fake([
            'https://evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']], 200),
        ]);

        config([
            'whatsapp.enabled' => true,
            'whatsapp.evolution.base_url' => 'https://evolution.test',
            'whatsapp.evolution.instance' => 'na-podcast',
            'whatsapp.evolution.token' => 'token',
        ]);

        $client = new EvolutionApiClient($this->app->make(HttpFactory::class));
        $result = $client->checkConnectionState();

        $this->assertTrue($result['success']);
        $this->assertSame(200, $result['status_code']);
        $this->assertNull($result['error']);
        $this->assertSame('open', data_get($result, 'response.instance.state'));
    }
}