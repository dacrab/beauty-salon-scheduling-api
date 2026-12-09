<?php

namespace App\Http\Controllers;

use App\Exceptions\SchedulingException;
use App\Http\Requests\BookAppointmentRequest;
use App\Http\Requests\ScheduleRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Specialist;
use App\Services\SchedulingService;
use App\Support\Schedule;
use Illuminate\Http\JsonResponse;

class ScheduleController
{
    public function __construct(private readonly SchedulingService $scheduling) {}

    public function listSlots(ScheduleRequest $request): JsonResponse
    {
        [$service, $specialist] = $this->resolve($request);

        return response()->json([
            'data' => $this->scheduling->getAvailableSlots(
                $specialist,
                $service,
                Schedule::date($request->validated('date'))
            ),
        ]);
    }

    public function book(BookAppointmentRequest $request): JsonResponse
    {
        [$service, $specialist] = $this->resolve($request);

        $start = Schedule::at($request->validated('date'), $request->validated('start_time'));
        $appointment = $this->scheduling->book($specialist, $service, $start);

        return (new AppointmentResource($appointment))->response()->setStatusCode(201);
    }

    public function cancel(Appointment $appointment): JsonResponse
    {
        $this->scheduling->cancel($appointment);

        return response()->json(['message' => 'Canceled']);
    }

    private function resolve(ScheduleRequest $request): array
    {
        $service = Service::findOrFail($request->validated('service_id'));
        $specialist = Specialist::findOrFail($request->validated('specialist_id'));

        if (! $this->scheduling->canProvide($specialist, $service)) {
            throw SchedulingException::serviceNotProvided();
        }

        return [$service, $specialist];
    }
}
