<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
return new class extends Migration
{
    public function up()
{
    Schema::create('pt_method_deadline_fks', function (Blueprint $table) {
        $table->id();

        $table->unsignedBigInteger('method_id');
        $table->unsignedBigInteger('country_id')->nullable();

        $table->string('table_type'); // مثال: applications, requirements
        $table->unsignedBigInteger('table_id'); // ID للسطر المرتبط

        $table->string('date_type'); // مثال: deadline, reminder
        $table->date('date')->nullable();

        // الأعمدة المطلوبة
        $table->date('deadline_add')->nullable();
        $table->boolean('is_done')->default(0);
        $table->unsignedBigInteger('done_by')->nullable();

        $table->unsignedBigInteger('added_by')->nullable();

        $table->timestamps();

        // العلاقات
        $table->foreign('method_id')->references('id')->on('pt_methodes')->onDelete('cascade');
        $table->foreign('country_id')->references('id')->on('pt_countries')->onDelete('cascade');
        $table->foreign('added_by')->references('id')->on('users')->nullOnDelete();
        $table->foreign('done_by')->references('id')->on('users')->nullOnDelete();

        // فهارس للأداء
        $table->index(['table_type', 'table_id']);
    });
}
    public function down()
    {
        Schema::dropIfExists('pt_method_deadline_fks');
    }
};
