<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('letters')) {
            return;
        }

        Schema::table('letters', function (Blueprint $table) {
            if (!Schema::hasColumn('letters', 'letterhead_asset_id')) {
                $table->unsignedBigInteger('letterhead_asset_id')->nullable();
            }

            if (!Schema::hasColumn('letters', 'logo_asset_id')) {
                $table->unsignedBigInteger('logo_asset_id')->nullable();
            }

            if (!Schema::hasColumn('letters', 'signature_asset_id')) {
                $table->unsignedBigInteger('signature_asset_id')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('letters')) {
            return;
        }

        Schema::table('letters', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('letters', 'letterhead_asset_id')) {
                $columns[] = 'letterhead_asset_id';
            }

            if (Schema::hasColumn('letters', 'logo_asset_id')) {
                $columns[] = 'logo_asset_id';
            }

            if (Schema::hasColumn('letters', 'signature_asset_id')) {
                $columns[] = 'signature_asset_id';
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};