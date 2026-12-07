<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\HasUrls;
use Carbon\CarbonImmutable;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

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
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasTranslations, HasUrls;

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
     * The non-blank value of a translatable attribute in exactly this
     * locale. Never falls back to Ukrainian: a Russian page must not show
     * Ukrainian text under a Russian URL.
     */
    public function translation(string $attribute, Locale $locale): ?string
    {
        $value = $this->getTranslation($attribute, $locale->value, false);

        return is_string($value) && trim($value) !== '' ? $value : null;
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
