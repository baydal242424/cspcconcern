<?php

namespace Tests\Feature\Modules;

use App\Models\Concern;
use Illuminate\Http\UploadedFile;

/** PHPUnit testing for the Concern Submission Module. */
class ConcernSubmissionModuleTest extends ModuleTestCase
{
    public function test_student_can_open_the_submit_concern_form(): void
    {
        $this->actingAs($this->student())->get('/concerns/create')->assertOk();
    }

    public function test_student_can_submit_a_concern(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm())->assertRedirect();

        $this->assertDatabaseHas('concerns', [
            'user_id' => $this->student()->id,
            'category' => 'Mental Health',
            'status' => 'submitted',
        ]);
    }

    public function test_student_can_attach_supporting_evidence(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm([
            'attachments' => [UploadedFile::fake()->create('screenshot.png', 50, 'image/png')],
        ]))->assertRedirect();

        $concern = Concern::where('user_id', $this->student()->id)->firstOrFail();
        $this->assertSame(1, $concern->attachments()->count());
    }

    public function test_student_cannot_submit_without_a_category(): void
    {
        $this->actingAs($this->student())
            ->post('/concerns', $this->mentalHealthForm(['category' => '']))
            ->assertSessionHasErrors('category');

        $this->assertSame(0, Concern::count());
    }

    public function test_student_cannot_submit_without_a_description(): void
    {
        $this->actingAs($this->student())
            ->post('/concerns', $this->mentalHealthForm(['description' => '']))
            ->assertSessionHasErrors('description');

        $this->assertSame(0, Concern::count());
    }

    public function test_system_assigns_the_concern_to_the_right_office(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm());

        $this->assertSame($this->counselor()->id, Concern::firstOrFail()->assigned_to);
    }

    public function test_system_sets_the_urgency_from_the_category(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm());

        $this->assertSame('Medium', Concern::firstOrFail()->urgency);
    }

    public function test_the_same_concern_cannot_be_filed_twice(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm());
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm());

        $this->assertSame(1, Concern::count());
    }

    public function test_guest_cannot_submit_a_concern(): void
    {
        $this->post('/concerns', $this->mentalHealthForm())->assertRedirect('/login');

        $this->assertSame(0, Concern::count());
    }
}
