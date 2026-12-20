<?php

namespace Tests\Feature\General;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ReportWebErrorTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_the_error(): void
    {
        Log::shouldReceive('critical')->once();

        $this->post(route('error.report'), ['message' => 'Boom', 'stack' => 'at x', 'url' => '/dispatch'])
            ->assertStatus(202);
    }

    public function test_is_throttled_so_the_log_channel_cannot_be_flooded(): void
    {
        Log::shouldReceive('critical')->times(10);

        foreach (range(1, 10) as $_) {
            $this->post(route('error.report'), ['message' => 'Boom'])->assertStatus(202);
        }

        $this->post(route('error.report'), ['message' => 'Boom'])->assertStatus(429);
    }
}
