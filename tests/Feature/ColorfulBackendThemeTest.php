<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ColorfulBackendThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_backend_cards_forms_and_buttons_use_colorful_gradients(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // Kartu: gradasi warna pada kartu dasar dan seluruh varian.
        $this->assertMatchesRegularExpression('/\.card \{\n\s*@apply [^;]*bg-gradient-to-br/s', $css);
        $this->assertMatchesRegularExpression('/\.card-soft-violet \{\n\s*@apply [^;]*bg-gradient-to-br/s', $css);

        // Form: input beraksen gradasi dan ring fokus berwarna.
        $this->assertMatchesRegularExpression('/\.input \{\n\s*@apply [^;]*bg-gradient-to-br/s', $css);
        $this->assertStringContainsString('focus:ring-brand-500/20', $css);

        // Tombol: setiap varian memakai gradasi warna.
        foreach (['btn-primary', 'btn-secondary', 'btn-danger'] as $button) {
            $this->assertMatchesRegularExpression('/\.'.$button.' \{\n\s*@apply [^;]*bg-gradient-to-r/s', $css);
        }

        $this->assertStringContainsString('hover:bg-gradient-to-r', $css);
    }

    public function test_admin_form_pages_render_colorful_cards_and_controls(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.pegawai.create'))
            ->assertOk()
            ->assertSee('card-soft-violet', false)
            ->assertSee('card-soft-rose', false)
            ->assertSee('class="input"', false)
            ->assertSee('class="btn-primary"', false)
            ->assertSee('class="btn-secondary"', false);

        $this->actingAs($admin)
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertSee('card-soft-sky', false)
            ->assertSee('card-soft-emerald', false)
            ->assertSee('from-emerald-50', false);
    }
}
