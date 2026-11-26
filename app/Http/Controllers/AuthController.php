<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }
    public function showRegister() { return view('auth.register'); }
    public function showVerify() { return view('auth.verify-email'); }

    public function login(Request $request)
    {
        $data = $request->validate(['email'=>'required|email','password'=>'required|string']);
        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) return back()->withErrors(['email'=>'Demasiados intentos. Espera un minuto.'])->onlyInput('email');
        $rows = DB::select('CALL sp_login_usuario(?)', [Str::lower($data['email'])]);
        $row = $rows[0] ?? null;
        if (!$row || !Hash::check($data['password'], $row->password)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email'=>'Las credenciales no son válidas.'])->onlyInput('email');
        }
        $user = User::find($row->id);
        if (!$user->email_verified_at) {
            session(['verification_email'=>$user->email]);
            return redirect()->route('verification.notice')->with('warning','Debes verificar tu correo antes de ingresar.');
        }
        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'=>'required|string|max:100','email'=>'required|email:rfc,dns|max:190|unique:users,email',
            'phone'=>'nullable|string|max:30',
            'password'=>['required','string','min:10','confirmed','regex:/[A-Z]/','regex:/[a-z]/','regex:/[0-9]/'],
        ]);
        $rows = DB::select('CALL sp_registrar_usuario(?,?,?,?)', [
            $data['name'], Str::lower($data['email']), Hash::make($data['password']), $data['phone'] ?? null,
        ]);
        $user = User::findOrFail($rows[0]->user_id ?? DB::getPdo()->lastInsertId());
        session(['verification_email'=>$user->email]);
        try { $this->sendVerificationCode($user); }
        catch (Throwable $e) { report($e); return redirect()->route('verification.notice')->with('warning','La cuenta se creó, pero no se pudo enviar el código. Revisa SMTP y pulsa Reenviar.'); }
        return redirect()->route('verification.notice')->with('success','Te enviamos un código de 6 dígitos. Revisa Gmail y spam.');
    }

    public function verify(Request $request)
    {
        $request->validate(['code'=>'required|digits:6']);
        $email=session('verification_email');
        if (!$email) return redirect()->route('register')->withErrors(['email'=>'Registra tu cuenta o solicita un nuevo código.']);
        $user=User::where('email',$email)->first();
        if (!$user) return redirect()->route('register');
        if ($user->email_verified_at) return redirect()->route('login')->with('success','Tu correo ya está verificado.');
        if (!$user->email_verification_code_hash || !$user->email_verification_expires_at || now()->greaterThan($user->email_verification_expires_at)) return back()->withErrors(['code'=>'El código venció. Solicita uno nuevo.']);
        $attemptKey='verify:'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($attemptKey,5)) return back()->withErrors(['code'=>'Demasiados intentos. Espera un minuto.']);
        if (!Hash::check($request->code,$user->email_verification_code_hash)) { RateLimiter::hit($attemptKey,60); return back()->withErrors(['code'=>'Código incorrecto.']); }
        DB::select('CALL sp_verificar_codigo_gmail(?)', [$user->email]);
        RateLimiter::clear($attemptKey); session()->forget('verification_email');
        return redirect()->route('login')->with('success','Correo verificado correctamente. Ya puedes iniciar sesión.');
    }

    public function resendCode(Request $request)
    {
        $email=session('verification_email') ?: $request->validate(['email'=>'required|email'])['email'];
        $user=User::where('email',Str::lower($email))->first();
        if (!$user) return back()->withErrors(['email'=>'No encontramos esa cuenta.']);
        if ($user->email_verified_at) return redirect()->route('login')->with('success','Este correo ya está verificado.');
        if ($user->email_verification_last_sent_at && now()->diffInSeconds($user->email_verification_last_sent_at)<60) return back()->withErrors(['code'=>'Espera 60 segundos antes de solicitar otro código.']);
        session(['verification_email'=>$user->email]);
        try { $this->sendVerificationCode($user); } catch (Throwable $e) { report($e); return back()->withErrors(['code'=>'No se pudo enviar el correo. Revisa SMTP.']); }
        return back()->with('success','Te enviamos un nuevo código. Revisa tu bandeja y spam.');
    }

    private function sendVerificationCode(User $user): void
    {
        $code=(string)random_int(100000,999999);
        $user->forceFill(['email_verification_code_hash'=>Hash::make($code),'email_verification_expires_at'=>now()->addMinutes(10),'email_verification_last_sent_at'=>now()])->save();
        Mail::raw("Hola {$user->name},\n\nTu código de verificación de Entradas Perú es: {$code}\n\nVence en 10 minutos. No compartas este código.", function($message) use($user){$message->to($user->email)->subject('Código de verificación — Entradas Perú');});
    }

    public function logout(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
