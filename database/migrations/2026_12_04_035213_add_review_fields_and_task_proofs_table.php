<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedInteger('xp_reward')->nullable()->default(null)->change();
            $table->text('submission_note')->nullable()->after('xp_reward');
            $table->dateTime('submitted_at')->nullable()->after('submission_note');
            $table->foreignId('reviewed_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('review_notes')->nullable()->after('reviewed_at');

            $table->index(['status', 'submitted_at'], 'idx_tasks_status_submitted');
        });

        Schema::create('task_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();

            $table->index(['task_id', 'created_at'], 'idx_task_proofs_task_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_proofs');

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('idx_tasks_status_submitted');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn([
                'submission_note',
                'submitted_at',
                'reviewed_at',
                'review_notes',
            ]);
            $table->unsignedInteger('xp_reward')->default(20)->nullable(false)->change();
        });
    }
};
