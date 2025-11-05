<?php
session_start();

// Preguntas del juego
$preguntas = [
    [
        'normal' => '¿Cuál es tu película favorita de todos los tiempos?',
        'impostor' => '¿Cuál es una película muy popular que conozcas?'
    ],
    [
        'normal' => '¿Qué desayunaste hoy?',
        'impostor' => '¿Qué suele desayunar la gente normalmente?'
    ],
    [
        'normal' => '¿Cuál fue tu último viaje?',
        'impostor' => '¿Cuál es un destino turístico común?'
    ],
    [
        'normal' => '¿Qué hiciste ayer en la noche?',
        'impostor' => '¿Qué hace la gente normalmente en las noches?'
    ],
    [
        'normal' => '¿Cuál es tu mayor miedo?',
        'impostor' => '¿Cuál es un miedo común en las personas?'
    ]
];

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'iniciar') {
        $_SESSION['num_jugadores'] = intval($_POST['num_jugadores']);
        $_SESSION['impostor'] = rand(1, $_SESSION['num_jugadores']);
        $_SESSION['fase'] = 'preguntas';
        $_SESSION['pregunta_actual'] = 0;
        $_SESSION['respuestas'] = [];
        $_SESSION['votos'] = [];
    }
    
    if ($action === 'responder') {
        $pregunta_idx = intval($_POST['pregunta_idx']);
        foreach ($_POST['respuestas'] as $jugador_id => $respuesta) {
            $_SESSION['respuestas'][$pregunta_idx][$jugador_id] = $respuesta;
        }
        $_SESSION['pregunta_actual']++;
        
        if ($_SESSION['pregunta_actual'] >= count($preguntas)) {
            $_SESSION['fase'] = 'votacion';
        }
    }
    
    if ($action === 'votar') {
        $_SESSION['votos'] = $_POST['votos'] ?? [];
        $_SESSION['fase'] = 'resultado';
    }
    
    if ($action === 'reiniciar') {
        session_destroy();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

$fase = $_SESSION['fase'] ?? 'inicio';
$num_jugadores = $_SESSION['num_jugadores'] ?? 3;
$impostor = $_SESSION['impostor'] ?? 0;
$pregunta_actual = $_SESSION['pregunta_actual'] ?? 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Juego del Impostor</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 30px;
            padding: 40px;
            max-width: 900px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h1 {
            text-align: center;
            color: #667eea;
            font-size: 3em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 1.1em;
        }

        .emoji {
            font-size: 3em;
            text-align: center;
            margin-bottom: 20px;
        }

        .input-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 1.1em;
        }

        input[type="number"], input[type="text"], textarea {
            width: 100%;
            padding: 15px;
            border: 3px solid #e0e0e0;
            border-radius: 15px;
            font-size: 1.1em;
            transition: all 0.3s;
        }

        input[type="number"]:focus, input[type="text"]:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 18px 40px;
            border-radius: 50px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            width: 100%;
            margin-top: 10px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.6);
        }

        button:active {
            transform: translateY(0);
        }

        .jugador-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            border: 3px solid transparent;
            transition: all 0.3s;
        }

        .jugador-card:hover {
            border-color: #667eea;
            transform: scale(1.02);
        }

        .jugador-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .jugador-numero {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.5em;
            margin-right: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .impostor-badge {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .pregunta-texto {
            color: #333;
            font-weight: 600;
            font-size: 1.1em;
        }

        .progreso {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 30px;
        }

        .progreso-dot {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #e0e0e0;
            transition: all 0.3s;
        }

        .progreso-dot.active {
            background: #667eea;
            transform: scale(1.3);
        }

        .progreso-dot.completed {
            background: #4caf50;
        }

        .respuestas-grid {
            display: grid;
            gap: 15px;
            margin-top: 30px;
        }

        .respuesta-item {
            background: white;
            padding: 15px;
            border-radius: 15px;
            border-left: 5px solid #667eea;
        }

        .respuesta-jugador {
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }

        .votos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }

        .voto-btn {
            padding: 12px;
            border-radius: 15px;
            border: 3px solid #e0e0e0;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1em;
            font-weight: 600;
        }

        .voto-btn:hover {
            border-color: #f5576c;
            background: #fff0f3;
        }

        .voto-btn.selected {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-color: #f5576c;
        }

        .resultado-card {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        }

        .resultado-titulo {
            font-size: 2.5em;
            margin-bottom: 15px;
        }

        .voto-bar {
            background: #e0e0e0;
            height: 30px;
            border-radius: 15px;
            overflow: hidden;
            margin-top: 10px;
        }

        .voto-fill {
            height: 100%;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            transition: width 0.5s;
        }

        .reglas {
            background: linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%);
            padding: 20px;
            border-radius: 20px;
            margin-top: 20px;
        }

        .reglas h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .reglas ul {
            list-style: none;
            padding-left: 0;
        }

        .reglas li {
            padding: 5px 0;
            color: #333;
        }

        .reglas li:before {
            content: "🎮 ";
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($fase === 'inicio'): ?>
            <div class="emoji">🕵️‍♂️</div>
            <h1>El Impostor</h1>
            <p class="subtitle">¿Podrás descubrir quién está mintiendo?</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="iniciar">
                <div class="input-group">
                    <label for="num_jugadores">Número de Jugadores (3-10)</label>
                    <input type="number" id="num_jugadores" name="num_jugadores" 
                           min="3" max="10" value="<?= $num_jugadores ?>" required>
                </div>
                <button type="submit">🚀 Comenzar Juego</button>
            </form>

            <div class="reglas">
                <h3>📜 Reglas del Juego</h3>
                <ul>
                    <li>Un jugador será elegido como impostor</li>
                    <li>Todos responderán las mismas preguntas</li>
                    <li>El impostor verá preguntas diferentes</li>
                    <li>Deben pasar el dispositivo entre jugadores</li>
                    <li>Al final, todos votan por el impostor</li>
                </ul>
            </div>

        <?php elseif ($fase === 'preguntas'): ?>
            <h1>Pregunta <?= $pregunta_actual + 1 ?>/<?= count($preguntas) ?></h1>
            
            <div class="progreso">
                <?php for ($i = 0; $i < count($preguntas); $i++): ?>
                    <div class="progreso-dot <?= $i < $pregunta_actual ? 'completed' : ($i === $pregunta_actual ? 'active' : '') ?>"></div>
                <?php endfor; ?>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="responder">
                <input type="hidden" name="pregunta_idx" value="<?= $pregunta_actual ?>">
                
                <?php for ($j = 1; $j <= $num_jugadores; $j++): ?>
                    <div class="jugador-card">
                        <div class="jugador-header">
                            <div class="jugador-numero <?= $j === $impostor ? 'impostor-badge' : '' ?>">
                                <?= $j ?>
                            </div>
                            <div>
                                <strong style="font-size: 1.3em;">Jugador <?= $j ?></strong>
                                <p class="pregunta-texto">
                                    <?= $j === $impostor ? $preguntas[$pregunta_actual]['impostor'] : $preguntas[$pregunta_actual]['normal'] ?>
                                </p>
                            </div>
                        </div>
                        <textarea name="respuestas[<?= $j ?>]" 
                                  placeholder="Escribe tu respuesta aquí..." 
                                  required></textarea>
                    </div>
                <?php endfor; ?>
                
                <button type="submit">
                    <?= $pregunta_actual < count($preguntas) - 1 ? '➡️ Siguiente Pregunta' : '🗳️ Ir a Votación' ?>
                </button>
            </form>

        <?php elseif ($fase === 'votacion'): ?>
            <div class="emoji">🔍</div>
            <h1>¡Hora de Votar!</h1>
            <p class="subtitle">Revisa las respuestas y descubre al impostor</p>

            <div class="respuestas-grid">
                <?php foreach ($preguntas as $idx => $pregunta): ?>
                    <div style="background: white; padding: 20px; border-radius: 20px;">
                        <h3 style="color: #667eea; margin-bottom: 15px;">
                            📝 Pregunta <?= $idx + 1 ?>: <?= $pregunta['normal'] ?>
                        </h3>
                        <?php for ($j = 1; $j <= $num_jugadores; $j++): ?>
                            <div class="respuesta-item">
                                <div class="respuesta-jugador">Jugador <?= $j ?></div>
                                <div><?= htmlspecialchars($_SESSION['respuestas'][$idx][$j] ?? 'Sin respuesta') ?></div>
                            </div>
                        <?php endfor; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <form method="POST" style="margin-top: 30px;">
                <input type="hidden" name="action" value="votar">
                
                <?php for ($v = 1; $v <= $num_jugadores; $v++): ?>
                    <div class="jugador-card">
                        <h3 style="color: #333; margin-bottom: 15px;">
                            Jugador <?= $v ?>, ¿quién es el impostor?
                        </h3>
                        <div class="votos-grid">
                            <?php for ($s = 1; $s <= $num_jugadores; $s++): ?>
                                <?php if ($s !== $v): ?>
                                    <label>
                                        <input type="radio" name="votos[<?= $v ?>]" value="<?= $s ?>" 
                                               style="display: none;" required
                                               onchange="this.parentElement.classList.add('voto-btn', 'selected'); 
                                                        this.parentElement.parentElement.querySelectorAll('label').forEach(l => {
                                                            if(l !== this.parentElement) l.classList.remove('selected');
                                                        })">
                                        <div class="voto-btn">Jugador <?= $s ?></div>
                                    </label>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endfor; ?>
                
                <button type="submit">🎭 Revelar Impostor</button>
            </form>

        <?php elseif ($fase === 'resultado'): ?>
            <?php
            $conteo_votos = array_count_values($_SESSION['votos']);
            arsort($conteo_votos);
            $mas_votado = array_key_first($conteo_votos);
            $ganaron = ($mas_votado == $impostor);
            ?>
            
            <div class="resultado-card">
                <div class="resultado-titulo">
                    <?= $ganaron ? '🎉 ¡Victoria!' : '😈 ¡El Impostor Escapó!' ?>
                </div>
                <h2 style="font-size: 2em; color: #333;">
                    El impostor era: <span style="color: #f5576c;">Jugador <?= $impostor ?></span>
                </h2>
                <p style="font-size: 1.2em; margin-top: 10px; color: #666;">
                    <?= $ganaron ? '¡Excelente trabajo detectando al mentiroso!' : 'El impostor logró engañarlos a todos' ?>
                </p>
            </div>

            <h2 style="margin-bottom: 20px; color: #667eea;">📊 Resultados de Votación</h2>
            <?php for ($j = 1; $j <= $num_jugadores; $j++): ?>
                <?php 
                $votos_recibidos = $conteo_votos[$j] ?? 0;
                $porcentaje = ($votos_recibidos / $num_jugadores) * 100;
                ?>
                <div class="jugador-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <div style="display: flex; align-items: center;">
                            <div class="jugador-numero <?= $j === $impostor ? 'impostor-badge' : '' ?>">
                                <?= $j ?>
                            </div>
                            <strong style="font-size: 1.2em;">Jugador <?= $j ?></strong>
                            <?= $j === $impostor ? ' 👹' : '' ?>
                        </div>
                        <strong style="font-size: 1.1em;"><?= $votos_recibidos ?> votos</strong>
                    </div>
                    <div class="voto-bar">
                        <div class="voto-fill" style="width: <?= $porcentaje ?>%">
                            <?= $porcentaje > 0 ? round($porcentaje) . '%' : '' ?>
                        </div>
                    </div>
                </div>
            <?php endfor; ?>

            <form method="POST">
                <input type="hidden" name="action" value="reiniciar">
                <button type="submit">🔄 Jugar de Nuevo</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>