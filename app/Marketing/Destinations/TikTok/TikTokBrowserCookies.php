<?php

namespace App\Marketing\Destinations\TikTok;

/**
 * _ttp is the TikTok Pixel's first-party browser id, written in plaintext by
 * the Pixel (run from GTM). Unlike Meta's _fbp it is never generated here:
 * TikTok documents no server-side format for it, so it is only read back
 * when the Pixel has set it, and sent as user.ttp. Excluded from Laravel's
 * cookie encryption (bootstrap/app.php) so it can be read verbatim.
 */
final class TikTokBrowserCookies
{
    public const TTP = '_ttp';
}
