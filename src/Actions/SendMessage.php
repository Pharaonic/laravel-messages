<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\MessageEvents;
use Pharaonic\Laravel\Messages\Services\Settings;

/**
 * Store a new message, its sender and its attachment in one transaction, then
 * dispatch MessageReceived once the outermost transaction of the message's
 * connection commits (never when it rolls back, nor when a model listener
 * cancels the save).
 *
 * @internal
 */
final class SendMessage
{
    /**
     * The sender attributes that fill the ones the message leaves out.
     */
    private const SENDER_ATTRIBUTES = ['name', 'email', 'mobile_code', 'mobile_number'];

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidArgumentException when the sender is not saved.
     */
    public function handle(Message $message, array $attributes, ?Model $sender, ?UploadedFile $attachment): void
    {
        if ($sender !== null && ! $sender->exists) {
            throw new InvalidArgumentException(Settings::translate('unsaved_sender'));
        }

        if ($sender !== null) {
            foreach (self::SENDER_ATTRIBUTES as $key) {
                if (($attributes[$key] ?? null) === null && $sender->getAttribute($key) !== null) {
                    $attributes[$key] = $sender->getAttribute($key);
                }
            }
        }

        if ($attachment !== null) {
            $attributes['attachment'] = $attachment;
        }

        // The sender and the read state never come from the attributes: they are not fillable,
        // and the sender is set after filling, from the argument only.
        $message->fill($attributes);

        if ($sender !== null) {
            $message->sender()->associate($sender);
        }

        // Decided now, so a commit after a withoutMessageEvents() scope ended keeps it.
        $events = MessageEvents::instance();
        $dispatch = $events->enabled();

        // A model listener can cancel the save without an exception: nothing is stored, so nothing is dispatched.
        $saved = $message->getConnection()->transaction(fn (): bool => $message->save());

        if ($saved && $dispatch) {
            $events->received($message);
        }
    }
}
