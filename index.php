<?php
// Iniciar sessão para armazenar dados temporários
session_start();

// Carregar dados do sensor
function load_sensor_data() {
    if (file_exists('data/sensor_data.json')) {
        $data = file_get_contents('data/sensor_data.json');
        return json_decode($data, true) ?: [];
    }
    return [];
}

$sensor_data = load_sensor_data();
$latest_reading = !empty($sensor_data) ? end($sensor_data) : ['ph' => 7.0, 'temp' => 26.0, 'timestamp' => date('Y-m-d H:i:s')];

// Configurações padrão de alarme
if (!isset($_SESSION['ph_alarm'])) {
    $_SESSION['ph_alarm'] = ['min' => 6.5, 'max' => 7.5, 'active' => true];
}
if (!isset($_SESSION['temp_alarm'])) {
    $_SESSION['temp_alarm'] = ['min' => 22, 'max' => 28, 'active' => true];
}

$ph_alarm = $_SESSION['ph_alarm'];
$temp_alarm = $_SESSION['temp_alarm'];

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
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $name = htmlspecialchars($_POST['name']);
        $phone = isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '';
        
        // Salvar em arquivo
        file_put_contents('data/users.txt', "$email|$name|$phone|" . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        $registration_success = "Cadastro realizado com sucesso!";
    }
}

// Verificar alarmes
function check_alarms($reading, $ph_alarm, $temp_alarm) {
    $alerts = [];
    
    if ($ph_alarm['active']) {
        if ($reading['ph'] < $ph_alarm['min']) {
            $alerts['ph'] = "ALARME: pH BAIXO (" . $reading['ph'] . " < " . $ph_alarm['min'] . ")";
        } elseif ($reading['ph'] > $ph_alarm['max']) {
            $alerts['ph'] = "ALARME: pH ALTO (" . $reading['ph'] . " > " . $ph_alarm['max'] . ")";
        }
    }
    
    if ($temp_alarm['active']) {
        if ($reading['temp'] < $temp_alarm['min']) {
            $alerts['temp'] = "ALARME: TEMP. BAIXA (" . $reading['temp'] . "°C < " . $temp_alarm['min'] . "°C)";
        } elseif ($reading['temp'] > $temp_alarm['max']) {
            $alerts['temp'] = "ALARME: TEMP. ALTA (" . $reading['temp'] . "°C > " . $temp_alarm['max'] . "°C)";
        }
    }
    
    return $alerts;
}

$alerts = check_alarms($latest_reading, $ph_alarm, $temp_alarm);

// Determinar status geral
$status_class = 'status-good';
if (!empty($alerts)) {
    $status_class = 'status-alert';
}

// Carregar usuários cadastrados
$users = [];
if (file_exists('data/users.txt')) {
    $user_lines = file('data/users.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($user_lines as $line) {
        $parts = explode('|', $line);
        if (count($parts) >= 3) {
            $users[] = [
                'email' => $parts[0],
                'name' => $parts[1],
                'phone' => $parts[2] ?? '',
                'date' => $parts[3] ?? ''
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AquaTeste - Sistema de Monitoramento de Aquário</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

    <div class="container">
        <header>
            <div class="header-content">
                <h1><i class="fas fa-fish"></i> AquaTeste</h1>
                <p>Sistema de Monitoramento de Aquário</p>
            </div>
            <div class="status-indicator <?= $status_class ?>">
                <i class="fas <?= empty($alerts) ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                <?= empty($alerts) ? 'Tudo Normal' : 'Alerta!' ?>
            </div>
        </header>

        <nav class="tabs">
            <button class="tab-button active" data-tab="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</button>
            <button class="tab-button" data-tab="alarms"><i class="fas fa-bell"></i> Alarmes</button>
            <button class="tab-button" data-tab="register"><i class="fas fa-user-plus"></i> Cadastro</button>
            <button class="tab-button" data-tab="users"><i class="fas fa-users"></i> Usuários</button>
        </nav>

        <main>
            <!-- Dashboard Tab -->
            <div id="dashboard" class="tab-content active">
                <h2><i class="fas fa-tachometer-alt"></i> Dashboard do Aquário</h2>
                
                <?php if (!empty($alerts)): ?>
                <div class="alerts-container">
                    <?php foreach ($alerts as $alert): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?= $alert ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="current-readings">
                    <div class="reading-card">
                        <div class="reading-icon">
                            <i class="fas fa-tint"></i>
                        </div>
                        <h3>Nível de pH</h3>
                        <div class="value <?= isset($alerts['ph']) ? 'alert-value' : '' ?>">
                            <?= number_format($latest_reading['ph'], 2) ?>
                        </div>
                        <div class="reading-footer">
                            <span class="timestamp"><i class="fas fa-clock"></i> <?= date('H:i:s', strtotime($latest_reading['timestamp'])) ?></span>
                            <span class="date"><?= date('d/m/Y', strtotime($latest_reading['timestamp'])) ?></span>
                        </div>
                    </div>
                    
                    <div class="reading-card">
                        <div class="reading-icon">
                            <i class="fas fa-thermometer-half"></i>
                        </div>
                        <h3>Temperatura da Água</h3>
                        <div class="value <?= isset($alerts['temp']) ? 'alert-value' : '' ?>">
                            <?= number_format($latest_reading['temp'], 2) ?>°C
                        </div>
                        <div class="reading-footer">
                            <span class="timestamp"><i class="fas fa-clock"></i> <?= date('H:i:s', strtotime($latest_reading['timestamp'])) ?></span>
                            <span class="date"><?= date('d/m/Y', strtotime($latest_reading['timestamp'])) ?></span>
                        </div>
                    </div>
                </div>

                <div class="charts-container">
                    <div class="chart-wrapper">
                        <div class="chart-header">
                            <h3><i class="fas fa-chart-line"></i> Variação de pH (Últimas 12h)</h3>
                            <span class="chart-range">6.0 - 8.0</span>
                        </div>
                        <div class="chart-container">
                            <canvas id="phChart" height="150"></canvas>
                        </div>
                    </div>
                    
                    <div class="chart-wrapper">
                        <div class="chart-header">
                            <h3><i class="fas fa-chart-line"></i> Variação de Temperatura (Últimas 12h)</h3>
                            <span class="chart-range">20°C - 30°C</span>
                        </div>
                        <div class="chart-container">
                            <canvas id="tempChart" height="150"></canvas>
                        </div>
                    </div>
                </div>

                <div class="readings-table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-history"></i> Histórico de Leituras</h3>
                        <span><?= count($sensor_data) ?> registros</span>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Data/Hora</th>
                                    <th>pH</th>
                                    <th>Temperatura</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $recent_readings = array_slice($sensor_data, -8);
                                foreach (array_reverse($recent_readings) as $reading): 
                                    $reading_alerts = check_alarms($reading, $ph_alarm, $temp_alarm);
                                    $row_class = empty($reading_alerts) ? '' : 'alert-row';
                                ?>
                                <tr class="<?= $row_class ?>">
                                    <td><?= date('d/m H:i', strtotime($reading['timestamp'])) ?></td>
                                    <td><?= $reading['ph'] ?></td>
                                    <td><?= $reading['temp'] ?>°C</td>
                                    <td>
                                        <?php if (empty($reading_alerts)): ?>
                                            <span class="status-ok"><i class="fas fa-check"></i> OK</span>
                                        <?php else: ?>
                                            <span class="status-alert"><i class="fas fa-exclamation-triangle"></i> Alerta</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Alarmes Tab -->
            <div id="alarms" class="tab-content">
                <h2><i class="fas fa-bell"></i> Configuração de Alarmes</h2>
                
                <?php if (isset($alarm_success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $alarm_success ?>
                </div>
                <?php endif; ?>
                
                <div class="alarms-configuration">
                    <form method="POST" class="alarm-form">
                        <div class="alarm-config-card">
                            <div class="alarm-header">
                                <i class="fas fa-tint"></i>
                                <h3>Alarme de pH</h3>
                                <label class="switch">
                                    <input type="checkbox" name="ph_active" <?= $ph_alarm['active'] ? 'checked' : '' ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>
                            <div class="alarm-body">
                                <p>Configure os limites aceitáveis para o pH da água</p>
                                <div class="range-inputs">
                                    <div class="input-group">
                                        <label>Mínimo</label>
                                        <input type="number" step="0.1" name="ph_min" value="<?= $ph_alarm['min'] ?>" placeholder="6.0" required>
                                    </div>
                                    <div class="range-separator">à</div>
                                    <div class="input-group">
                                        <label>Máximo</label>
                                        <input type="number" step="0.1" name="ph_max" value="<?= $ph_alarm['max'] ?>" placeholder="8.0" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alarm-config-card">
                            <div class="alarm-header">
                                <i class="fas fa-thermometer-half"></i>
                                <h3>Alarme de Temperatura</h3>
                                <label class="switch">
                                    <input type="checkbox" name="temp_active" <?= $temp_alarm['active'] ? 'checked' : '' ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>
                            <div class="alarm-body">
                                <p>Configure os limites aceitáveis para a temperatura da água</p>
                                <div class="range-inputs">
                                    <div class="input-group">
                                        <label>Mínimo (°C)</label>
                                        <input type="number" step="0.1" name="temp_min" value="<?= $temp_alarm['min'] ?>" placeholder="20.0" required>
                                    </div>
                                    <div class="range-separator">à</div>
                                    <div class="input-group">
                                        <label>Máximo (°C)</label>
                                        <input type="number" step="0.1" name="temp_max" value="<?= $temp_alarm['max'] ?>" placeholder="30.0" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="set_alarms" class="save-button">
                            <i class="fas fa-save"></i> Salvar Configurações
                        </button>
                    </form>
                </div>
            </div>

            <!-- Cadastro Tab -->
            <div id="register" class="tab-content">
                <h2><i class="fas fa-user-plus"></i> Cadastro de Usuário</h2>
                
                <?php if (isset($registration_success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $registration_success ?>
                </div>
                <?php endif; ?>
                
                <div class="register-form-container">
                    <form method="POST" class="register-form">
                        <div class="form-group">
                            <label for="name"><i class="fas fa-user"></i> Nome Completo</label>
                            <input type="text" id="name" name="name" required placeholder="Digite seu nome completo">
                        </div>
                        
                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="email" name="email" required placeholder="seu.email@exemplo.com">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone"><i class="fas fa-phone"></i> Telefone (Opcional)</label>
                            <input type="tel" id="phone" name="phone" placeholder="(11) 99999-9999">
                        </div>
                        
                        <button type="submit" name="register" class="register-button">
                            <i class="fas fa-user-plus"></i> Cadastrar
                        </button>
                    </form>
                </div>
            </div>

            <!-- Usuários Tab -->
            <div id="users" class="tab-content">
                <h2><i class="fas fa-users"></i> Usuários Cadastrados</h2>
                
                <div class="users-container">
                    <?php if (!empty($users)): ?>
                        <div class="users-list">
                            <?php foreach (array_reverse($users) as $user): ?>
                            <div class="user-card">
                                <div class="user-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="user-info">
                                    <h4><?= htmlspecialchars($user['name']) ?></h4>
                                    <p><?= htmlspecialchars($user['email']) ?></p>
                                    <?php if (!empty($user['phone'])): ?>
                                    <p><i class="fas fa-phone"></i> <?= htmlspecialchars($user['phone']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($user['date'])): ?>
                                    <p class="user-date">Cadastro: <?= date('d/m/Y H:i', strtotime($user['date'])) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-users-slash"></i>
                            <h3>Nenhum usuário cadastrado</h3>
                            <p>Use a aba "Cadastro" para adicionar usuários ao sistema</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Sistema de abas
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const tabId = button.getAttribute('data-tab');
                    
                    // Remove active class from all buttons and contents
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    
                    // Add active class to clicked button and corresponding content
                    button.classList.add('active');
                    document.getElementById(tabId).classList.add('active');
                });
            });
            
            // Dados para os gráficos
            const sensorData = <?= json_encode($sensor_data) ?>;
            
            // Preparar dados para os últimos 12 registros
            const recentData = sensorData.slice(-12);
            const labels = recentData.map(item => {
                const date = new Date(item.timestamp);
                return date.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
            });
            
            const phData = recentData.map(item => item.ph);
            const tempData = recentData.map(item => item.temp);
            
            // Configuração do gráfico de pH
            const phCtx = document.getElementById('phChart');
            if (phCtx) {
                new Chart(phCtx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'pH',
                            data: phData,
                            borderColor: 'rgba(75, 192, 192, 1)',
                            backgroundColor: 'rgba(75, 192, 192, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: 'rgba(75, 192, 192, 1)',
                            pointBorderColor: '#fff',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                min: 6,
                                max: 8,
                                grid: {
                                    color: 'rgba(255, 255, 255, 0.1)'
                                },
                                ticks: {
                                    color: '#fff'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: '#fff',
                                    maxRotation: 0
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }
            
            // Configuração do gráfico de temperatura
            const tempCtx = document.getElementById('tempChart');
            if (tempCtx) {
                new Chart(tempCtx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Temperatura (°C)',
                            data: tempData,
                            borderColor: 'rgba(255, 99, 132, 1)',
                            backgroundColor: 'rgba(255, 99, 132, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: 'rgba(255, 99, 132, 1)',
                            pointBorderColor: '#fff',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                min: 20,
                                max: 30,
                                grid: {
                                    color: 'rgba(255, 255, 255, 0.1)'
                                },
                                ticks: {
                                    color: '#fff'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    color: '#fff',
                                    maxRotation: 0
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>