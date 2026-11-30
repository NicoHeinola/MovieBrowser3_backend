<?php

namespace App\Dtos\Show;

use Spatie\LaravelData\Data;

class CreateShowData extends Data
{
    /**
     * @param  array<int, int>  $tagIds  The ids of the show's tags (categories)
     */
    public function __construct(
        public string $bannerUrl,
        public string $cardImageUrl,
        public ?string $previewUrl,
        public ?string $description,
        public array $tagIds = [],
    ) {}
}
