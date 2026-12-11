<?php

namespace Tests;

use App\Domain\Llm\LlmClient;
use App\Services\Llm\FakeLlmClient;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected FakeLlmClient $llm;

    protected function setUp(): void
    {
        parent::setUp();

        // Page tests assert Inertia props, not compiled assets.
        $this->withoutVite();

        // No test may ever reach the real Anthropic API.
        $this->app->instance(LlmClient::class, $this->llm = new FakeLlmClient);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
