
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('master_days_off')) {
            Schema::create('master_days_off', function (Blueprint $table) {
                $table->id();

                $table->foreignId('master_id')
                    ->constrained('users')
                    ->cascadeOnDelete();

                $table->date('date');
                $table->boolean('is_all_day')->default(true);
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();

                $table->timestamps();

                $table->unique(['master_id', 'date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_days_off');
    }
};
