<?php

namespace App\Support\Media;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Responsive AVIF + WebP versions of uploaded images and the matching
 * <picture> data for the storefront (resources/js/components/storefront/picture.tsx).
 *
 * @phpstan-type PictureData array{src: string, alt: string, sources: list<array{type: string, srcset: string}>}
 */
class ResponsivePicture
{
    /**
     * @var list<int>
     */
    public const array WIDTHS = [400, 800, 1200];

    /**
     * @var array<string, string>
     */
    public const array FORMATS = [
        'avif' => 'image/avif',
        'webp' => 'image/webp',
    ];

    /**
     * The version used by browsers without srcset support and in JSON-LD.
     */
    public const string FALLBACK = 'w800-webp';

    public static function conversionName(int $width, string $format): string
    {
        return "w{$width}-{$format}";
    }

    public static function registerConversions(HasMedia $model): void
    {
        foreach (self::WIDTHS as $width) {
            foreach (array_keys(self::FORMATS) as $format) {
                $model->addMediaConversion(self::conversionName($width, $format))
                    ->fit(Fit::Max, $width, $width)
                    ->format($format);
            }
        }
    }

    /**
     * Until the queued conversions are generated, the original is served.
     *
     * @return PictureData
     */
    public static function fromMedia(Media $media, string $alt): array
    {
        $sources = [];

        foreach (self::FORMATS as $format => $mimeType) {
            $candidates = [];

            foreach (self::WIDTHS as $width) {
                $conversion = self::conversionName($width, $format);

                if ($media->hasGeneratedConversion($conversion)) {
                    $candidates[] = $media->getUrl($conversion)." {$width}w";
                }
            }

            if ($candidates !== []) {
                $sources[] = ['type' => $mimeType, 'srcset' => implode(', ', $candidates)];
            }
        }

        return [
            'src' => self::url($media),
            'alt' => $alt,
            'sources' => $sources,
        ];
    }

    /**
     * A single URL of the image (JSON-LD, Open Graph).
     */
    public static function url(Media $media): string
    {
        return $media->hasGeneratedConversion(self::FALLBACK)
            ? $media->getUrl(self::FALLBACK)
            : $media->getUrl();
    }
}
