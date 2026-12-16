<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Two aspirants an admin marked as different people; first_id is always the smaller id. */
class CandidateDistinctPair extends Model
{
    protected $fillable = ['first_id', 'second_id', 'user_id'];
}
