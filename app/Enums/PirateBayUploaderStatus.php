<?php

namespace App\Enums;

/**
 * The status the Pirate Bay gives an uploader. VIP and trusted uploaders have a record of real uploads; members don't.
 */
enum PirateBayUploaderStatus: string
{
    case Vip = 'vip';
    case Trusted = 'trusted';
    case Helper = 'helper';
    case Moderator = 'moderator';
    case Supermod = 'supermod';
    case Admin = 'admin';
    case Member = 'member';

    /**
     * Whether the site vouches for this uploader. The trusted filter keeps only these.
     */
    public function isTrusted(): bool
    {
        return $this !== self::Member;
    }
}
