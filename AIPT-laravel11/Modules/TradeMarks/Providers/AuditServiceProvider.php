<?php

namespace Modules\TradeMarks\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\TradeMarks\Observers\TrademarkAuditObserver;
use Modules\TradeMarks\Observers\TrademarkChangeLogObserver;

/**
 * Audit Service Provider
 * 
 * Registers observers for automatic audit logging
 */
class AuditServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot()
    {
        // Register observers for automatic audit logging
        $this->registerObservers();
    }

    /**
     * Register model observers
     */
    protected function registerObservers()
    {
        // Trademark models
        if (class_exists(\App\Models\TradeMarkTicket::class)) {
            \App\Models\TradeMarkTicket::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\Client::class)) {
            \App\Models\Client::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\Associate::class)) {
            \App\Models\Associate::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\Applicant::class)) {
            \App\Models\Applicant::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\Procedure::class)) {
            \App\Models\Procedure::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\Requirments::class)) {
            \App\Models\Requirments::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\Methode::class)) {
            \App\Models\Methode::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\TrademarkTicketHistory::class)) {
            \App\Models\TrademarkTicketHistory::observe(TrademarkAuditObserver::class);
        }

        if (class_exists(\App\Models\TrademarkChangeLog::class)) {
            \App\Models\TrademarkChangeLog::observe(TrademarkChangeLogObserver::class);
        }
    }
}





