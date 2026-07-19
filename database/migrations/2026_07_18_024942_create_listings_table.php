*<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity_available', 12, 2);
            $table->string('unit')->default('kg');
            $table->decimal('price_per_unit', 12, 2);
            $table->text('description')->nullable();
            $table->json('images')->nullable();
            $table->date('harvest_date')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('status', ['active', 'sold_out', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['product_id', 'region_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};