<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@udd-ejeep.site'], // unique key
            [
                'fname'             => 'System',
                'mname'             => null,
                'lname'             => 'Administrator',
                'email_verified_at' => now(),
                'password'          => Hash::make('12345678'), // hashed!
                'contact_number'    => null,
                'gender'            => 'Male', // or 'Male' / 'Female'
                'role'              => 'Admin',
                'tag_id'            => null,
                'address'           => null,
                'city'              => null,
                'province'          => null,
                'photo'             => null,
                'remember_token'    => Str::random(10),
                'created_at'        => Carbon::now(),
                'updated_at'        => Carbon::now(),
            ]
        );
    }
}
