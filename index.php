<?php 

session_start();

$errors = [
    'login' => $_SESSION['login_error'] ?? '',
    'recover' => $_SESSION['recover_error'] ?? ''
];
$activeForm = $_SESSION['active_form'] ?? 'login';

function showError($error) {
    return !empty($error) ? "<p class='error-message'>$error</p>" : '';
}

function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Obras Hídricas</title>

    <!-- Bootstrap (para que la navbar quede IGUAL que en puntuacion.php) -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="stylenavbar.css">
    <link rel="stylesheet" href="styleform.css">


    <style>
        .FormLayout {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 60px;
            flex-wrap: wrap;
        }

        .FormContainer {
            min-width: 350px;
        }

        .ImageSide img {
            max-width: 450px;
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.25);
        }

        @media (max-width: 900px) {
            .FormLayout {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-default navbar-fixed-top" style="background-color:#58b7ff">
    <button class="navbar-toggle" data-toggle="collapse" data-target="#navbar">
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
    </button>
    <div class="container text-center">
        <a href="index.php" class="navbar-brand-center">
            <img src="Imagenes/LogoCEA.png" style="width:250px;height:70px" alt="CEA Querétaro">
        </a>
        <h1 class="navbar-title" style="color:#fff">
            Sistema de Gestión de Obras Hídricas
        </h1>
        <ul class="nav nav-pills navbar-links">
            <li class="active"><a href="index.php">Iniciar Sesión</a></li>
        </ul>
    </div>
</nav>

<main>
    <div class="container" style="margin-top:120px">

        <div class="FormLayout">

            <!-- FORMULARIOS -->
            <div class="FormContainer">

                <div class="form-box <?= isActiveForm('login', $activeForm); ?>" id="login-form">
                    <form action="login_remember.php" method="post">
                        <h2>Iniciar Sesión</h2>
                        <?= showError($errors['login']); ?>
                        <input type="email" name="email" placeholder="Email" required>
                        <input type="password" name="password" placeholder="Contraseña" required>
                        <button type="submit" name="login">Iniciar Sesión</button>
                    </form>
                </div>

            </div>

            <!-- IMAGEN LADO DERECHO -->
            <div class="ImageSide">
                <img src="Imagenes/CEA_Pabellon.jpeg" alt="Sistema de Obras Hídricas">
            </div>

        </div>

    </div>
</main>

<footer class="footer-custom">
    <div class="container text-center">
        <p>&copy; 2025 CEA &amp; Unidad de Planeación Estratégica</p>
    </div>
</footer>

<!-- Bootstrap JS (por si tu navbar.css usa cosas de bootstrap) -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>