<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('subject');
            $table->string('recipient_name');
            $table->string('recipient_email')->nullable();
            $table->string('recipient_company')->nullable();
            $table->text('recipient_address')->nullable();
            $table->longText('body_html')->nullable();
            $table->string('status')->default('draft');
            $table->string('pdf_path')->nullable();

            $table->unsignedBigInteger('letterhead_asset_id')->nullable();
            $table->unsignedBigInteger('logo_asset_id')->nullable();
            $table->unsignedBigInteger('signature_asset_id')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};