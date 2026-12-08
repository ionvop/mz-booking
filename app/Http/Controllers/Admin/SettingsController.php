<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\Sport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function __construct(public AuditService $audit) {}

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
        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $actor): void {
            /** @var array<string, mixed> $before */
            $before = [];
            /** @var array<string, mixed> $after */
            $after = [];

            foreach (Sport::cases() as $sport) {
                $key = self::REQUEST_KEYS[$sport->value];
                $rate = (float) $request->input("rates.{$key}");

                /** @var list<string> $closedCourts */
                $closedCourts = array_values(array_filter(
                    $request->array("closed_courts.{$key}"),
                    'is_string',
                ));

                $previousRate = Setting::get($sport->rateSettingKey(), $sport->defaultRate());
                $previousCourts = Setting::get($sport->closedCourtsSettingKey(), []);

                $before[$key] = [
                    'rate' => is_numeric($previousRate) ? (float) $previousRate : $sport->defaultRate(),
                    'closed_courts' => is_array($previousCourts) ? array_values($previousCourts) : [],
                ];
                $after[$key] = [
                    'rate' => $rate,
                    'closed_courts' => $closedCourts,
                ];

                Setting::set($sport->rateSettingKey(), $rate);
                Setting::set($sport->closedCourtsSettingKey(), $closedCourts);
            }

            $this->audit->record(
                AuditAction::SettingsUpdated,
                $actor,
                null,
                before: $before,
                after: $after,
            );
        });

        return back()->with('settings.updated', 'Rates and court availability have been updated.');
    }
}
