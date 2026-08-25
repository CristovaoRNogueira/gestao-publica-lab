<?php

namespace Tests\Feature;

use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class ErrorPagesTest extends TestCase
{
    public function test_404_page_renders_custom_inertia_component()
    {
        $response = $this->get('/uma-rota-que-nao-existe');

        $response->assertStatus(404);

        // Em Laravel 11/Inertia, a página de erro 404 será renderizada como Inertia se usarmos nossa configuração
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Errors/Error')
            ->where('status', 404)
        );
    }

    public function test_405_page_renders_custom_inertia_component()
    {
        // A rota /memberships/manual (storeManual) aceita apenas POST, então um GET deve retornar 405
        $response = $this->get('/memberships/manual');

        $response->assertStatus(405);

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Errors/Error')
            ->where('status', 405)
        );
    }
}
