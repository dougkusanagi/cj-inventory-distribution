<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('whatsapp', 13)->nullable()->unique();
            $table->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('store_invite_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'store')->exists()) {
            throw new RuntimeException('Remova as contas de loja antes de reverter a migração.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('store_id');
            $table->dropUnique(['whatsapp']);
            $table->dropColumn(['whatsapp', 'store_invite_hash']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
