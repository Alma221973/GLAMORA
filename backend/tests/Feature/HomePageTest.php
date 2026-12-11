<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_renders_the_public_layout_and_concept_image_caption(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee('Saltar al contenido')
            ->assertSee('Conoce GLAMORA')
            ->assertSee('Ilustración conceptual de la recepción')
            ->assertSee('Modo oscuro');
    }

    public function test_administration_layout_can_render_a_child_view(): void
    {
        $html = view('layouts.admin')->render();

        $this->assertStringContainsString('ADMINISTRACIÓN', $html);
        $this->assertStringContainsString('data-theme-toggle', $html);
    }
}
