<?php

namespace App\Actions\Tag;

use App\Dtos\Tag\UpdateTagData;
use App\Models\Tag\Tag;
use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;

class UpdateTagAction
{
    use AsAction;

    public function handle(UpdateTagData $data): Tag
    {
        $data->tag->fill(Arr::only($data->all(), ['name', 'icon']))->save();

        return $data->tag->fresh();
    }
}
