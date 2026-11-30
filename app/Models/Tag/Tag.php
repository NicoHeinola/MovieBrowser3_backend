<?php

namespace App\Models\Tag;

use App\Enums\TagType;
use App\Models\Tag\Query\HasTagQuery;
use App\Models\Tag\Relations\HasTagRelations;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A name that the user puts on things, such as "Tools" on a website, "Trailer" on a link or the category "Action"
 * on a show. Any tag can have an icon. Models get tags with the `HasTags` trait.
 */
#[Fillable(['type', 'name', 'icon'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    use HasTagQuery;
    use HasTagRelations;

    protected static function newFactory(): TagFactory
    {
        return TagFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TagType::class,
        ];
    }
}
