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

        Schema::create('request_party_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_request_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['registrant', 'admin', 'tech', 'billing']);
            $table->foreignId('request_party_id')->constrained()->cascadeOnDelete();
            $table->unique(['domain_request_id', 'role']);
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_party_roles');
    }
};
