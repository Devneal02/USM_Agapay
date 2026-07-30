<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name', 255)->default('USM Agapay');
            $table->string('tagline', 255)->nullable();
            $table->text('footer_text')->nullable();
            $table->string('logo_light_path', 255)->nullable();
            $table->string('logo_dark_path', 255)->nullable();
            $table->string('favicon_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
