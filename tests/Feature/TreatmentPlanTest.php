<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TreatmentPlanTest extends TestCase
{
    use RefreshDatabase;

    private User $dentist;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dentist = User::factory()->dentist()->create();
        $this->patient = Patient::factory()->create();
    }

    private function makePlan(): TreatmentPlan
    {
        $this->actingAs($this->dentist)->post(route('treatment-plans.store', $this->patient), [
            'title' => 'Root canal – tooth 36',
            'start_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        return TreatmentPlan::firstOrFail();
    }

    private function addSession(TreatmentPlan $plan, string $procedure = 'Cleaning')
    {
        return $this->actingAs($this->dentist)->post(route('treatment-sessions.store', $plan), [
            'procedure' => $procedure,
            'tooth_number' => 36,
            'expected_date' => now()->addWeek()->toDateString(),
        ]);
    }

    public function test_dentist_creates_plan_and_sessions_are_numbered(): void
    {
        $plan = $this->makePlan();
        $this->assertSame('active', $plan->status);

        $this->addSession($plan, 'Opening');
        $this->addSession($plan, 'Cleaning');
        $this->addSession($plan, 'Filling');

        $this->assertSame([1, 2, 3], $plan->sessions()->pluck('session_number')->map(fn ($n) => (int) $n)->all());
    }

    public function test_plan_is_completed_when_every_session_is_done(): void
    {
        $plan = $this->makePlan();
        $this->addSession($plan);
        $this->addSession($plan);
        [$first, $second] = $plan->sessions()->get()->all();

        $this->actingAs($this->dentist)->patch(route('treatment-sessions.done', $first));
        $this->assertSame('active', $plan->fresh()->status);
        $this->assertSame('done', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->done_at);

        $this->actingAs($this->dentist)->patch(route('treatment-sessions.done', $second));
        $this->assertSame('completed', $plan->fresh()->status);
    }

    public function test_another_dentist_cannot_change_the_plan(): void
    {
        $plan = $this->makePlan();
        $other = User::factory()->dentist()->create();

        $this->actingAs($other)->post(route('treatment-sessions.store', $plan), [
            'procedure' => 'x', 'expected_date' => now()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($other)->delete(route('treatment-plans.destroy', $plan))->assertForbidden();
    }

    public function test_receptionist_cannot_create_a_plan(): void
    {
        $receptionist = User::factory()->receptionist()->create();

        $this->actingAs($receptionist)->post(route('treatment-plans.store', $this->patient), [
            'title' => 'x', 'start_date' => now()->toDateString(),
        ])->assertForbidden();
    }

    public function test_deleting_a_plan_deletes_its_sessions(): void
    {
        $plan = $this->makePlan();
        $this->addSession($plan);

        $this->actingAs($this->dentist)->delete(route('treatment-plans.destroy', $plan))->assertRedirect();

        $this->assertDatabaseCount('treatment_plans', 0);
        $this->assertDatabaseCount('treatment_sessions', 0);
    }

    public function test_dentist_can_cancel_a_plan(): void
    {
        $plan = $this->makePlan();

        $this->actingAs($this->dentist)->patch(route('treatment-plans.update', $plan), ['status' => 'cancelled']);

        $this->assertSame('cancelled', $plan->fresh()->status);
    }

    public function test_cancelled_plan_cannot_get_new_or_finished_sessions(): void
    {
        $plan = $this->makePlan();
        $this->addSession($plan);
        $session = $plan->sessions()->first();
        $plan->update(['status' => 'cancelled']);

        $this->addSession($plan)->assertSessionHas('error');
        $this->actingAs($this->dentist)->patch(route('treatment-sessions.done', $session))->assertSessionHas('error');

        $this->assertSame(1, $plan->sessions()->count());
        $this->assertSame('planned', $session->fresh()->status);
    }
}
