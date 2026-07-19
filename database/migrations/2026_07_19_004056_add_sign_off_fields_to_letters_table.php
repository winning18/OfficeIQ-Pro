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
        Schema::table('letters', function (Blueprint $table) {
            $table->string('sign_off')->default('Yours faithfully')->after('body_html');
            $table->string('writer_name')->nullable()->after('sign_off');
            $table->string('writer_position')->nullable()->after('writer_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropColumn(['sign_off', 'writer_name', 'writer_position']);
        });
    }
};
