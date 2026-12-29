<?php

namespace Tests\Feature;

use App\Mail\WelcomeUserMail;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RecoverPassword;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_active_user_can_login_and_read_own_profile(): void
    {
        $user = $this->createUser('administrador-geral');

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $login
            ->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.must_change_password', false)
            ->assertJsonStructure(['token', 'permissions']);

        $token = $login->json('token');

        $this
            ->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.must_change_password', false);
    }

    public function test_token_expires_after_sixty_minutes(): void
    {
        $user = $this->createUser('administrador-geral');
        $login = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->assertJsonStructure(['token', 'expires_at']);
        $token = $login->json('token');
        $this->travel(59)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonStructure(['expires_at']);
        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
    public function test_authentication_routes_limit_attempts_independently(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/v1/auth/login')->assertUnprocessable();
            $this->postJson('/api/v1/auth/first-access')->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login')->assertTooManyRequests();
        $this->postJson('/api/v1/auth/first-access')->assertTooManyRequests();
        $this->postJson('/api/v1/auth/reset-password')->assertUnprocessable();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->createUser('administrador-geral', ['is_active' => false]);

        $this
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = $this->createUser('administrador-geral');
        $token = $user->createToken('api-token')->plainTextToken;

        $this
            ->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->app['auth']->forgetGuards();

        $this
            ->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_inactivated_authenticated_user_is_rejected_on_next_request(): void
    {
        $user = $this->createUser('administrador-geral');
        $token = $user->createToken('api-token')->plainTextToken;

        $user->update(['is_active' => false]);

        $this->app['auth']->forgetGuards();

        $this
            ->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Usuario inativo.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    public function test_user_with_temporary_password_must_change_password_before_using_protected_routes(): void
    {
        $user = $this->createUser('administrador-geral', [
            'password' => Hash::make('TempPassword123!'),
            'must_change_password' => true,
        ]);

        $login = $this
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'TempPassword123!',
            ])
            ->assertOk()
            ->assertJsonPath('user.must_change_password', true);

        $oldToken = $login->json('token');

        $this
            ->withToken($oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.must_change_password', true);

        $this
            ->withToken($oldToken)
            ->getJson('/api/v1/users')
            ->assertForbidden()
            ->assertJsonPath('message', 'Alteracao de senha obrigatoria.');

        $change = $this
            ->withToken($oldToken)
            ->putJson('/api/v1/auth/change-password', [
                'password' => 'NovaSenha123!',
                'password_confirmation' => 'NovaSenha123!',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Senha alterada com sucesso.')
            ->assertJsonPath('user.must_change_password', false)
            ->assertJsonStructure(['token', 'permissions']);

        $newToken = $change->json('token');

        $this->app['auth']->forgetGuards();

        $this
            ->withToken($oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this
            ->withToken($newToken)
            ->getJson('/api/v1/users')
            ->assertOk();

        $this
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'TempPassword123!',
            ])
            ->assertUnprocessable();

        $this
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'NovaSenha123!',
            ])
            ->assertOk()
            ->assertJsonPath('user.must_change_password', false);
    }

    public function test_user_can_define_password_with_first_access_token_once(): void
    {
        $user = $this->createUser('desenvolvedor', [
            'password' => Hash::make('SenhaTemporaria123!'),
            'must_change_password' => true,
        ]);
        $token = Password::broker()->createToken($user);

        $response = $this
            ->postJson('/api/v1/auth/first-access', [
                'email' => $user->email,
                'token' => $token,
                'password' => 'SenhaDefinida123!',
                'password_confirmation' => 'SenhaDefinida123!',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Senha definida com sucesso.')
            ->assertJsonPath('user.must_change_password', false)
            ->assertJsonStructure(['token', 'permissions']);

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $user->email,
        ]);

        $this
            ->postJson('/api/v1/auth/first-access', [
                'email' => $user->email,
                'token' => $token,
                'password' => 'OutraSenha123!',
                'password_confirmation' => 'OutraSenha123!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('token');

        $this
            ->withToken($response->json('token'))
            ->getJson('/api/v1/users')
            ->assertForbidden();

        $this
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'SenhaDefinida123!',
            ])
            ->assertOk()
            ->assertJsonPath('user.must_change_password', false);
    }

    public function test_expired_first_access_link_can_be_replaced_only_for_pending_accounts(): void
    {
        Mail::fake();
        $pending = $this->createUser('desenvolvedor', ['must_change_password' => true]);
        $completed = $this->createUser('desenvolvedor');
        $inactive = $this->createUser('desenvolvedor', ['is_active' => false, 'must_change_password' => true]);
        $expired = Password::broker()->createToken($pending);
        $this->travel(61)->minutes();

        $payload = [
            'email' => $pending->email,
            'token' => $expired,
            'password' => 'SenhaDefinida123!',
            'password_confirmation' => 'SenhaDefinida123!',
        ];
        $this->postJson('/api/v1/auth/first-access', $payload)->assertJsonValidationErrors('token');

        $response = $this->postJson('/api/v1/auth/first-access/resend', ['email' => strtoupper($pending->email)])
            ->assertOk();
        foreach ([$pending->email, $completed->email, $inactive->email, 'unknown@example.test'] as $email) {
            $this->postJson('/api/v1/auth/first-access/resend', ['email' => $email])
                ->assertOk()->assertExactJson($response->json());
        }
        Mail::assertSentCount(1);
        $mail = Mail::sent(WelcomeUserMail::class)->sole();
        $this->assertTrue($mail->hasTo($pending->email));
        parse_str(parse_url($mail->firstAccessUrl, PHP_URL_QUERY), $query);
        $this->assertNotSame($expired, $query['token']);
        $this->postJson('/api/v1/auth/first-access', $payload)->assertJsonValidationErrors('token');
        $this->postJson('/api/v1/auth/first-access', [...$payload, 'token' => $query['token']])
            ->assertOk()->assertJsonPath('user.must_change_password', false);
    }

    public function test_password_recovery_replaces_the_password_and_revokes_sessions_only_once(): void
    {
        Notification::fake();
        $user = $this->createUser('desenvolvedor');
        $pending = $this->createUser('desenvolvedor', ['must_change_password' => true]);
        $inactive = $this->createUser('desenvolvedor', ['is_active' => false]);
        $session = $user->createToken('existing')->plainTextToken;
        $firstAccessToken = Password::broker()->createToken($user);

        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => strtoupper($user->email)])->assertOk();
        foreach ([$user->email, $pending->email, $inactive->email, 'unknown@example.test'] as $email) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $email])->assertOk()->assertExactJson($response->json());
        }

        Notification::assertCount(1);
        $notification = Notification::sent($user, RecoverPassword::class)->sole();
        $mail = $notification->toMail($user);
        $url = $mail->viewData['resetUrl'];
        $this->assertStringContainsString('/reset-password?', $url);
        $html = view($mail->view[0], $mail->viewData)->render();
        $text = view($mail->view[1], $mail->viewData)->render();
        $this->assertStringContainsString('Gerenciamento de Projetos', $html);
        $this->assertStringContainsString('Redefinir senha', $html);
        $this->assertStringContainsString('href="'.e($url).'"', $html);
        $this->assertStringContainsString($url, html_entity_decode($text));
        $payload = [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => 'NovaSenha123!',
            'password_confirmation' => 'NovaSenha123!',
        ];

        $this->postJson('/api/v1/auth/reset-password', [...$payload, 'token' => $firstAccessToken])
            ->assertJsonValidationErrors('token');
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk()->assertJsonMissingPath('token');
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertJsonValidationErrors('token');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($session)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => $payload['password']])->assertOk();
    }

    public function test_profile_password_change_requires_current_password_and_rotates_the_session(): void
    {
        $user = $this->createUser('desenvolvedor');
        $oldToken = $user->createToken('existing')->plainTextToken;
        $payload = ['password' => 'NovaSenha123!', 'password_confirmation' => 'NovaSenha123!'];

        $this->withToken($oldToken)->putJson('/api/v1/auth/change-password', $payload)
            ->assertJsonValidationErrors('current_password');
        $this->putJson('/api/v1/auth/change-password', [...$payload, 'current_password' => 'incorreta'])
            ->assertJsonValidationErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $response = $this->putJson('/api/v1/auth/change-password', [...$payload, 'current_password' => 'password'])
            ->assertOk()->assertJsonStructure(['token']);
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));

        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($response->json('token'))->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_user_can_replace_only_their_own_profile_photo(): void
    {
        $user = $this->createUser('desenvolvedor');
        $other = $this->createUser('desenvolvedor');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aK1sAAAAASUVORK5CYII=');
        $url = '/api/v1/auth/profile/avatar';

        $this->postJson($url)->assertUnauthorized();
        $this->actingAs($user, 'sanctum')->postJson($url, [
            'avatar' => UploadedFile::fake()->createWithContent('invalid.txt', 'not an image'),
        ])->assertJsonValidationErrors('avatar');

        $response = $this->postJson($url, [
            'avatar' => UploadedFile::fake()->createWithContent('profile.png', $png),
            'user_id' => $other->id,
        ])->assertOk()->assertJsonPath('avatar', 'data:image/png;base64,'.base64_encode($png));

        $this->assertDatabaseHas('user_avatars', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('user_avatars', ['user_id' => $other->id]);
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.avatar', $response->json('avatar'));
        $this->postJson($url, [
            'avatar' => UploadedFile::fake()->createWithContent('replacement.png', $png),
        ])->assertOk();
        $this->assertDatabaseCount('user_avatars', 1);
    }

    private function createUser(string $roleSlug, array $attributes = []): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create(array_merge([
            'role_id' => $role->id,
            'name' => 'Usuario Teste',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
        ], $attributes));
    }
}
