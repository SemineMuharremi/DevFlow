<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_issue_id')->nullable()->constrained('issues')->nullOnDelete();
            $table->integer('number');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('type', 20); // task, bug, story, epic
            $table->foreignId('status_id')->constrained('issue_statuses')->restrictOnDelete();
            $table->foreignId('priority_id')->nullable()->constrained('issue_priorities')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->smallInteger('estimate_points')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'number']);
            $table->index('organization_id');
            $table->index(['project_id', 'status_id']);
            $table->index('assignee_id');
            $table->index('parent_issue_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
