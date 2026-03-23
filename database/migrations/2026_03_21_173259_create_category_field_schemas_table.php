<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('category_field_schemas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('credential_categories')->onDelete('cascade');
            $table->string('field_key');
            $table->string('label');
            $table->string('input_type');
            $table->boolean('is_required')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_field_schemas');
    }
};
