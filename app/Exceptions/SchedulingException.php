<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class SchedulingException extends Exception
{
    public function __construct(string $message, private readonly int $status)
    {
        parent::__construct($message);
    }

    public static function outsideWorkingHours(): self
    {
        return new self('Appointment time is outside working hours', 422);
    }

    public static function slotUnavailable(): self
    {
        return new self('Slot is no longer available', 409);
    }

    public static function serviceNotProvided(): self
    {
        return new self('Specialist does not provide this service', 422);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
