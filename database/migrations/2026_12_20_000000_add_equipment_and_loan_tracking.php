<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->increments('equipment_id');
            $table->string('name', 150)->unique();
            $table->string('category', 60);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 120)->nullable();
        });

        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'Approved', 'Rejected', 'Collected', 'Returned'])->default('Pending')->change();
        });

        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->unsignedInteger('equipment_id')->nullable();
            $table->string('admin_remark', 500)->nullable();
            $table->unsignedInteger('processed_by')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->dateTime('collected_at')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->timestamps();
            $table->foreign('equipment_id')->references('equipment_id')->on('equipment');
            $table->foreign('processed_by')->references('user_id')->on('users');
            $table->index(['equipment_id', 'status']);
        });

        // Rekod lama hanya menyimpan nama. Cipta peralatan (1 unit) bagi setiap nama dan pautkan.
        foreach (DB::table('borrowing_records')->distinct()->pluck('equipment_name') as $original) {
            $name = trim($original);
            $id = DB::table('equipment')->where('name', $name)->value('equipment_id')
                ?? DB::table('equipment')->insertGetId([
                    'name' => $name,
                    'category' => 'Uncategorised',
                    'quantity' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'equipment_id');
            DB::table('borrowing_records')->where('equipment_name', $original)->update(['equipment_id' => $id]);
        }
    }

    public function down(): void
    {
        // Status baharu tidak wujud dalam struktur lama.
        DB::table('borrowing_records')->whereIn('status', ['Collected', 'Returned'])->update(['status' => 'Approved']);

        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->dropForeign(['equipment_id']);
            $table->dropForeign(['processed_by']);
            $table->dropIndex(['equipment_id', 'status']);
        });
        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->dropColumn(['equipment_id', 'admin_remark', 'processed_by', 'processed_at', 'collected_at', 'returned_at', 'created_at', 'updated_at']);
        });
        Schema::table('borrowing_records', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending')->change();
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('name'));
        Schema::dropIfExists('equipment');
    }
};
