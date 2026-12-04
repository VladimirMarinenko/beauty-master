<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\MasterDayOff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'daysOff' => $user->isMaster()
                ? $user->daysOff()->orderBy('date')->get()
                : collect(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $workHoursInput = $data['work_hours'] ?? null;
        unset($data['work_hours']);

        $user->fill($data);

        if ($user->isMaster()) {
            if (is_array($workHoursInput)) {
                $user->work_hours = $this->buildWorkHours($workHoursInput);
            }

            if (isset($data['slot_step'])) {
                $user->slot_step = (int) $data['slot_step'];
            }
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Добавить исключение доступности мастера.
     */
    public function storeDayOff(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isMaster(), 403);

        $isAllDay = $request->boolean('is_all_day');

        $validated = $request->validate([
            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                Rule::unique('master_days_off', 'date')
                    ->where('master_id', $user->id),
            ],
            'is_all_day' => ['required', 'boolean'],
            'start_time' => [
                Rule::requiredIf(! $isAllDay),
                'nullable',
                'date_format:H:i',
            ],
            'end_time' => [
                Rule::requiredIf(! $isAllDay),
                'nullable',
                'date_format:H:i',
                'after:start_time',
            ],
        ], [
            'date.unique' => 'На эту дату исключение уже добавлено.',
            'date.after_or_equal' => 'Нельзя добавить исключение на прошедшую дату.',
            'start_time.required' => 'Укажите начало недоступности.',
            'end_time.required' => 'Укажите окончание недоступности.',
            'end_time.after' => 'Время окончания должно быть позже времени начала.',
        ]);

        $user->daysOff()->create([
            'date' => $validated['date'],
            'is_all_day' => $isAllDay,
            'start_time' => $isAllDay ? null : $validated['start_time'],
            'end_time' => $isAllDay ? null : $validated['end_time'],
        ]);

        return Redirect::route('profile.edit')
            ->with('success', 'Исключение доступности добавлено.');
    }

    /**
     * Удалить исключение и восстановить доступность.
     */
    public function destroyDayOff(Request $request, MasterDayOff $dayOff): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isMaster(), 403);
        abort_unless((int) $dayOff->master_id === (int) $user->id, 404);

        $dayOff->delete();

        return Redirect::route('profile.edit')
            ->with('success', 'Исключение удалено. Доступность восстановлена.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Преобразует массив из формы в JSON-структуру work_hours.
     * Выходной день = null.
     */
    private function buildWorkHours(array $input): array
    {
        $result = [];

        for ($i = 1; $i <= 7; $i++) {
            $day = $input[$i] ?? $input[(string) $i] ?? [];
            $enabled = ! empty($day['enabled']);

            if (! $enabled) {
                $result[(string) $i] = null;
                continue;
            }

            $start = $day['start'] ?? '10:00';
            $end = $day['end'] ?? '19:00';

            $breakStart = $day['break_start'] ?? null;
            $breakEnd = $day['break_end'] ?? null;

            if ($breakStart === '') {
                $breakStart = null;
            }

            if ($breakEnd === '') {
                $breakEnd = null;
            }

            // Обед учитываем только если заданы оба времени и обед внутри смены.
            if (
                ! $breakStart ||
                ! $breakEnd ||
                $breakStart >= $breakEnd ||
                $breakStart < $start ||
                $breakEnd > $end
            ) {
                $breakStart = $breakEnd = null;
            }

            $result[(string) $i] = [
                'start' => $start,
                'end' => $end,
                'break_start' => $breakStart,
                'break_end' => $breakEnd,
            ];
        }

        return $result;
    }
}
