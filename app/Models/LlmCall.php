<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $feature
 * @property string $model
 * @property string $status
 * @property string|null $stop_reason
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $cache_read_tokens
 * @property int $cache_write_tokens
 * @property float $cost_usd
 * @property int $latency_ms
 * @property string|null $error
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'feature', 'model', 'status', 'stop_reason', 'input_tokens', 'output_tokens',
    'cache_read_tokens', 'cache_write_tokens', 'cost_usd', 'latency_ms', 'error',
])]
class LlmCall extends Model
{
    protected function casts(): array
    {
        return [
            'cost_usd' => 'float',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cache_read_tokens' => 'integer',
            'cache_write_tokens' => 'integer',
            'latency_ms' => 'integer',
        ];
    }
}
