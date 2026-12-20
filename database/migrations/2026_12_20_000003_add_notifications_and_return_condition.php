<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->string('return_condition', 20)->nullable();
            $table->string('return_note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('borrowing_records', fn (Blueprint $table) => $table->dropColumn(['return_condition', 'return_note']));
        Schema::dropIfExists('notifications');
    }
};
