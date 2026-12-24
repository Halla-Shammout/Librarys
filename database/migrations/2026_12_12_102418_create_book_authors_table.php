
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_authors', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('book_id');
            $table->unsignedBigInteger('author_id');
            $table->unsignedBigInteger('library_id');

            $table->timestamps();

            $table->unique(['book_id', 'author_id']);

            $table->foreign(['book_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('books')
                ->cascadeOnDelete();

            $table->foreign(['author_id', 'library_id'])
                ->references(['id', 'library_id'])
                ->on('authors')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_authors');
    }
};
