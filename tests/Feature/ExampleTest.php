<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_is_accessible_and_explains_sema_and_semaf(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('SEMA')
            ->assertSee('SEMAF')
            ->assertSee('Login Mahasiswa')
            ->assertDontSee('administrator');
    }
}
