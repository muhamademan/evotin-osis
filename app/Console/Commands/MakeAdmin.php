<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class MakeAdmin extends Command
{
    protected $signature = 'osis:admin {--name=} {--email=} {--password= : Hanya untuk otomasi; sebaiknya kosongkan agar ditanya secara tersembunyi}';

    protected $description = 'Buat atau perbarui akun admin panitia pemilihan';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Nama admin', required: true);
        $email = $this->option('email') ?: text('Email admin', required: true);
        $pass = $this->option('password') ?: password('Password (min. 12 karakter, huruf besar/kecil, angka, simbol)', required: true);

        $v = Validator::make(compact('name', 'email', 'pass'), [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'pass' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()->uncompromised()],
        ]);

        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => strtolower($email)]);
        $user->name = $name;
        $user->password = $pass;
        $user->is_admin = true;
        $user->save();

        $this->info("Admin {$user->email} siap digunakan.");

        return self::SUCCESS;
    }
}
