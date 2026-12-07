<?php

namespace App\Enums;

enum CaseStatus: string
{
    case Open = 'open';
    case WaitingForClient = 'waiting_for_client';
    case InPreparation = 'in_preparation';
    case InReview = 'in_review';
    case ChangesRequested = 'changes_requested';
    case PendingClientConfirmation = 'pending_client_confirmation';
    case ReadyToFile = 'ready_to_file';
    case Filed = 'filed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::WaitingForClient => 'Waiting for client',
            self::InPreparation => 'In preparation',
            self::InReview => 'In review',
            self::ChangesRequested => 'Changes requested',
            self::PendingClientConfirmation => 'Pending client confirmation',
            self::ReadyToFile => 'Ready to file',
            self::Filed => 'Filed',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Reopened => 'Reopened',
        };
    }

    public function isFinal(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
