<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_chunks', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->uuid('document_id');
            $table->integer('chunk_index');
            $table->text('content');
            $table->integer('page_number')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->foreign('document_id')->references('id')->on('documents')->cascadeOnDelete();
            $table->index(['document_id', 'chunk_index']);
        });

        // Match the default MiniLM embedding model used by the AI service.
        DB::statement('ALTER TABLE document_chunks ADD COLUMN embedding vector(384)');

        // Create HNSW index for fast similarity search
        DB::statement('CREATE INDEX document_chunks_embedding_idx ON document_chunks USING hnsw (embedding vector_cosine_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('document_chunks');
    }
};
