<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$user = User::where('username', 'caiotomaz')->first();

if ($user) {
    echo "Usuario encontrado: {$user->username} - {$user->email}\n";
    echo "Senha correta: " . (Hash::check('Senha@123456', $user->password) ? 'SIM' : 'NAO') . "\n";
} else {
    echo "Usuario nao encontrado\n";
}

// Testar login via Auth
use Illuminate\Support\Facades\Auth;
Auth::attempt(['email' => 'caiotomaz', 'password' => 'Senha@123456']);
if (Auth::check()) {
    echo "Login via email como username: SUCESSO - " . Auth::user()->username . "\n";
    Auth::logout();
} else {
    echo "Login via email como username: FALHA\n";
}

Auth::attempt(['email' => 'caiotomazas@proton.me', 'password' => 'Senha@123456']);
if (Auth::check()) {
    echo "Login via email real: SUCESSO - " . Auth::user()->username . "\n";
    Auth::logout();
} else {
    echo "Login via email real: FALHA\n";
}