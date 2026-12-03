<?php
// Interpreta o texto que o OCR (no celular) leu da foto do boleto.

function normalizar(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    return strtr($s, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
        'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
}

/**
 * Lê o nome no campo "Beneficiário". Devolve null quando não há certeza (campo ausente,
 * texto estranho ou leituras diferentes): nesse caso a pessoa digita o nome.
 */
function extrair_beneficiario(array $linhas): ?string
{
    $candidatos = [];
    foreach ($linhas as $i => $linha) {
        $linha = trim($linha);
        $n = normalizar($linha);
        // "Agência/Código do Beneficiário" não começa com a palavra, então é ignorado.
        if (!str_starts_with($n, 'beneficiario') || str_starts_with($n, 'beneficiario final')) {
            continue;
        }
        $resto = ltrim(mb_substr($linha, mb_strlen('beneficiario')), " \t:-");
        if ($resto === '' && isset($linhas[$i + 1])) {
            $resto = trim($linhas[$i + 1]);
        }
        // Corta onde o nome termina: documento ou outro campo na mesma linha.
        if (preg_match('/\b(cnpj|cpf|sacador|agencia|codigo|endereco)\b|\d{2}\.\d{3}\.\d{3}/u', normalizar($resto), $m, PREG_OFFSET_CAPTURE)) {
            $resto = mb_substr($resto, 0, mb_strlen(substr(normalizar($resto), 0, $m[0][1])));
        }
        $nome = trim(preg_replace('/\s+/u', ' ', rtrim($resto, " -:,/\t")));
        if (parece_nome($nome)) {
            $candidatos[mb_strtoupper($nome, 'UTF-8')] = true;
        }
    }
    return count($candidatos) === 1 ? array_key_first($candidatos) : null;
}

function parece_nome(string $s): bool
{
    if (preg_match('/^(agencia|codigo|cnpj|cpf|data|vencimento|nosso|pagador|valor|numero|carteira|especie|local)/', normalizar($s))) {
        return false;
    }
    $semEspaco = str_replace(' ', '', $s);
    $letras = preg_match_all('/\p{L}/u', $semEspaco);
    return $letras >= 3 && $letras >= mb_strlen($semEspaco) * 0.7;
}

/** Procura no texto uma linha digitável (47) ou código (44) com dígitos verificadores corretos. */
function achar_codigo_no_texto(array $linhas, string $hoje): ?string
{
    foreach ($linhas as $linha) {
        $d = so_digitos($linha);
        if (strlen($d) !== 47 && strlen($d) !== 44) {
            continue;
        }
        try {
            ler_codigo($d, $hoje);
            return $d;
        } catch (CodigoInvalido) {
            continue;
        }
    }
    return null;
}
