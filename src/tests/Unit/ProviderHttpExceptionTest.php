<?php

namespace Tests\Unit;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Exceptions\ProviderHttpException;
use App\Modules\AIGateway\Providers\GeminiProvider;
use App\Modules\AIGateway\Providers\OpenAICompatibleProvider;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProviderHttpExceptionTest extends TestCase
{
    public function test_from_response_carries_status_message_and_numeric_retry_after(): void
    {
        $response = new Response(new PsrResponse(429, ['Retry-After' => ['120']], '{"error":"limit"}'));
        $exception = ProviderHttpException::fromResponse('Groq', $response);

        $this->assertSame(429, $exception->status);
        $this->assertSame(120, $exception->retryAfterSeconds);
        $this->assertSame('Groq API error (429): {"error":"limit"}', $exception->getMessage());
    }

    public function test_from_response_parses_http_date_retry_after(): void
    {
        $retryDate = gmdate('D, d M Y H:i:s \G\M\T', time() + 90);
        $response = new Response(new PsrResponse(429, ['Retry-After' => [$retryDate]], 'limited'));
        $exception = ProviderHttpException::fromResponse('Gemini', $response);

        $this->assertSame(429, $exception->status);
        $this->assertIsInt($exception->retryAfterSeconds);
        $this->assertGreaterThanOrEqual(85, $exception->retryAfterSeconds);
        $this->assertLessThanOrEqual(91, $exception->retryAfterSeconds);
    }

    public function test_from_response_ignores_missing_or_invalid_retry_after(): void
    {
        $missing = ProviderHttpException::fromResponse('OpenAI', new Response(new PsrResponse(500, [], 'down')));
        $this->assertSame(500, $missing->status);
        $this->assertNull($missing->retryAfterSeconds);

        $invalid = ProviderHttpException::fromResponse(
            'OpenAI',
            new Response(new PsrResponse(429, ['Retry-After' => ['bukan-tanggal']], 'limited')),
        );
        $this->assertNull($invalid->retryAfterSeconds);

        $zero = ProviderHttpException::fromResponse(
            'OpenAI',
            new Response(new PsrResponse(429, ['Retry-After' => ['0']], 'limited')),
        );
        $this->assertNull($zero->retryAfterSeconds);
    }

    public function test_openai_compatible_adapter_throws_provider_http_exception(): void
    {
        Http::fake(fn () => Http::response('server down', 500, ['Retry-After' => '45']));

        $adapter = new OpenAICompatibleProvider('stage6_direct', [
            'api_key' => 'sk-stage6-direct-1234',
            'base_url' => 'https://direct.stage6.test/v1',
            'model' => 'direct-model',
            'timeout' => 5,
        ]);

        $caught = null;
        try {
            $adapter->generate(new AIRequest(
                messages: [['role' => 'user', 'content' => 'ping']],
                model: 'direct-model',
            ));
        } catch (ProviderHttpException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(ProviderHttpException::class, $caught);
        $this->assertSame(500, $caught->status);
        $this->assertSame(45, $caught->retryAfterSeconds);
        $this->assertSame('stage6_direct API error (500): server down', $caught->getMessage());
    }

    public function test_gemini_adapter_throws_provider_http_exception(): void
    {
        Http::fake(fn () => Http::response(['error' => ['message' => 'gemini limited']], 429, ['Retry-After' => '45']));

        $adapter = new GeminiProvider([
            'driver' => 'gemini',
            'api_key' => 'AIzaStage6GeminiKey1234',
            'base_url' => 'https://gemini.stage6.test/v1beta',
            'timeout' => 5,
        ]);

        $caught = null;
        try {
            $adapter->generate(new AIRequest(
                messages: [['role' => 'user', 'content' => 'ping']],
                model: 'gemini-model',
            ));
        } catch (ProviderHttpException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(ProviderHttpException::class, $caught);
        $this->assertSame(429, $caught->status);
        $this->assertSame(45, $caught->retryAfterSeconds);
        $this->assertStringContainsString('Gemini API error (429):', $caught->getMessage());
        $this->assertStringContainsString('gemini limited', $caught->getMessage());
    }
}
