<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\NotFoundLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Str;

/**
 * Storefront addresses that answered 404, so broken links can be fixed
 * with a redirect from the admin panel.
 *
 * @property int $id
 * @property string $path
 * @property string|null $referer
 * @property int $hits
 * @property CarbonImmutable $last_seen_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class NotFoundLog extends Model
{
    /** @use HasFactory<NotFoundLogFactory> */
    use HasFactory, Prunable;

    /**
     * Requests from vulnerability scanners and for missing assets: logging
     * them would bury the real broken links.
     */
    private const string JUNK_PATTERN = '~
        ^/(?:\.|wp-|wordpress|cgi-bin|phpmyadmin|pma|vendor/|build/|storage/|xmlrpc)
        | \.(?:php\d?|aspx?|jsp|cgi|env|git|ini|sql|bak|old|zip|gz|tar|rar|7z|log|ya?ml|xml|json|txt|js|mjs|css|map|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|eot)$
    ~ix';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'path',
        'referer',
        'hits',
        'last_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public static function record(string $path, ?string $referer = null): void
    {
        $path = Redirect::normalizePath($path);

        if (self::isJunk($path)) {
            return;
        }

        $referer = $referer === null || $referer === '' ? null : Str::limit($referer, 1000, '');

        $updated = self::query()
            ->where('path', $path)
            ->increment('hits', 1, array_filter(['last_seen_at' => now(), 'referer' => $referer]));

        if ($updated === 0) {
            self::query()->createOrFirst(['path' => $path], ['referer' => $referer, 'last_seen_at' => now()]);
        }
    }

    public static function isJunk(string $path): bool
    {
        return mb_strlen($path) > 255 || preg_match(self::JUNK_PATTERN, $path) === 1;
    }

    /**
     * Forget addresses nobody has requested for three months.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('last_seen_at', '<=', now()->subDays(90));
    }
}
