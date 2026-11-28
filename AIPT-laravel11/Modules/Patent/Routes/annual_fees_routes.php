<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Comprehensive Annual Fees Routes
|--------------------------------------------------------------------------
|
| These routes handle all annual fee management functionality including
| dynamic country-specific rules, payment tracking, waivers, installments,
| notifications, and comprehensive reporting.
|
*/

Route::prefix('annual-fees')->name('annual-fees.')->middleware(['web', 'auth'])->group(function () {
    
    // Main Management Routes
    Route::get('/', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'index'])->name('index');
    Route::get('/create', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'create'])->name('create');
    Route::post('/', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'store'])->name('store');
    Route::get('/{id}', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'edit'])->name('edit');
    Route::put('/{id}', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'update'])->name('update');
    Route::delete('/{id}', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'destroy'])->name('destroy');
    
    // Bulk Operations
    Route::post('/generate-all', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'generateAll'])->name('generate-all');
    Route::post('/notifications/send', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'sendNotifications'])->name('send-notifications');
    
    // Payment Processing Routes
    Route::post('/{id}/payment', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'processPayment'])->name('process-payment');
    Route::post('/{id}/installment-plan', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'createInstallmentPlan'])->name('installment-plan');
    
    // Waiver Management Routes
    Route::post('/{id}/waiver', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'processWaiverRequest'])->name('process-waiver');
    Route::post('/waivers/{waiverId}/approve', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'processWaiverApproval'])->name('approve-waiver');
    
    // Analytics and Reporting Routes
    Route::get('/analytics/data', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'getAnalytics'])->name('analytics');
    Route::post('/export', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'export'])->name('export');
    
    // Advanced Features Routes
    Route::prefix('advanced')->name('advanced.')->group(function () {
        // Dashboard and Statistics
        Route::get('/dashboard', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'index'])->name('dashboard');
        Route::get('/statistics', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'getAnalytics'])->name('statistics');
        
        // Country-Specific Rule Management
        Route::get('/rules/country/{countryId}', function($countryId) {
            return app(\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class)->getCountryRules($countryId);
        })->name('country-rules');
        
        // Bulk Operations
        Route::post('/bulk/payment', function() {
            return app(\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class)->processBulkPayment();
        })->name('bulk-payment');
        
        Route::post('/bulk/waiver', function() {
            return app(\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class)->processBulkWaiver();
        })->name('bulk-waiver');
        
        Route::post('/bulk/status-update', function() {
            return app(\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class)->updateBulkStatus();
        })->name('bulk-status-update');
    });
    
    // API Routes for AJAX Operations
    Route::prefix('api')->name('api.')->group(function () {
        // Payment API
        Route::post('/payment', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'processPayment'])->name('payment');
        Route::get('/payment-methods', function() {
            return response()->json([
                'bank_transfer' => 'Bank Transfer',
                'credit_card' => 'Credit Card',
                'debit_card' => 'Debit Card',
                'cash' => 'Cash',
                'check' => 'Check',
                'wire_transfer' => 'Wire Transfer',
                'online_payment' => 'Online Payment',
                'cryptocurrency' => 'Cryptocurrency',
                'other' => 'Other'
            ]);
        })->name('payment-methods');
        
        // Waiver API
        Route::post('/waiver', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'processWaiverRequest'])->name('waiver');
        Route::get('/waiver-types', function() {
            return response()->json([
                'full_waiver' => 'Full Waiver',
                'partial_waiver' => 'Partial Waiver',
                'temporary_waiver' => 'Temporary Waiver',
                'administrative_waiver' => 'Administrative Waiver',
                'hardship_waiver' => 'Hardship Waiver',
                'small_entity_waiver' => 'Small Entity Waiver',
                'government_waiver' => 'Government Waiver',
                'other' => 'Other'
            ]);
        })->name('waiver-types');
        
        // Installment API
        Route::post('/installment-plan', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'createInstallmentPlan'])->name('installment-plan');
        
        // Notification API
        Route::post('/notifications', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'sendNotifications'])->name('notifications');
        Route::get('/notification-templates', function() {
            return response()->json([
                'due_date_reminder' => 'Due Date Reminder',
                'overdue_notice' => 'Overdue Notice',
                'payment_confirmation' => 'Payment Confirmation',
                'waiver_approved' => 'Waiver Approved',
                'waiver_rejected' => 'Waiver Rejected',
                'installment_due' => 'Installment Due',
                'final_notice' => 'Final Notice'
            ]);
        })->name('notification-templates');
        
        // Analytics API
        Route::get('/analytics', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'getAnalytics'])->name('analytics');
        Route::get('/statistics', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'getAnalytics'])->name('statistics');
        
        // Currency and Exchange Rate API
        Route::get('/currencies', function() {
            return response()->json([
                'USD' => ['name' => 'US Dollar', 'symbol' => '$'],
                'EUR' => ['name' => 'Euro', 'symbol' => '€'],
                'GBP' => ['name' => 'British Pound', 'symbol' => '£'],
                'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥'],
                'SAR' => ['name' => 'Saudi Riyal', 'symbol' => '﷼'],
                'AED' => ['name' => 'UAE Dirham', 'symbol' => 'د.إ'],
                'CAD' => ['name' => 'Canadian Dollar', 'symbol' => 'C$'],
                'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$']
            ]);
        })->name('currencies');
        
        Route::get('/exchange-rates', function() {
            // In production, this would call a real exchange rate API
            return response()->json([
                'USD' => 1.0,
                'EUR' => 1.10,
                'GBP' => 1.25,
                'JPY' => 0.007,
                'SAR' => 0.27,
                'AED' => 0.27,
                'CAD' => 0.74,
                'AUD' => 0.65
            ]);
        })->name('exchange-rates');
        
        // Search and Filter API
        Route::get('/search', function(\Illuminate\Http\Request $request) {
            $query = $request->get('q');
            $results = DB::table('pt_annual_fee_deadlines as afd')
                ->join('pt_patent_tkts as pt', 'afd.patent_id', '=', 'pt.id')
                ->join('pt_countries as c', 'afd.country_id', '=', 'c.id')
                ->where(function($q) use ($query) {
                    $q->where('pt.aipt_ref', 'like', "%{$query}%")
                      ->orWhere('pt.application_title', 'like', "%{$query}%")
                      ->orWhere('c.name', 'like', "%{$query}%");
                })
                ->select('afd.id', 'pt.aipt_ref', 'pt.application_title', 'c.name as country_name')
                ->limit(10)
                ->get();
            
            return response()->json($results);
        })->name('search');
        
        // Validation API
        Route::post('/validate-rule', function(\Illuminate\Http\Request $request) {
            $validator = Validator::make($request->all(), [
                'country_id' => 'required|exists:pt_countries,id',
                'patent_type' => 'required|in:patent,utility_model,design,copyright',
                'year_from' => 'required|integer|min:1',
                'year_to' => 'nullable|integer|min:1|gte:year_from',
                'fee_amount' => 'required|numeric|min:0',
                'currency' => 'required|string|size:3',
            ]);
            
            return response()->json([
                'valid' => !$validator->fails(),
                'errors' => $validator->errors()
            ]);
        })->name('validate-rule');
    });
    
    // Export Routes
    Route::prefix('export')->name('export.')->group(function () {
        Route::get('/csv', function(\Illuminate\Http\Request $request) {
            return app(\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class)->export($request->merge(['format' => 'csv']));
        })->name('csv');
        
        Route::get('/excel', function(\Illuminate\Http\Request $request) {
            return app(\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class)->export($request->merge(['format' => 'excel']));
        })->name('excel');
        
        Route::get('/pdf', function(\Illuminate\Http\Request $request) {
            return app(\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class)->export($request->merge(['format' => 'pdf']));
        })->name('pdf');
    });
    
    // Report Routes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', function() {
            return view('patent::annual_fees.reports.index');
        })->name('index');
        
        Route::get('/financial', function() {
            return view('patent::annual_fees.reports.financial');
        })->name('financial');
        
        Route::get('/country-breakdown', function() {
            return view('patent::annual_fees.reports.country-breakdown');
        })->name('country-breakdown');
        
        Route::get('/payment-methods', function() {
            return view('patent::annual_fees.reports.payment-methods');
        })->name('payment-methods');
        
        Route::get('/overdue-analysis', function() {
            return view('patent::annual_fees.reports.overdue-analysis');
        })->name('overdue-analysis');
        
        Route::get('/waiver-summary', function() {
            return view('patent::annual_fees.reports.waiver-summary');
        })->name('waiver-summary');
    });
    
    // Notification Management Routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', function() {
            return view('patent::annual_fees.notifications.index');
        })->name('index');
        
        Route::get('/templates', function() {
            return view('patent::annual_fees.notifications.templates');
        })->name('templates');
        
        Route::post('/send', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'sendNotifications'])->name('send');
        
        Route::get('/history', function() {
            return view('patent::annual_fees.notifications.history');
        })->name('history');
    });
    
    // Settings and Configuration Routes
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', function() {
            return view('patent::annual_fees.settings.index');
        })->name('index');
        
        Route::get('/currencies', function() {
            return view('patent::annual_fees.settings.currencies');
        })->name('currencies');
        
        Route::get('/notification-settings', function() {
            return view('patent::annual_fees.settings.notification-settings');
        })->name('notification-settings');
        
        Route::get('/automation', function() {
            return view('patent::annual_fees.settings.automation');
        })->name('automation');
    });
    
    // Dashboard and Analytics Routes
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', function() {
            return redirect()->route('patent.annual-fees.index');
        })->name('index');
        
        Route::get('/analytics', [\Modules\Patent\Http\Controllers\ComprehensiveAnnualFeeController::class, 'getAnalytics'])->name('analytics');
        
        Route::get('/widgets', function() {
            return response()->json([
                'total_deadlines' => DB::table('pt_annual_fee_deadlines')->count(),
                'pending_deadlines' => DB::table('pt_annual_fee_deadlines')->where('status', 'pending')->count(),
                'overdue_deadlines' => DB::table('pt_annual_fee_deadlines')->where('status', 'overdue')->count(),
                'paid_deadlines' => DB::table('pt_annual_fee_deadlines')->where('status', 'paid')->count(),
                'total_amount_due' => DB::table('pt_annual_fee_deadlines')->sum('total_amount_due'),
                'total_amount_paid' => DB::table('pt_annual_fee_payments')
                    ->where('status', '!=', 'failed')
                    ->sum('amount_usd') ?? 0,
            ]);
        })->name('widgets');
    });
});

