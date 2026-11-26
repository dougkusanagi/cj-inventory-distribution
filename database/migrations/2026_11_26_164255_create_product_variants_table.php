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
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('product_model_id')->nullable()->after('model')->constrained()->restrictOnDelete();
            $table->foreignId('product_color_id')->nullable()->after('wash_type_id')->constrained()->restrictOnDelete();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_appearance_id')->constrained()->restrictOnDelete();
            $table->string('size', 30);
            $table->string('sku', 10)->unique();
            $table->timestamps();
            $table->unique(['product_id', 'size']);
            $table->index('product_appearance_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_color_id');
            $table->dropConstrainedForeignId('product_model_id');
        });
    }
};
