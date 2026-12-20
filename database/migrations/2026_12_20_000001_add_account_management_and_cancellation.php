<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
        });
        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'Approved', 'Rejected', 'Collected', 'Returned', 'Cancelled'])->default('Pending')->change();
        });
        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->unsignedInteger('cancelled_by')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreign('cancelled_by')->references('user_id')->on('users');
        });
    }

    public function down(): void
    {
        // Status Cancelled tidak wujud dalam struktur lama.
        DB::table('borrowing_records')->where('status', 'Cancelled')->update(['status' => 'Rejected']);

        Schema::table('borrowing_records', fn (Blueprint $table) => $table->dropForeign(['cancelled_by']));
        Schema::table('borrowing_records', fn (Blueprint $table) => $table->dropColumn(['cancelled_by', 'cancelled_at']));
        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'Approved', 'Rejected', 'Collected', 'Returned'])->default('Pending')->change();
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_active', 'must_change_password']));
    }
};
