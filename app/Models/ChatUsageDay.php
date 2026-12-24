<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * What the shop assistant spent in one day, for the daily budget.
 *
 * @property int $id
 * @property string $date
 * @property int $answers
 * @property int $input_tokens
 * @property int $cached_tokens
 * @property int $output_tokens
 * @property int $cost_micros
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ChatUsageDay extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['date'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answers' => 'integer',
            'input_tokens' => 'integer',
            'cached_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cost_micros' => 'integer',
        ];
    }
}
