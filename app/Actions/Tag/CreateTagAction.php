<?php

namespace App\Actions\Tag;

use App\Dtos\Tag\CreateTagData;
use App\Models\Tag\Tag;
use Lorisleiva\Actions\Concerns\AsAction;

class CreateTagAction
{
    use AsAction;

    public function handle(CreateTagData $data): Tag
    {
        return Tag::query()->create([
            'type' => $data->type,
            'name' => $data->name,
            'icon' => $data->icon,
        ]);
    }
}
