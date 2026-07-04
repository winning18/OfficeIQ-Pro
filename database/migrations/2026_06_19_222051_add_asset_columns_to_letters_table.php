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
                $table->foreignId('letterhead_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            }

            if (!Schema::hasColumn('letters', 'logo_asset_id')) {
                $table->foreignId('logo_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            }

            if (!Schema::hasColumn('letters', 'signature_asset_id')) {
                $table->foreignId('signature_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('letters')) {
            return;
        }

        Schema::table('letters', function (Blueprint $table) {
            $foreigns = [];
            $columns = [];

            if (Schema::hasColumn('letters', 'letterhead_asset_id')) {
                $foreigns[] = 'letterhead_asset_id';
                $columns[] = 'letterhead_asset_id';
            }

            if (Schema::hasColumn('letters', 'logo_asset_id')) {
                $foreigns[] = 'logo_asset_id';
                $columns[] = 'logo_asset_id';
            }

            if (Schema::hasColumn('letters', 'signature_asset_id')) {
                $foreigns[] = 'signature_asset_id';
                $columns[] = 'signature_asset_id';
            }

            foreach ($foreigns as $foreign) {
                try {
                    $table->dropForeign([$foreign]);
                } catch (\Throwable $e) {
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};