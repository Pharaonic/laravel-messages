<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Connection
    |--------------------------------------------------------------------------
    |
    | The database connection of the messages table. `null` uses the
    | application's default connection. The package migration creates the
    | table there, and the Message model reads and writes it there.
    |
    | Messages with an attachment must share their connection with Laravel
    | Has Files (`pharaonic.files.connection`).
    |
    */

    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Model
    |--------------------------------------------------------------------------
    |
    | The model the package reads messages through: the package Message model
    | or a subclass of it. Store messages with `YourMessage::send()`. A
    | subclass that sets $table or $connection uses them instead of the
    | options here.
    |
    */

    'model' => \Pharaonic\Laravel\Messages\Models\Message::class,

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    |
    | The table that stores every message. The migration creates it with this
    | name. Changing the table or the connection after the migration ran does
    | not move the table.
    |
    */

    'table' => 'messages',

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    |
    | Dispatch MessageReceived after a message is stored and its outermost
    | transaction committed. Turn it off to send messages without the event;
    | Message::withoutMessageEvents() turns it off for one callback.
    |
    */

    'events' => true,

    /*
    |--------------------------------------------------------------------------
    | Attachment
    |--------------------------------------------------------------------------
    |
    | Where new attachments are stored: the disk (`null` uses Laravel
    | Uploader's disk) and the directory under the Uploader's base path.
    | Attachments already stored keep their place.
    |
    */

    'attachment' => [
        'disk' => null,
        'path' => 'messages/attachments',
    ],

];
