<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiPrefixTest extends TestCase
{
    public function test_versioned_api_is_exposed_under_api_v1(): void
    {
        $this->getJson('/api/v1')->assertOk()->assertJsonPath('version', 'v1');
        $this->getJson('/v1')->assertNotFound();
    }

    public function test_api_errors_are_json_without_an_accept_header(): void
    {
        $this->get('/api/v1/missing')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_cors_preflight_accepts_the_versioned_api_path(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example']]);

        $this->call('OPTIONS', '/api/v1/auth/login', server: [
            'HTTP_ORIGIN' => 'https://frontend.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ])->assertSuccessful()->assertHeader('Access-Control-Allow-Origin', 'https://frontend.example');
    }
}
