<?php

namespace Webkul\Chatter\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Localizable;
use Throwable;
use Webkul\Chatter\Mail\MessageMail;
use Webkul\Chatter\Models\Message;
use Webkul\Chatter\Notifications\ChatterDatabaseNotification;
use Webkul\Chatter\Support\ChatterMentions;
use Webkul\Partner\Models\Partner;
use Webkul\Security\Models\User;
use Webkul\Support\SupportServiceProvider;

class ChatterNotificationService
{
    use Localizable;

    protected string $mailView = 'chatter::mail.message-mail';

    public function notifyFollowers(Message $message): void
    {
        $this->viaDatabase($message);

        $this->viaEmail($message);
    }

    /**
     * Mails every follower with an e-mail address except the author. Each mail is written and
     * rendered in its reader's language (see recipientLocale()), and links to the record only
     * for a reader who can sign in to the panel (see recordUrlFor()).
     */
    protected function viaEmail(Message $message): void
    {
        $record = $message->messageable;

        if (! $record || ! method_exists($record, 'followers')) {
            return;
        }

        $followers = $record->followers()->with('partner')->get();

        if ($followers->isEmpty()) {
            return;
        }

        $causer = $message->causer;
        $authorPartnerId = $this->resolveAuthorPartnerId($causer);

        $from = $this->resolveFrom($message, $causer, $record);
        $recordUrl = $this->resolveRecordUrl($record);

        $accounts = $this->partnerAccounts($followers->pluck('partner_id'));

        $laterAssigneePartnerIds = $this->partnerIdsOfUsers($this->assigneesOfSameSave($message, $record));

        $toldElsewhereUserIds = $this->usersToldElsewhere($message, $record, 'mail');

        foreach ($followers as $follower) {
            $partner = $follower->partner;

            if (! $partner?->email) {
                continue;
            }

            if ($authorPartnerId && (int) $partner->id === (int) $authorPartnerId) {
                continue;
            }

            if (in_array((int) $partner->id, $laterAssigneePartnerIds, true)) {
                continue;
            }

            $account = $accounts->get($partner->id);

            if ($account && in_array((int) $account->id, $toldElsewhereUserIds, true)) {
                continue;
            }

            $locale = $this->recipientLocale($account);

            $payload = $this->withLocale($locale, fn (): array => [
                'record_url'  => $this->recordUrlFor($record, $account, $recordUrl),
                'record_name' => $this->resolveRecordName($record),
                'model_name'  => $this->resolveModelLabel($record),
                'subject'     => __('chatter::filament/resources/actions/chatter/message-action.setup.actions.mail.subject', [
                    'record_name' => $this->resolveRecordName($record),
                ]),
                'content'     => $this->buildContent($message),
                'from'        => $from,
                'to'          => [
                    'address' => $partner->email,
                    'name'    => $partner->name,
                ],
            ]);

            try {
                Mail::to($partner->email, '"'.addslashes((string) $partner->name).'"')
                    ->locale($locale)
                    ->send(new MessageMail($this->mailView, $payload));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    protected function viaDatabase(Message $message): void
    {
        $record = $message->messageable;

        if (! $record || ! method_exists($record, 'followers')) {
            return;
        }

        $causerUserId = $this->resolveCauserUserId($message->causer);
        $recordUrl = $this->resolveRecordUrl($record);

        $mentionedUserIds = $this->notifyMentions($message, $record, $causerUserId, $recordUrl);

        if ($message->type === 'activity') {
            $this->notifyActivityAssignee($message, $record, $causerUserId, $mentionedUserIds, $recordUrl);

            return;
        }

        [$titleKey, $icon, $color] = $this->resolveTypeMeta($message);

        $assignedUserId = $this->resolveAssignedUserId($message, $record);

        if (! $assignedUserId && $message->assigned_to) {
            $assignedUserId = (int) $message->assigned_to;
        }

        if ($assignedUserId && $assignedUserId !== $causerUserId && ! in_array($assignedUserId, $mentionedUserIds, true)) {
            $this->sendAssignedNotification($message, $record, $assignedUserId, $recordUrl);
        }

        $excludedIds = array_merge(
            [$causerUserId, $assignedUserId],
            $mentionedUserIds,
            $this->assigneesOfSameSave($message, $record),
            $this->usersToldElsewhere($message, $record),
        );

        $recipients = $this->resolveFollowerUsers($record, $excludedIds);

        foreach ($recipients as $user) {
            $this->notifyInLanguage($user, fn (): array => [
                __($titleKey, ['causer' => $this->resolveCauserName($message), 'record' => $this->resolveRecordName($record)]),
                $message->type === 'notification'
                    ? ($this->summarizeChanges($message) ?? $this->plainBody($message))
                    : $this->plainBody($message),
            ], $icon, $color, $this->recordUrlFor($record, $user, $recordUrl));
        }
    }

    /**
     * The users the record leaves out of the follower notice of a message, in the bell
     * (`database`) or by mail (`mail`), because they hear of it another way, such as the
     * employee of a time-off request that was approved (Leave::getChatterNoticeSkippedUserIds()).
     *
     * @param  'database'|'mail'  $channel
     * @return array<int, int>
     */
    protected function usersToldElsewhere(Message $message, Model $record, string $channel = 'database'): array
    {
        if (! method_exists($record, 'getChatterNoticeSkippedUserIds')) {
            return [];
        }

        return array_map('intval', $record->getChatterNoticeSkippedUserIds($message, $channel));
    }

    /**
     * The link a notice about the record gives its reader. A follower without a user account (a
     * customer following an invoice or an order) cannot sign in to the panel, so their mail has
     * no link. A record may send a user to a page of its own (getChatterRecordUrlFor()), such
     * as the employee of a time-off request to My Time Off; anyone else gets its usual page.
     */
    protected function recordUrlFor(Model $record, ?User $user, string $recordUrl): string
    {
        if ($user === null) {
            return '';
        }

        if (method_exists($record, 'getChatterRecordUrlFor')) {
            $url = $record->getChatterRecordUrlFor($user);

            if (filled($url)) {
                return (string) $url;
            }
        }

        return $recordUrl;
    }

    protected function resolveAssignedUserId(Message $message, Model $record): ?int
    {
        if ($message->type !== 'notification' || ! method_exists($record, 'resolveChatterAssignedUserId')) {
            return null;
        }

        $properties = is_array($message->properties) ? $message->properties : [];

        return $record->resolveChatterAssignedUserId($properties);
    }

    /**
     * The people a later message of the same save hands the record to, such as the person
     * put on a task that is being created. That message tells them «… assigned X to you»,
     * so the creation itself is not announced to them a second time.
     *
     * @return array<int, int>
     */
    protected function assigneesOfSameSave(Message $message, Model $record): array
    {
        if ($message->type !== 'notification' || $message->event !== 'created' || ! $message->created_at) {
            return [];
        }

        return Message::query()
            ->where('messageable_type', $message->messageable_type)
            ->where('messageable_id', $message->messageable_id)
            ->where('type', 'notification')
            ->where('id', '>', $message->getKey())
            ->where('causer_type', $message->causer_type)
            ->where('causer_id', $message->causer_id)
            ->where('created_at', '<=', $message->created_at->copy()->addSeconds(10))
            ->get()
            ->map(fn (Message $later): ?int => $this->resolveAssignedUserId($later, $record) ?? ($later->assigned_to ? (int) $later->assigned_to : null))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, int>
     */
    protected function partnerIdsOfUsers(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $userIds)
            ->whereNotNull('partner_id')
            ->pluck('partner_id')
            ->map(fn (mixed $partnerId): int => (int) $partnerId)
            ->all();
    }

    protected function sendAssignedNotification(Message $message, Model $record, int $assigneeId, string $recordUrl): void
    {
        $assignee = User::find($assigneeId);

        if (! $assignee) {
            return;
        }

        $this->notifyInLanguage($assignee, fn (): array => [
            __('chatter::notifications.database.assigned.title', ['causer' => $this->resolveCauserName($message), 'record' => $this->resolveRecordName($record)]),
            __('chatter::notifications.database.assigned.body', ['record' => $this->resolveRecordName($record)]),
        ], 'heroicon-o-user-plus', 'info', $this->recordUrlFor($record, $assignee, $recordUrl));
    }

    /**
     * The logged changes of a message as one short line of escaped text in the current
     * language, or null when it logged none.
     */
    protected function summarizeChanges(Message $message): ?string
    {
        $lines = $this->changeLines($message, 60);

        if ($lines === []) {
            return null;
        }

        $summary = array_shift($lines);

        foreach ($lines as $line) {
            if (mb_strlen($summary.' · '.$line) > 160) {
                $summary .= ' · …';

                break;
            }

            $summary .= ' · '.$line;
        }

        return e($summary);
    }

    /**
     * The logged changes of a message as plain text lines, «label: old → new», in the current
     * language, calendar and number format (see Message::changeRows()). The arrow points from
     * the old value to the new one in right-to-left languages too, and each value is isolated
     * so a Latin value or a number cannot turn the line around. A value limit shortens each value
     * before it is isolated, so a shortened line never ends inside an isolate.
     *
     * @return array<int, string>
     */
    protected function changeLines(Message $message, ?int $valueLimit = null): array
    {
        $arrow = SupportServiceProvider::isRtl() ? '←' : '→';

        $lines = [];

        foreach ($message->changeRows() as $label => $change) {
            $oldValue = $this->changeText($change['old_value'] ?? null, $valueLimit);
            $newValue = $this->changeText($change['new_value'] ?? null, $valueLimit);

            if ($oldValue !== null && $newValue !== null) {
                $lines[] = $label.': '.$oldValue.' '.$arrow.' '.$newValue;
            } elseif ($newValue !== null) {
                $lines[] = $label.': '.$newValue;
            } elseif ($oldValue !== null) {
                $lines[] = $label.': '.$oldValue;
            }
        }

        return $lines;
    }

    /**
     * A formatted change value as isolated text, shortened to the limit when one is given, or null
     * when it is empty.
     */
    protected function changeText(mixed $value, ?int $limit = null): ?string
    {
        if (is_bool($value)) {
            $value = __('chatter::traits/has-log-activity.values.'.($value ? 'yes' : 'no'));
        }

        if (is_array($value)) {
            $value = collect($value)->flatten()->filter(fn (mixed $item): bool => is_scalar($item) && $item !== '')->implode(', ');
        }

        if (! is_scalar($value) || (string) $value === '') {
            return null;
        }

        $text = preg_replace('/[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', (string) $value) ?? (string) $value;

        if ($limit !== null) {
            $text = Str::limit($text, $limit, '…');
        }

        return "\u{2068}".$text."\u{2069}";
    }

    /**
     * Notifies the users a message mentions, each in their language, and makes them followers.
     *
     * @return array<int, int> ids of the mentioned users who were notified
     */
    protected function notifyMentions(Message $message, Model $record, ?int $causerUserId, string $recordUrl): array
    {
        $mentionedIds = ChatterMentions::extractUserIds($message->body);

        if (empty($mentionedIds)) {
            return [];
        }

        $users = User::with('partner')
            ->whereIn('id', $mentionedIds)
            ->when($causerUserId, fn ($query) => $query->where('id', '!=', $causerUserId))
            ->get();

        if ($users->isEmpty()) {
            return [];
        }

        foreach ($users as $user) {
            if ($user->partner) {
                $record->addFollower($user->partner);
            }

            $this->notifyInLanguage($user, fn (): array => [
                __('chatter::notifications.database.mention.title', ['causer' => $this->resolveCauserName($message), 'record' => $this->resolveRecordName($record)]),
                $this->plainBody($message),
            ], 'heroicon-o-at-symbol', 'warning', $this->recordUrlFor($record, $user, $recordUrl));
        }

        return $users->pluck('id')->all();
    }

    protected function notifyActivityAssignee(Message $message, Model $record, ?int $causerUserId, array $mentionedUserIds, string $recordUrl): void
    {
        $assigneeId = $message->assigned_to;

        if (! $assigneeId || (int) $assigneeId === (int) $causerUserId || in_array((int) $assigneeId, $mentionedUserIds, true)) {
            return;
        }

        $assignee = User::find($assigneeId);

        if (! $assignee) {
            return;
        }

        $this->notifyInLanguage($assignee, fn (): array => [
            __('chatter::notifications.database.activity.title', ['causer' => $this->resolveCauserName($message), 'record' => $this->resolveRecordName($record)]),
            $this->plainBody($message),
        ], 'heroicon-o-clock', 'info', $this->recordUrlFor($record, $assignee, $recordUrl));
    }

    /**
     * Sends a bell notification to a user in their language: the title and body are written
     * in it here, and the queued notification is rendered in it when the queue sends it.
     *
     * @param  Closure(): array{0: string, 1: ?string}  $content  the title and the body
     */
    protected function notifyInLanguage(User $user, Closure $content, string $icon, string $color, string $url): void
    {
        $locale = $this->recipientLocale($user);

        [$title, $body] = $this->withLocale($locale, $content);

        $user->notify((new ChatterDatabaseNotification($title, $body, $icon, $color, $url))->locale($locale));
    }

    /**
     * The language a recipient reads in: the user's own language when it is a supported one,
     * else the language the installation was set up in. A partner without a user account reads
     * in that language too. The current language is the author's, so it is never used.
     */
    protected function recipientLocale(?User $user): string
    {
        $language = $user?->language;

        if (is_string($language) && array_key_exists($language, config('app.supported_locales', []))) {
            return $language;
        }

        return (string) (config('app.default_locale') ?: config('app.fallback_locale') ?: 'en');
    }

    /**
     * The users who follow a record, except the excluded ones. A follower is a user when the
     * followed partner is that user's own partner (see partnerAccounts()).
     *
     * @param  array<int, int|null>  $excludedIds
     * @return Collection<int, User>
     */
    protected function resolveFollowerUsers(Model $record, array $excludedIds): Collection
    {
        $excludedIds = array_map('intval', array_filter($excludedIds));

        return $this->partnerAccounts($record->followers()->pluck('partner_id'))
            ->reject(fn (User $user): bool => in_array((int) $user->id, $excludedIds, true))
            ->unique('id')
            ->values();
    }

    /**
     * The user accounts of partners, keyed by partner id. A partner's account is the user whose
     * own partner it is (users.partner_id), the way followers are added for users; the partner's
     * user_id names its salesperson, who is not the partner.
     *
     * @param  iterable<int, int|null>  $partnerIds
     * @return Collection<int, User>
     */
    protected function partnerAccounts(iterable $partnerIds): Collection
    {
        $partnerIds = collect($partnerIds)->filter()->unique()->values();

        if ($partnerIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->whereIn('partner_id', $partnerIds)
            ->get()
            ->keyBy('partner_id');
    }

    protected function resolveTypeMeta(Message $message): array
    {
        if ($message->type === 'notification') {
            return match ($message->event) {
                'created' => ['chatter::notifications.database.created.title', 'heroicon-o-plus-circle', 'success'],
                default   => ['chatter::notifications.database.updated.title', 'heroicon-o-pencil-square', 'primary'],
            };
        }

        return ['chatter::notifications.database.message.title', 'heroicon-o-chat-bubble-left-ellipsis', 'primary'];
    }

    /**
     * The author's name, or «Someone» in the current language when the message has none.
     */
    protected function resolveCauserName(Message $message): string
    {
        return (string) ($message->causer?->name ?? __('chatter::notifications.someone'));
    }

    protected function resolveCauserUserId(mixed $causer): ?int
    {
        if (! $causer) {
            return null;
        }

        if ($causer instanceof User) {
            return (int) $causer->id;
        }

        return isset($causer->user_id) ? (int) $causer->user_id : null;
    }

    /**
     * The message as one short line of escaped text: the head, style and script blocks of a
     * mailed page are dropped with their content, the tags are removed and the white space is
     * collapsed.
     */
    protected function plainBody(Message $message): string
    {
        $content = $this->messageBody($message);

        $content = preg_replace('/<(head|style|script)\b[^>]*>.*?<\/\1\s*>/is', ' ', $content) ?? $content;

        $content = html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6]|\/tr)\b[^>]*>/i', ' ', $content) ?? $content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $content = preg_replace('/[\s\x{00A0}]+/u', ' ', $content) ?? $content;

        return e(Str::limit(trim($content), 140));
    }

    /**
     * The body of a message in the current language. A change-log message stores the sentence
     * «The invoice was updated» in its author's language (see HasLogActivity); when the stored
     * body is that sentence in a supported language, it is written again in the current one.
     * Any other body is the author's own text and is kept as it is.
     */
    protected function messageBody(Message $message): string
    {
        $body = (string) ($message->body ?? $message->summary ?? '');

        $record = $message->messageable;

        if ($message->type !== 'notification' || ! is_string($message->event) || ! $record || ! method_exists($record, 'getModelTitle')) {
            return $body;
        }

        $key = 'chatter::traits/has-log-activity.activity-log-failed.events.'.str_replace('_', '-', $message->event);

        if (! trans()->has($key)) {
            return $body;
        }

        $sentence = fn (): string => (string) __($key, ['model' => $record->getModelTitle()]);

        foreach (array_keys(config('app.supported_locales', [])) as $locale) {
            if ($this->withLocale((string) $locale, $sentence) === $body) {
                return $sentence();
            }
        }

        return $body;
    }

    protected function buildContent(Message $message): string
    {
        $content = $this->messageBody($message);

        $changes = is_array($message->properties) ? $message->properties : [];

        if ($message->event === 'created' || empty($changes)) {
            return $content;
        }

        $lines = $this->changeLines($message);

        if ($lines === []) {
            return $content;
        }

        return $content.'<ul><li>'.implode('</li><li>', array_map('e', $lines)).'</li></ul>';
    }

    protected function resolveAuthorPartnerId(mixed $causer): ?int
    {
        if (! $causer) {
            return null;
        }

        if ($causer instanceof Partner) {
            return (int) $causer->id;
        }

        return $causer->partner_id ? (int) $causer->partner_id : null;
    }

    protected function resolveFrom(Message $message, mixed $causer, mixed $record): array
    {
        $from = [
            'address' => $causer?->email ?? config('mail.from.address'),
            'name'    => $causer?->name ?? config('mail.from.name'),
        ];

        $company = $message->company ?? ($record->company ?? null);

        if ($company) {
            $from['company'] = $company->toArray();
        }

        return $from;
    }

    /**
     * The name a person reads for the record, in the current language. A model may name
     * itself (getChatterRecordName()); otherwise its name or title is used, and a record
     * that has neither is called by its kind and number («Time Off #6»), never by a bare id.
     */
    protected function resolveRecordName(mixed $record): string
    {
        if (method_exists($record, 'getChatterRecordName')) {
            $name = $record->getChatterRecordName();

            if (filled($name)) {
                return (string) $name;
            }
        }

        $attribute = property_exists($record, 'recordTitleAttribute') ? $record->recordTitleAttribute : null;

        $name = $record->name
            ?? ($attribute ? $record->getAttribute($attribute) : null)
            ?? $record->title;

        if (filled($name)) {
            return (string) $name;
        }

        return __('chatter::notifications.record-fallback', [
            'model' => $record instanceof Model ? $this->resolveModelLabel($record) : __('chatter::traits/has-chatter.model-label'),
            'id'    => $record->getKey(),
        ]);
    }

    /**
     * The translated name of the record's kind, for the «View :model_name» button. Records without chatter resource lookup fall back to a translated generic name, never the class name.
     */
    protected function resolveModelLabel(Model $record): string
    {
        if (method_exists($record, 'getChatterModelLabel')) {
            return $record->getChatterModelLabel();
        }

        return __('chatter::traits/has-chatter.model-label');
    }

    protected function resolveRecordUrl(mixed $record): string
    {
        if (method_exists($record, 'getChatterResourceUrl')) {
            return (string) $record->getChatterResourceUrl();
        }

        return '';
    }
}
