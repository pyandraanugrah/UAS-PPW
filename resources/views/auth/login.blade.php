<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Login - Katalog Buku Laboratorium</title>
</head>
<body>

<h1>Login Katalog Buku Laboratorium</h1>

<form method="POST" action="{{ route('login.proses') }}">
    @csrf

    <p>
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required>
    </p>

    <p>
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" required>
    </p>

    @error('email')
        <p>{{ $message }}</p>
    @enderror

    <button type="submit">Masuk</button>
</form>

<h2>Akun uji</h2>
<ul>
    <li>Admin: admin@lab.test / admin123</li>
    <li>Pembaca: pembaca@lab.test / pembaca123</li>
</ul>

</body>
</html>
