<?php

namespace App\Providers;

use App\Enums\ClaimStatus;
use App\Enums\TicketStatus;
use App\Models\Feedback;
use App\Models\Ticket;
use App\Models\TicketClaim;
use App\Policies\FeedbackPolicy;
use App\Policies\TicketClaimPolicy;
use App\Policies\TicketPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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

        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();

            if (! $user) {
                $view->with('sidebarCounts', []);

                return;
            }

            $counts = match (true) {
                $user->isReporter() => [
                    'my_tickets' => Ticket::query()
                        ->where('reported_by', $user->id)
                        ->count(),
                    'pending_feedback' => Ticket::query()
                        ->where('reported_by', $user->id)
                        ->where('status', TicketStatus::Selesai)
                        ->doesntHave('feedback')
                        ->count(),
                ],
                $user->isTechnician() => [
                    'active_tasks' => Ticket::query()
                        ->whereIn('status', [TicketStatus::DalamPengerjaan, TicketStatus::MenungguVerifikasi])
                        ->whereHas('activeAssignment', fn ($query) => $query->where('technician_id', $user->id))
                        ->count(),
                ],
                $user->isAdmin() => [
                    'pending_claims' => TicketClaim::query()
                        ->where('status', ClaimStatus::Pending)
                        ->count(),
                    'pending_verifications' => Ticket::query()
                        ->where('status', TicketStatus::MenungguVerifikasi)
                        ->count(),
                ],
                default => [],
            };

            $view->with('sidebarCounts', $counts);
        });
    }
}
