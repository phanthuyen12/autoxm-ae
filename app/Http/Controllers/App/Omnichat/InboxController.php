<?php

declare(strict_types=1);

namespace App\Http\Controllers\App\Omnichat;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;
        $connectedChannels = $workspace->socialAccounts()
            ->orderBy('display_name')
            ->get()
            ->map(fn ($account): array => [
                'id' => $account->id,
                'provider' => $account->platform->network(),
                'name' => $account->display_label,
                'avatar_url' => $account->avatar_url,
                'status' => $account->status->value,
                'is_active' => $account->is_active,
            ])
            ->values()
            ->all();

        if ($connectedChannels === []) {
            $connectedChannels = [
                [
                    'id' => 'demo-facebook',
                    'provider' => 'facebook',
                    'name' => 'AE Trading Facebook (Demo)',
                    'avatar_url' => null,
                    'status' => 'connected',
                    'is_active' => true,
                ],
                [
                    'id' => 'demo-instagram',
                    'provider' => 'instagram',
                    'name' => 'AE Trading Instagram (Demo)',
                    'avatar_url' => null,
                    'status' => 'connected',
                    'is_active' => true,
                ],
                [
                    'id' => 'demo-telegram',
                    'provider' => 'telegram',
                    'name' => 'AE Trading Telegram (Demo)',
                    'avatar_url' => null,
                    'status' => 'connected',
                    'is_active' => true,
                ],
            ];
        }

        // Mock data for Phase 1 UI prototype
        $conversations = [
            'data' => [
                [
                    'id' => '01234567-89ab-cdef-0123-456789abcdef',
                    'contact' => [
                        'display_name' => 'Sarah Johnson',
                        'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Sarah',
                    ],
                    'channel' => [
                        'provider' => 'telegram',
                    ],
                    'last_message_preview' => 'Hi! I have a question about your product pricing...',
                    'last_message_at' => now()->subMinutes(5)->toIso8601String(),
                    'unread_count' => 2,
                    'status' => 'open',
                    'assigned_user' => null,
                    'labels' => [
                        ['id' => 'label-1', 'name' => 'Sales', 'color' => '#10b981'],
                    ],
                ],
                [
                    'id' => '12345678-9abc-def0-1234-56789abcdef0',
                    'contact' => [
                        'display_name' => 'Michael Chen',
                        'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Michael',
                    ],
                    'channel' => [
                        'provider' => 'facebook',
                    ],
                    'last_message_preview' => 'Thank you so much for your help!',
                    'last_message_at' => now()->subHours(2)->toIso8601String(),
                    'unread_count' => 0,
                    'status' => 'resolved',
                    'assigned_user' => [
                        'name' => $user->name,
                        'avatar_url' => $user->photo_url,
                    ],
                    'labels' => [
                        ['id' => 'label-2', 'name' => 'Support', 'color' => '#3b82f6'],
                    ],
                ],
                [
                    'id' => '23456789-abcd-ef01-2345-6789abcdef01',
                    'contact' => [
                        'display_name' => 'Emma Wilson',
                        'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Emma',
                    ],
                    'channel' => [
                        'provider' => 'instagram',
                    ],
                    'last_message_preview' => 'When will the new feature be available?',
                    'last_message_at' => now()->subHours(4)->toIso8601String(),
                    'unread_count' => 1,
                    'status' => 'pending',
                    'assigned_user' => [
                        'name' => 'Jane Smith',
                        'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Jane',
                    ],
                    'labels' => [],
                ],
                [
                    'id' => '34567890-bcde-f012-3456-789abcdef012',
                    'contact' => [
                        'display_name' => 'David Martinez',
                        'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=David',
                    ],
                    'channel' => [
                        'provider' => 'whatsapp',
                    ],
                    'last_message_preview' => 'I need help with my account setup',
                    'last_message_at' => now()->subDays(1)->toIso8601String(),
                    'unread_count' => 0,
                    'status' => 'open',
                    'assigned_user' => null,
                    'labels' => [
                        ['id' => 'label-2', 'name' => 'Support', 'color' => '#3b82f6'],
                        ['id' => 'label-3', 'name' => 'Priority', 'color' => '#ef4444'],
                    ],
                ],
            ],
            'meta' => [
                'hasNextPage' => true,
            ],
        ];

        $selectedConversation = null;
        $messages = null;
        $conversationId = $request->has('conversation')
            ? $request->string('conversation')->toString()
            : $conversations['data'][0]['id'];

        // Mock selected conversation if requested
        if ($conversationId !== '') {
            $selectedConversation = [
                'id' => '01234567-89ab-cdef-0123-456789abcdef',
                'contact' => [
                    'id' => 'contact-1',
                    'display_name' => 'Sarah Johnson',
                    'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Sarah',
                    'email' => 'sarah.johnson@example.com',
                    'phone' => '+1 555-0123',
                    'status' => 'active',
                ],
                'channel' => [
                    'id' => 'channel-1',
                    'provider' => 'telegram',
                    'name' => 'Telegram Support',
                    'status' => 'connected',
                ],
                'status' => 'open',
                'priority' => 'normal',
                'assigned_user' => null,
                'labels' => [
                    ['id' => 'label-1', 'name' => 'Sales', 'color' => '#10b981'],
                ],
                'last_message_at' => now()->subMinutes(5)->toIso8601String(),
            ];

            $messages = [
                'data' => [
                    [
                        'id' => 'msg-1',
                        'conversation_id' => '01234567-89ab-cdef-0123-456789abcdef',
                        'direction' => 'inbound',
                        'type' => 'text',
                        'body' => 'Hi! I have a question about your product pricing. Can you help me understand the different plans?',
                        'status' => 'delivered',
                        'sender' => [
                            'id' => 'contact-1',
                            'name' => 'Sarah Johnson',
                            'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Sarah',
                        ],
                        'attachments' => [],
                        'created_at' => now()->subMinutes(10)->toIso8601String(),
                        'sent_at' => now()->subMinutes(10)->toIso8601String(),
                    ],
                    [
                        'id' => 'msg-2',
                        'conversation_id' => '01234567-89ab-cdef-0123-456789abcdef',
                        'direction' => 'outbound',
                        'type' => 'text',
                        'body' => 'Hello Sarah! I\'d be happy to help you with that. We offer three main plans: Starter, Professional, and Enterprise. What would you like to know?',
                        'status' => 'read',
                        'sender' => [
                            'id' => $user->id,
                            'name' => $user->name,
                            'avatar_url' => $user->photo_url,
                        ],
                        'attachments' => [],
                        'created_at' => now()->subMinutes(8)->toIso8601String(),
                        'sent_at' => now()->subMinutes(8)->toIso8601String(),
                        'read_at' => now()->subMinutes(7)->toIso8601String(),
                    ],
                    [
                        'id' => 'msg-3',
                        'conversation_id' => '01234567-89ab-cdef-0123-456789abcdef',
                        'direction' => 'inbound',
                        'type' => 'text',
                        'body' => 'Thanks! What are the main differences between Professional and Enterprise?',
                        'status' => 'delivered',
                        'sender' => [
                            'id' => 'contact-1',
                            'name' => 'Sarah Johnson',
                            'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Sarah',
                        ],
                        'attachments' => [],
                        'created_at' => now()->subMinutes(5)->toIso8601String(),
                        'sent_at' => now()->subMinutes(5)->toIso8601String(),
                    ],
                    [
                        'id' => 'msg-internal',
                        'conversation_id' => '01234567-89ab-cdef-0123-456789abcdef',
                        'direction' => 'internal',
                        'type' => 'text',
                        'body' => 'This customer looks like a good fit for Enterprise. Let me check if we have any current promotions.',
                        'status' => 'sent',
                        'sender' => [
                            'id' => $user->id,
                            'name' => $user->name,
                            'avatar_url' => $user->photo_url,
                        ],
                        'attachments' => [],
                        'created_at' => now()->subMinutes(4)->toIso8601String(),
                        'sent_at' => now()->subMinutes(4)->toIso8601String(),
                    ],
                ],
                'meta' => [
                    'hasNextPage' => false,
                ],
            ];

            $conversationSummary = collect($conversations['data'])
                ->firstWhere('id', $conversationId);

            if ($conversationSummary) {
                $channel = collect($connectedChannels)
                    ->firstWhere('provider', $conversationSummary['channel']['provider']);

                $selectedConversation['id'] = $conversationSummary['id'];
                $selectedConversation['workspace_id'] = $workspace->id;
                $selectedConversation['contact']['display_name'] = $conversationSummary['contact']['display_name'];
                $selectedConversation['contact']['avatar_url'] = $conversationSummary['contact']['avatar_url'];
                $selectedConversation['contact']['email'] = null;
                $selectedConversation['contact']['phone'] = null;
                $selectedConversation['channel'] = [
                    'id' => $channel['id'] ?? 'demo-'.$conversationSummary['channel']['provider'],
                    'provider' => $conversationSummary['channel']['provider'],
                    'name' => $channel['name'] ?? ucfirst($conversationSummary['channel']['provider']).' (Demo)',
                    'status' => $channel['status'] ?? 'connected',
                ];
                $selectedConversation['status'] = $conversationSummary['status'];
                $selectedConversation['assigned_user'] = $conversationSummary['assigned_user'];
                $selectedConversation['labels'] = $conversationSummary['labels'];

                foreach ($messages['data'] as &$message) {
                    $message['conversation_id'] = $conversationSummary['id'];

                    if ($message['direction'] === 'inbound') {
                        $message['sender']['name'] = $conversationSummary['contact']['display_name'];
                        $message['sender']['avatar_url'] = $conversationSummary['contact']['avatar_url'];
                    }
                }
                unset($message);
            } else {
                $selectedConversation = null;
                $messages = null;
            }
        }

        $filters = [
            'search' => $request->input('search', ''),
            'status' => $request->input('status'),
            'channel' => $request->input('channel'),
            'assignee' => $request->input('assignee'),
            'label' => $request->input('label'),
        ];

        $filterOptions = [
            'channels' => array_map(fn (array $channel): array => [
                'id' => $channel['id'],
                'provider' => $channel['provider'],
                'name' => $channel['name'],
            ], $connectedChannels),
            'assignees' => [
                ['id' => $user->id, 'name' => $user->name, 'avatar_url' => $user->photo_url],
            ],
            'labels' => [
                ['id' => 'label-1', 'name' => 'Sales', 'color' => '#10b981'],
                ['id' => 'label-2', 'name' => 'Support', 'color' => '#3b82f6'],
                ['id' => 'label-3', 'name' => 'Priority', 'color' => '#ef4444'],
            ],
        ];

        $permissions = [
            'manageChannels' => $user->can('manageAccounts', $workspace),
            'assignConversations' => true,
            'sendMessages' => true,
            'editContacts' => true,
        ];

        return Inertia::render('omnichat/Inbox', [
            'conversations' => $conversations,
            'selectedConversation' => $selectedConversation,
            'messages' => $messages,
            'filters' => $filters,
            'filterOptions' => $filterOptions,
            'connectedChannels' => $connectedChannels,
            'permissions' => $permissions,
        ]);
    }
}
