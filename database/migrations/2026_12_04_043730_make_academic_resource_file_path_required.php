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
        \Illuminate\Support\Facades\DB::table('academic_resources')->whereNull('file_path')->where('file_path','')->delete();
        Schema::table('academic_resources', function (Blueprint $table) {
            $table->string('file_path')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('academic_resources', function (Blueprint $table) {
            $table->string('file_path')->nullable()->change();
        });
    }
};
