<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('roadmap_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('items')->cascadeOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->date('due_date')->nullable();
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('estimate_minutes')->nullable();
            $table->timestamp('done_at')->nullable()->index();
            $table->timestamps();

            $table->index(['roadmap_id', 'parent_id', 'sort']);
            $table->index(['parent_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
