<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Clean up invalid references to avoid FK constraint failures
        try {
            DB::statement("UPDATE documents SET current_version_id = NULL WHERE current_version_id IS NOT NULL AND current_version_id NOT IN (SELECT id FROM document_versions)");
        } catch (\Throwable $e) {
            // Ignore if tables don't exist yet or other errors
        }

        try {
            DB::statement("UPDATE document_versions SET prev_version_id = NULL WHERE prev_version_id IS NOT NULL AND prev_version_id NOT IN (SELECT id FROM (SELECT id FROM document_versions) as temp)");
        } catch (\Throwable $e) {
            // Ignore
        }

        Schema::table('documents', function (Blueprint $table) {
            if (Schema::hasColumn('documents', 'current_version_id')) {
                $table->foreign('current_version_id')
                      ->references('id')
                      ->on('document_versions')
                      ->nullOnDelete();
            }
        });

        Schema::table('document_versions', function (Blueprint $table) {
            if (Schema::hasColumn('document_versions', 'prev_version_id')) {
                $table->foreign('prev_version_id')
                      ->references('id')
                      ->on('document_versions')
                      ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            try {
                $table->dropForeign(['current_version_id']);
            } catch (\Throwable $e) {}
        });

        Schema::table('document_versions', function (Blueprint $table) {
            try {
                $table->dropForeign(['prev_version_id']);
            } catch (\Throwable $e) {}
        });
    }
};
