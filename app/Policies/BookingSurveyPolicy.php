<?php

namespace App\Policies;

use App\Models\BookingSurvey;
use App\Models\User;

class BookingSurveyPolicy
{
    public function view(User $user, BookingSurvey $survey): bool
    {
        return $user->isTu() || $survey->user_id === $user->id;
    }
}
