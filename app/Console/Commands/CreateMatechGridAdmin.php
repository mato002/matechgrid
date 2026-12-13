<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateMatechGridAdmin extends Command
{
    protected $signature = 'matechgrid:admin:create';
    protected $description = 'Create or promote a MatechGrid administrator account';

    public function handle(): int
    {
        $name = $this->ask('Administrator name');
        $email = strtolower((string) $this->ask('Administrator email'));
        $password = $this->secret('Choose a password (minimum 12 characters)');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 12) {
            $this->error('Enter a valid email address and a password of at least 12 characters.');
            return self::FAILURE;
        }
        $user = User::firstOrNew(['email'=>$email]);
        $user->name = $name;
        $user->password = Hash::make($password);
        $user->role = 'super_admin';
        $user->save();
        ActivityLog::create(['user_id'=>$user->id,'action'=>'user.initial_admin_created','subject_type'=>User::class,'subject_id'=>$user->id,'details'=>['role'=>'super_admin']]);
        $this->info('Administrator account is ready.');
        return self::SUCCESS;
    }
}
