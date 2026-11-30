<?php

namespace App\Dtos\Tag;

use App\Enums\TagType;
use Spatie\LaravelData\Data;

class CreateTagData extends Data
{
    public function __construct(
        public TagType $type,
        public string $name,
        public ?string $icon = null,
    ) {}
}
