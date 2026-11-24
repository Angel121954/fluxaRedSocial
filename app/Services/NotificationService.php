<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\NotificationCreated;
use App\Jobs\SendGroupedLikePush;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\Project;
use App\Models\SkillEndorsement;
use App\Models\User;
use App\Notifications\WebPushNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification as NotificationFacade;

final class NotificationService
{
    public static function createNotification(
        int $userId,
        string $type,
        string $title,
        string $body,
        ?string $link = null,
        ?int $fromUserId = null,
        ?int $referenceId = null,
        ?string $referenceType = null,
        bool $broadcast = true,
        bool $skipPush = false,
        ?string $groupKey = null
    ): Notification {
        $notification = Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'from_user_id' => $fromUserId,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'group_key' => $groupKey,
        ]);

        if ($broadcast) {
            Event::dispatch(new NotificationCreated($notification));
        }

        if (! $skipPush) {
            self::sendPushForNotification($notification);
        }

        return $notification;
    }

    private static function sendPushForNotification(Notification $notification): void
    {
        $prefs = NotificationPreference::where('user_id', $notification->user_id)->first();

        if (! $prefs || ! $prefs->push_enabled) {
            return;
        }

        $flag = self::getPreferenceFlag($notification->type);

        if ($flag && ! $prefs->$flag) {
            return;
        }

        $user = User::find($notification->user_id);

        if (! $user || $user->pushSubscriptions()->doesntExist()) {
            return;
        }

        $rateKey = "push.rate.{$notification->user_id}.{$notification->type}";

        if (Cache::has($rateKey)) {
            return;
        }

        Cache::put($rateKey, true, 30);

        NotificationFacade::send($user, new WebPushNotification(
            title: $notification->title,
            body: $notification->body,
            link: $notification->link,
        ));
    }

    private static function bumpGroupedLike(
        int $userId,
        string $groupKey,
        int $fromUserId,
        string $target,
        string $link,
    ): ?Notification {
        return DB::transaction(function () use ($userId, $groupKey, $fromUserId, $target, $link): ?Notification {
            $notification = Notification::query()
                ->where('user_id', $userId)
                ->where('group_key', $groupKey)
                ->where('is_read', false)
                ->where('created_at', '>=', now()->subHour())
                ->lockForUpdate()
                ->first();

            if (! $notification) {
                return null;
            }

            $notification->increment('group_count');
            $notification->refresh();

            $others = max(1, $notification->group_count - 1);
            $people = $others === 1 ? 'persona más dio' : 'personas más dieron';

            $notification->forceFill([
                'title' => 'Nuevos likes',
                'body' => "y {$others} {$people} like a tu {$target}",
                'link' => $link,
                'from_user_id' => $fromUserId,
            ])->save();

            return $notification;
        });
    }

    private static function getPreferenceFlag(string $type): ?string
    {
        return match ($type) {
            Notification::TYPE_FOLLOW => 'notify_followers',
            Notification::TYPE_COMMENT => 'notify_comments',
            Notification::TYPE_LIKE => 'notify_comments',
            Notification::TYPE_MENTION => 'notify_mentions',
            default => null,
        };
    }

    private static function projectLink(int $projectId): string
    {
        $slug = Project::whereKey($projectId)->value('slug');

        return $slug ? "/projects/{$slug}" : "/projects/{$projectId}";
    }

    public static function queueLikePush(
        int $userId,
        string $likerName,
        int $referenceId,
        string $referenceType,
        string $link,
    ): void {
        $key = "push.pending_likes.{$userId}.{$referenceType}.{$referenceId}";
        $lockKey = "push.pending_likes.lock.{$userId}.{$referenceType}.{$referenceId}";
        $ttl = now()->addSeconds(45);

        $pending = Cache::pull($key) ?? ['names' => []];

        if (! in_array($likerName, $pending['names'], true)) {
            $pending['names'][] = $likerName;
        }

        $pending['count'] = count($pending['names']);

        Cache::put($key, $pending, $ttl);

        if (! Cache::has($lockKey)) {
            Cache::put($lockKey, true, $ttl);

            SendGroupedLikePush::dispatch(
                userId: $userId,
                referenceId: $referenceId,
                referenceType: $referenceType,
                link: $link,
            )->delay(now()->addSeconds(30));
        }
    }

    public static function notifyNewMessage(int $recipientId, int $senderId, int $conversationId, string $senderName): Notification
    {
        return self::createNotification(
            userId: $recipientId,
            type: Notification::TYPE_MESSAGE,
            title: 'Nuevo mensaje',
            body: "{$senderName} te ha enviado un mensaje",
            link: "/messages/{$conversationId}",
            fromUserId: $senderId,
            referenceId: $conversationId,
            referenceType: 'conversation'
        );
    }

    public static function notifyNewFollower(int $recipientId, int $followerId, string $followerName): Notification
    {
        $followerUsername = User::where('id', $followerId)->value('username');

        return self::createNotification(
            userId: $recipientId,
            type: Notification::TYPE_FOLLOW,
            title: 'Nuevo seguidor',
            body: 'comenzó a seguirte',
            link: $followerUsername ? "/profile/{$followerUsername}" : '#',
            fromUserId: $followerId,
            referenceId: $followerId,
            referenceType: 'user'
        );
    }

    public static function notifyProjectLike(int $ownerId, int $likerId, string $likerName, int $projectId, string $projectTitle): Notification
    {
        $groupKey = 'like:project:'.$projectId;
        $link = self::projectLink($projectId);

        $notification = self::bumpGroupedLike(
            userId: $ownerId,
            groupKey: $groupKey,
            fromUserId: $likerId,
            target: "proyecto \"{$projectTitle}\"",
            link: $link,
        ) ?? self::createNotification(
            userId: $ownerId,
            type: Notification::TYPE_LIKE,
            title: 'Nuevo like',
            body: "{$likerName} dio like a tu proyecto \"{$projectTitle}\"",
            link: $link,
            fromUserId: $likerId,
            referenceId: $projectId,
            referenceType: 'project',
            skipPush: true,
            groupKey: $groupKey,
        );

        self::queueLikePush(
            userId: $ownerId,
            likerName: $likerName,
            referenceId: $projectId,
            referenceType: 'project',
            link: $notification->link,
        );

        return $notification;
    }

    public static function notifyProjectComment(int $ownerId, int $commenterId, string $commenterName, int $projectId, string $projectTitle): Notification
    {
        return self::createNotification(
            userId: $ownerId,
            type: Notification::TYPE_COMMENT,
            title: 'Nuevo comentario',
            body: "comentó en tu proyecto \"{$projectTitle}\"",
            link: self::projectLink($projectId),
            fromUserId: $commenterId,
            referenceId: $projectId,
            referenceType: 'project'
        );
    }

    public static function notifyCommentReply(int $commentOwnerId, int $replierId, string $replierName, int $projectId, string $projectTitle): Notification
    {
        return self::createNotification(
            userId: $commentOwnerId,
            type: Notification::TYPE_COMMENT,
            title: 'Nueva respuesta',
            body: "respondió a tu comentario en \"{$projectTitle}\"",
            link: self::projectLink($projectId),
            fromUserId: $replierId,
            referenceId: $projectId,
            referenceType: 'project'
        );
    }

    public static function notifyEndorsement(int $recipientId, int $endorserId, string $endorserName, int $projectId, string $projectTitle, string $skillType): Notification
    {
        $skillLabel = SkillEndorsement::SKILLS[$skillType]['label'] ?? $skillType;

        return self::createNotification(
            userId: $recipientId,
            type: 'endorsement',
            title: 'Nueva recomendación',
            body: "te recomendó en {$skillLabel} en \"{$projectTitle}\"",
            link: self::projectLink($projectId),
            fromUserId: $endorserId,
            referenceId: $projectId,
            referenceType: 'project'
        );
    }

    public static function notifyMention(int $mentionedId, int $mentionerId, string $mentionerName, int $referenceId, string $referenceType, ?string $link = null): Notification
    {
        return self::createNotification(
            userId: $mentionedId,
            type: Notification::TYPE_MENTION,
            title: 'Te mencionaron',
            body: "{$mentionerName} te mencionó",
            link: $link ?? "/{$referenceType}/{$referenceId}",
            fromUserId: $mentionerId,
            referenceId: $referenceId,
            referenceType: $referenceType
        );
    }

    /**
     * @param  array<int, int>  $excludedUserIds
     */
    public static function notifyMentions(
        string $content,
        User $author,
        string $link,
        int $referenceId,
        string $referenceType,
        array $excludedUserIds = [],
    ): void {
        preg_match_all('/(?<![\w])@([A-Za-z0-9_]{3,30})/', $content, $matches);

        $usernames = collect($matches[1] ?? [])
            ->map(fn (string $username): string => strtolower($username))
            ->unique()
            ->reject(fn (string $username): bool => $username === strtolower((string) $author->username))
            ->values();

        if ($usernames->isEmpty()) {
            return;
        }

        User::query()
            ->whereIn('username', $usernames)
            ->visible()
            ->where('role', '!=', 'guest')
            ->when($excludedUserIds !== [], fn ($query) => $query->whereNotIn('id', $excludedUserIds))
            ->whereNotIn('id', $author->blockedUserIds())
            ->get()
            ->each(function (User $mentioned) use ($author, $link, $referenceId, $referenceType): void {
                self::notifyMention(
                    $mentioned->id,
                    $author->id,
                    $author->name,
                    $referenceId,
                    $referenceType,
                    $link,
                );
            });
    }

    public static function notifyCommentLike(int $commentOwnerId, int $likerId, string $likerName, int $commentId, int $projectId, string $projectTitle): Notification
    {
        $groupKey = 'like:comment:'.$commentId;
        $link = self::projectLink($projectId);

        $notification = self::bumpGroupedLike(
            userId: $commentOwnerId,
            groupKey: $groupKey,
            fromUserId: $likerId,
            target: "comentario en \"{$projectTitle}\"",
            link: $link,
        ) ?? self::createNotification(
            userId: $commentOwnerId,
            type: Notification::TYPE_LIKE,
            title: 'Like en tu comentario',
            body: "{$likerName} dio like a tu comentario en \"{$projectTitle}\"",
            link: $link,
            fromUserId: $likerId,
            referenceId: $commentId,
            referenceType: 'comment',
            skipPush: true,
            groupKey: $groupKey,
        );

        self::queueLikePush(
            userId: $commentOwnerId,
            likerName: $likerName,
            referenceId: $commentId,
            referenceType: 'comment',
            link: $notification->link,
        );

        return $notification;
    }

    public static function notifyDiaryResponseComment(int $responseOwnerId, int $commenterId, string $commenterName): Notification
    {
        return self::createNotification(
            userId: $responseOwnerId,
            type: Notification::TYPE_COMMENT,
            title: 'Nuevo comentario',
            body: "{$commenterName} comentó en tu respuesta del diario",
            link: '/diary',
            fromUserId: $commenterId,
            referenceId: null,
            referenceType: 'diary'
        );
    }

    public static function notifyDiaryResponseLike(int $responseOwnerId, int $likerId, string $likerName): Notification
    {
        return self::createNotification(
            userId: $responseOwnerId,
            type: Notification::TYPE_LIKE,
            title: 'Like en tu respuesta',
            body: 'dio like a tu respuesta del diario',
            link: '/diary',
            fromUserId: $likerId,
            referenceId: null,
            referenceType: 'diary'
        );
    }

    public static function notifyDiaryResponseBookmark(int $responseOwnerId, int $bookmarkerId, string $bookmarkerName): Notification
    {
        return self::createNotification(
            userId: $responseOwnerId,
            type: Notification::TYPE_BOOKMARK,
            title: 'Guardaron tu respuesta',
            body: 'guardó tu respuesta del diario en favoritos',
            link: '/diary',
            fromUserId: $bookmarkerId,
            referenceId: null,
            referenceType: 'diary'
        );
    }

    public static function notifySuggestionApproved(int $recipientId, int $adminId, int $suggestionId): Notification
    {
        return self::createNotification(
            userId: $recipientId,
            type: Notification::TYPE_SUGGESTION,
            title: 'Sugerencia aprobada',
            body: 'Fluxa aprobó tu sugerencia. ¡Pronto la implementaremos!',
            link: route('suggestions.create'),
            fromUserId: null,
            referenceId: $suggestionId,
            referenceType: 'suggestion'
        );
    }
}
