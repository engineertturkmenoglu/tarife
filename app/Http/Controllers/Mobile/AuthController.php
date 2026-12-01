<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Mobil (webview) son kullanıcı kimlik doğrulaması — e-posta + parola.
 *
 * Admin auth'tan ayrı: bunlar normal kullanıcılar (is_admin=false). Profilin
 * DB'ye kaydı bu hesaba bağlanır. Giriş, akışı bölmemek için yalnızca profil
 * KAYDETMEK istendiğinde devreye girer; sonuçları görmek giriş gerektirmez.
 */
class AuthController extends Controller
{
    public function showRegister(Request $request)
    {
        return view('mobile.auth.register', ['return' => $this->explicitReturn($request) ?? '']);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => ($data['name'] ?? null) ?: strstr($data['email'], '@', true),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return $this->redirectAfterAuth($request);
    }

    public function showLogin(Request $request)
    {
        return view('mobile.auth.login', ['return' => $this->explicitReturn($request) ?? '']);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember', true))) {
            return back()
                ->withErrors(['email' => 'E-posta veya parola hatalı.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return $this->redirectAfterAuth($request);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('mobile.onboarding');
    }

    /**
     * Auth sonrası yönlendirme. Öncelik: form ile gelen geçerli `return`
     * (ör. login↔kayıt geçişinde korunan hedef). Yoksa auth middleware'ın
     * sakladığı intended URL (genelde /mobil/sonuc?...), o da yoksa profil.
     */
    private function redirectAfterAuth(Request $request)
    {
        if ($return = $this->explicitReturn($request)) {
            return redirect($return);
        }

        return redirect()->intended(route('mobile.profile'));
    }

    /**
     * Form/sorgu ile açıkça verilen dönüş hedefi — open redirect'e karşı yalnızca
     * uygulama içi /mobil yollarına izin verilir. Yoksa null.
     */
    private function explicitReturn(Request $request): ?string
    {
        $return = $request->input('return', $request->query('return'));

        return (is_string($return) && str_starts_with($return, '/mobil')) ? $return : null;
    }
}
