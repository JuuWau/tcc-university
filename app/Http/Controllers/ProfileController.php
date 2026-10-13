<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $user = auth()->user();

        if ($user->student) {
            return redirect()->route('students.show', $user->student->id);
        }

        return redirect()->route('users.show', $user->id);
    }
}
