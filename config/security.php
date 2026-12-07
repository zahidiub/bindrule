<?php

return [

    /*
    | Firm security baseline. Production should keep MFA required, a short
    | idle session, and separation of duties enabled.
    */

    'mfa_required' => (bool) env('SECURITY_MFA_REQUIRED', true),

    'lockout_attempts' => (int) env('SECURITY_LOCKOUT_ATTEMPTS', 5),

    'lockout_minutes' => (int) env('SECURITY_LOCKOUT_MINUTES', 15),

    'password_min' => 12,

    'password_history' => 5,

    'separation_of_duties' => (bool) env('SECURITY_SEPARATION_OF_DUTIES', true),

    'allow_self_review' => (bool) env('SECURITY_ALLOW_SELF_REVIEW', false),

    'session_lifetime' => (int) env('SESSION_LIFETIME', 20),

];
