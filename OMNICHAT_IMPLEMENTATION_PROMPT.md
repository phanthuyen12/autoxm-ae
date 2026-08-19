# Omnichat module — product specification and implementation prompt

> Tài liệu này là prompt/đặc tả bàn giao cho UI/UX designer và development team. Module Omnichat phải nằm trong ứng dụng TryPost hiện tại, dùng chung workspace, thành viên, phân quyền, layout và design system. Không xây một ứng dụng hoặc trang quản trị tách biệt.

## 1. Mục tiêu sản phẩm

Xây dựng một hộp thư đa kênh theo phong cách vận hành của Pancake/Chatwoot, cho phép đội ngũ trong một workspace:

- Kết nối và quản lý các kênh nhắn tin được provider hỗ trợ.
- Nhận, đọc và trả lời tin nhắn từ một màn hình tập trung.
- Giao hội thoại cho thành viên hoặc team phụ trách.
- Dùng trạng thái, nhãn, ghi chú nội bộ và câu trả lời nhanh.
- Xem và cập nhật hồ sơ khách hàng bên cạnh hội thoại.
- Theo dõi lịch sử thao tác và bảo đảm không lẫn dữ liệu giữa các workspace.

### Phạm vi MVP

1. Khung UI Omnichat hoàn chỉnh với dữ liệu thật từ database.
2. Danh sách hộp thư và hội thoại, tìm kiếm, lọc, phân trang vô hạn.
3. Chi tiết hội thoại và lịch sử tin nhắn.
4. Gửi tin nhắn văn bản, ảnh và file khi provider cho phép.
5. Hồ sơ khách hàng, identities đa nền tảng, nhãn và ghi chú.
6. Phân công người xử lý, đổi trạng thái, đánh dấu chưa đọc.
7. Webhook inbound, outbound jobs, idempotency và realtime.
8. Provider đầu tiên chỉ được chốt sau khi kiểm tra tài liệu API chính thức và quyền ứng dụng thực tế.

### Ngoài phạm vi MVP

- CRM bán hàng hoàn chỉnh, đơn hàng, tồn kho và thanh toán.
- Tổng đài thoại/video.
- AI tự động trả lời khách hàng khi chưa có cơ chế phê duyệt và audit.
- Đồng bộ lịch sử vô hạn nếu provider không cung cấp API backfill.
- Giả lập khả năng nhắn tin cho một nền tảng không có API tương ứng.

## 2. Nguyên tắc bắt buộc

- Dùng Laravel, Inertia Vue, TypeScript và Tailwind hiện có; không thêm dependency nếu chưa được duyệt.
- Dùng `AppLayout.vue` và sidebar hiện tại. Thêm mục **Omnichat**, không tạo một navigation shell thứ hai.
- Dùng component trong `resources/js/components/ui`; chỉ tạo component mới khi chưa có component phù hợp.
- Mọi truy vấn phải giới hạn bằng `current_workspace_id`. Không tin `workspace_id` gửi từ client.
- Dùng Policy cho từng resource; route model binding vẫn phải kiểm tra resource thuộc workspace hiện tại.
- Frontend gọi backend bằng Wayfinder (`@/actions` hoặc `@/routes`), không hardcode URL.
- Token/secret của provider phải encrypted at rest và không bao giờ serialize ra Inertia props, log hoặc event broadcast.
- Webhook phải xác minh chữ ký, chống replay khi provider hỗ trợ và xử lý idempotent.
- Tất cả outbound API call chạy qua queue, có timeout, retry/backoff và phân loại lỗi retryable/permanent.
- Luôn đọc tài liệu chính thức mới nhất của từng provider trước khi code endpoint, scope, webhook, rate limit hoặc message capability.
- UI phải có light mode, dark mode, keyboard focus, empty/loading/error state và responsive.
- Mọi thay đổi phải có Pest test; PHP phải chạy Pint và frontend phải qua type-check/build.

## 3. Kiến trúc điều hướng

Thêm nhóm hoặc mục chính vào sidebar:

```text
Omnichat
├── Hộp thư                 /omnichat
├── Khách hàng              /omnichat/contacts
├── Kết nối                 /omnichat/channels
├── Câu trả lời nhanh       /omnichat/canned-responses
└── Thiết lập               /omnichat/settings
```

Route đề xuất:

```text
GET    /omnichat
GET    /omnichat/conversations/{conversation}
PATCH  /omnichat/conversations/{conversation}
POST   /omnichat/conversations/{conversation}/messages
POST   /omnichat/conversations/{conversation}/notes
POST   /omnichat/conversations/{conversation}/read
GET    /omnichat/contacts
GET    /omnichat/contacts/{contact}
PATCH  /omnichat/contacts/{contact}
GET    /omnichat/channels
POST   /omnichat/channels/{provider}/connect
DELETE /omnichat/channels/{channel}
ANY    /webhooks/omnichat/{provider}/{channel}
```

Đặt tên route dưới prefix `app.omnichat.*`. Webhook không dùng auth session nhưng bắt buộc provider signature middleware/verification.

## 4. Information architecture và UX

### 4.1 Màn hình Hộp thư — desktop

Màn hình sử dụng toàn bộ phần chiều cao còn lại của `AppLayout`, tránh page scroll bên ngoài. Mỗi panel tự cuộn.

```text
┌──────────────────┬──────────────────────────────────┬──────────────────────┐
│ Conversation list│ Conversation                    │ Customer profile     │
│ 320–380 px       │ min 480 px, flex-1              │ 300–360 px           │
│                  │                                  │                      │
│ Search           │ Header + actions                 │ Contact information  │
│ Filters          │ Message timeline                 │ Channel identities   │
│ Inbox rows       │ Reply/note composer              │ Labels + assignee    │
│ Load more        │                                  │ Notes + activity     │
└──────────────────┴──────────────────────────────────┴──────────────────────┘
```

Sử dụng component resizable hiện có. Lưu kích thước panel trong local storage theo user. Có nút đóng/mở customer panel.

#### Conversation list

- Header: tiêu đề, tổng chưa đọc, refresh và bộ lọc.
- Search có debounce 300–500 ms; tìm theo tên, username, email, số điện thoại và nội dung gần nhất nếu backend hỗ trợ.
- Quick filters: Tất cả, Chưa đọc, Của tôi, Chưa phân công, Đang mở, Đã đóng.
- Advanced filters: channel, provider, assignee, label, status, ngày cập nhật.
- Mỗi row hiển thị avatar, tên khách, provider icon, preview tin cuối, thời gian, unread badge, assignee và label quan trọng.
- Row đang chọn có active state rõ ràng. Tin chưa đọc dùng font weight cao hơn, không chỉ dựa vào màu.
- Sort mặc định: `last_message_at DESC, id DESC`.
- Dùng cursor pagination/infinite scroll; hiển thị skeleton khi tải trang tiếp theo.

#### Conversation header

- Avatar, tên khách, provider/channel và trạng thái hoạt động nếu provider hỗ trợ.
- Actions: giao người xử lý, đổi trạng thái, đánh dấu chưa đọc, thêm label, menu mở rộng.
- Không đặt các destructive action cạnh nút gửi tin nhắn.

#### Message timeline

- Tin inbound căn trái, outbound căn phải, internal note dùng màu riêng và nhãn “Nội bộ”.
- Nhóm các tin liên tiếp cùng sender trong khoảng thời gian ngắn để giảm nhiễu.
- Hiển thị text, image, video, audio, document và unsupported-message placeholder.
- Hiển thị sent/delivered/read/failed khi provider cung cấp trạng thái.
- Có date separator, nút tải lịch sử cũ và nút quay về tin mới nhất.
- Không render HTML không tin cậy. Link phải được sanitize và mở an toàn.
- Optimistic message dùng client UUID; khi server xác nhận thì reconcile, không tạo hai message.

#### Composer

- Hai chế độ: **Trả lời khách hàng** và **Ghi chú nội bộ**; khác màu rõ ràng.
- Textarea tự tăng chiều cao, `Enter` để gửi và `Shift+Enter` xuống dòng; cho phép đổi trong settings.
- Actions: emoji, attachment, canned response; chỉ hiển thị capability provider hỗ trợ.
- Trước khi gửi phải hiển thị channel/account đang dùng.
- Disable composer nếu channel mất kết nối, hội thoại bị khóa hoặc user không có quyền.
- Khi lỗi phải giữ nguyên draft và file; cho phép retry.
- Draft lưu theo `user + conversation` ở client hoặc server, không dùng một draft chung.

#### Customer profile

- Header: avatar, display name, merge indicator và nút chỉnh sửa.
- Thông tin: phone, email, timezone, locale, external IDs và custom fields.
- Channel identities: platform, username, channel, trạng thái kết nối.
- Quản lý label, assignee, owner và contact status.
- Internal notes và activity timeline: assignment, status, label, merge, profile changes.
- MVP không hiển thị “đơn hàng” giả. Chỉ thêm section này khi đã có domain order thật.

### 4.2 Trạng thái responsive

- `>= 1280px`: ba panel.
- `768–1279px`: conversation list + conversation; customer profile mở bằng Sheet/Drawer.
- `< 768px`: mỗi lần một màn hình. Luồng `list → conversation → contact drawer`; nút Back rõ ràng.
- Composer luôn nhìn thấy khi bàn phím mobile mở; dùng safe-area inset khi cần.

### 4.3 Trạng thái hệ thống phải thiết kế

- Không có channel: CTA “Kết nối kênh đầu tiên”.
- Có channel nhưng chưa có hội thoại.
- Không có kết quả tìm kiếm/lọc.
- Conversation chưa được chọn.
- Loading đầu trang, loading thêm, refresh nền.
- Channel disconnected hoặc token hết hạn.
- Provider đang rate-limit hoặc tạm lỗi.
- Outbound message pending, failed, retrying.
- Resource bị agent khác cập nhật.
- User bị mất quyền trong khi đang mở màn hình.

### 4.4 Accessibility và localization

- Tất cả icon-only buttons có accessible name và tooltip.
- Focus order: list → header actions → timeline → composer → customer panel.
- Có visible focus ring và keyboard navigation cho conversation list.
- Màu badge/status đạt contrast; không truyền đạt trạng thái chỉ bằng màu.
- Chuỗi UI đặt trong hệ thống i18n hiện tại, tối thiểu English và Vietnamese.
- Date/time hiển thị theo locale/timezone của user; database lưu UTC.

## 5. Domain model và database

Tất cả primary key dùng UUID theo convention hiện tại. Tên bảng dùng prefix `omnichat_` để domain dễ nhận biết.

### `omnichat_channels`

Một inbox/kênh nhận tin cụ thể, không đồng nhất tuyệt đối với tài khoản dùng để publishing.

```text
id uuid PK
workspace_id uuid FK indexed
social_account_id uuid nullable FK indexed
provider varchar indexed
external_id varchar
name varchar
avatar_url text nullable
status varchar indexed              connected|disconnected|error|pending
access_token text nullable encrypted
refresh_token text nullable encrypted
token_expires_at timestamp nullable
scopes json nullable
capabilities json nullable
settings json nullable
meta json nullable
last_synced_at timestamp nullable
last_error_at timestamp nullable
last_error_message text nullable
timestamps
unique(workspace_id, provider, external_id)
```

`social_account_id` chỉ liên kết khi cùng credential/account có thể tái sử dụng an toàn. Không ép mọi chat channel phải là một `SocialAccount`.

### `omnichat_contacts`

```text
id uuid PK
workspace_id uuid FK indexed
display_name varchar
first_name varchar nullable
last_name varchar nullable
avatar_url text nullable
email varchar nullable indexed
phone varchar nullable indexed
locale varchar nullable
timezone varchar nullable
status varchar indexed              active|blocked|archived
custom_fields json nullable
meta json nullable
last_seen_at timestamp nullable
timestamps
index(workspace_id, updated_at)
```

### `omnichat_contact_identities`

Một contact có thể có nhiều danh tính trên nhiều nền tảng.

```text
id uuid PK
workspace_id uuid FK indexed
contact_id uuid FK indexed
channel_id uuid FK indexed
provider varchar indexed
external_id varchar
username varchar nullable
display_name varchar nullable
avatar_url text nullable
meta json nullable
timestamps
unique(channel_id, external_id)
index(workspace_id, provider, external_id)
```

Không tự động merge contact chỉ dựa trên display name. Email/phone cũng cần quy tắc merge rõ ràng hoặc xác nhận của user.

### `omnichat_conversations`

```text
id uuid PK
workspace_id uuid FK indexed
channel_id uuid FK indexed
contact_id uuid FK indexed
external_id varchar
status varchar indexed              open|pending|resolved|spam
priority varchar indexed            low|normal|high|urgent
assigned_user_id uuid nullable FK indexed
subject varchar nullable
last_message_preview text nullable
last_message_at timestamp nullable indexed
last_inbound_at timestamp nullable
last_outbound_at timestamp nullable
resolved_at timestamp nullable
resolved_by uuid nullable FK
meta json nullable
timestamps
unique(channel_id, external_id)
index(workspace_id, status, last_message_at)
index(workspace_id, assigned_user_id, status, last_message_at)
```

### `omnichat_messages`

```text
id uuid PK
workspace_id uuid FK indexed
conversation_id uuid FK indexed
sender_contact_id uuid nullable FK
sender_user_id uuid nullable FK
external_id varchar nullable
client_id uuid nullable
direction varchar indexed           inbound|outbound|internal
type varchar                        text|image|video|audio|document|location|system|unsupported
body text nullable
status varchar indexed              pending|sent|delivered|read|failed
reply_to_message_id uuid nullable FK
provider_payload json nullable
error_code varchar nullable
error_message text nullable
sent_at timestamp nullable
delivered_at timestamp nullable
read_at timestamp nullable
failed_at timestamp nullable
timestamps
unique(channel_id/external scope must be enforced through a provider-message key)
unique(conversation_id, client_id)
index(conversation_id, created_at, id)
```

Không lưu raw payload chứa token hoặc PII không cần thiết. Nếu cần unique provider message toàn channel, thêm `channel_id` trực tiếp vào bảng và đặt `unique(channel_id, external_id)`.

### Các bảng bổ sung

```text
omnichat_message_attachments
  id, workspace_id, message_id, provider_external_id, type, disk, path,
  original_name, mime_type, size, width, height, duration, meta, timestamps

omnichat_labels
  id, workspace_id, name, color, description, timestamps,
  unique(workspace_id, name)

omnichat_contact_label
  contact_id, label_id, timestamps, unique(contact_id, label_id)

omnichat_conversation_label
  conversation_id, label_id, timestamps, unique(conversation_id, label_id)

omnichat_contact_notes
  id, workspace_id, contact_id, user_id, body, timestamps

omnichat_canned_responses
  id, workspace_id, shortcut, title, body, created_by, updated_by, timestamps,
  unique(workspace_id, shortcut)

omnichat_webhook_events
  id, workspace_id nullable, channel_id nullable, provider, external_event_id,
  event_type, payload, status, attempts, received_at, processed_at, error_message,
  timestamps, unique(provider, external_event_id)

omnichat_activities
  id, workspace_id, conversation_id nullable, contact_id nullable, actor_id nullable,
  type, data, created_at
```

Webhook payload cần retention policy. Dữ liệu nhạy cảm phải được redact hoặc encrypted theo nhu cầu pháp lý.

## 6. Backend class map

Không tạo một `OmnichatService` khổng lồ. Tách domain theo trách nhiệm.

```text
app/
├── Actions/Omnichat/
│   ├── AssignConversation.php
│   ├── ChangeConversationStatus.php
│   ├── CreateInternalNote.php
│   ├── FindOrCreateContact.php
│   ├── FindOrCreateConversation.php
│   ├── MarkConversationAsRead.php
│   ├── MergeContacts.php                  # phase sau
│   ├── ReceiveProviderMessage.php
│   ├── SendConversationMessage.php
│   ├── SyncChannel.php
│   └── UpdateContact.php
├── Contracts/Omnichat/
│   ├── ChannelProvider.php
│   ├── ProviderWebhookVerifier.php
│   └── SendsMessages.php
├── Data/Omnichat/
│   ├── IncomingMessageData.php
│   ├── OutgoingMessageData.php
│   ├── ProviderContactData.php
│   └── ProviderSendResultData.php
├── Enums/Omnichat/
│   ├── ChannelStatus.php
│   ├── ConversationPriority.php
│   ├── ConversationStatus.php
│   ├── MessageDirection.php
│   ├── MessageStatus.php
│   └── MessageType.php
├── Events/Omnichat/
│   ├── ConversationUpdated.php
│   ├── MessageCreated.php
│   └── MessageStatusUpdated.php
├── Http/Controllers/App/Omnichat/
│   ├── ChannelController.php
│   ├── ContactController.php
│   ├── ConversationController.php
│   ├── ConversationMessageController.php
│   ├── ConversationNoteController.php
│   └── InboxController.php
├── Http/Controllers/Webhooks/Omnichat/
│   └── ProviderWebhookController.php
├── Http/Requests/Omnichat/
│   ├── SendMessageRequest.php
│   ├── UpdateContactRequest.php
│   └── UpdateConversationRequest.php
├── Http/Resources/Omnichat/
│   ├── ChannelResource.php
│   ├── ContactResource.php
│   ├── ConversationListResource.php
│   ├── ConversationResource.php
│   └── MessageResource.php
├── Jobs/Omnichat/
│   ├── ProcessWebhookEvent.php
│   ├── SendMessageToProvider.php
│   ├── SyncChannelConversations.php
│   └── SyncMessageStatus.php
├── Models/
│   ├── OmnichatChannel.php
│   ├── OmnichatContact.php
│   ├── OmnichatContactIdentity.php
│   ├── OmnichatConversation.php
│   ├── OmnichatMessage.php
│   ├── OmnichatMessageAttachment.php
│   └── ...
├── Policies/Omnichat/
│   ├── ChannelPolicy.php
│   ├── ContactPolicy.php
│   └── ConversationPolicy.php
└── Services/Omnichat/Providers/
    ├── ProviderManager.php
    ├── Meta/
    │   ├── MetaMessengerProvider.php
    │   ├── MetaWebhookVerifier.php
    │   └── MetaMessageMapper.php
    └── Telegram/
        ├── TelegramChatProvider.php
        ├── TelegramWebhookVerifier.php
        └── TelegramMessageMapper.php
```

### Contract đề xuất

```php
interface ChannelProvider
{
    public function provider(): string;

    public function capabilities(OmnichatChannel $channel): array;

    public function verifyWebhook(Request $request, OmnichatChannel $channel): bool;

    /** @return list<IncomingMessageData> */
    public function parseWebhook(Request $request, OmnichatChannel $channel): array;

    public function send(
        OmnichatChannel $channel,
        OutgoingMessageData $message,
    ): ProviderSendResultData;
}
```

`ProviderManager` resolve implementation bằng enum/provider key. Provider mapper chuyển payload ngoài thành DTO nội bộ; action/domain không được phụ thuộc trực tiếp cấu trúc JSON của Meta, Telegram hoặc provider khác.

### Luồng inbound webhook

```text
Provider webhook
→ resolve channel bằng path token/external id
→ verify signature trước khi parse
→ lưu/find webhook event theo idempotency key
→ trả HTTP thành công nhanh
→ ProcessWebhookEvent job
→ provider mapper
→ FindOrCreateContact + Identity
→ FindOrCreateConversation
→ ReceiveProviderMessage transaction
→ update conversation counters/timestamps
→ broadcast MessageCreated after commit
```

### Luồng outbound message

```text
SendMessageRequest
→ authorize conversation
→ validate provider capability
→ create pending message với client_id
→ dispatch SendMessageToProvider after commit
→ provider.send()
→ update external_id/status
→ broadcast status
→ retry có backoff nếu transient
→ failed vĩnh viễn nếu auth/permission/payload invalid
```

Job gửi phải chống double-send. Không retry mù sau khi provider đã nhận request nhưng response timeout; dùng idempotency key nếu API hỗ trợ, nếu không cần reconciliation strategy.

## 7. Frontend folder map

```text
resources/js/
├── pages/omnichat/
│   ├── Inbox.vue
│   ├── Contacts/Index.vue
│   ├── Contacts/Show.vue
│   ├── Channels/Index.vue
│   ├── CannedResponses/Index.vue
│   └── Settings/Index.vue
├── components/omnichat/
│   ├── inbox/
│   │   ├── OmnichatWorkspace.vue
│   │   ├── ConversationFilters.vue
│   │   ├── ConversationList.vue
│   │   ├── ConversationListItem.vue
│   │   ├── ConversationHeader.vue
│   │   ├── MessageTimeline.vue
│   │   ├── MessageBubble.vue
│   │   ├── MessageAttachment.vue
│   │   ├── MessageComposer.vue
│   │   └── ConversationEmptyState.vue
│   ├── contacts/
│   │   ├── ContactProfilePanel.vue
│   │   ├── ContactIdentityList.vue
│   │   ├── ContactLabels.vue
│   │   ├── ContactNotes.vue
│   │   └── ContactActivity.vue
│   ├── channels/
│   │   ├── ChannelCard.vue
│   │   ├── ChannelConnectDialog.vue
│   │   └── ChannelStatusBadge.vue
│   └── shared/
│       ├── ProviderIcon.vue
│       ├── AssigneePicker.vue
│       ├── LabelPicker.vue
│       └── OmnichatStatusBadge.vue
├── composables/omnichat/
│   ├── useConversationFilters.ts
│   ├── useConversationRealtime.ts
│   ├── useMessageComposer.ts
│   └── useOmnichatDraft.ts
└── types/omnichat/
    ├── channel.ts
    ├── contact.ts
    ├── conversation.ts
    └── message.ts
```

### Frontend state rules

- Server là source of truth; không đưa toàn bộ inbox vào global store nếu chưa cần.
- Filter và selected conversation phản ánh trong query string để refresh/back-forward hoạt động.
- Inertia page cung cấp initial payload. Tin mới và status dùng Echo để patch state cục bộ.
- Khi event đến cho conversation chưa tải, cập nhật preview/unread ở list; không tự động chèn vào timeline khác.
- Deduplicate message theo `id`, `client_id` và `external_id`.
- Không subscribe private channel trước khi authorization endpoint xác nhận user thuộc workspace.
- Khi đổi workspace phải unsubscribe channel cũ, xóa state/draft không thuộc workspace và tải lại dữ liệu.

## 8. Inertia props đề xuất

`Inbox.vue` không nhận một payload khổng lồ. Tách dữ liệu nhẹ và defer phần không cần cho first paint.

```ts
interface OmnichatInboxPageProps {
    conversations: CursorPage<ConversationListItem>;
    selectedConversation: ConversationDetail | null;
    messages: CursorPage<Message> | null;
    filters: ConversationFilters;
    filterOptions: {
        channels: ChannelSummary[];
        assignees: UserSummary[];
        labels: LabelSummary[];
    };
    permissions: {
        manageChannels: boolean;
        assignConversations: boolean;
        sendMessages: boolean;
        editContacts: boolean;
    };
}
```

Chỉ resource serializer quyết định field trả ra client. Không truyền Eloquent model trực tiếp.

## 9. Realtime và concurrency

- Broadcast private workspace channel hoặc conversation channel theo convention Laravel Echo hiện tại.
- Event payload nhỏ: resource id, changed fields và version/timestamp; không broadcast credential/provider payload.
- Broadcast sau khi transaction commit.
- Khi hai agent cùng trả lời, cả hai phải thấy outbound message và người gửi.
- Assignment/status update dùng `updated_at` hoặc version để phát hiện stale write khi cần.
- Presence/typing indicator là phase sau; không để nó chặn MVP.
- Unread count nên tính theo `last_read_at`/read cursor theo user, không dùng một boolean chung nếu nhiều agent.

Để hỗ trợ unread đúng cho nhiều agent, thêm bảng:

```text
omnichat_conversation_user
  conversation_id, user_id, last_read_message_id nullable, last_read_at nullable,
  notification_muted_until nullable, timestamps,
  unique(conversation_id, user_id)
```

## 10. Authorization matrix

Tận dụng role hiện tại của workspace và map permission rõ ràng:

| Khả năng | Owner/Admin | Member/Agent | Viewer |
| --- | --- | --- | --- |
| Xem inbox/contact | Có | Có | Có nếu policy cho phép |
| Gửi tin | Có | Có | Không |
| Ghi chú nội bộ | Có | Có | Không |
| Tự nhận hội thoại | Có | Có | Không |
| Giao cho người khác | Có | Theo permission | Không |
| Sửa contact/label | Có | Theo permission | Không |
| Kết nối/xóa channel | Có | Không mặc định | Không |
| Xóa/ẩn dữ liệu | Có, có audit | Không mặc định | Không |

Không chỉ ẩn button ở frontend; mọi action phải authorize ở backend.

## 11. Provider capability model

Mỗi channel lưu hoặc tính capability, ví dụ:

```json
{
  "send_text": true,
  "send_image": true,
  "send_video": false,
  "send_document": true,
  "reactions": false,
  "read_receipts": true,
  "typing_indicator": false,
  "message_window_ends_at": null
}
```

Composer và validator cùng dùng capability đã normalize. Backend luôn kiểm tra lại. Nếu provider có cửa sổ nhắn tin, template-only mode hoặc giới hạn attachment, UI phải giải thích chính xác thay vì chỉ disable nút.

## 12. Testing strategy

### Feature tests

- User chỉ xem conversation/contact/channel của current workspace.
- Cross-workspace UUID trả về 404/403 theo convention dự án, không rò rỉ dữ liệu.
- Viewer không gửi tin, assign hoặc sửa contact.
- Inbox filter/sort/cursor trả kết quả ổn định.
- Send endpoint tạo đúng một pending message khi client retry cùng `client_id`.
- Webhook signature invalid bị từ chối.
- Cùng webhook event gửi nhiều lần chỉ tạo một message.
- Provider payload tạo đúng contact identity và conversation.
- Internal note không dispatch outbound provider job.
- Disconnected channel không cho gửi và trả lỗi dễ hiểu.
- Job success/failure cập nhật status và broadcast đúng.

### Unit tests

- Từng provider mapper với fixture đã redact.
- Capability validation.
- Retryable/permanent error classification.
- Contact matching không merge nhầm.
- Conversation status transitions.

### Frontend/browser tests

- Mở Omnichat không có JavaScript error.
- Filter và chọn conversation hoạt động bằng keyboard.
- Gửi optimistic message rồi reconcile không duplicate.
- Chuyển reply/internal note không gửi nhầm nội dung ra provider.
- Desktop/tablet/mobile layout và customer drawer.
- Light/dark mode; long text, empty attachment, slow loading và error state.

## 13. Performance budgets

- Inbox initial query không N+1; eager-load contact, channel, assignee và labels cần thiết.
- Conversation list không tải toàn bộ messages/contact activities.
- Message pagination theo cursor `(created_at, id)`.
- Index phải phục vụ workspace + filter + sort phổ biến.
- Webhook controller phản hồi nhanh; không gọi provider API đồng bộ trong request.
- Attachment dùng storage hiện tại, thumbnail/lazy load và giới hạn file theo provider.
- Không broadcast toàn bộ conversation list sau mỗi tin nhắn.

## 14. Security, privacy và audit

- Encrypt credential columns; redact Authorization header, tokens và webhook secret.
- Verify MIME bằng server, không tin filename/client MIME.
- Chặn executable upload; dùng private storage/signed URL nếu nội dung chat riêng tư.
- Sanitize links/content; chống stored XSS trong message, note và contact fields.
- Rate limit send, connect và webhook endpoints phù hợp.
- Audit assignment, status, labels, merge, exports và destructive actions.
- Có retention/deletion strategy cho message, attachment và raw webhook payload.
- Không log nguyên nội dung hội thoại ở production trừ khi có lý do và chính sách rõ ràng.

## 15. Delivery phases

### Phase 0 — Product and provider validation

- Chốt provider đầu tiên, tài khoản test, scope, app review và webhook permissions.
- Lập capability matrix từ tài liệu chính thức.
- Chốt role/permission và retention requirement.

### Phase 1 — UI prototype trong TryPost

- Sidebar route và `Inbox.vue` dùng mock fixtures typed.
- Ba panel, responsive, dark mode và toàn bộ UI state.
- Review UX trước khi khóa schema/API contract.

### Phase 2 — Core domain

- Migrations, models, factories, policies, resources, inbox queries.
- Contact, identity, conversation, message, notes, labels và assignment.
- Pest feature tests cho tenant isolation.

### Phase 3 — Provider integration

- Channel connection, webhook verification, inbound normalization.
- Outbound queue, delivery status, retry/idempotency.
- Provider contract tests với HTTP fake.

### Phase 4 — Realtime and hardening

- Echo events, unread cursor, concurrency behavior.
- Monitoring, rate-limit handling, dead-letter/retry operations.
- Browser tests và load testing cho inbox lớn.

### Phase 5 — Enhancements

- Canned response, automation, merge contact, analytics và AI assist có approval.

## 16. Definition of done

Một phase chỉ hoàn thành khi:

- UX states và responsive behavior trong phase đã được implement.
- Không có hardcoded backend URL ở Vue; Wayfinder types được generate.
- Authorization và workspace scoping có test chống data leak.
- API/provider errors có UI feedback và operational logs an toàn.
- Relevant Pest tests pass.
- `vendor/bin/pint --dirty --format agent` pass sau khi format.
- Frontend format/lint/type-check/build phù hợp pass.
- Không thêm dependency hoặc thay cấu trúc gốc ngoài phạm vi đã duyệt.
- Tài liệu capability của provider khớp API chính thức tại thời điểm triển khai.

## 17. Prompt có thể giao trực tiếp cho development team

```text
Hãy triển khai module Omnichat trong ứng dụng TryPost hiện tại theo tài liệu
docs/OMNICHAT_IMPLEMENTATION_PROMPT.md.

Yêu cầu làm theo từng phase, không triển khai toàn bộ trong một PR. Trước mỗi phase:
1. Kiểm tra package versions và convention của các file sibling.
2. Đọc Laravel Boost docs đúng phiên bản cho Laravel, Inertia, Vue, Tailwind,
   Wayfinder, broadcasting, queue và testing liên quan.
3. Nếu phase liên quan provider, đọc tài liệu API chính thức hiện tại và tạo
   capability matrix; không đoán endpoint, scope hoặc rate limit.
4. Nêu rõ migration/schema, API contract, file sẽ thay đổi và test plan.

Bắt đầu bằng Phase 1: tạo prototype UI /omnichat trong AppLayout hiện tại,
thêm mục Omnichat vào sidebar, sử dụng typed mock fixtures, component UI sẵn có,
dark mode và responsive. Giao diện desktop gồm ba panel: conversation list,
conversation timeline/composer và customer profile. Tablet đưa customer profile
vào drawer; mobile hiển thị một panel tại một thời điểm.

Không thêm provider API, migrations hoặc dependency trong Phase 1. Không hardcode
URL; dùng named routes và Wayfinder. Viết Pest/browser smoke test cần thiết và chạy
verification tối thiểu. Sau Phase 1, dừng để product/UI review trước khi bắt đầu
Core domain.
```

## 18. Các quyết định product cần xác nhận trước Phase 3

1. Provider đầu tiên: Facebook Messenger, Instagram Direct, Telegram hay kênh khác?
2. Những tài khoản/provider app test nào team đang sở hữu và đã được duyệt scope?
3. Agent có được xem mọi hội thoại hay chỉ hội thoại được giao/team của họ?
4. Trạng thái chuẩn là `open/pending/resolved/spam` hay cần pipeline bán hàng riêng?
5. Có yêu cầu lưu/xóa dữ liệu theo thời hạn cụ thể không?
6. Attachment chat dùng private storage bắt buộc hay có trường hợp public?
7. MVP có canned response, merge contact và custom fields hay chuyển sang phase sau?
8. Ngôn ngữ mặc định của module là Vietnamese hay theo locale của từng user?
