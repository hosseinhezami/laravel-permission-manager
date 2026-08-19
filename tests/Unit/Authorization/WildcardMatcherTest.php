<?php

namespace HosseinHezami\PermissionManager\Tests\Unit\Authorization;

use HosseinHezami\PermissionManager\Authorization\WildcardMatcher;
use HosseinHezami\PermissionManager\Tests\TestCase;

class WildcardMatcherTest extends TestCase
{
    protected WildcardMatcher $matcher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->matcher = new WildcardMatcher();
    }

    /** @test */
    public function it_matches_exact_permission(): void
    {
        $this->assertTrue($this->matcher->matches('users.edit', 'users.edit'));
    }

    /** @test */
    public function it_does_not_match_different_permission(): void
    {
        $this->assertFalse($this->matcher->matches('users.edit', 'users.delete'));
    }

    /** @test */
    public function it_matches_wildcard_at_end(): void
    {
        $this->assertTrue($this->matcher->matches('users.*', 'users.edit'));
        $this->assertTrue($this->matcher->matches('users.*', 'users.delete'));
    }

    /** @test */
    public function it_matches_wildcard_at_start(): void
    {
        $this->assertTrue($this->matcher->matches('*.edit', 'users.edit'));
        $this->assertTrue($this->matcher->matches('*.edit', 'posts.edit'));
    }

    /** @test */
    public function it_matches_wildcard_in_middle(): void
    {
        $this->assertTrue($this->matcher->matches('users.*.edit', 'users.profile.edit'));
    }

    /** @test */
    public function it_matches_global_wildcard(): void
    {
        $this->assertTrue($this->matcher->matches('*', 'users.edit'));
        $this->assertTrue($this->matcher->matches('*', 'anything'));
    }

    /** @test */
    public function it_handles_negation(): void
    {
        // Negation pattern: !users.delete should NOT match users.delete
        $this->assertFalse($this->matcher->matches('!users.delete', 'users.delete'));
        // But should match other permissions
        $this->assertTrue($this->matcher->matches('!users.delete', 'users.edit'));
    }

    /** @test */
    public function it_matches_any_from_array(): void
    {
        $patterns = ['users.*', 'posts.edit'];

        $this->assertTrue($this->matcher->matchesAny($patterns, 'users.delete'));
        $this->assertTrue($this->matcher->matchesAny($patterns, 'posts.edit'));
        $this->assertFalse($this->matcher->matchesAny($patterns, 'comments.delete'));
    }

    /** @test */
    public function it_returns_false_for_empty_patterns(): void
    {
        $this->assertFalse($this->matcher->matchesAny([], 'users.edit'));
    }
}