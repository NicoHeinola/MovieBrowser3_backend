<?php

namespace App\Dtos\Tag;

use App\Models\Tag\Tag;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

#[MapOutputName(SnakeCaseMapper::class)]
class UpdateTagData extends Data
{
    public function __construct(
        public Tag $tag,
        public string|Optional $name,
        public string|Optional|null $icon,
    ) {}
}
