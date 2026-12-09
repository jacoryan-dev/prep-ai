<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('prepai:admin {email} {--name=Administração} {--password=}', function (string $email) {
    $password = $this->option('password') ?: $this->secret('Senha do administrador');
    $validator = Validator::make(
        ['email' => $email, 'name' => $this->option('name'), 'password' => $password],
        ['email' => ['required', 'email', 'max:255'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', Password::min(8)->letters()->mixedCase()->numbers()->symbols()]],
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    if (Validator::make(['password' => $password], ['password' => [Password::min(8)->uncompromised()]])->fails()) {
        $this->warn('Atenção: essa senha aparece em vazamentos de dados conhecidos. Troque-a assim que possível.');
    }

    $user = User::firstOrNew(['email' => strtolower($email)]);
    $created = ! $user->exists;
    $user->forceFill([
        'name' => $user->name ?: $this->option('name'),
        'password' => $password,
        'role' => 'admin',
    ])->save();

    $this->info(($created ? 'Administrador criado: ' : 'Conta promovida a administrador e senha atualizada: ').$user->email);

    return 0;
})->purpose('Cria uma conta de administração ou promove uma conta existente');
