<?php

namespace App\Support;

class MetaPixel
{
    public const ID = '1013801091792988';

    /**
     * Browser call queued after a Livewire action. The click tracker in the layout calls fbq directly.
     */
    public static function track(string $event, string $contentName): string
    {
        $eventName = json_encode($event, JSON_THROW_ON_ERROR);
        $payload = json_encode(['content_name' => $contentName], JSON_THROW_ON_ERROR);

        return 'if (typeof fbq === "function") { fbq("track", '.$eventName.', '.$payload.'); }';
    }
}
