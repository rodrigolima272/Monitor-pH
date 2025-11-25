<?php
require_once 'config.php';
require_once 'includes/functions.php';
<<<<<<< HEAD

// Inicializar sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Se o usuário já está logado, redirecionar para o dashboard
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

// Processar login
$login_error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validações
    if (empty($email) || empty($password)) {
        $login_error = "Por favor, preencha todos os campos.";
    } else {
        // Verificar credenciais
        $users = load_users();
        $authenticated = false;
        
        foreach ($users as $user) {
            if ($user['email'] === $email) {
                // Verificar senha (em produção, usar password_verify)
                // Para demonstração, vamos usar uma verificação simples
                if (isset($user['password'])) {
                    // Se o usuário tem senha armazenada, verificar
                    if (password_verify($password, $user['password'])) {
                        $authenticated = true;
                        $_SESSION['user'] = $user;
                        break;
                    }
                } else {
                    // Para usuários antigos sem senha, usar senha padrão
                    if ($password === '123456') {
                        $authenticated = true;
                        $_SESSION['user'] = $user;
                        break;
                    }
                }
            }
        }
        
        if ($authenticated) {
            // Redirecionar para dashboard
            header('Location: dashboard.php');
            exit;
        } else {
            $login_error = "Email ou senha incorretos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AquaTeste</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="aquarium-background">
        <div class="fish fish-1"></div>
        <div class="fish fish-2"></div>
        <div class="fish fish-3"></div>
        <div class="bubble bubble-1"></div>
        <div class="bubble bubble-2"></div>
        <div class="bubble bubble-3"></div>
        <div class="plant plant-1"></div>
        <div class="plant plant-2"></div>
    </div>

    <div style="display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px;">
        <div style="text-align: center; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border-radius: 15px; border: 1px solid rgba(255, 255, 255, 0.2); padding: 40px; max-width: 400px; width: 100%;">
            <div class="logo-container" style="margin-bottom: 20px;">
                <img src="assets/img/Aqua.svg" alt="AquaTeste Logo" class="logo" style="height: 120px;">
            </div>
            <div style="margin-bottom: 25px;">
                <h1 style="font-size: 1.125rem; margin-bottom: 8px; color: #ffffff;">Sistema de Monitoramento de Aquário</h1>
                <p style="color: rgba(255, 255, 255, 0.8); font-size: 0.75rem;">Acesse sua conta para monitorar seu aquário</p>
            </div>
            <h2 style="font-size: 1.5rem; margin-bottom: 25px;"><i class="fas fa-sign-in-alt"></i> Acessar Sistema</h2>
            
            <?php if (isset($login_error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= $login_error ?>
            </div>
            <?php endif; ?>
            
            <div class="register-form-container">
                <form method="POST" class="register-form">
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" id="email" name="email" required 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                               placeholder="seu.email@exemplo.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="password"><i class="fas fa-lock"></i> Senha</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Digite sua senha">
                    </div>
                    
                    <button type="submit" name="login" class="register-button">
                        <i class="fas fa-sign-in-alt"></i> Entrar
                    </button>
                    
                    <div style="text-align: center; margin-top: 20px; color: rgba(255, 255, 255, 0.8);">
                        <p>Não tem uma conta? 
                            <a href="register.php" style="color: #3498db; text-decoration: none; font-weight: 500;">
                                <i class="fas fa-user-plus"></i> Criar conta
                            </a>
                        </p>
                    </div>
                    
                    <div style="text-align: center; margin-top: 15px; font-size: 0.9rem; color: rgba(255, 255, 255, 0.6);">
                        <p><strong>Dica:</strong> Para usuários antigos, use a senha padrão: <code>123456</code></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
=======
require_once 'includes/layouts/layout.php';
require_once 'includes/layouts/dashboard.php';
require_once 'includes/layouts/alarms.php';
require_once 'includes/layouts/register.php';
require_once 'includes/layouts/users.php';

// Carregar dados
$sensor_data = load_sensor_data();
$latest_reading = !empty($sensor_data) ? end($sensor_data) : ['ph' => 7.0, 'temp' => 26.0, 'timestamp' => date('Y-m-d H:i:s')];
$users = load_users();

// Variáveis para mensagens de sucesso
$alarm_success = null;
$registration_success = null;

// Processar formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['set_alarms'])) {
        $ph_alarm = [
            'min' => floatval($_POST['ph_min']),
            'max' => floatval($_POST['ph_max']),
            'active' => isset($_POST['ph_active'])
        ];
        $temp_alarm = [
            'min' => floatval($_POST['temp_min']),
            'max' => floatval($_POST['temp_max']),
            'active' => isset($_POST['temp_active'])
        ];
        
        $_SESSION['ph_alarm'] = $ph_alarm;
        $_SESSION['temp_alarm'] = $temp_alarm;
        $alarm_success = "Alarmes configurados com sucesso!";
    }
    
    if (isset($_POST['register'])) {
        if (add_user($_POST['email'], $_POST['name'], $_POST['phone'] ?? '')) {
            $registration_success = "Cadastro realizado com sucesso!";
            $users = load_users(); // Recarregar lista de usuários
        }
    }
}

// Verificar alarmes e determinar status
$alerts = check_alarms($latest_reading, $_SESSION['ph_alarm'], $_SESSION['temp_alarm']);
$status_class = empty($alerts) ? 'status-good' : 'status-alert';

// Renderizar página
get_header('AquaTeste - Sistema de Monitoramento de Aquário', $status_class);

// Renderizar conteúdo das abas
render_dashboard($sensor_data, $latest_reading, $alerts, $_SESSION['ph_alarm'], $_SESSION['temp_alarm']);
render_alarms($_SESSION['ph_alarm'], $_SESSION['temp_alarm'], $alarm_success);
render_register($registration_success);
render_users($users);

// Adicionar dados do sensor para os gráficos
echo "<script>const sensorData = " . json_encode($sensor_data) . ";</script>";

get_footer();
?>
>>>>>>> 594e6a9505148377ab1cecf64ea872c581ce3b7d
