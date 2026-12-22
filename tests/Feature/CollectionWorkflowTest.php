<?php

namespace Tests\Feature;

use App\Models\CollectionCase;
use App\Models\CollectionPromise;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $role = 'representative'): User
    {
        return User::create([
            'name' => ucfirst($username),
            'username' => $username,
            'password' => 'secret-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function collectionCase(User $assignee, int $amount = 10000): CollectionCase
    {
        $customer = Customer::create([
            'code' => 'CUS-'.strtoupper(substr(md5((string) random_int(1, 999999)), 0, 8)),
            'name' => 'زبون تجريبي',
            'phone' => '07700000000',
        ]);

        return CollectionCase::create([
            'customer_id' => $customer->id,
            'reference' => 'COL-'.strtoupper(substr(md5((string) random_int(1, 999999)), 0, 8)),
            'original_amount' => $amount,
            'paid_amount' => 0,
            'opened_at' => today(),
            'due_at' => today(),
            'status' => 'open',
            'assigned_to' => $assignee->id,
        ]);
    }

    public function test_receipt_does_not_change_balance_until_approved_and_partial_payment_is_applied(): void
    {
        $manager = $this->user('manager-one', 'manager');
        $case = $this->collectionCase($manager);
        $promise = CollectionPromise::create([
            'collection_case_id' => $case->id,
            'created_by' => $manager->id,
            'promised_amount' => 5000,
            'received_amount' => 0,
            'promised_at' => today(),
            'status' => 'pending',
        ]);

        $this->actingAs($manager)->post('/cases/'.$case->id.'/receipts', [
            'receipt_number' => 'RCPT-TEST-001',
            'amount' => 3000,
            'received_at' => now()->toDateTimeString(),
            'notes' => 'دفعة تجريبية',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('receipts', ['receipt_number' => 'RCPT-TEST-001', 'status' => 'pending']);
        $this->assertDatabaseHas('collection_cases', ['id' => $case->id, 'paid_amount' => 0]);

        $receipt = \App\Models\Receipt::where('receipt_number', 'RCPT-TEST-001')->firstOrFail();
        $this->post('/receipts/'.$receipt->id.'/approve')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('collection_cases', ['id' => $case->id, 'paid_amount' => 3000]);
        $this->assertDatabaseHas('collection_promises', [
            'id' => $promise->id,
            'received_amount' => 3000,
            'status' => 'partial',
        ]);
        $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'status' => 'approved']);
    }

    public function test_no_answer_pauses_all_open_promise_reminders_without_deleting_promises(): void
    {
        $representative = $this->user('rep-one');
        $case = $this->collectionCase($representative);

        $first = CollectionPromise::create([
            'collection_case_id' => $case->id,
            'created_by' => $representative->id,
            'promised_amount' => 2000,
            'received_amount' => 0,
            'promised_at' => today()->addDay(),
            'status' => 'pending',
        ]);
        $second = CollectionPromise::create([
            'collection_case_id' => $case->id,
            'created_by' => $representative->id,
            'promised_amount' => 3000,
            'received_amount' => 0,
            'promised_at' => today()->addDays(2),
            'status' => 'pending',
        ]);

        $this->actingAs($representative)->post('/cases/'.$case->id.'/followups', [
            'channel' => 'phone',
            'outcome' => 'no_answer',
            'followed_up_at' => now()->toDateTimeString(),
            'notes' => 'لم يرد',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('collection_promises', ['id' => $first->id, 'reminders_paused' => true]);
        $this->assertDatabaseHas('collection_promises', ['id' => $second->id, 'reminders_paused' => true]);
        $this->assertDatabaseCount('collection_promises', 2);
    }

    public function test_representative_cannot_open_another_representatives_case(): void
    {
        $owner = $this->user('owner-rep');
        $other = $this->user('other-rep');
        $case = $this->collectionCase($owner);

        $this->actingAs($other)->get('/cases/'.$case->id)->assertForbidden();
    }

    public function test_supervisor_can_assign_a_new_case_to_a_team_representative(): void
    {
        $supervisor = $this->user('team-supervisor', 'supervisor');
        $representative = $this->user('team-rep');
        $representative->update(['supervisor_id' => $supervisor->id]);
        $customer = Customer::create(['code' => 'CUS-TEAM-01', 'name' => 'زبون الفريق']);

        $this->actingAs($supervisor)->post('/cases', [
            'customer_id' => $customer->id,
            'original_amount' => 12000,
            'opened_at' => today()->toDateString(),
            'due_at' => today()->addDays(10)->toDateString(),
            'assigned_to' => $representative->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('collection_cases', [
            'customer_id' => $customer->id,
            'assigned_to' => $representative->id,
            'supervisor_id' => $supervisor->id,
            'original_amount' => 12000,
        ]);
    }

    public function test_supervisor_cannot_assign_a_case_outside_their_team(): void
    {
        $supervisor = $this->user('team-supervisor-two', 'supervisor');
        $otherSupervisor = $this->user('other-supervisor', 'supervisor');
        $otherRepresentative = $this->user('other-team-rep');
        $otherRepresentative->update(['supervisor_id' => $otherSupervisor->id]);
        $customer = Customer::create(['code' => 'CUS-TEAM-02', 'name' => 'زبون خارج الفريق']);

        $this->actingAs($supervisor)->post('/cases', [
            'customer_id' => $customer->id,
            'original_amount' => 5000,
            'opened_at' => today()->toDateString(),
            'assigned_to' => $otherRepresentative->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('collection_cases', ['customer_id' => $customer->id]);
    }


    public function test_audit_log_is_restricted_to_managers(): void
    {
        $representative = $this->user('audit-rep');
        $this->actingAs($representative)->get('/audit-logs')->assertForbidden();

        $manager = $this->user('audit-manager', 'manager');
        $this->actingAs($manager)->get('/audit-logs')->assertOk();
    }


    public function test_manager_can_reassign_an_open_collection_case(): void
    {
        $manager = $this->user('assign-manager', 'manager');
        $oldAssignee = $this->user('old-assignee');
        $newAssignee = $this->user('new-assignee');
        $case = $this->collectionCase($oldAssignee);

        $this->actingAs($manager)->patch('/cases/'.$case->id.'/assignment', [
            'assigned_to' => $newAssignee->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('collection_cases', [
            'id' => $case->id,
            'assigned_to' => $newAssignee->id,
        ]);
    }

    public function test_supervisor_can_reassign_only_within_their_team(): void
    {
        $supervisor = $this->user('reassign-supervisor', 'supervisor');
        $teamRepresentative = $this->user('reassign-team-rep');
        $teamRepresentative->update(['supervisor_id' => $supervisor->id]);
        $outsideSupervisor = $this->user('reassign-outside-supervisor', 'supervisor');
        $outsideRepresentative = $this->user('reassign-outside-rep');
        $outsideRepresentative->update(['supervisor_id' => $outsideSupervisor->id]);
        $case = $this->collectionCase($teamRepresentative);

        $this->actingAs($supervisor)->patch('/cases/'.$case->id.'/assignment', [
            'assigned_to' => $outsideRepresentative->id,
        ])->assertForbidden();

        $this->assertDatabaseHas('collection_cases', [
            'id' => $case->id,
            'assigned_to' => $teamRepresentative->id,
        ]);
    }
}
