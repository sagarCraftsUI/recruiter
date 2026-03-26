<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = \App\Models\User::whereHas('roles', fn($q) => $q->where('name','Admin'))->first();
if (!$user) { echo json_encode(['error'=>'No admin user found']); exit(1); }

$token = $user->createToken('smoke-test')->plainTextToken;
$inv   = \App\Models\Invitation::where('status','completed')->first();

echo json_encode([
    'token'         => $token,
    'invitation_id' => $inv?->id,
    'admin_email'   => $user->email,
]);
