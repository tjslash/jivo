<?php

namespace App\View\Composers;

use App\Enums\JivoChatStatus;
use App\Models\JivoChat;
use App\Models\User;
use App\Policies\ChatPolicy;
use Illuminate\View\View;

class PendingAcceptanceChatCountComposer
{
    public function __construct(private ChatPolicy $chatPolicy) {}

    public function compose(View $view): void
    {
        $user = auth()->user();

        $pendingAcceptanceChatCount = $user instanceof User
            ? $this->chatPolicy->scopeFor($user, JivoChat::query())
                ->where('status', JivoChatStatus::Active->value)
                ->whereNotNull('assigned_user_id')
                ->count()
            : 0;

        $view->with('pendingAcceptanceChatCount', $pendingAcceptanceChatCount);
    }
}
