<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminController extends Controller
{
    public function login()
    {
        return view('auth.login');
    }

    public function captcha(Request $request)
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($index = 0; $index < 6; $index++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        $sessionKey = $request->routeIs('website.delete-all.captcha')
            ? 'delete_all_websites_captcha_code'
            : 'captcha_code';
        $request->session()->put($sessionKey, $code);

        $width = 180;
        $height = 50;
        $image = imagecreatetruecolor($width, $height);
        $background = imagecolorallocate($image, 235, 245, 250);
        $textColor = imagecolorallocate($image, 35, 55, 75);
        $lineColor = imagecolorallocate($image, 100, 150, 180);
        imagefilledrectangle($image, 0, 0, $width, $height, $background);

        for ($i = 0; $i < 7; $i++) {
            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $lineColor
            );
        }

        for ($i = 0; $i < strlen($code); $i++) {
            $x = 18 + ($i * 27);
            $y = random_int(30, 39);
            $angle = random_int(-18, 18);
            $font = 5;
            imagestring($image, $font, $x, $y - 12, $code[$i], $textColor);
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return response($png, Response::HTTP_OK, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    // Bagian login

    public function authenticate(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'captcha' => 'required',
        ]);
        $credentials = [
            'email' => $validated['email'],
            'password' => $validated['password'],
        ];

        $enteredCaptcha = strtoupper(trim((string) $request->input('captcha')));
        $captchaCode = (string) $request->session()->get('captcha_code');

        if ($captchaCode === '' || !hash_equals($captchaCode, $enteredCaptcha)) {
            $this->forgetCaptcha($request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['captcha' => 'Kode captcha tidak sesuai.']);
        }

        $this->forgetCaptcha($request);

        if (Auth::attempt($credentials)) {

            $request->session()->regenerate();

            return redirect()->route('dashboard');
        }

        return back()->with(
            'error-login',
            'Email atau password salah.'
        );
    }

    private function forgetCaptcha(Request $request): void
    {
        $request->session()->forget('captcha_code');
    }

    // Bagian register
    

    // Bagian logout

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}