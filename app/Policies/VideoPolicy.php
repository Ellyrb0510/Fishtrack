<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;
use Illuminate\Auth\Access\Response;

class VideoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Video $video): Response
    {
        return $user->isAdministrator() || $user->id === $video->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Video $video): Response
    {
        return $user->id === $video->user_id ? Response::allow() : Response::denyAsNotFound();
    }
}
