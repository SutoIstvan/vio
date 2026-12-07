<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasUrls;
use App\Models\Contracts\Addressable;
use App\Support\Media\ResponsivePicture;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A catalog category. Subcategories live under their parent's address:
 * /kava-v-zernakh/monosorty.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string|null $h1
 * @property string|null $description
 * @property string|null $seo_text
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property int $position
 * @property bool $is_active
 * @property bool $show_in_menu
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Category|null $parent
 * @property-read Collection<int, Category> $children
 * @property-read Collection<int, FilterLanding> $filterLandings
 */
class Category extends Model implements Addressable, HasMedia
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasLocalizedFields, HasUrls, InteractsWithMedia;

    /**
     * @var list<string>
     */
    public array $translatable = [
        'name',
        'slug',
        'h1',
        'description',
        'seo_text',
        'meta_title',
        'meta_description',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'h1',
        'description',
        'seo_text',
        'meta_title',
        'meta_description',
        'position',
        'is_active',
        'show_in_menu',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'position' => 0,
        'is_active' => false,
        'show_in_menu' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
            'show_in_menu' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Subcategory and landing addresses start with this category's
        // path, so they follow when its slug or parent changes.
        static::saved(function (Category $category): void {
            $category->syncDescendantUrls();

            // Products are found by the names of their categories too.
            if ($category->wasChanged('name')) {
                $category->products->each->refreshSearchText();
            }
        });

        // Landings own addresses: delete them through Eloquent so their
        // `urls` rows go too (the foreign key only restricts).
        static::deleting(function (Category $category): void {
            $category->filterLandings()->get()->each->delete();
        });
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('position');
    }

    /**
     * @return HasMany<FilterLanding, $this>
     */
    public function filterLandings(): HasMany
    {
        return $this->hasMany(FilterLanding::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        ResponsivePicture::registerConversions($this);
    }

    /**
     * A language version exists once it has a name and a slug.
     */
    public function hasVersionIn(Locale $locale): bool
    {
        return $this->translation('name', $locale) !== null
            && $this->translation('slug', $locale) !== null;
    }

    /**
     * Russian is only ever published alongside Ukrainian (state-language
     * law), and a subcategory only while its parent is published.
     */
    public function isPublishedIn(Locale $locale): bool
    {
        return $this->is_active
            && $this->hasVersionIn(Locale::default())
            && $this->hasVersionIn($locale)
            && ($this->parent === null || $this->parent->isPublishedIn($locale));
    }

    public function urlPathFor(Locale $locale): ?string
    {
        if (! $this->hasVersionIn($locale)) {
            return null;
        }

        $slug = (string) $this->translation('slug', $locale);

        if ($this->parent_id === null) {
            return $slug;
        }

        $parentPath = $this->parent?->urlPathFor($locale);

        return $parentPath === null ? null : "{$parentPath}/{$slug}";
    }

    /**
     * The heading of the category page: the separate H1, or the name.
     */
    public function heading(Locale $locale): string
    {
        return $this->translation('h1', $locale) ?? (string) $this->translation('name', $locale);
    }

    /**
     * Parent categories from the root down (without this one).
     *
     * @return list<Category>
     */
    public function ancestors(): array
    {
        $ancestors = [];
        $parent = $this->parent;

        while ($parent !== null && count($ancestors) < 10) {
            array_unshift($ancestors, $parent);
            $parent = $parent->parent;
        }

        return $ancestors;
    }

    /**
     * IDs of this category and all its subcategories, at any depth.
     *
     * @return list<int>
     */
    public function selfAndDescendantIds(): array
    {
        $childrenByParent = self::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [];
        $queue = [$this->id];

        while ($queue !== []) {
            $id = array_shift($queue);
            $ids[] = $id;

            foreach ($childrenByParent->get($id, collect()) as $child) {
                $queue[] = $child->id;
            }
        }

        return $ids;
    }

    protected function syncDescendantUrls(): void
    {
        foreach ($this->filterLandings()->get() as $landing) {
            $landing->setRelation('category', $this)->syncUrls();
        }

        foreach ($this->children()->get() as $child) {
            $child->setRelation('parent', $this)->syncUrls();
            $child->syncDescendantUrls();
        }
    }
}
