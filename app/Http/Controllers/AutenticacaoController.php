<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AutenticacaoController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Autenticacao/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credenciais = $request->validate([
            'email' => ['required', 'string', 'email'],
            'senha' => ['nullable', 'string'],
            'password' => ['nullable', 'string'],
        ], [], [
            'email' => 'e-mail',
            'senha' => 'senha',
            'password' => 'senha',
        ]);

        $senha = $credenciais['senha'] ?? $credenciais['password'] ?? null;

        if (empty($senha)) {
            throw ValidationException::withMessages([
                'password' => 'O campo senha é obrigatório.',
            ]);
        }

        if (! Auth::attempt([
            'email' => $credenciais['email'],
            'password' => $senha,
        ], $request->boolean('lembrar'))) {
            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha incorretos.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('painel.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('loja.inicio');
    }
}
