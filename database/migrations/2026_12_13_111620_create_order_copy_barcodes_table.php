
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_copy_barcodes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_barcode_id')
                ->constrained('order_barcodes')
                ->restrictOnDelete();

            $table->foreignId('order_item_copy_id')
                ->unique()
                ->constrained('order_item_copies')
                ->restrictOnDelete();

            $table->text('token');
            $table->char('token_hash', 64)->unique();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['order_barcode_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_copy_barcodes');
    }
};
