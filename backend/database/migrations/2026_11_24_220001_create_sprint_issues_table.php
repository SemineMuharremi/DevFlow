<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sprint_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sprint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->timestamp('added_at');
            $table->timestamp('removed_at')->nullable();

            $table->index(['sprint_id', 'issue_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sprint_issues');
    }
};
