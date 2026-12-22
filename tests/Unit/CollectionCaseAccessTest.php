<?php

namespace Tests\Unit;

use App\Models\CollectionCase;
use App\Models\User;
use App\Services\CollectionAccess;
use PHPUnit\Framework\TestCase;

class CollectionCaseAccessTest extends TestCase
{
    public function test_representative_can_access_only_assigned_case(): void
    {
        $user = new User(['role' => 'representative']);
        $user->id = 7;
        $access = new CollectionAccess();

        self::assertTrue($access->allows($user, new CollectionCase(['assigned_to' => 7])));
        self::assertFalse($access->allows($user, new CollectionCase(['assigned_to' => 8])));
    }

    public function test_manager_can_access_any_case(): void
    {
        $user = new User(['role' => 'manager']);
        $user->id = 1;

        self::assertTrue((new CollectionAccess())->allows($user, new CollectionCase(['assigned_to' => 999])));
    }
}
