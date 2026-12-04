<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Календарь записей') }}
        </h2>
    </x-slot>

    <div class="py-4 px-3">
        <div class="bg-white shadow-sm rounded-lg overflow-hidden">
            <div class="p-3">
                <a id="new-appointment-link" href="{{ route('appointments.create') }}"
                   class="block w-full text-center px-4 py-3 bg-indigo-600 rounded-md font-semibold text-sm text-white uppercase tracking-wider hover:bg-indigo-700 active:bg-indigo-800 mb-3">
                    + Новая запись
                </a>

                @if(session('success'))
                    <div class="mb-3 text-green-600 text-sm">{{ session('success') }}</div>
                @endif

                @php
                    $calendarContext = \App\Support\AppointmentCalendarContext::forIndex(request()->query('date'), request()->query('view'));
                @endphp
                <div id="calendar" data-initial-date="{{ $calendarContext['date'] ?? '' }}" data-initial-view="{{ $calendarContext['view'] ?? '' }}"></div>
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/fullcalendar/index.global.min.js') }}"></script>
    {{-- Content-addressed URLs are essential: the PWA and HTTP cache keep JS
         cache-first/immutable. Never reuse a URL when a helper's API changes.
         Keep these classic scripts blocking and before the initializer below. --}}
    <script src="{{ asset('js/calendar-month-swipe.v1.js') }}?v={{ hash_file('sha256', public_path('js/calendar-month-swipe.v1.js')) }}"></script>
    <script src="{{ asset('js/appointment-calendar.v1.js') }}?v={{ hash_file('sha256', public_path('js/appointment-calendar.v1.js')) }}"></script>
    <style>
        #calendar { font-family: 'Figtree', sans-serif; }

        /* === Тулбар === */
        .fc .fc-toolbar {
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: space-between;
        }
        .fc .fc-toolbar-chunk {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .fc .fc-toolbar-title {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
        }

        /* === Кнопки === */
        .fc .fc-button {
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            color: #374151;
            font-size: 0.875rem;
            padding: 0.4rem 0.6rem;
            border-radius: 0.375rem;
            transition: all 0.2s;
            text-transform: none;
        }
        .fc .fc-button:hover {
            background-color: #f3f4f6;
            border-color: #9ca3af;
        }
        .fc .fc-button-active {
            background-color: #4f46e5 !important;
            border-color: #4f46e5 !important;
            color: white !important;
        }
        .fc .fc-button-group { gap: 2px; }
        .fc .fc-button-group > .fc-button { border-radius: 0.375rem !important; }

        /* === Шапка дней недели === */
        .fc .fc-col-header-cell {
            background: #f9fafb;
            border: none !important;
            padding: 8px 0;
        }
        .fc .fc-col-header-cell-cushion {
            color: #6b7280;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            text-decoration: none;
        }

        /* === Ячейки месяца === */
        .fc .fc-daygrid-day {
            border-color: #e5e7eb !important;
            transition: background 0.15s;
            cursor: pointer;
        }
        .fc .fc-daygrid-day:hover {
            background-color: #f9fafb;
        }
        .fc .fc-daygrid-day-frame {
            min-height: 68px;
            padding: 4px;
        }
        .fc .fc-daygrid-day-number {
            color: #1f2937;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 6px;
            text-decoration: none;
        }
        .fc .fc-day-today {
            background-color: rgba(79, 70, 229, 0.05) !important;
        }
        .fc .fc-day-today .fc-daygrid-day-number {
            background-color: #4f46e5;
            color: #ffffff !important;
        }
        .fc .fc-day-other .fc-daygrid-day-number {
            color: #c4c4c4;
            font-weight: 400;
        }

        .fc-dayGridMonth-view .fc-daygrid-day-events {
            display: flex;
            flex-wrap: wrap;
            gap: 3px;
            padding: 2px 6px 0 6px;
            margin-top: 0;
            align-content: flex-start;
            align-items: center;
            pointer-events: none;
        }
        .fc-dayGridMonth-view .fc-daygrid-event-harness {
            margin-top: 0 !important;
            display: inline-flex;
        }
        .fc-dayGridMonth-view .fc-daygrid-event {
            padding: 0 !important;
            border: none !important;
            background: transparent !important;
            display: inline-flex !important;
            min-width: 0;
            width: auto;
            pointer-events: none;
            cursor: default;
        }
        .fc-dayGridMonth-view .fc-daygrid-event .fc-event-time,
        .fc-dayGridMonth-view .fc-daygrid-event .fc-event-title {
            display: none !important;
        }
        .fc-dayGridMonth-view .fc-daygrid-event-dot {
            display: block !important;
            width: 8px !important;
            height: 8px !important;
            border-width: 4px !important;
            border-style: solid;
            margin: 0 !important;
            border-radius: 50%;
            box-sizing: content-box;
        }
        .fc-dayGridMonth-view .fc-daygrid-day-bottom {
            margin-inline: 0;
        }
        .fc-dayGridMonth-view .fc-daygrid-day-bottom:empty {
            display: none;
        }
        .fc-dayGridMonth-view .fc-daygrid-more-link {
            font-size: 0.7rem;
            font-weight: 700;
            color: #4f46e5;
            text-decoration: none;
            padding: 0;
            margin-top: 0;
            line-height: 1;
            pointer-events: auto;
        }

        .fc .fc-timegrid-slot {
            height: 32px;
        }
        .fc .fc-timegrid-slot-label {
            font-size: 0.75rem;
            color: #6b7280;
        }
        .fc .fc-timegrid-event {
            border-radius: 8px;
            padding: 3px 6px;
            border-left-width: 4px;
            cursor: pointer;
        }
        .fc .fc-timegrid-event .fc-event-title {
            font-weight: 600;
            font-size: 0.8rem;
            white-space: normal;
            line-height: 1.2;
        }
        .fc .fc-timegrid-event .fc-event-time {
            font-size: 0.7rem;
            opacity: 0.9;
        }
        .fc .fc-timegrid-now-indicator-line {
            border-color: #ef4444;
        }
        .fc .fc-timegrid-now-indicator-arrow {
            border-color: #ef4444;
        }

        .fc .fc-list-event { cursor: pointer; }
        .fc .fc-list-event:hover { background-color: #f9fafb; }
        .fc .fc-list-day-cushion {
            background-color: #f3f4f6;
            padding: 0.5rem;
        }
        .fc .fc-list-event-time {
            font-weight: 600;
            color: #4f46e5;
        }
        .fc .fc-list-event-title { font-weight: 500; }
        .fc-list-day-side-text { display: none; }


        @media (max-width: 640px) {
            .fc .fc-toolbar-title { font-size: 0.95rem; }
            .fc .fc-button {
                padding: 0.35rem 0.55rem;
                font-size: 0.75rem;
            }
            .fc .fc-daygrid-day-frame {
                min-height: 52px;
                padding: 2px 0;
            }
            .fc .fc-daygrid-day-number {
                font-size: 0.75rem;
                padding: 1px 5px;
            }
            .fc-dayGridMonth-view .fc-daygrid-day-events {
                gap: 1px;
                padding-inline: 0;
            }
            .fc.fc-direction-ltr .fc-dayGridMonth-view .fc-daygrid-event {
                margin-inline: 0;
            }
            .fc-dayGridMonth-view .fc-daygrid-more-link {
                font-size: 0.625rem;
            }
            .fc-dayGridMonth-view .fc-daygrid-event-dot {
                width: 6px !important;
                height: 6px !important;
                border-width: 3px !important;
                box-sizing: border-box;
            }
            .fc .fc-timegrid-slot { height: 28px; }
        }

        /* Полностью нерабочий день */
        .fc .fc-daygrid-day-frame.fc-day-off-cell {
            background-color: #deb4b4 !important;
        }

        .fc .fc-day-off-label {
            display: block;
            margin: 8px 2px 0;
            color: #dc2626;
            font-size: 11px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 0.3px;
            line-height: 1.3;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var calendarEl = document.getElementById('calendar');

            if (!calendarEl) {
                return;
            }

            var historyKey = 'beautyMasterCalendar';
            var entryState = window.history.state && window.history.state[historyKey];

            if (!window.validCalendarContext(entryState)) {
                entryState = null;
            }

            var initialDate = calendarEl.getAttribute('data-initial-date');
            var initialView = calendarEl.getAttribute('data-initial-view');

            if (
                entryState &&
                (
                    (initialDate && entryState.date !== initialDate) ||
                    (initialView && entryState.view !== initialView)
                )
            ) {
                entryState = null;
            }

            var returnContext = entryState && window.validCalendarContext(entryState.returnContext)
                ? entryState.returnContext
                : null;

            var selectionGuard = window.createCalendarSelectionGuard();
            var calendar;

            // Текущее представление календаря.
            var currentViewType = initialView || (entryState ? entryState.view : 'listWeek');

            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: currentViewType,
                initialDate: initialDate || (entryState ? entryState.date : undefined),

                locale: 'ru',
                firstDay: 1,
                height: 'auto',
                selectable: true,

                selectAllow: function (selection) {
                    return calendar.view.type !== 'dayGridMonth' &&
                        !selectionGuard.isSuppressed();
                },

                datesSet: function (info) {
                    var previousViewType = currentViewType;

                    currentViewType = info.view.type;

                    if (previousViewType !== currentViewType) {
                        info.view.calendar.refetchEvents();
                    }

                    returnContext = {
                        view: info.view.type,
                        date: window.buildCalendarLocalDate(info.view.calendar.getDate())
                    };

                    var createLink = document.getElementById('new-appointment-link');

                    if (createLink) {
                        createLink.href = window.appendCalendarReturnContext(
                            '/appointments/create',
                            returnContext
                        );
                    }

                    var state = Object.assign({}, window.history.state || {});

                    state[historyKey] = {
                        returnContext: returnContext,
                        view: info.view.type,
                        date: window.buildCalendarLocalDate(info.view.calendar.getDate()),
                        scrollX: window.scrollX || 0,
                        scrollY: window.scrollY || 0
                    };

                    var url = new URL(window.location.href);

                    url.searchParams.set('date', state[historyKey].date);
                    url.searchParams.set('view', state[historyKey].view);

                    window.history.replaceState(state, '', url.href);

                    window.clearCalendarSelection(calendar);
                },

                selectMirror: true,
                nowIndicator: true,

                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,listWeek'
                },

                buttonText: {
                    today: 'Сегодня',
                    month: 'Месяц',
                    listWeek: 'Список'
                },

                views: {
                    dayGridMonth: {
                        dayMaxEvents: 3,

                        moreLinkContent: function (info) {
                            return '+' + info.num;
                        },

                        moreLinkHint: function (count) {
                            return 'Скрытых записей: ' + count;
                        }
                    },

                    listWeek: {
                        listDayFormat: {
                            weekday: 'long',
                            day: 'numeric',
                            month: 'numeric'
                        },

                        listDaySideFormat: {
                            hour: '2-digit',
                            minute: '2-digit'
                        }
                    },

                    timeGridDay: {
                        slotMinTime: '08:00:00',
                        slotMaxTime: '22:00:00',
                        slotDuration: '00:30:00',
                        snapDuration: '00:30:00',
                        allDaySlot: false,
                        nowIndicator: true
                    }
                },

                // Загрузка событий с сервера.
                events: function (fetchInfo, successCallback, failureCallback) {
                    var viewType = currentViewType;
                    var cacheKey = 'cached_events_' + viewType;

                    fetch('/appointments/events?view=' + encodeURIComponent(viewType))
                        .then(function (response) {
                            if (!response.ok) {
                                throw new Error(
                                    'Ошибка загрузки событий: ' + response.status
                                );
                            }

                            return response.json();
                        })
                        .then(function (data) {
                            localStorage.setItem(cacheKey, JSON.stringify(data));
                            successCallback(data);
                        })
                        .catch(function (error) {
                            console.error('Ошибка загрузки календаря:', error);

                            var cached = localStorage.getItem(cacheKey);

                            if (cached) {
                                try {
                                    successCallback(JSON.parse(cached));
                                } catch (parseError) {
                                    console.error(
                                        'Ошибка чтения кэша календаря:',
                                        parseError
                                    );

                                    failureCallback(parseError);
                                }
                            } else {
                                failureCallback(error);
                            }
                        });
                },

                // Клик по дате.
                dateClick: function (info) {
                    if (selectionGuard.isSuppressed()) {
                        return;
                    }

                    if (info.view.type === 'dayGridMonth') {
                        var monthState = Object.assign(
                            {},
                            window.history.state || {}
                        );

                        monthState[historyKey] = {
                            view: 'dayGridMonth',
                            date: window.buildCalendarLocalDate(calendar.getDate()),
                            scrollX: window.scrollX || 0,
                            scrollY: window.scrollY || 0
                        };

                        window.history.replaceState(
                            monthState,
                            '',
                            window.location.href
                        );

                        returnContext = {
                            view: 'dayGridMonth',
                            date: window.buildCalendarLocalDate(calendar.getDate())
                        };

                        var state = Object.assign({}, monthState);

                        state[historyKey] = {
                            returnContext: returnContext,
                            view: 'timeGridDay',
                            date: info.dateStr.slice(0, 10),
                            scrollX: window.scrollX || 0,
                            scrollY: window.scrollY || 0
                        };

                        window.history.pushState(
                            state,
                            '',
                            window.location.href
                        );

                        calendar.changeView('timeGridDay', info.dateStr);

                        return;
                    }

                    if (info.view.type === 'timeGridDay') {
                        window.location.href = window.buildAppointmentCreateUrlForSlot(
                            info.date,
                            30,
                            returnContext
                        );
                    }
                },

                // Выделение временного интервала для новой записи.
                select: function (info) {
                    if (
                        info.view.type !== 'timeGridDay' ||
                        selectionGuard.isSuppressed()
                    ) {
                        return;
                    }

                    window.location.href = window.buildAppointmentCreateUrl(
                        info.startStr,
                        info.endStr,
                        returnContext
                    );
                },

                // Клик по существующей записи.
                eventClick: function (info) {
                    if (selectionGuard.isSuppressed()) {
                        return;
                    }

                    if (info.event.extendedProps.type === 'day_off') {
                        return;
                    }

                    if (info.view.type === 'dayGridMonth') {
                        return;
                    }

                    window.location.href = '/appointments/' + info.event.id + '/edit';
                },

                // Оформление событий.
                eventDidMount: function (info) {
                    var props = info.event.extendedProps || {};

                    if (props.type === 'day_off') {
                        // Полные выходные оформляем только в месячном календаре.
                        if (
                            info.view.type !== 'dayGridMonth' ||
                            !props.is_all_day
                        ) {
                            return;
                        }

                        info.el.title = 'Выходной — весь день';

                        var dayCell = info.el.closest('.fc-daygrid-day');

                        if (dayCell) {
                            var frame = dayCell.querySelector(
                                '.fc-daygrid-day-frame'
                            );

                            if (frame) {
                                frame.classList.add('fc-day-off-cell');

                                if (!frame.querySelector('.fc-day-off-label')) {
                                    var label = document.createElement('div');

                                    label.className = 'fc-day-off-label';
                                    label.textContent = 'ВЫХОДНОЙ';

                                    frame.appendChild(label);
                                }
                            }
                        }

                        return;
                    }

                    // Подсказки для обычных записей.
                    var lines = [];

                    if (props.client_phone) {
                        lines.push('Тел: ' + props.client_phone);
                    }

                    if (props.total_price) {
                        lines.push(
                            'Стоимость: ' +
                            parseFloat(props.total_price).toFixed(0) +
                            ' ₽'
                        );
                    }

                    if (props.total_duration) {
                        lines.push(
                            'Длительность: ' +
                            props.total_duration +
                            ' мин'
                        );
                    }

                    info.el.title = lines.join('\n');
                }
            });

            calendar.render();

            // Возврат назад/вперёд в истории браузера.
            window.addEventListener('popstate', function (event) {
                var saved = event.state && event.state[historyKey];

                if (!window.validCalendarContext(saved)) {
                    return;
                }

                returnContext = window.validCalendarContext(saved.returnContext)
                    ? saved.returnContext
                    : null;

                if (
                    calendar.view.type !== saved.view ||
                    window.buildCalendarLocalDate(calendar.getDate()) !== saved.date
                ) {
                    calendar.changeView(saved.view, saved.date);
                }

                window.requestAnimationFrame(function () {
                    window.scrollTo(
                        saved.scrollX || 0,
                        saved.scrollY || 0
                    );
                });
            });

            // Свайп для переключения месяцев.
            window.enableCalendarMonthSwipe(calendarEl, calendar, {
                onHorizontalStart: function () {
                    selectionGuard.suppressForCurrentGesture();
                    window.clearCalendarSelection(calendar);
                },

                onHorizontalEnd: function () {
                    selectionGuard.releaseAfterCurrentGesture();
                }
            });
        });

        // Синхронизация Service Worker.
        window.addEventListener('load', function () {
            if (navigator.onLine && 'serviceWorker' in navigator) {
                navigator.serviceWorker.ready.then(function (reg) {
                    if (reg.active) {
                        reg.active.postMessage({
                            action: 'sync-now'
                        });
                    }
                });
            }
        });

        window.addEventListener('online', function () {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.ready.then(function (reg) {
                    if (reg.active) {
                        reg.active.postMessage({
                            action: 'sync-now'
                        });
                    }
                });
            }
        });
    </script>

</x-app-layout>
