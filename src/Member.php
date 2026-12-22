<?php

namespace CuteApi;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;

final class Member extends User
{
    protected $table = 'cute_api_users';
    protected $hidden = ['password'];

    public static function current(): ?self
    {
        abort_unless(CuteApiServiceProvider::active(), 404);
        return Auth::guard('cute-api')->user();
    }
}
