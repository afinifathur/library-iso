<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_relation_proposals', function (Blueprint $table) {
            if (! Schema::hasColumn('document_relation_proposals', 'semantic_role')) {
                $table->string('semantic_role', 64)->nullable()->after('proposed_relation_type');
                $table->index('semantic_role', 'drp_semantic_role_idx');
            }
        });

        Schema::table('document_relations', function (Blueprint $table) {
            if (! Schema::hasColumn('document_relations', 'semantic_role')) {
                $table->string('semantic_role', 64)->nullable()->after('relation_type');
                $table->index('semantic_role', 'dr_semantic_role_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('document_relation_proposals', function (Blueprint $table) {
            if (Schema::hasColumn('document_relation_proposals', 'semantic_role')) {
                $table->dropIndex('drp_semantic_role_idx');
                $table->dropColumn('semantic_role');
            }
        });

        Schema::table('document_relations', function (Blueprint $table) {
            if (Schema::hasColumn('document_relations', 'semantic_role')) {
                $table->dropIndex('dr_semantic_role_idx');
                $table->dropColumn('semantic_role');
            }
        });
    }
};
