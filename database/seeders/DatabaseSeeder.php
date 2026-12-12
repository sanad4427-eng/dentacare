<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Reminder;
use App\Models\Service;
use App\Models\ToothRecord;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Database\Seeder;

/**
 * Fills the database with sample data so the system can be tried at once.
 * Run with:  php artisan migrate:fresh --seed
 *
 * Every sample account has the password: password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- 1) Staff accounts ----------
        $admin = User::create([
            'name' => 'Clinic Admin', 'username' => 'admin', 'password' => 'password',
            'role' => User::ROLE_ADMIN, 'phone' => '0910000001',
        ]);

        $drOmar = User::create([
            'name' => 'Dr. Omar Al-Mabrouk', 'username' => 'omar', 'password' => 'password',
            'role' => User::ROLE_DENTIST, 'specialty' => 'General Dentistry', 'phone' => '0910000002',
        ]);

        $drHuda = User::create([
            'name' => 'Dr. Huda Al-Fitouri', 'username' => 'huda', 'password' => 'password',
            'role' => User::ROLE_DENTIST, 'specialty' => 'Orthodontics', 'phone' => '0910000003',
        ]);

        $reception = User::create([
            'name' => 'Salma Al-Obeidi', 'username' => 'salma', 'password' => 'password',
            'role' => User::ROLE_RECEPTIONIST, 'phone' => '0910000004',
        ]);

        // ---------- 2) Services and prices (LYD) ----------
        $services = collect([
            ['Check-up', 30], ['Cleaning', 80], ['Filling', 120], ['Extraction', 100],
            ['Root canal', 350], ['Crown', 600], ['Teeth whitening', 400], ['X-ray', 40],
        ])->map(fn ($s) => Service::create(['name' => $s[0], 'price' => $s[1]]))
          ->keyBy('name');

        // ---------- 3) Working hours (Sunday=0 ... Thursday=4) ----------
        foreach (range(0, 4) as $day) {
            WorkingHour::create(['dentist_id' => $drOmar->id, 'day_of_week' => $day, 'start_time' => '09:00', 'end_time' => '15:00']);
            WorkingHour::create(['dentist_id' => $drHuda->id, 'day_of_week' => $day, 'start_time' => '14:00', 'end_time' => '20:00']);
        }
        // Dr. Huda also works on Saturday morning.
        WorkingHour::create(['dentist_id' => $drHuda->id, 'day_of_week' => 6, 'start_time' => '10:00', 'end_time' => '14:00']);

        // ---------- 4) Patients ----------
        $people = [
            ['Ahmed', 'Salem', 'male', '1985-03-12', 'Penicillin', 'Diabetes'],
            ['Fatima', 'Bukhatwa', 'female', '1992-07-25', null, null],
            ['Mohamed', 'Al-Awami', 'male', '1978-11-02', null, 'High blood pressure'],
            ['Aisha', 'Al-Zuway', 'female', '2001-01-18', 'Latex', null],
            ['Khaled', 'Al-Sharif', 'male', '1969-05-30', null, 'Heart disease'],
            ['Mariam', 'Ben Ali', 'female', '2010-09-09', null, null],
            ['Youssef', 'Al-Hasi', 'male', '1995-12-21', null, null],
            ['Noura', 'Al-Magrabi', 'female', '1988-04-04', 'Ibuprofen', null],
            ['Ali', 'Al-Senussi', 'male', '2003-06-15', null, 'Asthma'],
            ['Hanan', 'Al-Werfalli', 'female', '1975-02-27', null, null],
        ];

        $patients = collect($people)->map(function ($p, $i) {
            return Patient::create([
                'first_name' => $p[0], 'last_name' => $p[1], 'gender' => $p[2],
                'date_of_birth' => $p[3], 'allergies' => $p[4], 'chronic_diseases' => $p[5],
                'phone' => '09200000'.str_pad($i + 1, 2, '0', STR_PAD_LEFT),
                'address' => 'Benghazi',
            ]);
        });

        // ---------- 5) Appointments ----------
        // Two past visits (done), a few upcoming (booked), one cancelled.
        $book = function (Patient $patient, User $dentist, string $service, string $date, string $start, string $end, string $status = 'booked') use ($services, $reception) {
            $appointment = Appointment::create([
                'patient_id' => $patient->id, 'dentist_id' => $dentist->id,
                'receptionist_id' => $reception->id, 'service_id' => $services[$service]->id,
                'appointment_date' => $date, 'start_time' => $start, 'end_time' => $end, 'status' => $status,
            ]);

            // Every appointment gets a reminder one day before it.
            Reminder::create([
                'appointment_id' => $appointment->id,
                'remind_date' => now()->parse($date)->subDay()->toDateString(),
                'status' => $status === 'booked' ? 'pending' : 'done',
            ]);

            return $appointment;
        };

        $today = now();
        $past1 = $book($patients[0], $drOmar, 'Filling', $today->copy()->subDays(5)->toDateString(), '09:00', '09:30', 'done');
        $past2 = $book($patients[2], $drOmar, 'Root canal', $today->copy()->subDays(3)->toDateString(), '10:00', '11:00', 'done');
        $book($patients[1], $drHuda, 'Check-up', $today->copy()->addDay()->toDateString(), '14:00', '14:30');
        $book($patients[3], $drOmar, 'Cleaning', $today->copy()->addDay()->toDateString(), '09:00', '09:30');
        $book($patients[4], $drOmar, 'Extraction', $today->copy()->addDays(2)->toDateString(), '11:00', '11:30');
        $book($patients[5], $drHuda, 'Check-up', $today->copy()->addDays(3)->toDateString(), '15:00', '15:30');
        // Cancelled: its slot (Dr. Omar, tomorrow 10:00) stays free for a new booking.
        $book($patients[6], $drOmar, 'Check-up', $today->copy()->addDay()->toDateString(), '10:00', '10:30', 'cancelled');

        // ---------- 6) Dental chart, invoices and payments for the past visits ----------
        $invoice1 = Invoice::create(['patient_id' => $patients[0]->id, 'total_amount' => 120]);
        ToothRecord::create([
            'patient_id' => $patients[0]->id, 'dentist_id' => $drOmar->id, 'service_id' => $services['Filling']->id,
            'appointment_id' => $past1->id, 'invoice_id' => $invoice1->id, 'tooth_number' => 26,
            'diagnosis' => 'Caries on the upper left first molar', 'price' => $services['Filling']->price,
            'treated_at' => $past1->appointment_date,
        ]);
        Payment::create(['invoice_id' => $invoice1->id, 'receptionist_id' => $reception->id, 'amount' => 120, 'paid_at' => $past1->appointment_date]);
        $invoice1->refreshStatus(); // -> paid

        $invoice2 = Invoice::create(['patient_id' => $patients[2]->id, 'total_amount' => 350]);
        ToothRecord::create([
            'patient_id' => $patients[2]->id, 'dentist_id' => $drOmar->id, 'service_id' => $services['Root canal']->id,
            'appointment_id' => $past2->id, 'invoice_id' => $invoice2->id, 'tooth_number' => 36,
            'diagnosis' => 'Pulpitis, lower left first molar', 'notes' => 'First session of three',
            'price' => $services['Root canal']->price, 'treated_at' => $past2->appointment_date,
        ]);
        Payment::create(['invoice_id' => $invoice2->id, 'receptionist_id' => $reception->id, 'amount' => 150, 'paid_at' => $past2->appointment_date]);
        $invoice2->refreshStatus(); // -> partial (200 LYD remaining)

        // ---------- 7) A treatment plan with three sessions ----------
        $plan = TreatmentPlan::create([
            'patient_id' => $patients[2]->id, 'dentist_id' => $drOmar->id,
            'title' => 'Root canal – tooth 36', 'start_date' => $past2->appointment_date,
        ]);
        $plan->sessions()->createMany([
            ['session_number' => 1, 'procedure' => 'Cleaning and shaping the canals', 'tooth_number' => 36,
             'expected_date' => $past2->appointment_date, 'status' => 'done', 'done_at' => $past2->appointment_date],
            ['session_number' => 2, 'procedure' => 'Filling the canals', 'tooth_number' => 36,
             'expected_date' => $today->copy()->addDays(7)->toDateString()],
            ['session_number' => 3, 'procedure' => 'Crown placement', 'tooth_number' => 36,
             'expected_date' => $today->copy()->addDays(21)->toDateString()],
        ]);
    }
}
