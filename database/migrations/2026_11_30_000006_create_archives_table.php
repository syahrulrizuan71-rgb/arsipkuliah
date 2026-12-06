<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('archives', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->restrictOnDelete();
            $table->string('custom_subject_name', 150)->nullable();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->string('academic_year', 20)->index();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('visibility', 20)->default('private')->index();
            $table->boolean('allow_download')->default(true);
            $table->string('moderation_status', 20)->default('normal')->index();
            $table->text('moderation_note')->nullable();
            $table->string('original_filename', 255);
            $table->string('stored_filename', 255);
            $table->string('storage_disk', 50)->default('local');
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->string('extension', 20);
            $table->unsignedBigInteger('file_size_bytes');
            $table->unsignedInteger('download_count')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'deleted_at', 'created_at'], 'idx_archives_owner_active');
            $table->index(['user_id', 'category_id', 'semester_id', 'deleted_at'], 'idx_archives_owner_filters');
            $table->index(['visibility', 'moderation_status', 'deleted_at', 'created_at'], 'idx_archives_public_catalog');
            $table->index('title', 'idx_archives_title');
            $table->index('custom_subject_name', 'idx_archives_custom_subject');
            $table->index('deleted_at', 'idx_archives_deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archives');
    }
};
