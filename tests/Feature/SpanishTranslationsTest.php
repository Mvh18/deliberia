<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SpanishTranslationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('es');
    }

    /** @return array<string, array{string}> */
    public static function translationGroups(): array
    {
        return [
            'auth' => ['auth'],
            'pagination' => ['pagination'],
            'passwords' => ['passwords'],
            'validation' => ['validation'],
        ];
    }

    #[DataProvider('translationGroups')]
    public function test_every_framework_message_is_translated(string $group): void
    {
        /** @var array<string, mixed> $source */
        $source = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$group}.php");
        /** @var array<string, mixed> $translated */
        $translated = require lang_path("es/{$group}.php");

        $expected = array_keys(Arr::dot(Arr::except($source, ['custom', 'attributes'])));
        $actual = array_keys(Arr::dot(Arr::except($translated, ['custom', 'attributes'])));

        $this->assertSame([], array_values(array_diff($expected, $actual)));
    }

    public function test_failed_login_shows_a_spanish_message(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
    }

    public function test_validation_uses_spanish_field_names(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors([
                'email' => 'El campo correo electrónico es obligatorio.',
                'password' => 'El campo contraseña es obligatorio.',
            ]);
    }

    public function test_wrong_password_confirmation_shows_a_spanish_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('password.confirm.store'), ['password' => 'incorrecta'])
            ->assertSessionHasErrors(['password' => 'La contraseña no es correcta.']);
    }
}
