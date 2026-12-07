<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roadmaps', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('color', 20)->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX roadmaps_single_active ON roadmaps (is_active) WHERE is_active = 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('roadmaps');
    }
};
