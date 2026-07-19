<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('price_per_unit', 12, 2);
            $table->string('unit')->default('kg');
            $table->date('recorded_date');
            $table->enum('source', ['marche_officiel', 'transaction', 'estimation'])->default('marche_officiel');
            $table->timestamps();

            $table->index(['product_id', 'region_id', 'recorded_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_histories');
    }
};