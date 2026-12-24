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

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_request_id')->constrained('domain_requests')->onDelete('restrict')->unique();
            $table->foreignId('customer_id')->constrained()->onDelete('restrict');
            $table->string('label', 63);
            $table->foreignId('domain_extension_id')->constrained()->onDelete('restrict');
            $table->dateTime('registered_at');
            $table->dateTime('expires_at');
            $table->string('registrar_name');
            $table->boolean('dns_active')->default(false);
            $table->dateTime('deleted_from_registry_at')->nullable();
            $table->foreignId('deleted_from_registry_by')->nullable()->constrained('users')->onDelete('restrict');
            $table->index(['label', 'domain_extension_id']);
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
