<?php

namespace Tests\Feature\Modules;

use Illuminate\Http\UploadedFile;

/** PHPUnit testing for the Review and Forwarding Module. */
class ReviewAndForwardingModuleTest extends ModuleTestCase
{
    public function test_assigned_staff_can_view_the_concern_details(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->counselor())->get("/concerns/{$concern->id}")
            ->assertOk()
            ->assertSee($concern->description);
    }

    public function test_assigned_staff_can_mark_a_concern_in_progress(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->counselor())->patch("/concerns/{$concern->id}", $this->notes(['status' => 'in_progress']));

        $this->assertSame('in_progress', $concern->fresh()->status);
    }

    public function test_assigned_staff_can_change_the_urgency(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->counselor())->patch("/concerns/{$concern->id}", $this->notes(['status' => 'in_progress', 'urgency' => 'High']));

        $this->assertSame('High', $concern->fresh()->urgency);
    }

    public function test_assigned_staff_can_resolve_a_concern_with_notes(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->counselor())->patch("/concerns/{$concern->id}", $this->notes([
            'status' => 'resolved',
            'resolution_attachments' => [UploadedFile::fake()->create('proof.jpg', 50, 'image/jpeg')],
        ]));

        $this->assertSame('resolved', $concern->fresh()->status);
    }

    public function test_assigned_staff_can_close_a_concern_with_a_written_reason(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->counselor())->patch("/concerns/{$concern->id}", $this->notes([
            'status' => 'closed_no_action',
            'closure_reason' => 'The records show the matter was already settled before it was filed.',
        ]));

        $this->assertSame('closed_no_action', $concern->fresh()->status);
    }

    public function test_staff_cannot_update_without_investigation_notes(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->counselor())
            ->patch("/concerns/{$concern->id}", $this->notes(['status' => 'in_progress', 'investigation_notes' => '']))
            ->assertSessionHasErrors('investigation_notes');

        $this->assertSame('submitted', $concern->fresh()->status);
    }

    public function test_staff_cannot_open_a_concern_not_assigned_to_them(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->staff())->get("/concerns/{$concern->id}")->assertForbidden();
    }

    public function test_student_cannot_change_the_status_of_a_concern(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->student())
            ->patch("/concerns/{$concern->id}", $this->notes(['status' => 'resolved']))
            ->assertForbidden();

        $this->assertSame('submitted', $concern->fresh()->status);
    }
}
