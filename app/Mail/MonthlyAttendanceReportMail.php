<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonthlyAttendanceReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $startDate,
        public string $endDate,
        public array $summary,
        public $attendances
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Rapport de présence ({$this->startDate} au {$this->endDate}) — Planetech",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.monthly-attendance-report',
        );
    }
}
