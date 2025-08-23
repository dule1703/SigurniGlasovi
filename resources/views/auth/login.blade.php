<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Prijava</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    html, body {
        height: 100%;
        width: 100%;
        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #87CEEB, #4169E1); 
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .login-box {
        background: #fff;
        padding: 40px 30px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        width: 100%;
        max-width: 400px;
    }

    .login-box h2 {
        margin-bottom: 25px;
        color: #333;
        text-align: center;
    }

    input {
        width: 100%;
        padding: 12px 14px;
        margin-bottom: 15px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 16px;
        transition: border-color 0.3s;
    }

    input:focus {
        border-color: #3a7bd5;
        outline: none;
    }

    button {
        width: 100%;
        padding: 12px;
        background: #3a7bd5;
        border: none;
        border-radius: 6px;
        color: white;
        font-weight: bold;
        font-size: 16px;
        cursor: pointer;
        transition: background 0.3s;
    }

    button:hover {
        background: #2e5cad;
    }

    .error-msg {
        background: #f8d7da;
        color: #842029;
        padding: 10px;
        border: 1px solid #f5c2c7;
        border-radius: 6px;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .footer-text {
        text-align: center;
        margin-top: 10px;
    }
</style>

</head>
<body>
<div class="login-box">
    <h2>Prijava korisnika</h2>

    @if ($errors->any())
        <div class="error-msg">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ url('/login') }}">
        @csrf
        <label>Test podaci</label><br>
        <label>Username: Admin007</label><br>
        <label>Password: sgAdm007</label>
        <input type="text" name="username" placeholder="Korisničko ime" required>
        <input type="password" name="password" placeholder="Lozinka" required>
        <button type="submit">Prijavi se</button>
    </form>

    <div class="footer-text">
        <a href="{{ route('password.request') }}">Zaboravljena lozinka?</a>
    </div>
</div>
</body>
</html>
