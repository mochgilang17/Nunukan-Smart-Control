<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'kepala')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'operator')->update(['role' => 'anggota']);

        $operators = DB::table('users')->where('username', 'like', 'operator.%')->orderBy('id')->get();

        foreach ($operators as $user) {
            $username = 'anggota.'.substr($user->username, strlen('operator.'));
            $email = 'anggota.'.substr($user->email, strlen('operator.'));

            $usernameTaken = DB::table('users')
                ->where('username', $username)
                ->where('id', '!=', $user->id)
                ->exists();

            $emailTaken = DB::table('users')
                ->where('email', $email)
                ->where('id', '!=', $user->id)
                ->exists();

            DB::table('users')->where('id', $user->id)->update([
                'username' => $usernameTaken ? $user->username : $username,
                'email' => $emailTaken ? $user->email : $email,
            ]);
        }
    }

    public function down(): void
    {
        $members = DB::table('users')->where('username', 'like', 'anggota.%')->orderBy('id')->get();

        foreach ($members as $user) {
            $username = 'operator.'.substr($user->username, strlen('anggota.'));
            $email = 'operator.'.substr($user->email, strlen('anggota.'));

            $usernameTaken = DB::table('users')
                ->where('username', $username)
                ->where('id', '!=', $user->id)
                ->exists();

            $emailTaken = DB::table('users')
                ->where('email', $email)
                ->where('id', '!=', $user->id)
                ->exists();

            DB::table('users')->where('id', $user->id)->update([
                'username' => $usernameTaken ? $user->username : $username,
                'email' => $emailTaken ? $user->email : $email,
            ]);
        }

        DB::table('users')->where('role', 'admin')->update(['role' => 'super_admin']);
        DB::table('users')->where('role', 'anggota')->update(['role' => 'operator']);
    }
};
