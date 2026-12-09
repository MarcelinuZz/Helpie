<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Conversation;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $month = isset($data['month']) ? Carbon::createFromFormat('!Y-m', $data['month']) : now()->startOfMonth();
        $selected = $data['date'] ?? ($month->isSameMonth(now()) ? today()->toDateString() : $month->toDateString());
        if (! str_starts_with($selected, $month->format('Y-m'))) {
            $selected = $month->toDateString();
        }

        $appointments = Appointment::with('conversation.place')->whereHas('conversation', function ($query) use ($request) {
            $query->forUser($request->user()->id);
        })->whereBetween('starts_at', [$month, $month->copy()->endOfMonth()])
            ->orderBy('starts_at')->get()->groupBy(fn (Appointment $appointment) => $appointment->starts_at->toDateString());

        $firstCell = $month->copy()->startOfWeek(Carbon::MONDAY);
        $lastCell = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $days = [];
        for ($day = $firstCell; $day->lte($lastCell); $day = $day->copy()->addDay()) {
            $days[] = $day;
        }

        return view('schedule', compact('month', 'selected', 'appointments', 'days'));
    }

    public function store(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->hasParticipant($request->user()->id), 403);

        $data = $request->validate([
            'title' => 'required|string|max:100',
            'starts_at' => 'required|date_format:Y-m-d\TH:i|after:now',
            'location' => 'required|string|max:160',
            'notes' => 'nullable|string|max:800',
        ]);

        $startsAt = Carbon::createFromFormat('Y-m-d\TH:i', $data['starts_at']);
        $appointment = $conversation->appointments()->create(array_merge($data, [
            'user_id' => $request->user()->id,
            'starts_at' => $startsAt,
        ]));

        return redirect()->route('schedule.index', [
            'month' => $appointment->starts_at->format('Y-m'),
            'date' => $appointment->starts_at->toDateString(),
        ])->with('status', 'The appointment was added to both schedules.');
    }

    public function complete(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->conversation->hasParticipant($request->user()->id), 403);
        Appointment::whereKey($appointment->id)->where('status', 'scheduled')->update(['status' => 'done']);

        return back()->with('status', 'Appointment marked as done.');
    }

    public function destroy(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->conversation->hasParticipant($request->user()->id), 403);
        Appointment::whereKey($appointment->id)->where('status', 'scheduled')->delete();

        return back()->with('status', 'The appointment was removed from both schedules.');
    }
}
