<?php

namespace App\Actions\Show;

use App\Dtos\Show\UpdateShowData;
use App\Models\Show\Show;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\LaravelData\Optional;

class UpdateShowAction
{
    use AsAction;

    public function handle(UpdateShowData $data): Show
    {
        return DB::transaction(function () use ($data): Show {
            $data->show->fill(Arr::only($data->all(), $data->show->getFillable()))->save();

            if (!$data->tagIds instanceof Optional) {
                $data->show->tags()->sync($data->tagIds);
            }

            return $data->show->fresh();
        });
    }
}
