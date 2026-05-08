<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\QuotationConvertedToOrder;
use App\Events\QuotationCreated;
use App\Events\QuotationExpired;
use App\Events\QuotationPublished;
use App\Events\QuotationStatusChanged;
use App\Listeners\FanOutWebhookEvent;
use App\Listeners\LogQuotationStatusChange;
use App\Listeners\SendPublishedQuotationEmail;
use App\Models\Quotation;
use App\Policies\QuotationPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Wires up the Quotations bounded context: event listeners, policy
 * bindings, and module config. Registered in bootstrap/providers.php.
 */
class QuotationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/quotations.php', 'quotations');
    }

    public function boot(): void
    {
        Gate::policy(Quotation::class, QuotationPolicy::class);

        Event::listen(QuotationStatusChanged::class, LogQuotationStatusChange::class);
        Event::listen(QuotationPublished::class, SendPublishedQuotationEmail::class);

        foreach ([
            QuotationCreated::class,
            QuotationPublished::class,
            QuotationStatusChanged::class,
            QuotationConvertedToOrder::class,
            QuotationExpired::class,
        ] as $event) {
            Event::listen($event, FanOutWebhookEvent::class);
        }
    }
}
