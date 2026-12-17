<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

$user = User::where('username', 'caiotomaz')->first();

if (!$user) {
    $user = User::create([
        'name' => 'Caio Tomaz',
        'username' => 'caiotomaz',
        'email' => 'caiotomazas@proton.me',
        'password' => Hash::make('Senha@123456'),
    ]);
    echo "Usuário criado: " . $user->username . "\n";
} else {
    echo "Usuário encontrado: " . $user->username . "\n";
    echo "Senha correta: " . (Hash::check('Senha@123456', $user->password) ? 'SIM' : 'NÃO') . "\n";
}

// Testar login com username
Auth::attempt(['email' => 'caiotomaz', 'password' => 'Senha@123456']);
if (Auth::check()) {
    echo "Login via username 'caiotomaz': SUCESSO\n";
    Auth::logout();
} else {
    echo "Login via username 'caiotomaz': FALHA\n";
}

// Testar login com email
Auth::attempt(['email' => 'caiotomazas@proton.me', 'password' => 'Senha@123456']);
if (Auth::check()) {
    echo "Login via email 'caiotomazas@proton.me': SUCESSO\n";
    Auth::logout();
} else {
    echo "Login via email 'caiotomazas@proton.me': FALHA\n";
}