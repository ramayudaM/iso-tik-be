<?php

namespace Database\Seeders\Collaboration;

use App\Models\Collaboration\Forum;
use App\Models\Collaboration\ForumParticipant;
use App\Models\Collaboration\ForumPeriod;
use App\Models\Collaboration\ForumPeriodMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class DevelopmentForumSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@iso-tik.test')->firstOrFail();
        $member = User::where('email', 'member@iso-tik.test')->firstOrFail();
        $auditor = User::where('email', 'auditor@iso-tik.test')->firstOrFail();
        $auditee = User::where('email', 'auditee@iso-tik.test')->firstOrFail();

        $period = ForumPeriod::updateOrCreate(
            ['join_code' => 'PERIOD2026'],
            [
                'name' => 'Periode Audit ISO TIK 2026',
                'period_type' => 'annual',
                'start_date' => now()->startOfYear()->toDateString(),
                'end_date' => now()->endOfYear()->toDateString(),
                'is_join_code_active' => true,
                'created_by_user_id' => $admin->id,
                'deleted_at' => null,
            ],
        );

        $members = [
            [$admin, 'owner'],
            [$member, 'member'],
            [$auditor, 'member'],
            [$auditee, 'member'],
        ];

        foreach ($members as [$user, $role]) {
            ForumPeriodMember::updateOrCreate(
                ['forum_period_id' => $period->id, 'user_id' => $user->id],
                [
                    'role' => $role,
                    'added_by' => $admin->id,
                    'added_at' => now(),
                    'deleted_at' => null,
                ],
            );
        }

        $forum = Forum::updateOrCreate(
            ['join_code' => 'FORUM2026'],
            [
                'forum_period_id' => $period->id,
                'name' => 'Forum Audit UPA TIK',
                'description' => 'Forum development untuk pengujian frontend aktif.',
                'is_locked' => false,
                'is_archived' => false,
                'visibility' => 'period',
                'responsible_user_id' => $admin->id,
                'is_join_code_active' => true,
                'deleted_at' => null,
            ],
        );

        $participants = [
            [$admin, 'owner', true],
            [$auditor, 'auditor', false],
            [$auditee, 'auditee', false],
            [$member, 'participant', false],
        ];

        foreach ($participants as [$user, $role, $isResponsible]) {
            ForumParticipant::updateOrCreate(
                ['forum_id' => $forum->id, 'user_id' => $user->id],
                [
                    'role' => $role,
                    'is_responsible_user' => $isResponsible,
                    'added_by' => $admin->id,
                    'added_at' => now(),
                    'removed_at' => null,
                    'removed_by' => null,
                    'remove_reason' => null,
                    'deleted_at' => null,
                ],
            );
        }
    }
}
