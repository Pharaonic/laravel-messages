<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Table and connection
    |--------------------------------------------------------------------------
    |
    | The table that stores every message. The package migration creates it
    | with this name on this connection, and the Message model reads and
    | writes it there. `null` uses the application's default connection.
    | Changing either after the migration ran does not move the table.
    |
    | Messages with an attachment must share their connection with Laravel
    | Has Files (`pharaonic.files.connection`).
    |
    */

    'table' => 'messages',

    'connection' => null,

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
