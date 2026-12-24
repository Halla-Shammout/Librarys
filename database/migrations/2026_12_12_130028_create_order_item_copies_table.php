
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_copies', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('library_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('book_copy_id');

            $table->enum('status', [
                'reserved',
                'borrowed',
                'returned',
                'lost',
            ])->default('reserved');

            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('borrowed_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('lost_at')->nullable();

            $table->enum('return_condition', [
                'good',
                'damaged',
            ])->nullable();

            $table->decimal('deposit_amount_snapshot', 10, 2);

            $table->enum('deposit_status', [
                'unpaid',
                'held',
                'refunded',
                'retained',
            ])->default('unpaid');

            $table->timestamp('deposit_refunded_at')->nullable();
            $table->foreignId('deposit_refunded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->decimal('late_fee_amount', 10, 2)->default(0);

            $table->enum('late_fee_status', [
                'not_applicable',
                'unpaid',
                'paid',
            ])->default('not_applicable');

            $table->timestamp('late_fee_paid_at')->nullable();
            $table->foreignId('late_fee_confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['order_item_id', 'book_copy_id']);

            $table->foreign(['order_item_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('order_items')
                ->cascadeOnDelete();

            $table->foreign('book_copy_id')
                ->references('id')
                ->on('book_copies')
                ->restrictOnDelete();

            $table->index(['book_copy_id', 'status']);
            $table->index(['late_fee_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_copies');
    }
};
