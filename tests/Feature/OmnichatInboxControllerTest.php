<?php

declare(strict_types=1);

use App\Enums\UserWorkspace\Role;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function (): void {
    config(['trypost.self_hosted' => true]);

    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create([
        'account_id' => $this->user->account_id,
        'user_id' => $this->user->id,
    ]);
    $this->workspace->members()->attach($this->user->id, ['role' => Role::Admin->value]);
    $this->user->update(['current_workspace_id' => $this->workspace->id]);
});

it('requires authentication to view the omnichat inbox', function (): void {
    $this->get(route('app.omnichat.index'))
        ->assertRedirect(route('login'));
});

it('shows the omnichat inbox', function (): void {
    $channel = SocialAccount::factory()->facebook()->create([
        'workspace_id' => $this->workspace->id,
        'display_name' => 'AE Trading Page',
    ]);

    $this->actingAs($this->user->fresh())
        ->get(route('app.omnichat.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('omnichat/Inbox')
            ->has('conversations.data', 4)
            ->has('connectedChannels', 1)
            ->where('connectedChannels.0.id', $channel->id)
            ->where('connectedChannels.0.name', 'AE Trading Page')
            ->where('connectedChannels.0.provider', 'facebook')
            ->where('selectedConversation.id', '01234567-89ab-cdef-0123-456789abcdef')
            ->has('messages.data', 4));
});

it('can clear the selected conversation for mobile navigation', function (): void {
    $this->actingAs($this->user->fresh())
        ->get(route('app.omnichat.index', ['conversation' => '']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('selectedConversation', null)
            ->where('messages', null));
});
