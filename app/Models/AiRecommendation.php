<?php

namespace App\Models;

use App\Enums\AiStatus;
use App\Enums\AiType;
use Database\Factories\AiRecommendationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRecommendation extends Model
{
    /** @use HasFactory<AiRecommendationFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'input_hash',
        'input_snapshot',
        'response_text',
        'response_json',
        'model',
        'input_tokens',
        'output_tokens',
        'status',
        'error',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => AiType::class,
            'status' => AiStatus::class,
            'input_snapshot' => 'array',
            'response_json' => 'array',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'applied_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDone(): bool
    {
        return $this->status === AiStatus::Done;
    }

    /**
     * Rough USD cost estimate from token usage.
     */
    public function estimatedCost(): float
    {
        $in = $this->input_tokens / 1_000_000 * (float) config('anthropic.pricing.input_per_mtok');
        $out = $this->output_tokens / 1_000_000 * (float) config('anthropic.pricing.output_per_mtok');

        return round($in + $out, 4);
    }
}
