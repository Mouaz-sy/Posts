<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Post;
use App\Models\User;

class WelcomMail extends Mailable
{
    use Queueable, SerializesModels;
    public $data;

    /**
     * Create a new message instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = 'Notification'; 

        if ($this->data instanceof User) {
            $subject = 'Welcome to Our Blog!';
        } elseif ($this->data instanceof Post) {
            $subject = 'New Post Published: ' . $this->data->title;
        }

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $viewName = 'emails.generic_notification'; 
        if ($this->data instanceof User) {
            $viewName = 'emails.welcome_user'; 
            $withData = ['user' => $this->data];
        } elseif ($this->data instanceof Post) {
            $viewName = 'emails.new_post_notification'; 
            $withData = ['post' => $this->data];
        } else {
            $withData = ['data' => $this->data]; 
        }

        return new Content(
            view: $viewName,
            with: $withData,
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
