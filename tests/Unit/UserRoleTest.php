<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

/** Unit test: no database, only the role helper methods of the User model. */
class UserRoleTest extends TestCase
{
    public function test_role_helpers(): void
    {
        $dentist = new User(['role' => User::ROLE_DENTIST]);

        $this->assertTrue($dentist->isDentist());
        $this->assertFalse($dentist->isAdmin());
        $this->assertTrue($dentist->hasRole('admin', 'dentist'));
        $this->assertFalse($dentist->hasRole('receptionist'));
    }
}
