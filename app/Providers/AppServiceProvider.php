<?php

namespace App\Providers;

use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Policies\DocumentRelationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(DocumentRelationProposal::class, DocumentRelationPolicy::class);
        Gate::policy(DocumentRelation::class, DocumentRelationPolicy::class);
    }
}
