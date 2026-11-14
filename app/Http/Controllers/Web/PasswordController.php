<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GantiPasswordRequest;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.ganti-password');
    }

    public function update(GantiPasswordRequest $request){
        $request->user()->update([
            'password_hash' => $request->password_baru,
            'wajib_ganti_password'=> false,
        ]);
        return redirect()->route('password.edit')->with('sukses', 'Password berhasil diganti.');
    }
}

