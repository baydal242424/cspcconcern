<?php

namespace Tests\Feature\Modules;

use App\Models\Concern;
use App\Models\Notification;

/** PHPUnit testing for the Tracking and Notification Module. */
class TrackingAndNotificationModuleTest extends ModuleTestCase
{
    public function test_student_can_see_their_concerns_in_my_concerns(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->student())->get('/concerns')
            ->assertOk()
            ->assertSee('#'.$concern->id);
    }

    public function test_student_can_view_the_status_of_their_concern(): void
    {
        $concern = $this->concernAssignedTo($this->counselor(), 'Personal', 'in_progress');

        $this->actingAs($this->student())->get("/concerns/{$concern->id}")
            ->assertOk()
            ->assertSee('In Progress');
    }

    public function test_student_cannot_view_another_students_concern(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());

        $this->actingAs($this->otherStudent())->get("/concerns/{$concern->id}")->assertForbidden();
    }

    public function test_handler_is_notified_of_a_new_concern(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm());

        $this->assertTrue(Notification::where('user_id', $this->counselor()->id)->exists());
    }

    public function test_student_is_notified_when_the_status_changes(): void
    {
        $concern = $this->concernAssignedTo($this->counselor());
        $before = Notification::where('user_id', $this->student()->id)->count();

        $this->actingAs($this->counselor())->patch("/concerns/{$concern->id}", $this->notes(['status' => 'in_progress']));

        $this->assertGreaterThan($before, Notification::where('user_id', $this->student()->id)->count());
    }

    public function test_user_can_open_the_notification_panel(): void
    {
        $this->actingAs($this->student())->get('/notifications')->assertOk();
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm());
        $this->actingAs($this->counselor())->patch('/concerns/'.Concern::firstOrFail()->id, $this->notes(['status' => 'in_progress']));

        $this->actingAs($this->student())->post('/notifications/read-all');

        $this->assertSame(0, Notification::where('user_id', $this->student()->id)->whereNull('read_at')->count());
    }
}
