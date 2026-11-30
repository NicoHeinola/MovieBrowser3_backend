<?php

namespace App\Enums;

use App\Models\Show\Show;
use App\Models\ShowEntryLink\ShowEntryLink;
use App\Models\Website\Website;
use Illuminate\Database\Eloquent\Model;

/**
 * What a tag goes on. Each type has its own list of names. The value is also the morph alias of the model in
 * `taggables`. The app calls the tags of shows categories.
 */
enum TagType: string
{
    case Website = 'website';
    case ShowEntryLink = 'show_entry_link';
    case Show = 'show';

    /**
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this) {
            self::Website => Website::class,
            self::ShowEntryLink => ShowEntryLink::class,
            self::Show => Show::class,
        };
    }

    /**
     * The morph aliases of the models that have tags.
     *
     * @return array<string, class-string<Model>>
     */
    public static function morphMap(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->model()])->all();
    }
}
