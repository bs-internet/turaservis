<?php

declare(strict_types=1);

use App\Models\Activity;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Profil → API Anahtarları: oluşturma (düz metin bir kez), listeleme, silme;
 * her biri işlem kaydına düşer.
 */

test('a panel user creates, lists and deletes their API keys', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->post(route('panel.profile.api-tokens.store'), ['name' => 'Claude', 'access' => 'write', 'expires' => '90'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $token = PersonalAccessToken::query()->sole();

    expect($token->name)->toBe('Claude')
        ->and($token->abilities)->toBe(['read', 'write'])
        ->and($token->expires_at?->isFuture())->toBeTrue()
        ->and(Activity::query()->where('event', 'api_token_created')->exists())->toBeTrue();

    $this->actingAs($user)->withoutVite()->get(route('panel.profile.api-tokens'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/profile/api-tokens')
            ->where('tokens.0.name', 'Claude')
            ->where('tokens.0.write', true)
            ->where('mcpUrl', url('/mcp'))
        );

    $this->actingAs($user)->delete(route('panel.profile.api-tokens.destroy', $token->id))->assertRedirect();

    expect(PersonalAccessToken::query()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'api_token_revoked')->exists())->toBeTrue();
});

test('read-only keys without expiry and validation', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->post(route('panel.profile.api-tokens.store'), ['name' => 'Rapor', 'access' => 'read', 'expires' => 'never'])
        ->assertSessionHasNoErrors();

    $token = PersonalAccessToken::query()->sole();
    expect($token->abilities)->toBe(['read'])->and($token->expires_at)->toBeNull();

    $this->actingAs($user)
        ->post(route('panel.profile.api-tokens.store'), ['name' => '', 'access' => 'admin', 'expires' => '7'])
        ->assertSessionHasErrors(['name', 'access', 'expires']);
});

test('users cannot delete someone else\'s key', function () {
    $owner = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $token = $owner->createToken('x', ['read'])->accessToken;

    $this->actingAs($other)->delete(route('panel.profile.api-tokens.destroy', $token->id))->assertNotFound();

    expect(PersonalAccessToken::query()->whereKey($token->id)->exists())->toBeTrue();
});
