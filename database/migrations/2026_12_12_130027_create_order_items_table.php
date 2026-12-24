
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('library_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('book_id');

            $table->unsignedInteger('quantity');
            $table->unsignedInteger('borrow_days');

            $table->decimal(
                'borrowing_fee_per_book_snapshot',
                10,
                2
            );

            $table->decimal(
                'deposit_amount_per_copy_snapshot',
                10,
                2
            );

            $table->timestamps();

            $table->unique(['id', 'library_id']);
            $table->unique(['order_id', 'book_id']);

            $table->foreign(['order_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('orders')
                ->cascadeOnDelete();

            $table->foreign(['book_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('books')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
