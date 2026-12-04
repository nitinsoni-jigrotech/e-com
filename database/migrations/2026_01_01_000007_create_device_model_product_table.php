<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_model_product', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('device_model_id')->constrained('device_models')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('part_code', 100)->nullable();
            $table->timestamps();

            $table->unique(['device_model_id', 'product_id']);
            $table->index('part_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_model_product');
    }
};
