<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Sunmingyang\FilamentKit\Observability\AttachTraceId;
use Tests\TestCase;

class TraceIdMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Context::flush();
    }

    public function test_inbound_trace_id_is_echoed_and_invalid_is_replaced(): void
    {
        $res1 = $this->withHeaders([AttachTraceId::HEADER => 'trace-starter-01'])->get('/up');
        $res1->assertOk();
        $res1->assertHeader(AttachTraceId::HEADER, 'trace-starter-01');

        $res2 = $this->withHeaders([AttachTraceId::HEADER => 'bad id!'])->get('/up');
        $res2->assertOk();
        $generated = $res2->headers->get(AttachTraceId::HEADER);
        $this->assertIsString($generated);
        $this->assertMatchesRegularExpression(AttachTraceId::VALID_PATTERN, $generated);
        $this->assertNotSame('bad id!', $generated);
        $this->assertNotSame('trace-starter-01', $generated);
    }

    public function test_sequential_requests_do_not_leak_trace_id(): void
    {
        $res1 = $this->withHeaders([AttachTraceId::HEADER => 'trace-seq-0001'])->get('/up');
        $res1->assertHeader(AttachTraceId::HEADER, 'trace-seq-0001');

        $this->flushHeaders();
        $res2 = $this->get('/up');
        $trace2 = $res2->headers->get(AttachTraceId::HEADER);
        $this->assertIsString($trace2);
        $this->assertMatchesRegularExpression(AttachTraceId::VALID_PATTERN, $trace2);
        $this->assertNotSame('trace-seq-0001', $trace2);
    }

    public function test_stderr_channel_outputs_json_with_trace_id(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'starter-json-log-');
        $this->assertNotFalse($tmpFile);

        try {
            $cfg = config('logging.channels.stderr');
            $cfg['handler_with']['stream'] = $tmpFile;
            config(['logging.channels.test_stderr_json' => $cfg]);

            Context::add(AttachTraceId::CONTEXT_KEY, 'trace-json-9003');
            Log::channel('test_stderr_json')->info('probe json stderr');

            $decoded = json_decode(trim((string) file_get_contents($tmpFile)), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame('probe json stderr', $decoded['message']);
            $this->assertSame('trace-json-9003', $decoded['extra']['trace_id'] ?? null);
        } finally {
            @unlink($tmpFile);
        }
    }
}
