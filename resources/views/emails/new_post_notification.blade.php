@component('mail::message')
# New Post Published!

Hello Admin,

A new post titled "**{{ $post->title }}**" has been published on the blog.

**Post Content Preview:**
{{ Str::limit($post->body, 200) }}

@component('mail::button', ['url' => url('/posts/' . $post->id)])
View Post
@endcomponent

Thank you for your attention.

Regards,<br>
{{ config('app.name') }}
@endcomponent