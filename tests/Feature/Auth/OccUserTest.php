<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OccUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_account(): void
    {
        $this->artisan('occ:user')
            ->expectsQuestion('E-mail', 'admin@example.com')
            ->expectsQuestion('Mot de passe', 'secret-pass')
            ->expectsQuestion('Confirmation du mot de passe', 'secret-pass')
            ->expectsOutputToContain('Compte créé.')
            ->assertSuccessful();

        $user = User::sole();
        $this->assertSame('admin@example.com', $user->email);
        $this->assertTrue(Hash::check('secret-pass', $user->password));
    }

    public function test_it_updates_the_existing_account_instead_of_adding_one(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        DB::table('sessions')->insert([
            'id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);
        config(['session.driver' => 'database']);
        $oldToken = $user->remember_token;

        $this->artisan('occ:user', ['--email' => 'new@example.com'])
            ->expectsOutputToContain('Compte existant : old@example.com')
            ->expectsConfirmation('Changer le mot de passe ?', 'yes')
            ->expectsQuestion('Mot de passe', 'new-secret')
            ->expectsQuestion('Confirmation du mot de passe', 'new-secret')
            ->expectsOutputToContain('Compte mis à jour.')
            ->assertSuccessful();

        $user = User::sole();
        $this->assertSame('new@example.com', $user->email);
        $this->assertTrue(Hash::check('new-secret', $user->password));
        $this->assertNotSame($oldToken, $user->remember_token);
        $this->assertSame(0, DB::table('sessions')->count());
    }

    public function test_it_can_change_only_the_email(): void
    {
        User::factory()->create(['email' => 'old@example.com']);

        $this->artisan('occ:user')
            ->expectsQuestion('E-mail', 'other@example.com')
            ->expectsConfirmation('Changer le mot de passe ?', 'no')
            ->assertSuccessful();

        $user = User::sole();
        $this->assertSame('other@example.com', $user->email);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_it_rejects_invalid_input(): void
    {
        $this->artisan('occ:user', ['--email' => 'not-an-email'])
            ->expectsQuestion('Mot de passe', 'short')
            ->expectsQuestion('Confirmation du mot de passe', 'other')
            ->expectsOutputToContain('e-mail')
            ->expectsOutputToContain('mot de passe')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_if_missing_does_nothing_when_the_account_exists(): void
    {
        User::factory()->create(['email' => 'admin@example.com']);

        $this->artisan('occ:user', ['--if-missing' => true])
            ->doesntExpectOutputToContain('Compte existant')
            ->assertSuccessful();

        $this->assertSame('admin@example.com', User::sole()->email);
    }

    public function test_if_missing_creates_the_account_when_there_is_none(): void
    {
        $this->artisan('occ:user', ['--if-missing' => true])
            ->expectsQuestion('E-mail', 'admin@example.com')
            ->expectsQuestion('Mot de passe', 'secret-pass')
            ->expectsQuestion('Confirmation du mot de passe', 'secret-pass')
            ->expectsOutputToContain('Compte créé.')
            ->assertSuccessful();
    }
}
