<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('school_level', 40)->nullable()->index()->after('password');
            $table->string('school_name', 120)->nullable()->after('school_level');
        });

        DB::table('users')
            ->whereNull('school_level')
            ->where('role', '!=', 'admin')
            ->whereNotNull('course')
            ->update(['school_level' => 'College']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['school_level']);
            $table->dropColumn(['school_level', 'school_name']);
        });
    }
};
