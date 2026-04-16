<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Models\Unit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Renter::class)
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignIdFor(Unit::class)
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignIdFor(Property::class)
                ->constrained()
                ->cascadeOnDelete();
            $table->string('invoice_number')->unique();
            $table->unsignedBigInteger('amount');
            $table->tinyInteger('month');
            $table->smallInteger('year');
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->enum('status', [
                Transaction::STATUS_PENDING,
                Transaction::STATUS_PAID,
                Transaction::STATUS_OVERDUE,
                Transaction::STATUS_CANCELLED,
            ])->default(Transaction::STATUS_PENDING);
            $table->string('payment_method')->nullable();
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->string('midtrans_transaction_id')->nullable();
            $table->text('midtrans_snap_token')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
