<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('help_requests', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
            $table->index(['subject', 'status', 'created_at']);
        });
        Schema::table('help_responses', function (Blueprint $table) {
            $table->index(['help_request_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
        Schema::table('academic_resources', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
            $table->index(['category', 'created_at']);
        });
        Schema::table('appreciations', function (Blueprint $table) {
            $table->index(['recipient_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('help_requests', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['subject', 'status', 'created_at']);
        });
        Schema::table('help_responses', function (Blueprint $table) {
            $table->dropIndex(['help_request_id', 'created_at']);
            $table->dropIndex(['user_id', 'created_at']);
        });
        Schema::table('academic_resources', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['category', 'created_at']);
        });
        Schema::table('appreciations', function (Blueprint $table) {
            $table->dropIndex(['recipient_id', 'created_at']);
        });
    }
};
