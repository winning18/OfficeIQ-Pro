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
            if (!Schema::hasColumn('letters', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index()->after('id');
            }

            if (!Schema::hasColumn('letters', 'session_token')) {
                $table->string('session_token', 100)->nullable()->index()->after('user_id');
            }

            if (!Schema::hasColumn('letters', 'is_temporary')) {
                $table->boolean('is_temporary')->default(false)->index()->after('session_token');
            }

            if (!Schema::hasColumn('letters', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->index()->after('is_temporary');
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

            if (Schema::hasColumn('letters', 'expires_at')) {
                $columns[] = 'expires_at';
            }

            if (Schema::hasColumn('letters', 'is_temporary')) {
                $columns[] = 'is_temporary';
            }

            if (Schema::hasColumn('letters', 'session_token')) {
                $columns[] = 'session_token';
            }

            if (Schema::hasColumn('letters', 'user_id')) {
                $columns[] = 'user_id';
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};