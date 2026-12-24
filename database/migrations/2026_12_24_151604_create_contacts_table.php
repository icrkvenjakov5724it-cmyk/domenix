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
        Schema::disableForeignKeyConstraints();

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('restrict');
            $table->enum('type', ['individual', 'company']);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('company_name')->nullable();
            $table->string('registration_number', 20)->nullable();
            $table->string('street');
            $table->string('city', 100);
            $table->string('postal_code', 20);
            $table->char('country', 2);
            $table->string('email');
            $table->string('phone', 30);
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('restrict');
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
