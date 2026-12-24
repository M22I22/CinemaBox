<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\Screening;

use Carbon\Carbon;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::with('screening.movie', 'screening.cinema')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('reservations', [
            'tickets' => $tickets
        ]);
    }

    public function create($id)
    {
        $screening = Screening::with('movie', 'cinema')
            ->findOrFail($id);

        $reservedSeats = Ticket::where('screening_id', $id)
            ->where('status', 'Reserved')
            ->pluck('seat_number');

        $cancelledSeats = Ticket::where('screening_id', $id)
            ->where('status', 'Cancelled')
            ->pluck('seat_number');

        $hasStarted = \Carbon\Carbon::parse(
            $screening->screening_date . ' ' . $screening->start_time,
            'Europe/Malta'
        ) <= now('Europe/Malta');

        return view('seats', [
            'screening' => $screening,
            'reservedSeats' => $reservedSeats,
            'cancelledSeats' => $cancelledSeats,
            'hasStarted' => $hasStarted
        ]);
    }

    private function hasStarted($screening)
    {
        $start = Carbon::parse(
            $screening->screening_date . ' ' . $screening->start_time,
            'Europe/Malta'
        );

        return $start <= now('Europe/Malta');
    }

    private function isSeatReserved($screening_id, $seat)
    {
        return Ticket::where('screening_id', $screening_id)
            ->where('seat_number', $seat)
            ->where('status', 'Reserved')
            ->exists();
    }

    public function store(Request $request, $id)
    {
        $request->validate([
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'country_code' => 'nullable|regex:/^\+[0-9]{1,4}$/',
            'mobile_number' => 'required|regex:/^[0-9]{1,20}$/',
            'seats' => 'required|array|min:1|max:30',
            'seats.*' => ['required', 'distinct', 'regex:/^[ABC](10|[1-9])$/']
        ]);

        $screening = Screening::findOrFail($id);

        if ($this->hasStarted($screening)) {
            return response()->json(['message' => 'Screening has already started.'], 422);
        }

        // Check all selected seats before creating tickets
        foreach ($request->seats as $seat) {
            if ($this->isSeatReserved($id, $seat)) {
                return response()->json(['message' => 'Seat ' . $seat . ' is already reserved.'], 422);
            }
        }

        $bookingReference = Str::uuid()->toString();

        foreach ($request->seats as $seat) {
            Ticket::create([
                'screening_id' => $id,
                'booking_reference' => $bookingReference,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'country_code' => $request->country_code ?? '+356',
                'mobile_number' => $request->mobile_number,
                'seat_number' => $seat,
                'ticket_price' => 8.00
            ]);
        }

        return response()->json([
            'message' => 'Tickets reserved successfully.',
            'booking_reference' => $bookingReference,
            'total' => count($request->seats) * 8
        ], 201);
    }

    private function verifyPin($pin)
    {
        return $pin === config('services.cinemabox.manager_pin');
    }
    
    public function cancel(Request $request, $id)
    {
        $request->validate([
            'pin' => 'required|string|digits:4'
        ]);

        if (!$this->verifyPin($request->pin)) {
            return response()->json(['message' => 'Incorrect manager PIN.'], 403);
        }

        $ticket = Ticket::findOrFail($id);

        if ($ticket->status == 'Cancelled') {
            return response()->json(['message' => 'Ticket is already cancelled.'], 422);
        }

        $ticket->update([
            'status' => 'Cancelled',
            'cancelled_at' => now()
        ]);

        return response()->json([
            'message' => 'Ticket cancelled successfully.'
        ]);
    }

}