<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'matric_staff_no' => fake()->unique()->bothify('STUDENT########'),
            'password_hash' => Hash::make('Student@123'),
            'role' => 'Student',
        ];
    }
}
