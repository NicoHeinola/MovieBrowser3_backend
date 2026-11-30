<?php

namespace App\Policies;

use App\Enums\TagType;
use App\Models\Tag\Tag;
use App\Models\User\User;

/**
 * Every user reads the tags of shows, the categories, because they show in the show search and on Home. The other
 * types go on websites and links, which only an admin sees. Only an admin writes tags.
 */
class TagPolicy
{
    /**
     * Whether the user may list the tags of a type. Without a type, the list holds every type.
     */
    public function viewAny(User $actor, ?TagType $type = null): bool
    {
        return $actor->is_admin || $type === TagType::Show;
    }

    public function view(User $actor, Tag $tag): bool
    {
        return $actor->is_admin || $tag->type === TagType::Show;
    }

    public function create(User $actor): bool
    {
        return $actor->is_admin;
    }

    public function update(User $actor, Tag $tag): bool
    {
        return $actor->is_admin;
    }

    public function delete(User $actor, Tag $tag): bool
    {
        return $actor->is_admin;
    }
}
