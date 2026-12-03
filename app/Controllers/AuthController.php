<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;

final class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        return $this->view('auth/login', ['title' => 'Iniciar sesión']);
    }

    public function login(Request $request): Response
    {
        $email = trim($request->input('email'));

        if (!Auth::attempt($email, $request->input('password'))) {
            return $this->view('auth/login', [
                'title' => 'Iniciar sesión',
                'email' => $email,
                'error' => 'Correo o contraseña incorrectos.',
            ], 422);
        }

        Flash::success(
            'Bienvenid@, ' . Auth::user()['name'] . "\na Legal View, el asistente jurídico con IA para el derecho boliviano.",
            7
        );

        return $this->redirect('/');
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        Flash::success('Has cerrado la sesión.', 5);

        return $this->redirect('/login');
    }
}
