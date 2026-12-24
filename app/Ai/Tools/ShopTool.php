<?php

namespace App\Ai\Tools;

use App\Support\Chat\ChatTurn;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;

/**
 * A tool of the shop assistant. It serves one question (ChatTurn) and
 * answers the model with JSON.
 */
abstract class ShopTool implements Tool
{
    public function __construct(protected ChatTurn $turn) {}

    /**
     * The name the model calls it by: "search_products".
     */
    public function name(): string
    {
        return Str::snake(class_basename($this));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function answer(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    protected function refuse(string $reason): string
    {
        return $this->answer(['error' => $reason]);
    }
}
