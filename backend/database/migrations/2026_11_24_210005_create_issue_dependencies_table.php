<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issue_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained('issues')->cascadeOnDelete();
            $table->foreignId('depends_on_issue_id')->constrained('issues')->cascadeOnDelete();
            $table->string('type', 20); // blocks, relates_to
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['issue_id', 'depends_on_issue_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_dependencies');
    }
};
