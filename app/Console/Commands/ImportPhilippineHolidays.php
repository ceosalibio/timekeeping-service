<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Holiday;
use Carbon\Carbon;

class ImportPhilippineHolidays extends Command
{
    protected $signature = 'holidays:import {year? : Year to import (default: current year)}';
    protected $description = 'Import Philippine holidays from Google Calendar API';

    public function handle()
    {
        $year = $this->argument('year') ?? now()->year;

        $apiKey = config('services.google.calendar_api_key');
        $calendarId = 'en.philippines%23holiday%40group.v.calendar.google.com';

        $url = "https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events";

        // Debug API key being used
        $this->info("Using API key: " . ($apiKey ? substr($apiKey, 0, 5) . '...' : 'NULL'));

        $query = [
            'key' => $apiKey,
            'timeMin' => Carbon::createFromDate($year, 1, 1)->startOfDay()->toRfc3339String(),
            'timeMax' => Carbon::createFromDate($year, 12, 31)->endOfDay()->toRfc3339String(),
            'singleEvents' => 'true',
            'orderBy' => 'startTime',
        ];

        $this->info("Requesting: " . $url . '?' . http_build_query($query));

        $response = Http::get($url, $query);

        if ($response->failed()) {
            $this->error('Failed to fetch holidays from Google Calendar API');
            $this->line("Status: " . $response->status());
            $this->line("Body: " . $response->body());
            return Command::FAILURE;
        }

        $holidays = $response->json('items', []);

        foreach ($holidays as $holiday) {
            $date = $holiday['start']['date'] ?? null;
            $name = $holiday['summary'] ?? 'Unknown Holiday';

            if (!$date) continue;

            Holiday::updateOrCreate(
                ['holiday_date' => $date],
                [
                    'name' => $name,
                    'is_recurring' => false,
                ]
            );
        }

        $this->info("Philippine holidays for {$year} imported successfully.");
        return Command::SUCCESS;
    }
}
