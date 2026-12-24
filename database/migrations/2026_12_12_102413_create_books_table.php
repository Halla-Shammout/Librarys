
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->string('isbn', 20)->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('cover_image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['library_id', 'isbn']);
            $table->unique(['id', 'library_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
