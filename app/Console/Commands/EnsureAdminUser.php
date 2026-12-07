<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EnsureAdminUser extends Command
{
    protected $signature = 'focus:ensure-admin
                            {--reset : Restablece la contraseña del administrador existente}';

    protected $description = 'Crea el usuario administrador desde ADMIN_EMAIL/ADMIN_PASSWORD si no existe';

    public function handle(): int
    {
        $email = trim((string) config('focus.admin.email'));

        if ($email === '') {
            $this->components->warn('ADMIN_EMAIL no está definido; no se crea el usuario administrador.');

            return self::SUCCESS;
        }

        $user = User::query()->where('email', $email)->first();
        $reset = (bool) $this->option('reset');

        if ($user !== null && ! $reset) {
            $this->components->info("El usuario administrador {$email} ya existe.");

            return self::SUCCESS;
        }

        $password = (string) config('focus.admin.password');
        $generated = false;

        if ($password === '') {
            $password = Str::password(20, symbols: false);
            $generated = true;
        }

        $attributes = [
            'name' => (string) config('focus.admin.name', 'Admin'),
            'password' => Hash::make($password),
        ];

        if ($user !== null) {
            $user->update($attributes);
            $this->components->info("Contraseña restablecida para {$email}.");
        } else {
            User::query()->create($attributes + ['email' => $email]);
            $this->components->info("Usuario administrador creado: {$email}");
        }

        if ($generated) {
            $this->components->warn("Contraseña generada (guárdala ahora): {$password}");
        } else {
            $this->components->info('Contraseña tomada de ADMIN_PASSWORD.');
        }

        return self::SUCCESS;
    }
}
