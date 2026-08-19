<?php

namespace HosseinHezami\PermissionManager\Tests\Unit\Support;

use HosseinHezami\PermissionManager\Support\MiddlewareParser;
use HosseinHezami\PermissionManager\Tests\TestCase;

class MiddlewareParserTest extends TestCase
{
    protected MiddlewareParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new MiddlewareParser();
    }

    /** @test */
    public function it_parses_single_permission(): void
    {
        $result = $this->parser->parse('permission:users.edit');

        $this->assertEquals('permission', $result['type']);
        $this->assertEquals('single', $result['mode']);
        $this->assertEquals(['users.edit'], $result['values']);
    }

    /** @test */
    public function it_parses_single_role(): void
    {
        $result = $this->parser->parse('role:admin');

        $this->assertEquals('role', $result['type']);
        $this->assertEquals('single', $result['mode']);
        $this->assertEquals(['admin'], $result['values']);
    }

    /** @test */
    public function it_parses_any_mode(): void
    {
        $result = $this->parser->parse('permission:any:users.edit,users.view');

        $this->assertEquals('permission', $result['type']);
        $this->assertEquals('any', $result['mode']);
        $this->assertEquals(['users.edit', 'users.view'], $result['values']);
    }

    /** @test */
    public function it_parses_all_mode(): void
    {
        $result = $this->parser->parse('permission:all:users.edit,users.view');

        $this->assertEquals('permission', $result['type']);
        $this->assertEquals('all', $result['mode']);
        $this->assertCount(2, $result['values']);
    }

    /** @test */
    public function it_parses_not_mode(): void
    {
        $result = $this->parser->parse('permission:not:users.delete');

        $this->assertEquals('permission', $result['type']);
        $this->assertEquals('not', $result['mode']);
        $this->assertEquals(['users.delete'], $result['values']);
    }

    /** @test */
    public function it_parses_role_any_mode(): void
    {
        $result = $this->parser->parse('role:any:admin,manager');

        $this->assertEquals('role', $result['type']);
        $this->assertEquals('any', $result['mode']);
        $this->assertEquals(['admin', 'manager'], $result['values']);
    }

    /** @test */
    public function it_parses_multiple_parameters(): void
    {
        $results = $this->parser->parseMany([
            'permission:users.edit',
            'role:admin',
        ]);

        $this->assertCount(2, $results);
        $this->assertEquals('permission', $results[0]['type']);
        $this->assertEquals('role', $results[1]['type']);
    }

    /** @test */
    public function it_handles_empty_values(): void
    {
        $result = $this->parser->parse('permission:any:');

        $this->assertEquals('permission', $result['type']);
        $this->assertEquals('any', $result['mode']);
        $this->assertEmpty($result['values']);
    }
}