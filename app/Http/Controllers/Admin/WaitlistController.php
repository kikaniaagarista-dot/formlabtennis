<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Waitlist;

/**
 * Admin → Daftar Tunggu: siapa menunggu jadwal apa, urutan & status gilirannya.
 */
class WaitlistController extends Controller
{
    public function index()
    {
        $groups = Waitlist::with(['user', 'schedule.tennisClass', 'schedule.location'])
            ->orderBy('id')
            ->get()
            ->filter(fn ($entry) => $entry->schedule)
            ->groupBy('schedule_id')
            ->map(function ($entries) {
                $schedule = $entries->first()->schedule;

                return [
                    'schedule'  => $schedule,
                    'entries'   => $entries,
                    'booked'    => Waitlist::booked($schedule),
                    'closesAt'  => Waitlist::closesAt($schedule),
                    'closed'    => Waitlist::isClosed($schedule),
                ];
            })
            ->sortBy(fn ($g) => $g['schedule']->schedule_date->format('Y-m-d') . $g['schedule']->start_time)
            ->values();

        $stats = [
            'waiting'   => $groups->sum(fn ($g) => $g['entries']->count()),
            'offered'   => $groups->sum(fn ($g) => $g['entries']->filter->isOffered()->count()),
            'schedules' => $groups->count(),
        ];

        return view('admin.waitlists', compact('groups', 'stats'));
    }

    public function destroy(Waitlist $waitlist)
    {
        $name = $waitlist->user->name ?? 'Member';
        $waitlist->delete();

        return redirect()->route('admin.waitlists.index')->with('success', $name . ' dikeluarkan dari daftar tunggu.');
    }
}