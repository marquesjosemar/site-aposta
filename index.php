<?php
// index.php - Página principal que exibe a lista de plataformas

require_once 'db.php';

// Busca as últimas 20 plataformas salvas, ordenadas pela data de descoberta
$sql = "SELECT name, url, description, discovered_at FROM platforms ORDER BY discovered_at DESC LIMIT 20";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novas Plataformas de Apostas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        <h1>Últimas Plataformas Descobertas</h1>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="platform-card">
                    <h2>
                        <a href="<?php echo htmlspecialchars($row['url']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo htmlspecialchars($row['name']); ?>
                        </a>
                    </h2>
                    <p class="description">
                        <?php echo htmlspecialchars($row['description']); ?>
                    </p>
                    <p class="discovered-date">
                        Descoberto em: <?php echo date('d/m/Y', strtotime($row['discovered_at'])); ?>
                    </p>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center;">Nenhuma plataforma encontrada ainda. Execute o script <strong>fetch.php</strong> para popular o banco de dados.</p>
        <?php endif; ?>

    </div>

</body>
</html>
<?php
// Fecha a conexão com o banco de dados
$conn->close();
?>