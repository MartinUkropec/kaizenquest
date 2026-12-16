<?php

namespace App\Providers;

use Anthropic\Client;
use App\Domain\Llm\CostCalculator;
use App\Domain\Llm\LlmClient;
use App\Services\Llm\AnthropicLlmClient;
use App\Services\Llm\ClaudeCodeLlmClient;
use App\Services\Llm\LlmGateway;
use App\Support\Celebrations;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Celebrations::class);

        $this->app->bind(LlmClient::class, fn () => config('llm.driver') === 'claude_code'
            ? new ClaudeCodeLlmClient(
                binary: (string) config('llm.claude_code.binary'),
                workingDirectory: storage_path('app/claude-code'),
                timeoutSeconds: (int) config('llm.claude_code.timeout'),
            )
            // null lets the SDK fall back to other configured credentials (e.g. `ant auth login`).
            : new AnthropicLlmClient(
                fn () => new Client(apiKey: config('services.anthropic.key') ?: null),
            ));

        $this->app->singleton(CostCalculator::class, fn () => new CostCalculator(config('llm.pricing')));

        $this->app->bind(LlmGateway::class, fn ($app) => new LlmGateway(
            client: $app->make(LlmClient::class),
            costs: $app->make(CostCalculator::class),
            model: (string) config('llm.model'),
            fallbackModel: (string) config('llm.fallback_model'),
            monthlyBudget: (float) config('llm.monthly_budget_usd'),
            metered: config('llm.driver') !== 'claude_code',
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
