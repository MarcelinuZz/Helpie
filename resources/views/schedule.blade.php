@extends('layout.master')
@section('title', 'Schedule')
@section('content')
    <section class="page-block">
        <div class="page-heading"><h1>Your schedule</h1><p>See when you’re meeting up and what you’re bringing.</p></div>
        <div class="calendar-shell">
            <section class="calendar panel" aria-label="Appointment calendar">
                <header class="calendar-header">
                    <h2>{{ $month->format('F Y') }}</h2>
                    <div class="button-row">
                        <a class="icon-button" aria-label="Previous month" href="{{ route('schedule.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}"><i class="bi bi-chevron-left"></i></a>
                        <a class="icon-button" aria-label="Next month" href="{{ route('schedule.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}"><i class="bi bi-chevron-right"></i></a>
                    </div>
                </header>
                <div class="calendar-grid">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                        <span class="weekday">{{ $weekday }}</span>
                    @endforeach
                    @foreach ($days as $day)
                        @php
                            $date = $day->toDateString();
                            $events = $appointments->get($date, collect());
                            $done = $events->isNotEmpty() && $events->every(fn ($event) => $event->status === 'done');
                        @endphp
                        @if ($day->isSameMonth($month))
                            <a href="{{ route('schedule.index', ['month' => $month->format('Y-m'), 'date' => $date]) }}"
                                class="day {{ $events->isNotEmpty() ? 'booked' : '' }} {{ $done ? 'done' : '' }} {{ $day->isToday() ? 'today' : '' }}"
                                aria-label="{{ $day->format('l, F j') }}{{ $events->isNotEmpty() ? ', '.$events->count().' appointments'.($done ? ', finished' : '') : '' }}"
                                @if ($date === $selected) aria-current="date" @endif>
                                <span>{{ $day->day }}</span>@if ($events->isNotEmpty())<span class="day-dot" aria-hidden="true"></span>@endif
                            </a>
                        @else
                            <span class="day outside" aria-hidden="true">{{ $day->day }}</span>
                        @endif
                    @endforeach
                </div>
                <div class="calendar-legend"><span><b></b> Scheduled</span><span><b></b> Done</span></div>
            </section>
            <section class="panel agenda" aria-label="Appointments on selected date">
                <div class="agenda-date"><i class="bi bi-calendar-event" aria-hidden="true"></i> {{ \Carbon\Carbon::parse($selected)->format('l, F j') }}</div>
                <h2>Appointments</h2>
                <p class="field-note">Times shown in WIB.</p>
                @forelse ($appointments->get($selected, collect()) as $appointment)
                    <article class="appointment {{ $appointment->status === 'done' ? 'done' : '' }}">
                        <span class="appointment-time"><i class="bi bi-clock" aria-hidden="true"></i> {{ $appointment->starts_at->format('g:i A') }}
                            @if ($appointment->status === 'done')<span class="tag dark-green">Done</span>@endif
                        </span>
                        <h3>{{ $appointment->title }}</h3>
                        <p>{{ $appointment->conversation->place->name }}</p>
                        <p><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $appointment->location }}</p>
                        @if ($appointment->notes)<p class="pre-line">{{ $appointment->notes }}</p>@endif
                        <div class="button-row">
                            <a class="back-link" href="{{ route('chat.show', $appointment->conversation) }}">Open chat</a>
                            @if ($appointment->status === 'scheduled')
                                <form method="post" action="{{ route('appointments.complete', $appointment) }}">@csrf @method('PATCH')
                                    <button type="submit" class="button outline"><i class="bi bi-check2" aria-hidden="true"></i> Done</button>
                                </form>
                                <form method="post" action="{{ route('appointments.destroy', $appointment) }}" data-confirm="Cancel this appointment for both participants?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-button cancel-text">Cancel</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="agenda-empty"><i class="bi bi-calendar2" aria-hidden="true"></i><h3>No appointments</h3><p>Open a chat to arrange a time and place to meet.</p><a href="{{ route('chat.index') }}" class="back-link">Go to chat <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div>
                @endforelse
            </section>
        </div>
    </section>
@endsection
