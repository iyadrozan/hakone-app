<?php

use App\Models\Property;
use App\Models\Unit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Property::class)
                ->constrained()
                ->cascadeOnDelete();
            $table->string('name', 50);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->enum('status', [
                Unit::STATUS_AVAILABLE,
                Unit::STATUS_OCCUPIED,
                Unit::STATUS_MAINTENANCE,
            ])->default(Unit::STATUS_AVAILABLE);
            $table->tinyInteger('floor')->nullable();
            $table->json('facilities')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
