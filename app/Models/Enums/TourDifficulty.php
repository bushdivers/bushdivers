<?php

namespace App\Models\Enums;

/** How hard a tour is, set by tour admins. Stored as the label. */
enum TourDifficulty: string
{
    case EASY = 'Easy';
    case MEDIUM = 'Medium';
    case HARD = 'Hard';
    case EXPERT = 'Expert';
}
