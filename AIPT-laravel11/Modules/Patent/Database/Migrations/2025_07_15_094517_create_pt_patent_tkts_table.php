<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        
                 if (!Schema::hasTable('pt_patent_tkts')) {
        Schema::create('pt_patent_tkts', function (Blueprint $table) {
            $table->id();
            $table->enum('application_status', ['Active','Under filing','Closed','Transferred','Rejected','Inactive','Abandon','Inquiry','*****'])->nullable();
            $table->foreignId('service_type_id')->nullable()->constrained('pt_service_types')->nullOnDelete();
            $table->string('client_ref')->nullable();
            $table->string('aipt_ref')->nullable();
            $table->string('application_title');
            $table->string('pct_no')->nullable();
            $table->date('pct_date')->nullable();
        
            $table->foreignId('associate_id')->nullable()->constrained('pt_associates')->nullOnDelete();
            $table->foreignId('procedure_id')->nullable()->constrained('pt_procedures')->nullOnDelete();
            $table->foreignId('methode_id')->nullable()->constrained('pt_methodes')->nullOnDelete();
             $table->json('attachment')
                ->nullable()
                ->default(json_encode([
                    'poa' => 0,
                    'doa' => 0,
                    'correct_Translation' => 0,
                    'priority_Document' => 0
                ]));
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }
    }

    public function down(): void
    {
        Schema::dropIfExists('pt_patent_tkts');
    }
};
