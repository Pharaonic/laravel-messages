<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Pharaonic\Laravel\Files\Concerns\HasFiles;
use Pharaonic\Laravel\Files\Contracts\HasFilesContract;
use Pharaonic\Laravel\Files\Definitions\File;
use Pharaonic\Laravel\Messages\Actions\CheckMessageable;
use Pharaonic\Laravel\Messages\Actions\MarkMessage;
use Pharaonic\Laravel\Messages\Actions\SendMessage;
use Pharaonic\Laravel\Messages\Services\MessageEvents;
use Pharaonic\Laravel\Messages\Services\Settings;

/**
 * A message sent through a contact form, by a guest or by a model (the sender),
 * with an optional attachment read through file('attachment').
 *
 * @property int $id
 * @property string|null $name
 * @property string|null $email
 * @property string|null $mobile_code
 * @property string|null $mobile_number
 * @property string|null $subject
 * @property string $message
 * @property string|null $ip
 * @property \Illuminate\Support\Carbon|null $read_at
 * @property string|null $sender_type
 * @property string|null $sender_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Model|null $sender
 *
 * @phpstan-consistent-constructor
 */
class Message extends Model implements HasFilesContract
{
    use HasFiles;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name', 'email',
        'mobile_code', 'mobile_number',
        'subject', 'message',
        'ip',
        'attachment',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'read_at' => 'datetime',
    ];

    /**
     * Declared so send() can build `new static` for subclasses.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * @return string
     */
    public function getTable()
    {
        return $this->table ?: Settings::table();
    }

    /**
     * @return string|null
     */
    public function getConnectionName()
    {
        return parent::getConnectionName() ?: Settings::connection();
    }

    /**
     * @return array<int, \Pharaonic\Laravel\Files\Definitions\AbstractFile>
     */
    public function fileables(): array
    {
        $attachment = File::make('attachment')->path(Settings::attachmentPath());
        $disk = Settings::attachmentDisk();

        return [$disk === null ? $attachment : $attachment->disk($disk)];
    }

    /**
     * Store a message from attributes the application already validated.
     *
     * The sender's name, email, mobile_code and mobile_number fill the
     * ones the attributes leave out or set to null. MessageReceived is
     * dispatched once the message and its attachment are stored and the
     * outermost transaction committed. When a model listener cancels the
     * save, nothing is stored or dispatched and the unsaved message is
     * returned (`exists` is false).
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws \InvalidArgumentException when the sender is not saved.
     */
    public static function send(array $attributes, ?Model $sender = null, ?UploadedFile $attachment = null): static
    {
        $message = new static;
        (new SendMessage)->handle($message, $attributes, $sender, $attachment);

        return $message;
    }

    /**
     * Run the callback without dispatching MessageReceived for the messages it
     * sends, including when their transaction commits after the callback returned.
     * Scopes nest; Eloquent's own model events and other events still run.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public static function withoutMessageEvents(callable $callback): mixed
    {
        return MessageEvents::instance()->without($callback);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function sender()
    {
        return $this->morphTo();
    }

    public function isRead(): bool
    {
        return $this->getAttribute('read_at') !== null;
    }

    public function isUnread(): bool
    {
        return ! $this->isRead();
    }

    /**
     * Mark a saved message as read. A message already read keeps its read time.
     *
     * @return bool false when the message is not saved.
     */
    public function markAsRead(): bool
    {
        return (new MarkMessage)->handle($this, true);
    }

    /**
     * Mark a saved message as unread.
     *
     * @return bool false when the message is not saved.
     */
    public function markAsUnread(): bool
    {
        return (new MarkMessage)->handle($this, false);
    }

    /**
     * Messages that were read.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeRead(Builder $query): Builder
    {
        $query->whereNotNull($this->qualifyColumn('read_at'));

        return $query;
    }

    /**
     * Messages that were not read yet.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeUnread(Builder $query): Builder
    {
        $query->whereNull($this->qualifyColumn('read_at'));

        return $query;
    }

    /**
     * Whether the request's IP sent no message in the last $minutes minutes.
     *
     * @deprecated since 6.0.0, throttle with Laravel's RateLimiter.
     */
    public static function messageable(Request $request, int $minutes = 10): bool
    {
        return (new CheckMessageable)->handle($request->ip(), $minutes);
    }

    /**
     * The 1.x `IP` attribute. PHP method names ignore case, so it also serves
     * `ip`, returning the raw value.
     *
     * @deprecated since 6.0.0, read `ip`.
     */
    public function getIPAttribute(): ?string
    {
        $ip = $this->attributes['ip'] ?? null;

        return is_string($ip) ? $ip : null;
    }

    /**
     * The 1.x `has_read` attribute.
     *
     * @deprecated since 6.0.0, use isRead() or `read_at`.
     */
    public function getHasReadAttribute(): bool
    {
        return $this->isRead();
    }
}
