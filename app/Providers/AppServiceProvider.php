<?php

namespace App\Providers;

use App\Models\Feedback;
use App\Models\Ticket;
use App\Models\TicketClaim;
use App\Policies\FeedbackPolicy;
use App\Policies\TicketClaimPolicy;
use App\Policies\TicketPolicy;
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
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(TicketClaim::class, TicketClaimPolicy::class);
        Gate::policy(Feedback::class, FeedbackPolicy::class);
    }
}
