
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('book_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('library_id');

            $table->string('barcode', 100)->unique();

            $table->enum('status', [
                'available',
                'reserved',
                'borrowed',
                'damaged',
                'lost',
            ])->default('available');

            $table->date('acquired_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['branch_id', 'status']);

            $table->foreign(['book_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('books')
                ->cascadeOnDelete();

            $table->foreign(['branch_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('branches')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
