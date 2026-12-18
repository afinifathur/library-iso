<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_version_translations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_version_id')
                ->constrained('document_versions')
                ->cascadeOnDelete();

            $table->string('source_language', 16)->default('id');
            $table->string('target_language', 16)->default('zh-TW');
            $table->char('source_hash', 64);

            $table->string('translated_title', 255)->nullable();
            $table->longText('translated_text')->nullable();

            $table->string('translation_status', 32)->default('completed');
            $table->string('review_status', 32)->default('pending_review');

            $table->string('provider', 64)->nullable();
            $table->string('model', 64)->nullable();
            $table->string('glossary_version', 32)->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('translated_at')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->unique(['document_version_id', 'target_language'], 'doc_ver_trans_ver_lang_unique');
            $table->index(['target_language', 'review_status'], 'doc_ver_trans_lang_review_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_version_translations');
    }
};
