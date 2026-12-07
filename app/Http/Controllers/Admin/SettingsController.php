<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Sport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /**
     * Persist hourly rates and closed courts for every sport (FR-16).
     *
     * The plural request keys are mapped to the singular setting keys used
     * throughout the application. Services read settings on every call, so
     * these writes take effect immediately for new bookings and the grid.
     *
     * @return array<string, string>
     */
    private const REQUEST_KEYS = [
        'Badminton' => 'badminton',
        'Pickleball' => 'pickleball',
    ];

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            foreach (Sport::cases() as $sport) {
                $key = self::REQUEST_KEYS[$sport->value];

                Setting::set(
                    $sport->rateSettingKey(),
                    (float) $request->input("rates.{$key}"),
                );

                /** @var list<string> $closedCourts */
                $closedCourts = array_values(array_filter(
                    $request->array("closed_courts.{$key}"),
                    'is_string',
                ));

                Setting::set($sport->closedCourtsSettingKey(), $closedCourts);
            }
        });

        return back()->with('settings.updated', 'Rates and court availability have been updated.');
    }
}
