<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('assets')) {
            return;
        }

        Schema::table('assets', function (Blueprint $table) {
            if (!Schema::hasColumn('assets', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index()->after('id');
            }

            if (!Schema::hasColumn('assets', 'session_token')) {
                $table->string('session_token', 100)->nullable()->index()->after('user_id');
            }

            if (!Schema::hasColumn('assets', 'is_temporary')) {
                $table->boolean('is_temporary')->default(false)->index()->after('session_token');
            }

            if (!Schema::hasColumn('assets', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->index()->after('is_temporary');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('assets')) {
            return;
        }

        Schema::table('assets', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('assets', 'expires_at')) {
                $columns[] = 'expires_at';
            }

            if (Schema::hasColumn('assets', 'is_temporary')) {
                $columns[] = 'is_temporary';
            }

            if (Schema::hasColumn('assets', 'session_token')) {
                $columns[] = 'session_token';
            }

            if (Schema::hasColumn('assets', 'user_id')) {
                $columns[] = 'user_id';
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};