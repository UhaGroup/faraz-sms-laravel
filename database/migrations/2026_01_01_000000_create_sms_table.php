<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('faraz_sms.database.table', 'sms');
        $usersTable = config('faraz_sms.database.users_table', 'users');
        $connection = config('faraz_sms.database.connection');

        Schema::connection($connection)->create($tableName, function (Blueprint $table) use ($usersTable): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained($usersTable)->nullOnDelete();
            $table->foreignId('user_target_id')->nullable()->constrained($usersTable)->nullOnDelete();
            $table->text('phone')->nullable();
            $table->string('phone_hash', 64)->nullable()->index();
            $table->text('recipients')->nullable();
            $table->string('type', 32)->index();
            $table->string('status', 32)->default('pending')->index();
            $table->string('line_number', 32)->nullable();
            $table->string('pattern_id', 100)->nullable()->index();
            $table->string('pattern_code', 100)->nullable();
            $table->text('message')->nullable();
            $table->json('attributes')->nullable();
            $table->unsignedBigInteger('send_request_id')->nullable()->index();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->string('delivery_status', 64)->nullable()->index();
            $table->string('delivery_check_reason', 64)->nullable();
            $table->json('warnings')->nullable();
            $table->json('response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $tableName = config('faraz_sms.database.table', 'sms');
        $connection = config('faraz_sms.database.connection');

        Schema::connection($connection)->dropIfExists($tableName);
    }
};
