<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Support\AlphabeticalOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\MasterDayOff;

class AppointmentController extends Controller
{
    public function index()
    {
        $services = AlphabeticalOrder::byName(Auth::user()->services()->get());
        return view('appointments.index', compact('services'));
    }



    public function events(Request $request)
    {
        $user = Auth::user();
        $calendarView = $request->query('view', 'listWeek');

        // Обычные записи мастера.
        $appointments = $user->appointments()
            ->with('service')
            ->get()
            ->map(function ($appointment) {
                $rawIds = $appointment->service_ids ?: [$appointment->service_id];

                if (! is_array($rawIds)) {
                    $rawIds = [];
                }

                $serviceIds = array_values(
                    array_filter($rawIds, fn ($id) => ! empty($id))
                );

                $serviceNames = ! empty($serviceIds)
                    ? Service::whereIn('id', $serviceIds)->pluck('name')->implode(', ')
                    : null;

                $title = $appointment->client_name
                    . ' — '
                    . ($serviceNames ?: 'услуга удалена');

                return [
                    'id' => $appointment->id,
                    'title' => $title,
                    'start' => $appointment->start_time->format('Y-m-d\TH:i:s'),
                    'end' => $appointment->end_time->format('Y-m-d\TH:i:s'),
                    'backgroundColor' => $this->getStatusColor($appointment->status),
                    'borderColor' => $this->getStatusColor($appointment->status),
                    'extendedProps' => [
                        'type' => 'appointment',
                        'client_phone' => $appointment->client_phone,
                        'client_email' => $appointment->client_email,
                        'status' => $appointment->status,
                        'notes' => $appointment->notes,
                        'service_id' => $appointment->service_id,
                        'service_ids' => $serviceIds,
                        'service_names' => $serviceNames,
                        'total_price' => $appointment->total_price,
                        'total_duration' => $appointment->total_duration,
                    ],
                ];
            });

        // В режиме списка показываем только реальные записи.
        if ($calendarView === 'listWeek') {
            return response()->json($appointments->values());
        }

        // Исключения доступности мастера.
        $daysOff = collect();

        if (in_array($calendarView, ['dayGridMonth', 'timeGridDay'], true)) {
            $daysOff = $user->daysOff()
                ->orderBy('date')
                ->get()
                ->filter(function ($dayOff) use ($calendarView) {
                    if ($calendarView === 'dayGridMonth') {
                        return (bool) $dayOff->is_all_day;
                    }

                    return ! $dayOff->is_all_day;
                })
                ->map(function ($dayOff) {
                    $date = $dayOff->date->format('Y-m-d');

                    if ($dayOff->is_all_day) {
                        return [
                            'id' => 'day-off-' . $dayOff->id,
                            'title' => 'ВЫХОДНОЙ',
                            'start' => $date,
                            'end' => $dayOff->date->copy()->addDay()->format('Y-m-d'),
                            'allDay' => true,
                            'backgroundColor' => '#e5e7eb',
                            'borderColor' => '#e5e7eb',
                            'textColor' => '#dc2626',
                            'editable' => false,
                            'extendedProps' => [
                                'type' => 'day_off',
                                'is_all_day' => true,
                            ],
                        ];
                    }

                    return [
                        'id' => 'day-off-' . $dayOff->id,
                        'title' => '',
                        'start' => $date . 'T' . substr($dayOff->start_time, 0, 8),
                        'end' => $date . 'T' . substr($dayOff->end_time, 0, 8),
                        'display' => 'background',
                        'backgroundColor' => '#deb4b4',
                        'editable' => false,
                        'extendedProps' => [
                            'type' => 'day_off',
                            'is_all_day' => false,
                        ],
                    ];
                })
                ->values();
        }

        // Обычные выходные по недельному расписанию.
        // Отображаем только в месячном календаре.
        $weeklyDaysOff = collect();

        if ($calendarView === 'dayGridMonth') {
            $weeklyDaysOff = collect(range(1, 7))
                ->filter(function ($isoDay) use ($user) {
                    return $user->workHoursForDay($isoDay) === null;
                })
                ->map(function ($isoDay) {
                    return [
                        'id' => 'weekly-day-off-' . $isoDay,
                        'title' => 'ВЫХОДНОЙ',
                        'daysOfWeek' => [$isoDay % 7],
                        'allDay' => true,
                        'display' => 'auto',
                        'backgroundColor' => '#deb4b4',
                        'borderColor' => '#e5e7eb',
                        'textColor' => '#dc2626',
                        'editable' => false,
                        'extendedProps' => [
                            'type' => 'day_off',
                            'is_all_day' => true,
                            'is_weekly' => true,
                        ],
                    ];
                })
                ->values();
        }

        // Обеденные перерывы по недельному расписанию.
        // Отображаем в дневном и недельном календаре.
        $weeklyBreaks = collect();

        if (in_array($calendarView, ['timeGridDay', 'timeGridWeek'], true)) {
            $weeklyBreaks = collect(range(1, 7))
                ->map(function ($isoDay) use ($user) {
                    $hours = $user->workHoursForDay($isoDay);

                    if (
                        $hours === null ||
                        empty($hours['break_start']) ||
                        empty($hours['break_end'])
                    ) {
                        return null;
                    }

                    return [
                        'id' => 'weekly-break-' . $isoDay,
                        'title' => 'ОБЕД',
                        'daysOfWeek' => [$isoDay % 7],
                        'startTime' => substr($hours['break_start'], 0, 8),
                        'endTime' => substr($hours['break_end'], 0, 8),
                        'display' => 'background',
                        'backgroundColor' => '#deb4b4',
                        'borderColor' => '#deb4b4',
                        'editable' => false,
                        'extendedProps' => [
                            'type' => 'lunch_break',
                        ],
                    ];
                })
                ->filter()
                ->values();
        }

        return response()->json(
            $appointments
                ->concat($daysOff)
                ->concat($weeklyDaysOff)
                ->concat($weeklyBreaks)
                ->values()
        );
    }

    public function create(Request $request)
    {
        $services = AlphabeticalOrder::byName(
            Auth::user()->services()->get()
        );

        $clients = AlphabeticalOrder::byName(
            Auth::user()->clients()
                ->with('services')
                ->get()
        );

        $start = $request->query('start');
        $end = $request->query('end');

        // Плановые выходные по недельному расписанию.
        $weeklyDaysOff = [];

        if (Auth::user()->isMaster()) {
            for ($isoDay = 1; $isoDay <= 7; $isoDay++) {
                if (Auth::user()->workHoursForDay($isoDay) === null) {
                    $weeklyDaysOff[] = $isoDay % 7;
                }
            }
        }

        // Дополнительные исключения из расписания.
        $daysOff = Auth::user()->daysOff()
            ->orderBy('date')
            ->get(['date', 'is_all_day', 'start_time', 'end_time'])
            ->map(function ($dayOff) {
                return [
                    'date' => $dayOff->date->format('Y-m-d'),
                    'is_all_day' => $dayOff->is_all_day,
                    'start_time' => $dayOff->start_time,
                    'end_time' => $dayOff->end_time,
                ];
            })
            ->values()
            ->all();

        return view('appointments.create', compact(
            'services',
            'clients',
            'start',
            'end',
            'daysOff',
            'weeklyDaysOff'
        ));
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_ids' => 'required|string',
            'client_id' => 'nullable|integer|exists:clients,id',
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:255',
            'client_email' => 'nullable|email|max:255',
            'start_time' => 'required|date_format:Y-m-d H:i',
            'end_time' => 'required|date_format:Y-m-d H:i|after:start_time',
            'status' => 'required|in:planned,completed,cancelled,no_show',
            'notes' => 'nullable|string',
            'custom_duration' => 'nullable|integer|min:1',
            'is_fixed_price' => 'nullable|boolean',
        ]);

        $serviceIds = json_decode($validated['service_ids'], true);
        if (!is_array($serviceIds) || empty($serviceIds)) {
            return back()->withErrors(['service_ids' => 'Выберите хотя бы одну услугу']);
        }

        $services = Service::whereIn('id', $serviceIds)->get();
        if ($services->count() != count($serviceIds) || $services->where('user_id', '!=', Auth::id())->isNotEmpty()) {
            return back()->withErrors(['service_ids' => 'Одна из услуг не найдена или принадлежит другому мастеру']);
        }

        if (!empty($validated['client_id'])) {
            $clientExists = Auth::user()->clients()->where('id', $validated['client_id'])->exists();
            if (!$clientExists) {
                return back()->withErrors(['client_id' => 'Клиент не найден']);
            }
        }

        $isFixed = $request->boolean('is_fixed_price', true);
        $customDuration = $validated['custom_duration'] ?? null;

        $validated['user_id'] = Auth::id();
        $validated['service_id'] = $serviceIds[0];
        $validated['service_ids'] = $serviceIds;
        $validated['is_fixed_price'] = $isFixed;
        $validated['custom_duration'] = $customDuration;

        $totals = $this->calculateTotals($services, (int) ($customDuration ?? 0), $isFixed);
        $validated['total_price'] = $totals['price'];
        $validated['total_duration'] = $totals['duration'];
        $validated['start_time'] = Carbon::parse($validated['start_time']);
        $validated['end_time'] = Carbon::parse($validated['end_time']);

        if ($this->hasOverlap(Auth::id(), $validated['start_time'], $validated['end_time'])) {
            return back()
                ->withErrors(['start_time' => 'Выбранное время пересекается с другой записью'])
                ->withInput();
        }

        $appointment = Appointment::create($validated);
        $appointment->syncTransaction();

        return redirect()->route('appointments.index')
            ->with('success', 'Запись добавлена!');
    }

    public function edit(Appointment $appointment)
    {
        $this->authorize('update', $appointment);
        $services = AlphabeticalOrder::byName(Auth::user()->services()->get());
        $clients = AlphabeticalOrder::byName(Auth::user()->clients()
            ->with('services')
            ->get());

        return view('appointments.edit', compact('appointment', 'services', 'clients'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $this->authorize('update', $appointment);

        $validated = $request->validate([
            'service_ids' => 'required|string',
            'client_id' => 'nullable|integer|exists:clients,id',
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:255',
            'client_email' => 'nullable|email|max:255',
            'start_time' => 'required|date_format:Y-m-d H:i',
            'end_time' => 'required|date_format:Y-m-d H:i|after:start_time',
            'status' => 'required|in:planned,completed,cancelled,no_show',
            'notes' => 'nullable|string',
            'custom_duration' => 'nullable|integer|min:1',
            'is_fixed_price' => 'nullable|boolean',
        ]);

        $serviceIds = json_decode($validated['service_ids'], true);
        if (!is_array($serviceIds) || empty($serviceIds)) {
            return back()->withErrors(['service_ids' => 'Выберите хотя бы одну услугу']);
        }

        $services = Service::whereIn('id', $serviceIds)->get();
        if ($services->count() != count($serviceIds) || $services->where('user_id', '!=', Auth::id())->isNotEmpty()) {
            return back()->withErrors(['service_ids' => 'Одна из услуг не найдена или принадлежит другому мастеру']);
        }

        if (!empty($validated['client_id'])) {
            $clientExists = Auth::user()->clients()->where('id', $validated['client_id'])->exists();
            if (!$clientExists) {
                return back()->withErrors(['client_id' => 'Клиент не найден']);
            }
        }

        $isFixed = $request->boolean('is_fixed_price', true);
        $customDuration = $validated['custom_duration'] ?? null;

        $validated['service_id'] = $serviceIds[0];
        $validated['service_ids'] = $serviceIds;
        $validated['is_fixed_price'] = $isFixed;
        $validated['custom_duration'] = $customDuration;

        $totals = $this->calculateTotals($services, (int) ($customDuration ?? 0), $isFixed);
        $validated['total_price'] = $totals['price'];
        $validated['total_duration'] = $totals['duration'];
        $validated['start_time'] = Carbon::parse($validated['start_time']);
        $validated['end_time'] = Carbon::parse($validated['end_time']);

        if ($this->hasOverlap(Auth::id(), $validated['start_time'], $validated['end_time'], $appointment->id)) {
            return back()
                ->withErrors(['start_time' => 'Выбранное время пересекается с другой записью'])
                ->withInput();
        }

        $appointment->update($validated);
        $appointment->syncTransaction();

        return redirect()->route('appointments.index')
            ->with('success', 'Запись обновлена!');
    }

    public function destroy(Appointment $appointment)
    {
        $this->authorize('delete', $appointment);
        $appointment->delete();

        return redirect()->route('appointments.index')
            ->with('success', 'Запись удалена!');
    }

    private function hasOverlap($userId, $start, $end, $excludeId = null)
    {
        $query = Appointment::where('user_id', $userId)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($q) use ($start, $end) {
                $q->where('start_time', '<', $end)
                    ->where('end_time', '>', $start);
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    public function checkOverlap(Request $request)
    {
        // Проверяем start_time до after:start_time: иначе массив вместо даты
        // может вызвать TypeError внутри Laravel. До валидации Carbon не вызываем.
        $validator = Validator::make($request->all(), [
            'start_time' => ['required', 'date_format:Y-m-d H:i'],
            'end_time' => ['required', 'date_format:Y-m-d H:i', 'after:start_time'],
            'appointment_id' => ['nullable', 'integer'],
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            // JSON-эндпоинт: 422 также для fetch без заголовка Accept.
            return response()->json([
                'message' => 'Переданы некорректные данные.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $start = Carbon::parse($validated['start_time']);
        $end = Carbon::parse($validated['end_time']);
        $excludeId = $validated['appointment_id'] ?? null;

        $available = !$this->hasOverlap(Auth::id(), $start, $end, $excludeId);

        return response()->json(['available' => $available]);
    }

    public function availableSlots(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'date' => 'required|date_format:Y-m-d',
            'appointment_id' => 'nullable|integer',
            'duration' => 'nullable|integer|min:1',
        ]);

        $service = Service::findOrFail($request->service_id);
        if ($service->user_id !== Auth::id()) {
            return response()->json(['error' => 'Услуга не найдена'], 403);
        }

        $duration = (int) $request->input('duration', $service->duration);
        $date = Carbon::parse($request->date)->startOfDay();
        $excludeId = $request->appointment_id;

        // Рабочие часы мастера на этот день недели
        $dayConfig = Auth::user()->workHoursForDay($date->dayOfWeekIso);

        if (!$dayConfig) {
            return response()->json(['slots' => []]);
        }

        $startOfDay = $date->copy()->setTimeFromTimeString($dayConfig['start']);
        $endOfDay = $date->copy()->setTimeFromTimeString($dayConfig['end']);

        $breakStart = !empty($dayConfig['break_start'])
            ? $date->copy()->setTimeFromTimeString($dayConfig['break_start'])
            : null;

        $breakEnd = !empty($dayConfig['break_end'])
            ? $date->copy()->setTimeFromTimeString($dayConfig['break_end'])
            : null;

        $step = Auth::user()->effectiveSlotStep();

        $busyIntervals = Appointment::where('user_id', Auth::id())
            ->where('status', '!=', 'cancelled')
            ->where('status', '!=', 'no_show')
            ->whereDate('start_time', $date)
            ->when($excludeId, function ($q) use ($excludeId) {
                $q->where('id', '!=', $excludeId);
            })
            ->get(['start_time', 'end_time'])
            ->map(function ($app) {
                return [
                    'start' => $app->start_time->copy()->subMinutes(15),
                    'end' => $app->end_time->copy()->addMinutes(15),
                ];
            });

        $slots = [];
        $current = $startOfDay->copy();

        while ($current->copy()->addMinutes($duration) <= $endOfDay) {
            $slotStart = $current->copy();
            $slotEnd = $slotStart->copy()->addMinutes($duration);

            $isFree = true;

            // Обед
            if ($breakStart && $breakEnd) {
                if ($slotStart < $breakEnd && $slotEnd > $breakStart) {
                    $isFree = false;
                }
            }

            // Занятое время
            if ($isFree) {
                foreach ($busyIntervals as $busy) {
                    if ($slotStart < $busy['end'] && $slotEnd > $busy['start']) {
                        $isFree = false;
                        break;
                    }
                }
            }

            if ($isFree) {
                $slots[] = [
                    'start' => $slotStart->format('Y-m-d H:i'),
                    'end' => $slotEnd->format('Y-m-d H:i'),
                ];
            }

            $current->addMinutes($step);
        }

        return response()->json(['slots' => $slots]);
    }

    public function sync(Request $request)
    {
        $validated = $request->validate([
            'service_ids' => 'required|string',
            'client_id' => 'nullable|integer|exists:clients,id',
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:255',
            'client_email' => 'nullable|email|max:255',
            'start_time' => 'required|date_format:Y-m-d H:i',
            'end_time' => 'required|date_format:Y-m-d H:i|after:start_time',
            'status' => 'required|in:planned,completed,cancelled,no_show',
            'notes' => 'nullable|string',
            'appointment_id' => 'nullable|integer',
            '_method' => 'nullable|string',
            'custom_duration' => 'nullable|integer|min:1',
            'is_fixed_price' => 'nullable|boolean',
        ]);

        $serviceIds = json_decode($validated['service_ids'], true);
        if (!is_array($serviceIds) || empty($serviceIds)) {
            return response()->json(['error' => 'Не выбраны услуги'], 422);
        }

        $services = Service::whereIn('id', $serviceIds)->get();
        if ($services->count() != count($serviceIds) || $services->where('user_id', '!=', Auth::id())->isNotEmpty()) {
            return response()->json(['error' => 'Услуга не найдена или принадлежит другому мастеру'], 403);
        }

        // Проверка клиента (если пришёл)
        if (!empty($validated['client_id'])) {
            $clientExists = Auth::user()->clients()->where('id', $validated['client_id'])->exists();
            if (!$clientExists) {
                return response()->json(['error' => 'Клиент не найден'], 422);
            }
        }

        $isFixed = $request->boolean('is_fixed_price', true);
        $customDuration = $validated['custom_duration'] ?? null;

        $validated['service_id'] = $serviceIds[0];
        $validated['service_ids'] = $serviceIds;
        $validated['is_fixed_price'] = $isFixed;
        $validated['custom_duration'] = $customDuration;

        $totals = $this->calculateTotals($services, (int) ($customDuration ?? 0), $isFixed);
        $validated['total_price'] = $totals['price'];
        $validated['total_duration'] = $totals['duration'];
        $validated['start_time'] = Carbon::parse($validated['start_time']);
        // Конец интервала вычисляется из услуг/custom_duration, а не из формы.
        // Тот же интервал используем для проверки пересечений и сохранения.
        $validated['end_time'] = $validated['start_time']->copy()->addMinutes($totals['duration']);

        if (!empty($validated['appointment_id'])) {
            $appointment = Appointment::findOrFail($validated['appointment_id']);
            if ($appointment->user_id !== Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if ($this->hasOverlap(Auth::id(), $validated['start_time'], $validated['end_time'], $appointment->id)) {
                return response()->json(['error' => 'Время пересекается с другой записью'], 422);
            }

            $appointment->update($validated);
            $appointment->syncTransaction();

            return response()->json(['success' => true]);
        }

        $validated['user_id'] = Auth::id();

        if ($this->hasOverlap(Auth::id(), $validated['start_time'], $validated['end_time'])) {
            return response()->json(['error' => 'Время пересекается с другой записью'], 422);
        }

        $appointment = Appointment::create($validated);
        $appointment->syncTransaction();

        return response()->json(['success' => true]);
    }

    private function calculateTotals($services, int $customDuration, bool $isFixed): array
    {
        $basePrice = $services->sum('price');
        $baseDuration = $services->sum('duration');

        $duration = $customDuration > 0 ? $customDuration : $baseDuration;

        if ($isFixed || $customDuration <= 0) {
            $price = $basePrice;
        } else {
            $price = $basePrice * $customDuration;
        }

        return [
            'price' => round($price, 2),
            'duration' => $duration,
        ];
    }

    private function getStatusColor($status)
    {
        switch ($status) {
            case 'planned': return '#3b82f6';
            case 'completed': return '#10b981';
            case 'cancelled': return '#ef4444';
            case 'no_show': return '#f59e0b';
            default: return '#6b7280';
        }
    }
}
