<?php

namespace App\Enums;

/**
 * The kinds of video a Pirate Bay search can ask for. Each kind groups some of the site's video categories.
 */
enum PirateBayKind: string
{
    case Movie = 'movie';
    case Tv = 'tv';
    case OtherVideo = 'other_video';

    /**
     * @return list<int> The site's category numbers of this kind
     */
    public function getPirateBayCategories(): array
    {
        return match ($this) {
            // Movies, DVDR, HD, 3D, CAM/TS and UHD
            self::Movie => [201, 202, 207, 209, 210, 211],
            // TV shows, HD and UHD
            self::Tv => [205, 208, 212],
            // Music videos, movie clips, handheld and other
            self::OtherVideo => [203, 204, 206, 299],
        };
    }

    /**
     * The kind of a video category. The app asks only for video, so a category it doesn't know counts as other video.
     */
    public static function fromPirateBayCategory(int $category): self
    {
        foreach (self::cases() as $case) {
            if (in_array($category, $case->getPirateBayCategories(), true)) {
                return $case;
            }
        }

        return self::OtherVideo;
    }
}
