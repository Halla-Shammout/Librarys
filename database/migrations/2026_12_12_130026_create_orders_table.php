
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('library_id');
            $table->unsignedBigInteger('branch_id');
            $table->foreignId('borrower_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('status', [
                'pending',
                'preparing',
                'ready_for_pickup',
                'received',
                'partially_returned',
                'completed',
                'rejected',
                'cancelled',
            ])->default('pending');

            $table->decimal('late_fee_per_day_snapshot', 10, 2);

            $table->enum('payment_status', [
                'unpaid',
                'paid',
            ])->default('unpaid');

            $table->timestamp('payment_confirmed_at')->nullable();
            $table->foreignId('payment_confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('ready_for_pickup_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['id', 'library_id']);

            $table->foreign(['branch_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('branches')
                ->restrictOnDelete();

            $table->index(['borrower_id', 'status']);
            $table->index(['branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
