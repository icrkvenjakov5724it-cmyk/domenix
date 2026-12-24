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

        Schema::create('domain_requests', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['registration', 'renewal']);
            $table->enum('status', ['submitted', 'ready', 'forwarded', 'registered', 'renewed', 'rejected', 'failed']);
            $table->foreignId('customer_id')->constrained()->onDelete('restrict');
            $table->foreignId('submitted_by')->constrained('users')->onDelete('restrict');
            $table->string('domain_label', 63)->nullable();
            $table->foreignId('domain_extension_id')->nullable()->constrained()->onDelete('restrict');
            $table->unsignedBigInteger('domain_id')->nullable()->index();
            $table->unsignedTinyInteger('years');
            $table->text('rejection_reason')->nullable();
            $table->text('failure_reason')->nullable();
            $table->dateTime('submitted_at');
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('domain_requests');
    }
};
