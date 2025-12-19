<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Gate;

$user = User::where('email', 'superadmin@daildew.com')->first();
echo 'super_admin manage-school: ' . (Gate::forUser($user)->allows('manage-school') ? 'true' : 'false') . "\n";

$user2 = User::where('email', 'teacher@daildew.com')->first();
echo 'teacher manage-school: ' . (Gate::forUser($user2)->allows('manage-school') ? 'true' : 'false') . "\n";
