<?php

namespace App\Models;

use App\Enums\RedirectStatus;
use Carbon\CarbonImmutable;
use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A manual redirect for an address that no longer exists, such as a page
 * of the old site. Checked only after the `urls` table finds nothing.
 *
 * @property int $id
 * @property string $from_path
 * @property string $to_path
 * @property RedirectStatus $status_code
 * @property int $hits
 * @property CarbonImmutable|null $last_hit_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'from_path',
        'to_path',
        'status_code',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status_code' => 301,
        'hits' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => RedirectStatus::class,
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    /**
     * Normalize a path or full URL to the stored form: "/old-page".
     * Query strings are dropped; matching is case-insensitive.
     */
    public static function normalizePath(string $pathOrUrl): string
    {
        $path = parse_url(trim($pathOrUrl), PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '';

        return '/'.trim(Str::lower($path), '/');
    }

    public static function findForPath(string $path): ?self
    {
        return self::query()->where('from_path', self::normalizePath($path))->first();
    }

    /**
     * @return Attribute<string, string>
     */
    protected function fromPath(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => self::normalizePath($value));
    }

    /**
     * The absolute target URL. The visitor's query string (e.g. UTM tags)
     * is carried over unless the target defines its own.
     */
    public function targetUrl(?string $queryString = null): string
    {
        $target = url($this->to_path);

        if ($queryString === null || $queryString === '' || str_contains($target, '?')) {
            return $target;
        }

        return $target.'?'.$queryString;
    }

    public function recordHit(): void
    {
        $this->newQuery()->whereKey($this->getKey())->increment('hits', 1, ['last_hit_at' => now()]);
    }
}
