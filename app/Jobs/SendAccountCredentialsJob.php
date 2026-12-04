<?php

namespace App\Jobs;

use App\Mail\AccountCredentialsMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendAccountCredentialsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public User $user,
        public string $plainPassword,
        public string $accountType = 'Customer',
        public ?string $accountName = null,
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (blank($this->user->email)) {
            return;
        }

        Mail::to($this->user->email)->send(
            new AccountCredentialsMail(
                $this->user,
                $this->plainPassword,
                $this->accountType,
                $this->accountName,
            )
        );
    }
}
