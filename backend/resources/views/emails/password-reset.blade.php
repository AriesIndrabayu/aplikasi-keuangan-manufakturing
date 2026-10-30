Halo {{ $user->name }},

Kami menerima permintaan untuk melakukan reset password
akun Sistem Monitoring Produksi Anda.

Informasi Reset Password
------------------------

NIP : {{ $user->nip }}
Nama : {{ $user->name }}
Email : {{ $user->email }}

OTP : {{ $otp }}

Link Reset Password:
{{ $resetUrl }}

OTP berlaku selama 10 menit.

Silakan klik Link Reset Password di atas untuk
melanjutkan proses reset password.

Setelah halaman reset password terbuka,
masukkan OTP yang tercantum pada email ini.

Jika Anda tidak merasa melakukan permintaan reset password,
abaikan email ini dan jangan membagikan OTP atau link reset
password kepada pihak lain.

Demi keamanan, setelah proses reset berhasil, credential
reset akan dinonaktifkan.

--
Aplikasi Keuangan
