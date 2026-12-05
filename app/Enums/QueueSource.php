<?php

namespace App\Enums;

enum QueueSource: string
{
    /** A patron asked for it. */
    case Request = 'request';

    /** Picked by the taste blender because the request queue was empty. */
    case Engine = 'engine';
}
