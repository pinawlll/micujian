<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use App\Models\User;

echo "Users table columns:\n";
echo implode(', ', Schema::getColumnListing('users')) . "\n\n";

$users = User::whereNotNull('profile_photo')->orWhere(function($q) {
    if (Schema::hasColumn('users', 'avatar')) {
        $q->whereNotNull('avatar');
    }
})->get();

echo "Users with photo:\n";
foreach ($users as $u) {
    echo "ID: {$u->id} | Name: {$u->name} | profile_photo: " . var_export($u->profile_photo ?? null, true) . " | avatar: " . var_export($u->avatar ?? null, true) . "\n";
}

