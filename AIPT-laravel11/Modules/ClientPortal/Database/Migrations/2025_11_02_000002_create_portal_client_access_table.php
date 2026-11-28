<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePortalClientAccessTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('portal_client_access', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portal_client_id');
            $table->enum('department', ['trademark', 'patent', 'litigation'])->comment('Which department this access is for');
            $table->unsignedBigInteger('department_client_id')->comment('ID in the department-specific client table');
            $table->boolean('has_access')->default(true);
            $table->text('access_notes')->nullable();
            $table->timestamp('access_granted_at')->nullable();
            $table->timestamp('access_revoked_at')->nullable();
            $table->unsignedBigInteger('granted_by')->nullable()->comment('User who granted access');
            $table->timestamps();
            
            $table->foreign('portal_client_id')->references('id')->on('portal_clients')->onDelete('cascade');
            $table->foreign('granted_by')->references('id')->on('users')->onDelete('set null');
            
            // Unique constraint to prevent duplicate access entries
            $table->unique(['portal_client_id', 'department', 'department_client_id'], 'unique_client_department_access');
            
            $table->index('portal_client_id');
            $table->index('department');
            $table->index('has_access');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('portal_client_access');
    }
}

