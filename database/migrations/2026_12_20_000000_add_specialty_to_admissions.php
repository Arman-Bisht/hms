<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alloted_bed', function (Blueprint $table) {
            $table->string('specialty', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('alloted_bed', function (Blueprint $table) {
            $table->dropColumn('specialty');
        });
    }
};
