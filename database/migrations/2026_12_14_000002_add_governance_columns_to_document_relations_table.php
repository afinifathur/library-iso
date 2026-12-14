<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_relations', function (Blueprint $table) {
            if (!Schema::hasColumn('document_relations', 'proposal_id')) {
                $table->foreignId('proposal_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('document_relation_proposals')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('document_relations', 'origin')) {
                $table->enum('origin', ['ai_suggested', 'legacy_import', 'manual'])
                    ->default('manual')
                    ->after('relation_type');
            }

            if (!Schema::hasColumn('document_relations', 'rationale')) {
                $table->text('rationale')->nullable()->after('comment');
            }

            if (!Schema::hasColumn('document_relations', 'approved_by')) {
                $table->foreignId('approved_by')
                    ->nullable()
                    ->after('rationale')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('document_relations', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }

            if (!Schema::hasColumn('document_relations', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('approved_at');
            }

            $table->index('archived_at', 'doc_rel_archived_at_idx');
            $table->index('origin', 'doc_rel_origin_idx');
        });
    }

    public function down(): void
    {
        Schema::table('document_relations', function (Blueprint $table) {
            $table->dropIndex('doc_rel_archived_at_idx');
            $table->dropIndex('doc_rel_origin_idx');

            if (Schema::hasColumn('document_relations', 'proposal_id')) {
                $table->dropForeign(['proposal_id']);
                $table->dropColumn('proposal_id');
            }

            if (Schema::hasColumn('document_relations', 'approved_by')) {
                $table->dropForeign(['approved_by']);
                $table->dropColumn('approved_by');
            }

            foreach (['origin', 'rationale', 'approved_at', 'archived_at'] as $col) {
                if (Schema::hasColumn('document_relations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
