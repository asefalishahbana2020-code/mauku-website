<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_reports', function (Blueprint $t) {
            $t->id();
            $t->date('period_start');
            $t->date('period_end')->index();
            $t->string('provider', 20);
            $t->string('model', 60);
            $t->longText('content');
            $t->json('stats')->nullable();
            $t->boolean('is_auto')->default(false);
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_reports');
    }
};
