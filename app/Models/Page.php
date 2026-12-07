<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasUrls;
use App\Models\Contracts\Addressable;
use Carbon\CarbonImmutable;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A content page ("Про нас", "Доставка і оплата", …) in both languages.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $body
 * @property bool $is_published
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Page extends Model implements Addressable
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasLocalizedFields, HasUrls;

    /**
     * @var list<string>
     */
    public array $translatable = [
        'title',
        'slug',
        'meta_title',
        'meta_description',
        'body',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'meta_title',
        'meta_description',
        'body',
        'is_published',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_published' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * A language version exists once it has a title and a slug.
     */
    public function hasVersionIn(Locale $locale): bool
    {
        return $this->translation('title', $locale) !== null
            && $this->translation('slug', $locale) !== null;
    }

    /**
     * Russian is only ever published alongside Ukrainian (state-language law).
     */
    public function isPublishedIn(Locale $locale): bool
    {
        return $this->is_published
            && $this->hasVersionIn(Locale::default())
            && $this->hasVersionIn($locale);
    }

    public function urlPathFor(Locale $locale): ?string
    {
        return $this->hasVersionIn($locale) ? $this->translation('slug', $locale) : null;
    }
}
