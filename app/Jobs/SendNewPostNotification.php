<?php

namespace App\Jobs;

use App\Models\Post;
use App\Models\User;
use App\Mail\WelcomMail;
use App\Mail\NewPostNotificationMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendNewPostNotification implements ShouldQueue
{
    use Queueable;
    public Post $post;
    /**
     * Create a new job instance.
     */
    public function __construct(Post $post)
    {
        $this->post = $post;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            // Mail::to($admin->email)->send(new WelcomMail($this->post));
            Mail::to($admin->email)->send(new NewPostNotificationMail($this->post));
        }
    }
}
