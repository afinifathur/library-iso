<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_relation_proposals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('source_document_id')
                ->constrained('documents')
                ->restrictOnDelete();

            $table->foreignId('target_document_id')
                ->constrained('documents')
                ->restrictOnDelete();

            $table->enum('proposed_relation_type', ['references', 'supersedes', 'related'])
                ->default('related');

            $table->enum('origin', ['ai_suggested', 'legacy_import', 'manual'])
                ->default('manual');

            $table->enum('status', ['pending_review', 'clarification_needed', 'approved', 'rejected'])
                ->default('pending_review');

            $table->text('evidence')->nullable();
            $table->text('rationale')->nullable();
            $table->decimal('confidence', 4, 2)->nullable();

            $table->foreignId('proposed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();

            // Populated only for active statuses (pending_review / clarification_needed)
            // and cleared to NULL when approved/rejected, allowing re-proposal after closure
            // while preventing concurrent duplicate active proposals.
            $table->string('active_dedup_key', 120)->nullable();

            $table->timestamps();

            $table->unique('active_dedup_key', 'doc_rel_prop_active_unique');
            $table->index(['status', 'origin'], 'doc_rel_prop_status_origin_idx');
            $table->index(['source_document_id', 'status'], 'doc_rel_prop_source_status_idx');
            $table->index(['target_document_id', 'status'], 'doc_rel_prop_target_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_relation_proposals');
    }
};
