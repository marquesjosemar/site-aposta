<?php
// fetch.php - Script para buscar novas plataformas e salvar no banco de dados

// Inclui a conexão com o banco
require_once 'db.php';

// --- CONFIGURAÇÕES DA API DO GOOGLE ---
// ATENÇÃO: Substitua os valores abaixo pelas suas credenciais
$apiKey = 'AIzaSyAckyzQIKVXc5kR09jIYCEWLaQTXzdwLKU';
$searchEngineId = '4503b5e864186481c';

// --- CAMADA 1: MELHORANDO AS BUSCAS ---
// Usamos operadores do Google para refinar a busca:
// - "palavra": busca a palavra exata
// - -palavra: exclui resultados que contenham a palavra
// - -site:url: exclui resultados de um site específico
$keywords = [
    'site de apostas',
    'cassino online',
    'plataforma de jogos de azar',
    'bet online',
    'site de bets',
    'jogos de cassino valendo dinheiro',
    'roleta online',
    'blackjack online'
];

// --- CAMADA 2: FILTROS NO PHP ---

// Lista de domínios que queremos ignorar (sites de notícias, reviews, etc.)
$domainBlacklist = [
    'g1.globo.com',
    'uol.com.br',
    'cnnbrasil.com.br',
    'exame.com',
    'techtudo.com.br',
    'canaltech.com.br',
    'tecmundo.com.br',
    'ig.com.br',
    'terra.com.br',
    'lance.com.br',
    'metropoles.com',
    'gazetaesportiva.com'
];

// Lista de palavras-chave indesejadas no título ou na descrição
// Se um resultado contiver uma dessas palavras, provavelmente é um artigo e não a plataforma em si
$keywordBlacklist = [
    'lista', 'melhores', 'confira', 'dicas', 'análise', 'review',
    'guia', 'veja', 'saiba', 'como', 'funciona', 'notícia', 'reportagem',
    'estratégia', 'grátis', 'bônus', 'é confiável', 'vale a pena', 'reclame aqui'
];

// --- CAMADA 3: FILTRO DE CONTEÚDO NO CABEÇALHO HTML ---
// Palavras-chave que DEVEM estar no <head> do site para considerá-lo relevante
$headKeywords = [
    'aposta esportiva', 'apostas esportivas', 'bet', 'bets',
    'cassino', 'casino', 'jogos de azar', 'ganhar dinheiro',
    'plataforma nova', 'novas plataformas'
];

/**
 * Busca o conteúdo HTML de uma URL e extrai o conteúdo da tag <head>.
 *
 * @param string $url A URL da página.
 * @return string|null O conteúdo da tag <head> em minúsculas ou null se falhar.
 */
function getPageHead(string $url): ?string {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Seguir redirecionamentos
    curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Timeout de 10 segundos
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'); // Simula um navegador
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Ignora erros de SSL (comum em sites de dev)
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || $html === false) {
        return null; // Falha ao buscar a página
    }

    // Extrai o conteúdo da tag <head> usando regex
    preg_match('/<head.*?>(.*?)<\/head>/is', $html, $matches);

    return isset($matches[1]) ? strtolower($matches[1]) : null;
}


// (A função searchPlatforms continua a mesma)
function searchPlatforms(string $query, string $apiKey, string $searchEngineId): array {
    $url = "https://www.googleapis.com/customsearch/v1?key={$apiKey}&cx={$searchEngineId}&q=" . urlencode($query);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $result = curl_exec($ch);
    curl_close($ch);
    $decodedResult = json_decode($result, true);
    return $decodedResult['items'] ?? [];
}

echo "Iniciando a busca por novas plataformas...\n\n";

foreach ($keywords as $keyword) {
    echo "Buscando com o filtro: '{$keyword}'...\n";
    $results = searchPlatforms($keyword, $apiKey, $searchEngineId);

    if (empty($results)) {
        echo "Nenhum resultado encontrado para esta palavra-chave.\n\n";
        continue;
    }

    foreach ($results as $item) {
        $name = $item['title'] ?? '';
        $url = $item['link'] ?? null;
        $description = $item['snippet'] ?? '';
        $domain = parse_url($url, PHP_URL_HOST); // Extrai o domínio da URL (ex: www.site.com)
        $domain = str_replace('www.', '', $domain); // Remove o 'www.' para a verificação

        // --- APLICANDO OS FILTROS ---

        // 1. Filtro de Domínio: Pula se o domínio estiver na nossa lista negra
        if (in_array($domain, $domainBlacklist)) {
            echo "  -> IGNORADO (Domínio na Blacklist): {$name}\n";
            continue; // Pula para o próximo item
        }

        // 2. Filtro de Palavras-chave: Pula se encontrar palavras indesejadas no título ou descrição
        $textToSearch = strtolower($name . ' ' . $description); // Junta título e descrição em minúsculas
        foreach ($keywordBlacklist as $blacklistedWord) {
            if (strpos($textToSearch, $blacklistedWord) !== false) {
                echo "  -> IGNORADO (Palavra-chave na Blacklist: '{$blacklistedWord}'): {$name}\n";
                continue 2; // O '2' pula para a próxima iteração do loop de fora (o loop de $results)
            }
        }

        // 3. Filtro de Conteúdo do Cabeçalho: Verifica se o <head> do site contém nossas palavras-chave
        $headContent = getPageHead($url);
        if ($headContent === null) {
            echo "  -> IGNORADO (Não foi possível acessar o cabeçalho): {$name}\n";
            continue;
        }

        $headKeywordFound = false;
        foreach ($headKeywords as $headKeyword) {
            if (strpos($headContent, $headKeyword) !== false) {
                $headKeywordFound = true;
                break; // Encontrou uma, não precisa checar as outras
            }
        }

        if (!$headKeywordFound) {
            echo "  -> IGNORADO (Conteúdo do cabeçalho não relevante): {$name}\n";
            continue;
        }
        
        // Se passou por todos os filtros, continua o processo de salvar no banco
        $stmt_check = $conn->prepare("SELECT id FROM platforms WHERE url = ?");
        $stmt_check->bind_param("s", $url);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows === 0) {
            $stmt_insert = $conn->prepare("INSERT INTO platforms (name, url, description) VALUES (?, ?, ?)");
            $stmt_insert->bind_param("sss", $name, $url, $description);

            if ($stmt_insert->execute()) {
                echo "  -> SALVO: {$name}\n";
            } else {
                echo "  -> ERRO ao salvar {$name}: " . $stmt_insert->error . "\n";
            }
            $stmt_insert->close();
        } else {
            echo "  -> JÁ EXISTE: {$name}\n";
        }
        $stmt_check->close();
    }
    echo "\n";
    sleep(1);
}

echo "Busca finalizada.\n";
$conn->close();
?>
