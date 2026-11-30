<?php

namespace App\Providers;

use App\Enums\TagType;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        // Not enforced: Sanctum's tokens already store the full user class name
        Relation::morphMap(TagType::morphMap());
    }
}
