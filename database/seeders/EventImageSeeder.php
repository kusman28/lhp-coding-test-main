<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EventImageSeeder extends Seeder
{
    /**
     * Map each event type to two locally-served placeholder images.
     */
    private const TYPE_IMAGES = [
        'concert' => ['/images/events/concert-1.svg', '/images/events/concert-2.svg'],
        'conference' => ['/images/events/conference-1.svg', '/images/events/conference-2.svg'],
        'meetup' => ['/images/events/meetup-1.svg', '/images/events/meetup-2.svg'],
        'workshop' => ['/images/events/workshop-1.svg', '/images/events/workshop-2.svg'],
        'festival' => ['/images/events/festival-1.svg', '/images/events/festival-2.svg'],
        'sports' => ['/images/events/sports-1.svg', '/images/events/sports-2.svg'],
        'networking' => ['/images/events/networking-1.svg', '/images/events/networking-2.svg'],
        'exhibition' => ['/images/events/exhibition-1.svg', '/images/events/exhibition-2.svg'],
    ];

    private const CHUNK = 2000;

    public function run(): void
    {
        $this->command?->info('Seeding event images...');

        $now = now()->toDateTimeString();

        DB::table('events')
            ->select(['id', 'type'])
            ->orderBy('id')
            ->chunk(self::CHUNK, function ($events) use ($now): void {
                $batch = [];

                foreach ($events as $event) {
                    $paths = self::TYPE_IMAGES[$event->type] ?? [
                        '/images/events/concert-1.svg',
                        '/images/events/concert-2.svg',
                    ];

                    foreach ($paths as $order => $path) {
                        $batch[] = [
                            'event_id' => $event->id,
                            'path' => $path,
                            'order' => $order,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (count($batch) >= self::CHUNK * 2) {
                        DB::table('event_images')->insert($batch);
                        $batch = [];
                    }
                }

                if (!empty($batch)) {
                    DB::table('event_images')->insert($batch);
                }
            });

        $total = DB::table('event_images')->count();
        $this->command?->info("Done. {$total} image records created.");
    }
}
