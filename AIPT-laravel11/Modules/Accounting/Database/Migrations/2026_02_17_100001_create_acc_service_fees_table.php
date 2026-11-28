<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Fee schedule: official + attorney fees per service, by country and client type.
     */
    public function up(): void
    {
        Schema::create('acc_service_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('acc_services_id');
            $table->unsignedBigInteger('country_id')->nullable()
                ->comment('Null = applies to all countries (default/fallback)');
            $table->string('client_type', 32)->default('corporate')
                ->comment('corporate|individual|other');
            $table->decimal('official_fee', 14, 2)->default(0);
            $table->decimal('attorney_fee', 14, 2)->default(0);
            $table->char('currency', 3)->default('USD');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->boolean('is_default')->default(false)
                ->comment('Fallback when no country/client_type match');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('added_by')->nullable();
            $table->timestamps();

            $table->foreign('acc_services_id')->references('id')->on('acc_services')->onDelete('cascade');
            $table->foreign('country_id')->references('id')->on('countries')->onDelete('set null');
            $table->foreign('added_by')->references('id')->on('users')->onDelete('set null');

            $table->unique(
                ['acc_services_id', 'country_id', 'client_type'],
                'acc_service_fees_service_country_type_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_service_fees');
    }
};
