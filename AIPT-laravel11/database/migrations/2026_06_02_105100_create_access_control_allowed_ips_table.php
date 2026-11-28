<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('access_control_allowed_ips', function (Blueprint $table) {
            $table->id();
            $table->string('ip_rule', 64)->unique();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $seedRules = ['127.0.0.1', '::1'];

        $envRules = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ACCESS_CONTROL_ALLOWED_IPS', ''))
        )));

        foreach (array_unique(array_merge($seedRules, $envRules)) as $rule) {
            if ($rule === '') {
                continue;
            }

            DB::table('access_control_allowed_ips')->insert([
                'ip_rule' => $rule,
                'created_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('access_control_allowed_ips');
    }
};

