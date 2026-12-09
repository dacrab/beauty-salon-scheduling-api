<?php

namespace App\Services;

use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Specialist;
use App\Support\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SchedulingService
{
    public function getAvailableSlots(Specialist $specialist, Service $service, Carbon $date): array
    {
        $open = Schedule::open($date);
        $close = Schedule::close($date);
        $step = Schedule::stepMinutes();
        $busy = $this->busyAppointments($specialist, $date);

        $slots = [];
        for ($start = $open->copy(); $start < $close; $start->addMinutes($step)) {
            $end = $start->copy()->addMinutes($service->duration_minutes);

            if ($end > $close) {
                break;
            }

            if ($this->isFree($start, $end, $busy)) {
                $slots[] = [
                    'specialist_id' => $specialist->id,
                    'start_time' => $start->toIso8601String(),
                    'end_time' => $end->toIso8601String(),
                ];
            }
        }

        return $slots;
    }

    public function canProvide(Specialist $specialist, Service $service): bool
    {
        return $specialist->services()->whereKey($service->id)->exists();
    }

    public function book(Specialist $specialist, Service $service, Carbon $start): Appointment
    {
        $end = $start->copy()->addMinutes($service->duration_minutes);

        if ($start < Schedule::open($start) || $end > Schedule::close($end)) {
            throw SchedulingException::outsideWorkingHours();
        }

        if (! $this->isFree($start, $end, $this->busyAppointments($specialist, $start))) {
            throw SchedulingException::slotUnavailable();
        }

        return Appointment::create([
            'specialist_id' => $specialist->id,
            'service_id' => $service->id,
            'start_at' => $start,
            'end_at' => $end,
            'canceled' => false,
        ]);
    }

    public function cancel(Appointment $appointment): void
    {
        $appointment->update(['canceled' => true]);
    }

    private function busyAppointments(Specialist $specialist, Carbon $date): Collection
    {
        return Appointment::forSpecialist($specialist->id)
            ->active()
            ->where('start_at', '<', Schedule::close($date))
            ->where('end_at', '>', Schedule::open($date))
            ->get();
    }

    private function isFree(Carbon $start, Carbon $end, Collection $busy): bool
    {
        return $busy->every(fn (Appointment $appointment) => $start >= $appointment->end_at || $end <= $appointment->start_at);
    }
}
