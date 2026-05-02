<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('billing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_products', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 32)->default('server');
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_prices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('product_id')->constrained('billing_products')->cascadeOnDelete();
            $table->string('currency', 8);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('setup_fee')->default(0);
            $table->string('interval_unit', 16)->nullable();
            $table->unsignedInteger('interval_count')->nullable();
            $table->unsignedInteger('trial_days')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('billing_product_server_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained('billing_products')->cascadeOnDelete();
            $table->json('template');
            $table->timestamps();
        });

        Schema::create('billing_wallets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('user_id');
            $table->string('currency', 8);
            $table->bigInteger('balance')->default(0);
            $table->bigInteger('locked_balance')->default(0);
            $table->timestamps();
            $table->unique('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('invoice_number')->unique();
            $table->unsignedInteger('user_id');
            $table->string('currency', 8);
            $table->string('status', 32)->default('open');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('tax_total')->default(0);
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->unsignedBigInteger('amount_due')->default(0);
            $table->timestamp('issued_at');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('billing_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('billing_invoices')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('billing_products')->nullOnDelete();
            $table->string('description');
            $table->unsignedBigInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('tax_total')->default(0);
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('total');
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('invoice_id')->nullable()->constrained('billing_invoices')->nullOnDelete();
            $table->unsignedInteger('user_id');
            $table->string('type', 32);
            $table->string('status', 32);
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_reference')->nullable()->index();
            $table->string('currency', 8);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('fee_amount')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('billing_wallet_ledger', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('wallet_id')->constrained('billing_wallets')->cascadeOnDelete();
            $table->unsignedInteger('user_id');
            $table->foreignId('invoice_id')->nullable()->constrained('billing_invoices')->nullOnDelete();
            $table->string('type', 32);
            $table->bigInteger('amount');
            $table->bigInteger('balance_before');
            $table->bigInteger('balance_after');
            $table->string('description')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('billing_services', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('user_id');
            $table->foreignId('product_id')->constrained('billing_products')->cascadeOnDelete();
            $table->foreignId('price_id')->nullable()->constrained('billing_prices')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('billing_invoices')->nullOnDelete();
            $table->unsignedInteger('server_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('next_due_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('billing_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('driver', 64)->unique();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('is_test_mode')->default(true);
            $table->json('config')->nullable();
            $table->json('capabilities')->nullable();
            $table->timestamp('last_webhook_at')->nullable();
            $table->string('last_webhook_status', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('billing_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 64);
            $table->string('event_id')->index();
            $table->string('event_type')->nullable();
            $table->string('status', 32)->default('received');
            $table->json('headers')->nullable();
            $table->longText('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'event_id']);
        });

        Schema::create('billing_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('actor_id')->nullable();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('reason')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_audit_logs');
        Schema::dropIfExists('billing_webhook_events');
        Schema::dropIfExists('billing_gateways');
        Schema::dropIfExists('billing_services');
        Schema::dropIfExists('billing_wallet_ledger');
        Schema::dropIfExists('billing_transactions');
        Schema::dropIfExists('billing_invoice_items');
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('billing_wallets');
        Schema::dropIfExists('billing_product_server_templates');
        Schema::dropIfExists('billing_prices');
        Schema::dropIfExists('billing_products');
        Schema::dropIfExists('billing_settings');
    }
};
