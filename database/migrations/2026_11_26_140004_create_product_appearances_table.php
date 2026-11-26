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
        Schema::create('product_appearances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_color_id')->constrained()->restrictOnDelete();
            $table->foreignId('wash_type_id')->constrained()->restrictOnDelete();
            $table->string('code', 3)->unique();
            $table->boolean('is_active')->default(true);
            $table->unique(['product_color_id', 'wash_type_id']);
            $table->index('wash_type_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_appearances');
    }
};
