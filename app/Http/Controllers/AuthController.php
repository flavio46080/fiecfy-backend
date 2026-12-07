<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\WelcomeUserMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $dados = $request->validated();

        $user = User::create([
            'name'     => $dados['name'],
            'email'    => $dados['email'],
            'password' => Hash::make($dados['password']),
        ]);

        // O e-mail é enviado DEPOIS de responder ao front. Assim, se o Mailtrap
        // estiver lento ou fora do ar, o cadastro não trava nem quebra.
        app()->terminating(function () use ($user) {
            try {
                Mail::to($user->email)->send(new WelcomeUserMail($user));
            } catch (\Throwable $e) {
                report($e);
            }
        });

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'E-mail ou senha incorretos.'], 401);
        }

        return response()->json([
            'user'  => new UserResource($user),
            'token' => $user->createToken('fiecfy-token')->plainTextToken,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout realizado com sucesso.']);
    }
}