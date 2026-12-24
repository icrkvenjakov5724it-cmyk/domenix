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

        Schema::create('request_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_request_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['submitted', 'sent']);
            $table->json('payload');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['domain_request_id', 'kind']);
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_snapshots');
    }
};
