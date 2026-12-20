<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('user_id');
            $table->string('matric_staff_no', 50)->unique();
            $table->string('password_hash');
            $table->enum('role', ['Student', 'Administrator']);
        });
        Schema::create('borrowing_records', function (Blueprint $table) {
            $table->increments('record_id');
            $table->unsignedInteger('user_id');
            $table->string('equipment_name', 150);
            $table->date('borrow_date');
            $table->date('expected_return_date');
            $table->text('purpose');
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending');
            $table->foreign('user_id')->references('user_id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrowing_records');
        Schema::dropIfExists('users');
    }
};
