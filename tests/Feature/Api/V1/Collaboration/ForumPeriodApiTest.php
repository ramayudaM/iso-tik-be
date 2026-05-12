<?php

namespace Tests\Feature\Api\V1\Collaboration;

class ForumPeriodApiTest extends CollaborationTestCase
{
    public function test_period_lifecycle_join_request_and_forum_by_period_work(): void
    {
        $adminToken = $this->tokenFor('collab.admin@iso-tik.test', 'collab_admin', 'admin');
        $memberToken = $this->tokenFor('collab.member@iso-tik.test', 'collab_member', 'member');

        $this->getJson('/api/v1/period?per_page=10', $this->auth($memberToken))
            ->assertOk()
            ->assertJsonStructure(['data' => ['periods', 'items'], 'periods', 'items', 'meta', 'pagination']);

        $created = $this->postJson('/api/v1/period', [
            'name' => 'Period API '.uniqid(),
            'period_type' => 'annual',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'join_code' => 'PER'.strtoupper(substr(uniqid(), -6)),
            'is_join_code_active' => true,
        ], $this->auth($adminToken))
            ->assertOk()
            ->assertJsonStructure(['data' => ['period'], 'period']);

        $period = $created->json('period');

        $this->putJson('/api/v1/period/'.$period['id'], ['name' => $period['name'].' Updated'], $this->auth($adminToken))
            ->assertOk()
            ->assertJsonPath('period.name', $period['name'].' Updated');

        $this->postJson('/api/v1/period/join', [
            'period_id' => $period['id'],
            'join_code' => $period['join_code'],
        ], $this->auth($memberToken))
            ->assertOk()
            ->assertJsonStructure(['data' => ['period', 'join_request', 'member'], 'period', 'join_request', 'member']);

        $this->getJson('/api/v1/period/'.$period['id'].'/join-requests?per_page=10', $this->auth($adminToken))
            ->assertOk()
            ->assertJsonStructure(['data' => ['requests', 'items'], 'requests', 'items', 'meta', 'pagination']);

        $forum = $this->postJson('/api/v1/period/'.$period['id'].'/forums', [
            'name' => 'Forum API '.uniqid(),
            'description' => 'Forum created by period test',
            'join_code' => 'FRM'.strtoupper(substr(uniqid(), -6)),
            'is_join_code_active' => true,
        ], $this->auth($adminToken))
            ->assertOk()
            ->assertJsonStructure(['data' => ['forum', 'room'], 'forum', 'room'])
            ->json('forum');

        $this->getJson('/api/v1/period/'.$period['id'].'/forums?per_page=10', $this->auth($memberToken))
            ->assertOk()
            ->assertJsonFragment(['id' => $forum['id']])
            ->assertJsonStructure(['data' => ['forums', 'rooms', 'items'], 'forums', 'rooms', 'items']);
    }
}
