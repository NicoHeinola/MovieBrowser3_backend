<?php

namespace App\Providers;

use App\Enums\TagType;
use App\Models\User\User;
use App\Policies\UserPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        Gate::policy(User::class, UserPolicy::class);

        // Not enforced: Sanctum's tokens already store the full user class name
        Relation::morphMap(TagType::morphMap());
    }
}
