<?php

namespace App\Models\Concerns;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * Translatable JSON columns ({"uk": …, "ru": …}) read strictly per locale.
 *
 * @mixin Model
 */
trait HasLocalizedFields
{
    use HasTranslations;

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
}
