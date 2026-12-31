<?php

if (isset($_GET['logout'])) {
    requirePost();
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Has salido de tu cuenta.');
    redirect();
}

if (isset($_POST['login'])) {
    $username = postText('username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    if (LoginAttemptRepository::isBlocked($username, $ip)) {
        view('login', ['username' => $username, 'error' => 'Demasiados intentos. Espera 15 minutos y vuelve a probar.'], 'Entrar', 429);
    }

    $user = UserRepository::login($username, $password);
    if ($user === null) {
        LoginAttemptRepository::addFailure($username, $ip);
        view('login', ['username' => $username, 'error' => 'El usuario o la contraseña no son correctos.'], 'Entrar', 422);
    }

    LoginAttemptRepository::clear($username, $ip);
    session_regenerate_id(true); // Sesión nueva al entrar: la anterior deja de valer.
    $_SESSION['user_id'] = $user->getId();
    unset($_SESSION['token']);
    redirect($user->getRol() === 'admin' ? 'c=product&panelAdmin' : '');
}

if (isset($_POST['register'])) {
    $username = postText('username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $errors = [];

    if (!preg_match('/^[\p{L}\p{N}._-]{3,40}$/u', $username)) {
        $errors['username'] = 'Entre 3 y 40 caracteres: letras, números, punto o guion.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Pon al menos 8 caracteres.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'La contraseña es demasiado larga: el máximo son 72 caracteres.';
    } elseif ($password !== ($_POST['password2'] ?? null)) {
        $errors['password2'] = 'Las dos contraseñas no coinciden.';
    }

    $user = $errors === [] ? UserRepository::register($username, $password) : null;
    if ($errors === [] && $user === null) {
        $errors['username'] = 'Ese nombre ya está cogido. Prueba con otro.';
    }
    if ($errors !== []) {
        view('register', ['username' => $username, 'errors' => $errors], 'Crear cuenta', 422);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user->getId();
    unset($_SESSION['token']);
    flash('Cuenta creada. Ya puedes comprar.');
    redirect();
}
