<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Satu baris = satu kunjungan halaman (page view), diperbarui selama pengunjung berada di halaman. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->string('pv', 40)->unique();          // id kunjungan halaman (acak, dari browser)
            $table->string('vid', 40)->index();          // id pengunjung anonim (acak, disimpan di browser)
            $table->boolean('is_returning')->default(false);
            $table->string('channel', 30)->default('direct')->index();
            $table->string('referrer', 150)->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 150)->nullable()->index();
            $table->string('utm_content', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('landing', 190)->nullable();
            $table->boolean('is_mobile')->default(false);
            $table->unsignedTinyInteger('scroll')->default(0);       // kedalaman gulir maksimum (%)
            $table->unsignedSmallInteger('engaged_sec')->default(0); // waktu aktif di halaman (detik)
            $table->string('sections', 190)->nullable();             // bagian yang terlihat
            $table->unsignedSmallInteger('faq_opens')->default(0);
            $table->unsignedSmallInteger('menu_opens')->default(0);
            $table->unsignedSmallInteger('phone_clicks')->default(0);
            $table->unsignedSmallInteger('direction_clicks')->default(0);
            $table->unsignedSmallInteger('social_clicks')->default(0);
            $table->boolean('greeting_shown')->default(false);
            $table->boolean('greeting_closed')->default(false);
            $table->boolean('wa_click')->default(false);
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
