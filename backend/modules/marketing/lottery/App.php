<?php
declare(strict_types=1);

namespace modules\marketing\lottery;

use think\App as ThinkApp;

class App
{
    public static function register(ThinkApp $app): void
    {
    }

    public static function boot(ThinkApp $app): void
    {
        $eventFile = __DIR__ . '/event.php';
        if (is_file($eventFile)) {
            $events = include $eventFile;
            if (is_array($events)) {
                $app->loadEvent($events);
            }
        }
    }
}
