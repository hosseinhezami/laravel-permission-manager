<?php

namespace HosseinHezami\PermissionManager\Tests\Unit\Authorization;

use HosseinHezami\PermissionManager\Authorization\ConditionEvaluator;
use HosseinHezami\PermissionManager\Tests\TestCase;
use HosseinHezami\PermissionManager\Tests\User;

class ConditionEvaluatorTest extends TestCase
{
    protected ConditionEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evaluator = new ConditionEvaluator();
    }

    /** @test */
    public function it_evaluates_simple_equality(): void
    {
        $user = $this->createUser();

        $condition = [
            'field' => 'user.id',
            'operator' => '=',
            'value' => $user->id,
        ];

        $context = ['user' => $user, 'resource' => null, 'context' => []];

        $this->assertTrue($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_evaluates_field_reference_comparison(): void
    {
        $user = $this->createUser();

        $resource = new \stdClass();
        $resource->owner_id = $user->id;

        $condition = [
            'field' => 'user.id',
            'operator' => '=',
            'value' => 'resource.owner_id',
        ];

        $context = ['user' => $user, 'resource' => $resource, 'context' => []];

        $this->assertTrue($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_evaluates_all_logic(): void
    {
        $user = $this->createUser();

        $resource = new \stdClass();
        $resource->owner_id = $user->id;
        $resource->status = 'draft';

        $condition = [
            'all' => [
                ['field' => 'user.id', 'operator' => '=', 'value' => 'resource.owner_id'],
                ['field' => 'resource.status', 'operator' => '=', 'value' => 'draft'],
            ],
        ];

        $context = ['user' => $user, 'resource' => $resource, 'context' => []];

        $this->assertTrue($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_fails_all_logic_when_one_condition_fails(): void
    {
        $user = $this->createUser();

        $resource = new \stdClass();
        $resource->owner_id = $user->id;
        $resource->status = 'published';

        $condition = [
            'all' => [
                ['field' => 'user.id', 'operator' => '=', 'value' => 'resource.owner_id'],
                ['field' => 'resource.status', 'operator' => '=', 'value' => 'draft'],
            ],
        ];

        $context = ['user' => $user, 'resource' => $resource, 'context' => []];

        $this->assertFalse($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_evaluates_any_logic(): void
    {
        $user = $this->createUser();

        $resource = new \stdClass();
        $resource->status = 'published';

        $condition = [
            'any' => [
                ['field' => 'resource.status', 'operator' => '=', 'value' => 'draft'],
                ['field' => 'resource.status', 'operator' => '=', 'value' => 'published'],
            ],
        ];

        $context = ['user' => $user, 'resource' => $resource, 'context' => []];

        $this->assertTrue($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_evaluates_not_logic(): void
    {
        $user = $this->createUser();

        $resource = new \stdClass();
        $resource->status = 'published';

        $condition = [
            'not' => [
                'field' => 'resource.status',
                'operator' => '=',
                'value' => 'draft',
            ],
        ];

        $context = ['user' => $user, 'resource' => $resource, 'context' => []];

        $this->assertTrue($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_evaluates_in_operator(): void
    {
        $user = $this->createUser();

        $resource = new \stdClass();
        $resource->status = 'draft';

        $condition = [
            'field' => 'resource.status',
            'operator' => 'in',
            'value' => ['draft', 'pending'],
        ];

        $context = ['user' => $user, 'resource' => $resource, 'context' => []];

        $this->assertTrue($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_rejects_invalid_operator(): void
    {
        $user = $this->createUser();

        $condition = [
            'field' => 'user.id',
            'operator' => 'evil_operator',
            'value' => 1,
        ];

        $context = ['user' => $user, 'resource' => null, 'context' => []];

        $this->assertFalse($this->evaluator->evaluate($condition, $context));
    }

    /** @test */
    public function it_evaluates_greater_than_operator(): void
    {
        $user = $this->createUser();

        $resource = new \stdClass();
        $resource->required_level = 3;

        $contextUser = new \stdClass();
        $contextUser->id = $user->id;
        $contextUser->level = 5;

        $condition = [
            'field' => 'user.level',
            'operator' => '>=',
            'value' => 'resource.required_level',
        ];

        $context = ['user' => $contextUser, 'resource' => $resource, 'context' => []];

        $this->assertTrue($this->evaluator->evaluate($condition, $context));
    }
}