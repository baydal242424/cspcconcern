<?php

namespace Tests\Feature\Modules;

use App\Models\Concern;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Shared set-up for the five module suites (Chapter 4, Table 9).
 *
 * Each suite tests one module the way its users meet it: what each role can
 * do there, and what it cannot.
 */
abstract class ModuleTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, UserSeeder::class]);
        Storage::fake('local');
    }

    protected function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function student(): User
    {
        return $this->user('student@my.cspc.edu.ph');
    }

    protected function otherStudent(): User
    {
        return $this->user('student2@my.cspc.edu.ph');
    }

    protected function counselor(): User
    {
        return $this->user('counselor@cspc.edu.ph');
    }

    protected function staff(): User
    {
        return $this->user('staff@cspc.edu.ph');
    }

    protected function admin(): User
    {
        return $this->user('admin@cspc.edu.ph');
    }

    /** A concern already on somebody's desk, filed by the test student. */
    protected function concernAssignedTo(User $handler, string $category = 'Personal', string $status = 'submitted'): Concern
    {
        return Concern::create([
            'user_id' => $this->student()->id,
            'category' => $category,
            'department' => 'College of Computer Studies',
            'description' => 'A concern written for the module tests, long enough to be valid.',
            'urgency' => 'Low',
            'status' => $status,
            'is_anonymous' => false,
            'assigned_to' => $handler->id,
        ]);
    }

    /** What the form sends when a student files a Mental Health concern. */
    protected function mentalHealthForm(array $overrides = []): array
    {
        return array_merge([
            'category' => 'Mental Health',
            'subcategory' => 'Stress',
            'description' => 'I have been feeling anxious every day before our final defense.',
            'is_anonymous' => 0,
        ], $overrides);
    }

    /** The notes every handler update carries. */
    protected function notes(array $overrides = []): array
    {
        return array_merge([
            'investigation_notes' => 'Talked with the student and checked the records.',
            'resolution_notes' => 'Recorded what is being done about it.',
            'urgency' => 'Low',
        ], $overrides);
    }
}
