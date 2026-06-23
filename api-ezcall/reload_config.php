<?php
// Define o caminho base para o FreePBX
define('FREEPBX_IS_AUTH', false);

// Defina manualmente as variáveis de configuração necessárias
$amp_conf = [
  'AMPDBENGINE' => 'mysqli',
  'AMPDBHOST' => 'localhost',
  'AMPDBNAME' => 'asterisk',
  'AMPDBUSER' => 'asteriskuser',
  'AMPDBPASS' => 'admin',
  'AMPWEBROOT' => '/var/www/html',
  'AMPASTERISKGROUP' => 'asterisk',
  'AMPASTERISKUSER' => 'asterisk'
];

// Define a variável global $amp_conf
global $amp_conf;

// Carrega o ambiente do FreePBX
require('/var/www/html/admin/functions.inc.php');

// Verifica se o caminho da biblioteca está correto
$issabelpbx_conf_path = '/var/www/html/admin/libraries/issabelpbx_conf.class.php';

// Função para carregar arquivos de forma segura
function safe_require($file) {
    if (file_exists($file)) {
        require_once($file);
    } else {
        echo "Erro: Arquivo $file não encontrado.\n";
        exit(1);
    }
}

// Verifica se a função __() já existe antes de carregar os arquivos que podem redefini-la
if (!function_exists('__')) {
    safe_require('/var/www/html/admin/libraries/php-upgrade/ext/gettext.php');
    safe_require('/var/www/html/admin/libraries/gettextinc.php');
}

// Verifica se o caminho da biblioteca está correto e evita redeclaração da função __()
if (!class_exists('issabelpbx_conf')) {
    safe_require($issabelpbx_conf_path);
}

// Inicializa o FreePBX
require('/var/www/html/admin/bootstrap.php');

// Verifica se a função do_reload existe
if (function_exists('do_reload')) {
    // Chama a função do_reload
    do_reload();
    echo "Configurações recarregadas com sucesso.\n";
} else {
    echo "Erro: função do_reload não encontrada.\n";
    exit(1);
}
?>
