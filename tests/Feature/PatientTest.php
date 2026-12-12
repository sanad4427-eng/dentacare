<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    private function receptionist(): User
    {
        return User::factory()->receptionist()->create();
    }

    public function test_receptionist_can_add_a_patient(): void
    {
        $this->actingAs($this->receptionist())->post('/patients', [
            'first_name' => 'Ahmed', 'last_name' => 'Salem', 'phone' => '0921234567',
            'date_of_birth' => '1990-05-01', 'gender' => 'male', 'allergies' => 'Penicillin',
        ])->assertRedirect();

        $this->assertDatabaseHas('patients', ['phone' => '0921234567', 'allergies' => 'Penicillin']);
    }

    public function test_phone_must_be_unique(): void
    {
        Patient::factory()->create(['phone' => '0921234567']);

        $this->actingAs($this->receptionist())->post('/patients', [
            'first_name' => 'X', 'last_name' => 'Y', 'phone' => '0921234567',
            'date_of_birth' => '1990-05-01', 'gender' => 'male',
        ])->assertSessionHasErrors('phone');
    }

    public function test_search_by_name_or_phone(): void
    {
        Patient::factory()->create(['first_name' => 'Fatima', 'phone' => '0911111111']);
        Patient::factory()->create(['first_name' => 'Khaled', 'phone' => '0922222222']);
        $user = $this->receptionist();

        $this->actingAs($user)->get('/patients?search=Fatima')->assertSee('Fatima')->assertDontSee('Khaled');
        $this->actingAs($user)->get('/patients?search=092222')->assertSee('Khaled')->assertDontSee('Fatima');
    }

    public function test_receptionist_can_edit_a_patient(): void
    {
        $patient = Patient::factory()->create();

        $this->actingAs($this->receptionist())->put("/patients/{$patient->id}", [
            'first_name' => 'Changed', 'last_name' => $patient->last_name, 'phone' => $patient->phone,
            'date_of_birth' => '1990-05-01', 'gender' => $patient->gender,
        ])->assertRedirect("/patients/{$patient->id}");

        $this->assertSame('Changed', $patient->fresh()->first_name);
    }

    public function test_dentist_can_view_patient_file_but_not_add_patients(): void
    {
        $patient = Patient::factory()->create();
        $dentist = User::factory()->dentist()->create();

        $this->actingAs($dentist)->get("/patients/{$patient->id}")->assertOk()->assertSee($patient->first_name);
        $this->actingAs($dentist)->get('/patients/create')->assertForbidden();
        $this->actingAs($dentist)->get('/patients')->assertForbidden();
    }

    public function test_patient_pages_open(): void
    {
        $patient = Patient::factory()->create();
        $user = $this->receptionist();

        $this->actingAs($user)->get('/patients/create')->assertOk();
        $this->actingAs($user)->get("/patients/{$patient->id}/edit")->assertOk();
        $this->actingAs($user)->get("/patients/{$patient->id}")->assertOk();
    }
}
