<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StudentPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $student;
    public string $password;

    /**
     * Create a new message instance.
     */
    public function __construct(User $student, string $password)
    {
        $this->student = $student;
        $this->password = $password;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        return $this
            ->subject('Your Student Account Password')
            ->view('emails.student_password')
            ->with([
                'student_number' => $this->student->student_number,
                'password' => $this->password,
            ]);
    }
}

