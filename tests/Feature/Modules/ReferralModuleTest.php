<?php

namespace Tests\Feature\Modules;

use App\Models\AuditLog;
use App\Models\Concern;

/** PHPUnit testing for the Referral Module. */
class ReferralModuleTest extends ModuleTestCase
{
    private function refer(Concern $concern, string $to = 'Guidance Counselor')
    {
        return $this->actingAs($this->staff())->patch("/concerns/{$concern->id}", $this->notes([
            'status' => 'referred',
            'referred_to' => $to,
        ]));
    }

    public function test_staff_can_refer_a_concern_to_the_guidance_office(): void
    {
        $concern = $this->concernAssignedTo($this->staff());

        $this->refer($concern);

        $concern->refresh();
        $this->assertSame('referred', $concern->status);
        $this->assertSame('Guidance Counselor', $concern->referred_to);
    }

    public function test_the_concern_moves_to_the_receiving_office(): void
    {
        $concern = $this->concernAssignedTo($this->staff());

        $this->refer($concern);

        $this->assertSame($this->counselor()->id, $concern->fresh()->assigned_to);
    }

    public function test_the_receiving_office_can_open_the_referred_concern(): void
    {
        $concern = $this->concernAssignedTo($this->staff());
        $this->refer($concern);

        $this->actingAs($this->counselor())->get("/concerns/{$concern->id}")->assertOk();
    }

    public function test_the_referring_staff_keeps_a_copy_of_the_concern(): void
    {
        $concern = $this->concernAssignedTo($this->staff());
        $this->refer($concern);

        $this->actingAs($this->staff())->get("/concerns/{$concern->id}")->assertOk();
    }

    public function test_the_referral_is_recorded_in_the_audit_log(): void
    {
        $concern = $this->concernAssignedTo($this->staff());

        $this->refer($concern);

        $this->assertTrue(AuditLog::where('concern_id', $concern->id)
            ->where('description', 'like', 'Referred to Guidance Counselor%')
            ->exists());
    }

    public function test_staff_cannot_refer_to_an_office_outside_the_allowed_list(): void
    {
        $concern = $this->concernAssignedTo($this->staff());

        $this->refer($concern, 'System Admin')->assertSessionHasErrors('referred_to');

        $this->assertSame($this->staff()->id, $concern->fresh()->assigned_to);
    }

    public function test_the_person_named_in_a_concern_never_receives_it(): void
    {
        $this->actingAs($this->student())->post('/concerns', $this->mentalHealthForm([
            'about_staff_id' => [$this->counselor()->id],
        ]));

        $concern = Concern::firstOrFail();
        $this->assertNotSame($this->counselor()->id, $concern->assigned_to);
        $this->actingAs($this->counselor())->get("/concerns/{$concern->id}")->assertForbidden();
    }
}
