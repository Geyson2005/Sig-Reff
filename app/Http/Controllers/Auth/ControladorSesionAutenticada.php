<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RegistroAuditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ControladorSesionAutenticada extends Controller
{
    //muestra el formulario de login
    public function create()
    {
        return view('auth.login');
    }

    
    //Procesa el intento de autenticación con protección anti fuerza bruta
    
    public function store(Request $solicitud): RedirectResponse
    {
        $credenciales = $solicitud->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->comprobarLimiteIntentos($solicitud);

        if (! Auth::attempt($credenciales, $solicitud->boolean('remember'))) {
            \Illuminate\Support\Facades\RateLimiter::hit($this->claveLimiteIntentos($solicitud), 60);

            throw ValidationException::withMessages([
                'email' => 'Las credenciales ingresadas no coinciden con nuestros registros.',
            ]);
        }

        //usuario desactivado no debe poder ingresar
        if (! Auth::user()->esta_activo) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Tu cuenta se encuentra desactivada. Contacta a Gerencia.',
            ]);
        }

        \Illuminate\Support\Facades\RateLimiter::clear($this->claveLimiteIntentos($solicitud));
        $solicitud->session()->regenerate();

        //se registra cada inicio de sesión
        RegistroAuditoria::create([
            'usuario_id' => Auth::id(),
            'accion' => 'login',
            'tipo_modelo' => 'Usuario',
            'modelo_id' => Auth::id(),
            'campo_modificado' => 'session',
            'valor_anterior' => null,
            'valor_nuevo' => 'authenticated',
            'direccion_ip' => $solicitud->ip(),
            'agente_usuario' => $solicitud->userAgent(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    
    //Cierra la sesión del usuario autenticado.
    
    public function destroy(Request $solicitud): RedirectResponse
    {
        $usuarioId = Auth::id();

        Auth::guard('web')->logout();

        // RF.02 - Trazabilidad Inmutable: se registra el cierre de sesión
        RegistroAuditoria::create([
            'usuario_id' => $usuarioId,
            'accion' => 'logout',
            'tipo_modelo' => 'Usuario',
            'modelo_id' => $usuarioId,
            'campo_modificado' => 'session',
            'valor_anterior' => 'authenticated',
            'valor_nuevo' => 'closed',
            'direccion_ip' => $solicitud->ip(),
            'agente_usuario' => $solicitud->userAgent(),
        ]);

        $solicitud->session()->invalidate();
        $solicitud->session()->regenerateToken();

        return redirect()->route('login');
    }

    
    //limite de 5 intentos por minuto por email+IP
    
    protected function comprobarLimiteIntentos(Request $solicitud): void
    {
        if (! \Illuminate\Support\Facades\RateLimiter::tooManyAttempts($this->claveLimiteIntentos($solicitud), 5)) {
            return;
        }

        $segundos = \Illuminate\Support\Facades\RateLimiter::availableIn($this->claveLimiteIntentos($solicitud));

        throw ValidationException::withMessages([
            'email' => "Demasiados intentos fallidos. Intenta nuevamente en {$segundos} segundos.",
        ]);
    }

    protected function claveLimiteIntentos(Request $solicitud): string
    {
        return \Illuminate\Support\Str::transliterate(
            \Illuminate\Support\Str::lower($solicitud->input('email')) . '|' . $solicitud->ip()
        );
    }
}