<?php

namespace HosseinHezami\PermissionManager\Tests\Feature\Blade;

use Illuminate\Support\Facades\Blade;
use HosseinHezami\PermissionManager\Tests\TestCase;
use HosseinHezami\PermissionManager\Tests\User;

class BladeDirectivesTest extends TestCase
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUser();
    }

    /** @test */
    public function it_compiles_role_directive(): void
    {
        $compiled = Blade::compileString("@role('admin') content @endrole");

        $this->assertStringContainsString('hasRole', $compiled);
        $this->assertStringContainsString('endif', $compiled);
    }

    /** @test */
    public function it_compiles_permission_directive(): void
    {
        $compiled = Blade::compileString("@permission('users.edit') content @endpermission");

        $this->assertStringContainsString('hasPermissionTo', $compiled);
    }

    /** @test */
    public function it_compiles_has_role_directive(): void
    {
        $compiled = Blade::compileString("@hasRole('admin') content @endHasRole");

        $this->assertStringContainsString('hasRole', $compiled);
    }

    /** @test */
    public function it_compiles_has_permission_directive(): void
    {
        $compiled = Blade::compileString("@hasPermission('users.edit') content @endHasPermission");

        $this->assertStringContainsString('hasPermissionTo', $compiled);
    }

    /** @test */
    public function it_compiles_has_any_role_directive(): void
    {
        $compiled = Blade::compileString("@hasanyrole(['admin', 'editor']) content @endhasanyrole");

        $this->assertStringContainsString('hasAnyRole', $compiled);
    }

    /** @test */
    public function it_compiles_has_all_roles_directive(): void
    {
        $compiled = Blade::compileString("@hasallroles(['admin', 'editor']) content @endhasallroles");

        $this->assertStringContainsString('hasAllRoles', $compiled);
    }

    /** @test */
    public function it_compiles_unless_permission_directive(): void
    {
        $compiled = Blade::compileString("@unlesspermission('users.delete') content @endunlesspermission");

        $this->assertStringContainsString('hasPermissionTo', $compiled);
        $this->assertStringContainsString('!', $compiled);
    }

    /** @test */
    public function it_renders_content_for_user_with_role(): void
    {
        $this->createRole('admin');
        $this->user->assignRole('admin');
        $this->actingAs($this->user);

        $rendered = Blade::render("@role('admin') visible @endrole");

        $this->assertStringContainsString('visible', $rendered);
    }

    /** @test */
    public function it_hides_content_for_user_without_role(): void
    {
        $this->createRole('admin');
        $this->actingAs($this->user);

        $rendered = Blade::render("@role('admin') visible @endrole");

        $this->assertStringNotContainsString('visible', $rendered);
    }

    /** @test */
    public function it_renders_content_for_user_with_permission(): void
    {
        $this->createPermission('users.edit');
        $this->user->givePermissionTo('users.edit');
        $this->actingAs($this->user);

        $rendered = Blade::render("@permission('users.edit') visible @endpermission");

        $this->assertStringContainsString('visible', $rendered);
    }
}