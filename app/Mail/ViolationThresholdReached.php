<?php

namespace App\Mail;

use App\Models\StudentViolation;
use App\Models\User;
use App\Models\ViolationThreshold;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ViolationThresholdReached extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $student,
        public StudentViolation $violation,
        public int $totalPoints,
        public ViolationThreshold $threshold,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Portal S7B] Poin pelanggaran {$this->student->name} mencapai level {$this->threshold->level_label}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.violation-threshold',
        );
    }
}
