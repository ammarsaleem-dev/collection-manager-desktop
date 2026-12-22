<?php

namespace Tests\Unit;

use App\Models\CollectionCase;
use PHPUnit\Framework\TestCase;

class CollectionCaseBalanceTest extends TestCase
{
    public function test_remaining_amount_never_goes_below_zero(): void
    {
        $case = new CollectionCase(['original_amount' => 50000, 'paid_amount' => 15000]);
        self::assertSame(35000, $case->remaining_amount);
        $fullyPaid = new CollectionCase(['original_amount' => 50000, 'paid_amount' => 60000]);
        self::assertSame(0, $fullyPaid->remaining_amount);
    }
}
