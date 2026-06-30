<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_restrictions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            // e.g. 'ticket_submission', 'commenting', 'account_access'
            $table->string('restriction_type', 50);
            $table->text('reason');
            // NULL = still active; not-null = lifted/expired
            $table->timestamp('lifted_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')
                ->references('id')->on('users')
                ->onDelete('cascade');

            $table->index('user_id');
            $table->index('lifted_at');
            $table->index(['user_id', 'restriction_type', 'lifted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_restrictions');
    }
};
