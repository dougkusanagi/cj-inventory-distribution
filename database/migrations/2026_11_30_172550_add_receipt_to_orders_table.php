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
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('received_at')->nullable()->after('completed_at');
            $table->foreignId('received_by')->nullable()->after('received_at')->constrained('users')->nullOnDelete();
            $table->text('receipt_note')->nullable()->after('received_by');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->boolean('missing_at_receipt')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('missing_at_receipt');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn(['received_at', 'receipt_note']);
        });
    }
};
