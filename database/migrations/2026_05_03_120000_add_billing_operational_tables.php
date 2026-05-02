<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('billing_service_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('billing_services')->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('status', 32)->default('pending');
            $table->json('from_snapshot')->nullable();
            $table->json('to_snapshot')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_gateway_customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('gateway', 64);
            $table->string('gateway_customer_id', 191);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['gateway', 'gateway_customer_id']);
            $table->unique(['user_id', 'gateway']);
        });

        Schema::create('billing_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->foreignId('gateway_customer_id')->nullable()->constrained('billing_gateway_customers')->nullOnDelete();
            $table->string('gateway', 64);
            $table->string('gateway_method_id', 191);
            $table->string('brand', 64)->nullable();
            $table->string('last4', 8)->nullable();
            $table->string('expiry_month', 2)->nullable();
            $table->string('expiry_year', 4)->nullable();
            $table->boolean('is_default')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['gateway', 'gateway_method_id']);
        });

        Schema::create('billing_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->unique();
            $table->string('company_name')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('billing_email')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postcode')->nullable();
            $table->string('country', 2)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('billing_services', function (Blueprint $table) {
            $table->index('server_id');
            $table->index('status');
        });

        Schema::table('billing_transactions', function (Blueprint $table) {
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('billing_transactions', function (Blueprint $table) {
            $table->dropIndex(['type', 'status']);
        });

        Schema::table('billing_services', function (Blueprint $table) {
            $table->dropIndex(['server_id']);
            $table->dropIndex(['status']);
        });

        Schema::dropIfExists('billing_profiles');
        Schema::dropIfExists('billing_payment_methods');
        Schema::dropIfExists('billing_gateway_customers');
        Schema::dropIfExists('billing_service_changes');
    }
};