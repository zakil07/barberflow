<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Undangan BarberFlow</title>
</head>
<body>
    <p>Halo {{ $name }},</p>
    <p>Anda diundang untuk membuat akun barber di BarberFlow.</p>
    <p><a href="{{ $inviteUrl }}">Terima undangan dan buat akun</a></p>
    <p>Tautan ini hanya dapat digunakan sekali dan kedaluwarsa pada {{ $expiresAt }}.</p>
    <p>Jika Anda tidak mengharapkan undangan ini, abaikan email ini.</p>
</body>
</html>
