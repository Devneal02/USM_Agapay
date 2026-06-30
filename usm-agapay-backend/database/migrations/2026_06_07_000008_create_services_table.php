<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('office_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('arta_classification', ['simple', 'complex', 'highly_technical']);
            $table->enum('priority_level', ['low', 'medium', 'high', 'critical'])->default('medium');
            // Store as newline-separated list or JSON of required document names
            $table->text('required_documents')->nullable();
            $table->boolean('active')->default(true);
            // Optional: link to a specific evaluation template for this service
            $table->unsignedBigInteger('evaluation_template_id')->nullable();
            $table->timestamps();

            $table->foreign('office_id')
                ->references('id')->on('offices')
                ->onDelete('cascade');

            $table->foreign('evaluation_template_id')
                ->references('id')->on('evaluation_templates')
                ->onDelete('no action');  // MSSQL: SET NULL blocked due to cascade path via offices

            $table->index('office_id');
            $table->index('active');
            $table->index('arta_classification');
            $table->index('priority_level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
