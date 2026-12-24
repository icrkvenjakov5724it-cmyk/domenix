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

        Schema::create('request_name_servers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_request_id')->constrained()->cascadeOnDelete();
            $table->string('hostname', 253);
            $table->unsignedTinyInteger('position');
            $table->unique(['domain_request_id', 'hostname']);
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_name_servers');
    }
};
