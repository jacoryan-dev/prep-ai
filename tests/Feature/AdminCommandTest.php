<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_account()
    {
        $this->artisan('prepai:admin', ['email' => 'Admin@PrepAI.test', '--password' => '@Teste123'])->assertSuccessful();

        $user = User::where('email', 'admin@prepai.test')->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('@Teste123', $user->password));
    }

    public function test_it_promotes_an_existing_account_and_resets_its_password()
    {
        $user = User::factory()->create(['email' => 'admin@prepai.test']);

        $this->artisan('prepai:admin', ['email' => 'admin@prepai.test', '--password' => '@Teste123'])->assertSuccessful();

        $this->assertSame('admin', $user->fresh()->role);
        $this->assertTrue(Hash::check('@Teste123', $user->fresh()->password));
        $this->assertSame(1, User::count());
    }

    public function test_it_rejects_a_weak_password()
    {
        $this->artisan('prepai:admin', ['email' => 'admin@prepai.test', '--password' => 'fraca'])->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_catalog_seeder_runs_outside_local_without_demo_accounts()
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertGreaterThan(0, Question::where('active', true)->count());
    }
}
