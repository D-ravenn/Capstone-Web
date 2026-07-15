<?php

namespace Database\Seeders\Demo;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\UserRole;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoApprovalRequestsSeeder extends Seeder
{
    public function run(): void
    {
        $manager = User::query()->where('email', 'manager@riameldemo.test')->firstOrFail();
        $secretary = User::query()->where('email', 'secretary@riameldemo.test')->firstOrFail();
        $subjects = [
            ['pending.flockman@riameldemo.test', 'Nico Ramos', ApprovalStatus::Pending, null],
            ['approved.flockman@riameldemo.test', 'Tomas Garcia', ApprovalStatus::Approved, now()->subMonths(2)],
            ['rejected.flockman@riameldemo.test', 'Ruel Santos', ApprovalStatus::Rejected, now()->subMonth()],
        ];
        foreach ($subjects as [$email, $name, $status, $reviewedAt]) {
            $subject = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'Password123!', 'role' => UserRole::Flockman,
                'is_active' => $status === ApprovalStatus::Approved,
            ]);
            ApprovalRequest::query()->updateOrCreate(['subject_user_id' => $subject->id, 'type' => ApprovalType::UserRegistration], [
                'status' => $status, 'requested_by' => $secretary->id,
                'reviewed_by' => $status === ApprovalStatus::Pending ? null : $manager->id,
                'payload' => ['name' => $name, 'email' => $email, 'role' => UserRole::Flockman->value],
                'remarks' => $status === ApprovalStatus::Pending ? 'Awaiting manager review.' : "Demo {$status->value} registration.",
                'reviewed_at' => $reviewedAt,
            ]);
        }
    }
}
