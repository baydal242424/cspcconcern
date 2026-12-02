<?php

namespace Tests\Feature\Modules;

/** PHPUnit testing for the Reporting Module. */
class ReportingModuleTest extends ModuleTestCase
{
    public function test_admin_can_open_the_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertOk();
    }

    public function test_staff_admin_can_open_the_dashboard(): void
    {
        $this->actingAs($this->user('staffadmin@cspc.edu.ph'))->get('/dashboard')->assertOk();
    }

    public function test_dashboard_counts_every_concern_on_record(): void
    {
        $this->concernAssignedTo($this->counselor());
        $this->concernAssignedTo($this->counselor(), 'Mental Health');
        $this->concernAssignedTo($this->staff(), 'Academic');

        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()
            ->assertSee('3 concerns on record');
    }

    public function test_dashboard_shows_concerns_by_category(): void
    {
        $this->concernAssignedTo($this->counselor(), 'Mental Health');

        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()
            ->assertSee('Mental Health');
    }

    public function test_dashboard_shows_where_every_concern_stands(): void
    {
        $this->concernAssignedTo($this->counselor(), 'Personal', 'in_progress');

        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()
            ->assertSee('Where every concern stands');
    }

    public function test_student_cannot_open_the_dashboard(): void
    {
        $this->actingAs($this->student())->get('/dashboard')->assertForbidden();
    }

    public function test_staff_cannot_open_the_dashboard(): void
    {
        $this->actingAs($this->counselor())->get('/dashboard')->assertForbidden();
    }
}
