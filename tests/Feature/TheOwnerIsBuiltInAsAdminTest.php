<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SystemOwnerSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The owner's address is in the code as System Admin, so a fresh server
 * knows who runs it without anybody registering or editing the database.
 */
class TheOwnerIsBuiltInAsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, UserSeeder::class]);
    }

    private function owner(): ?User
    {
        return User::where('email', SystemOwnerSeeder::EMAIL)->first();
    }

    private function signInWithGoogle(string $email)
    {
        $google = new \Laravel\Socialite\Two\User();
        $google->map(['id' => 'google-owner', 'name' => 'Christian Rey Baydal', 'email' => $email]);

        $provider = \Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andReturn($google);
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        return $this->get('/auth/google/callback');
    }

    public function test_the_seeder_creates_the_owner_as_system_admin(): void
    {
        $this->seed(SystemOwnerSeeder::class);

        $this->assertSame('System Admin', $this->owner()->role->name);
        $this->assertSame('approved', $this->owner()->status);
    }

    public function test_an_owner_who_signed_up_as_a_student_is_made_admin(): void
    {
        User::create([
            'name' => 'Christian Rey Baydal',
            'email' => SystemOwnerSeeder::EMAIL,
            'password' => bcrypt('x'),
            'role_id' => Role::where('name', 'Student')->value('id'),
            'status' => 'approved',
        ]);

        $this->seed(SystemOwnerSeeder::class);

        $this->assertSame('System Admin', $this->owner()->fresh()->role->name);
        $this->assertSame(1, User::where('email', SystemOwnerSeeder::EMAIL)->count());
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        $this->seed(SystemOwnerSeeder::class);
        $this->seed(SystemOwnerSeeder::class);

        $this->assertSame(1, User::where('email', SystemOwnerSeeder::EMAIL)->count());
        $this->assertSame('System Admin', $this->owner()->role->name);
    }

    /** No registration: the first Google sign-in finds the account and keeps the role. */
    public function test_the_first_google_sign_in_lands_as_admin(): void
    {
        $this->seed(SystemOwnerSeeder::class);

        $this->signInWithGoogle(SystemOwnerSeeder::EMAIL);

        $this->assertAuthenticatedAs($this->owner()->fresh());
        $this->assertSame('System Admin', $this->owner()->fresh()->role->name);

        // Like every new account, the owner accepts the data privacy policy
        // once; after that the administrator's dashboard opens.
        $this->get('/dashboard')->assertRedirect('/policy');
        $this->post('/policy/accept');
        $this->get('/dashboard')->assertOk();
    }

    /** The administrator never appears among the demo sign-in accounts. */
    public function test_the_owner_is_never_a_demo_account(): void
    {
        $this->seed(SystemOwnerSeeder::class);

        $this->assertFalse((bool) $this->owner()->demo_signin);
    }
}
