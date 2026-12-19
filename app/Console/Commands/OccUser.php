<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates or updates the single OCC account (no registration in the UI).
 * Safe to re-run: it always edits the existing account instead of adding one.
 */
class OccUser extends Command
{
    protected $signature = 'occ:user
        {--email= : Adresse e-mail du compte}
        {--if-missing : Ne fait rien si le compte existe déjà (utilisé par install.sh)}';

    protected $description = 'Crée le compte unique OCC ou modifie son e-mail / mot de passe';

    public function handle(): int
    {
        $user = User::query()->oldest('id')->first();

        if ($user && $this->option('if-missing')) {
            return self::SUCCESS;
        }

        if ($user) {
            $this->components->info("Compte existant : {$user->email}");
        }

        $email = $this->option('email') ?: text('E-mail', default: $user->email ?? '', required: true);

        $changePassword = ! $user || confirm('Changer le mot de passe ?', default: true);

        $data = ['email' => trim($email)];
        $rules = ['email' => ['required', 'email', 'max:255']];

        if ($changePassword) {
            $data['password'] = password('Mot de passe', required: true);
            $data['password_confirmation'] = password('Confirmation du mot de passe', required: true);
            $rules['password'] = ['required', 'confirmed', Password::defaults()];
        }

        $validator = Validator::make($data, $rules, attributes: ['email' => 'e-mail', 'password' => 'mot de passe']);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user ??= new User(['name' => 'Administrateur']);
        $user->email = $data['email'];

        if ($changePassword) {
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
        }

        $created = ! $user->exists;
        $user->save();

        if ($changePassword && ! $created) {
            $this->logoutEverywhere($user);
        }

        $this->components->info($created ? 'Compte créé.' : 'Compte mis à jour.');

        return self::SUCCESS;
    }

    /** Drops stored sessions (remember token is already rotated) so a reset kicks out every device. */
    private function logoutEverywhere(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }
    }
}
