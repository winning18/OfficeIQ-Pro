<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedInteger('canvas_width')->nullable()->after('size_bytes');
            $table->unsignedInteger('canvas_height')->nullable()->after('canvas_width');
            $table->unsignedInteger('content_x')->nullable()->after('canvas_height');
            $table->unsignedInteger('content_y')->nullable()->after('content_x');
            $table->unsignedInteger('content_width')->nullable()->after('content_y');
            $table->unsignedInteger('content_height')->nullable()->after('content_width');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'canvas_width',
                'canvas_height',
                'content_x',
                'content_y',
                'content_width',
                'content_height',
            ]);
        });
    }
};