<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        foreach ([['student01','Student@123','Student'],['student02','Student@123','Student'],['admin01','Admin@123','Administrator']] as [$name,$password,$role]) {
            User::firstOrCreate(['matric_staff_no'=>$name],['password_hash'=>Hash::make($password),'role'=>$role]);
        }
    }
}
