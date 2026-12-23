<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrelationIdTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_not_found_response_keeps_correlation_id(): void
    {
        $this->getJson('/api/v1/mahasiswa/99999', ['X-Correlation-ID' => 'cek-404'])
            ->assertNotFound()
            ->assertHeader('X-Correlation-ID', 'cek-404');
    }
}
