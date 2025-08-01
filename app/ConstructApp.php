<?php

namespace app;

// Teclas especiais
define("ESC", "\033");
define("SETA_CIMA", "\033[A");
define("SETA_BAIXO", "\033[B");
define("ESPERA", 1);

/**
 * Summary of UI
 */
class ConstructApp
{
    private array $opcoes = ['Entrar', 'Criar conexao', 'Sair'];
    private int $selecionado = 0;

    public function __construct()
    {
        // Restaura terminal ao sair
        register_shutdown_function(function () 
        {
            shell_exec('stty icanon echo');
            echo "\033[?25h";
        });
    }

    /**
     * Summary of desenhaInterface
     * Desenha a interface do menu para se conectar em um servidor, criar um ou sair do programa
     * @return string
     */
    public function desenhaInterface()
    {
        shell_exec('stty -icanon -echo');

        // Oculta cursor
        echo "\033[?25l";

        while(true)
        {
            echo "\033[2J\033[H";

            echo "┌─────────────────────────────────┐\n";
            echo "|            Interface            │\n";
            echo "├─────────────────────────────────┤\n";

            foreach($this->opcoes as $i => $opt) 
            {
                $text = ($i === $this->selecionado) ? "> \033[1;32m$opt\033[0m" : "$opt";
                $plainLength = strlen(preg_replace('/\033\[[0-9;]*m/', '', $text));
                $padded = $text . str_repeat(' ', 31 - $plainLength);
                echo "│ $padded │\n";
                echo "└─────────────────────────────────┘\n";
            }

            $tecla = $this->lerTecla();

            switch ($tecla) 
            {
                case 'ESC':
                    return "Ate breve! ;)\n";

                case 'SETA_CIMA':
                    $this->selecionado = ($this->selecionado - 1 + count($this->opcoes)) % count($this->opcoes);
                    break;

                case 'SETA_BAIXO':
                    $this->selecionado = ($this->selecionado + 1) % count($this->opcoes);
                    break;

                case 'ENTER':
                    shell_exec('stty icanon echo');
                    
                    // Cusor visivel
                    echo "\033[?25h";
                    
                    if($this->opcoes[$this->selecionado] === "Entrar") 
                    {
                        [$nome, $porta] = $this->desenhaInterfaceFormulario();
                        $this->entrarSala($nome, (int)$porta);
                    }
                    elseif($this->opcoes[$this->selecionado] === "Criar conexao")
                    {
                        $this->criarSala();
                    }
                    elseif($this->opcoes[$this->selecionado] === "Sair") 
                    {
                        return "Ate breve\n";
                    }
                    shell_exec('stty -icanon -echo');
                    break;
            }
        }
    }

    /**
     * Summary of entrarSala
     * Recolhe informações do usuario para entrar em um servidor
     * @return void
     */
    private function entrarSala(string $nome, int $porta): void
    {
        echo "Insira as informacoes para entrar em uma sala\n";
        echo "host do servidor : ";
        $host = trim(fgets(STDIN));

        $this->iniciarCliente($host, $porta, $nome);
    }

    /**
     * Summary of criarSala
     * Recolhe informações do usuário para criar um servidor
     * @return void
     */
    private function criarSala(): void
    {
        echo "Insira as informacoes para criar uma sala\n";
        echo "host : ";
        $host = trim(fgets(STDIN));
        echo "porta : ";
        $porta = (int) trim(fgets(STDIN));

        $this->iniciarServidor($host, $porta);
    }

    /**
     * Summary of iniciarServidor
     * Inicializa o servidor com as informações do usuário
     * @param string $host
     * @param int $porta
     * @return void
     */
    private function iniciarServidor(string $host, int $porta): void
    {
        if($host !== '0.0.0.0' && !filter_var($host, FILTER_VALIDATE_IP))
        {
            echo "Endereço IP inválido!\n";
            sleep(ESPERA);
            return;
        }

        $clientes = [];
        $nomes_clientes = [];
        $socketServidor = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        socket_bind($socketServidor, $host, $porta);
        socket_listen($socketServidor);
        socket_set_nonblock($socketServidor);

        // Permitir digitar no terminal
        stream_set_blocking(STDIN, false);
        ob_implicit_flush(true);

        echo "Servidor iniciado em $host:$porta. Aguardando conexões...\n";

        while(true)
        {
            // Aceita novos clientes
            $novoCliente = @socket_accept($socketServidor);
            if($novoCliente !== false) 
            {
                socket_set_nonblock($novoCliente);
                $clientes[] = $novoCliente;
                echo "Novo cliente conectado!\n";
            }

            // Entrada do servidor (envia mensagem para todos)
            $entrada = [STDIN];
            $nulo = null;
            if(stream_select($entrada, $nulo, $nulo, 0, 100000)) 
            {
                $linha = fgets(STDIN);
                if($linha !== false) 
                {
                    $linha = trim($linha);
                    if($linha !== '') 
                    {
                        echo "Servidor: $linha\n";
                        foreach ($clientes as $cliente) 
                        {
                            @socket_write($cliente, "Servidor: $linha\n");
                        }
                    }
                }
            }

            // Mensagens dos clientes
            if(!empty($clientes))
            {
                $socketsParaLeitura = $clientes;
                $escrita = $excecoes = null;

                if(socket_select($socketsParaLeitura, $escrita, $excecoes, 0, 100000) > 0)
                {
                    foreach ($socketsParaLeitura as $cliente) 
                    {
                        $mensagem = @socket_read($cliente, 1024, PHP_NORMAL_READ);

                        if($mensagem === false || $mensagem === '')
                        {
                            $index = array_search($cliente, $clientes);
                            unset($clientes[$index]);
                            echo "Cliente desconectado.\n";
                            continue;
                        }

                        $mensagem = trim($mensagem);

                        if($mensagem !== '') 
                        {
                            $index = array_search($cliente, $clientes);

                            $id = spl_object_id($cliente);

                            if(str_starts_with($mensagem, 'NOME:'))
                            {
                                $nome = substr($mensagem, strlen('NOME:'));
                                $nomes_clientes[$id] = $nome;
                                echo "Cliente[$index] se identificou como $nome\n";
                                continue;
                            }

                            $nome = $nomes_clientes[$id] ?? "Cliente[$index]";
                            echo "$nome: $mensagem\n";
                            foreach($clientes as $destino) 
                            {
                                @socket_write($destino, "$nome: $mensagem\n");
                            }
                        }
                    }
                }
            }

            usleep(10000);
        }
    }
    

    /**
     * Summary of iniciarCliente
     * Inicializa conexão do cliente ao servidor
     * @param string $host
     * @param int $porta
     * @return void
     */
    private function iniciarCliente(string $host, int $porta, $nome): void
    {
        echo "Iniciando conexão com $host:$porta\n";

        if($host !== '0.0.0.0' && !filter_var($host, FILTER_VALIDATE_IP))
        {
            echo "IP inválido\n";
            sleep(ESPERA);
            return;
        }

        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if(!socket_connect($socket, $host, port: $porta)) 
        {
            echo "Não foi possível conectar ao servidor!\n";
            sleep(ESPERA);
            return;
        }

        // Enviar nome ao servidor
        socket_write($socket, "NOME:$nome\n");

        socket_set_nonblock($socket);
        stream_set_blocking(STDIN, false);
        ob_implicit_flush(true);

        echo "Conectado! Digite mensagens (CTRL+C para sair)\n";

        while(true) 
        {
            $readSockets = [$socket];
            $write = $except = null;

            // Verifica se há dados para ler do socket
            if(socket_select($readSockets, $write, $except, 0, 100000) > 0) 
            {
                $mensagem = @socket_read($socket, 1024, PHP_NORMAL_READ);

                if($mensagem !== false) 
                {
                    $mensagem = trim($mensagem);
                    if($mensagem !== '') 
                    {
                        echo "$mensagem\n";
                    }
                }
            }

            // Verifica entrada do usuário
            $entrada = [STDIN];
            $nulo = null;
            if(stream_select($entrada, $nulo, $nulo, 0, 100000))
            {
                $linha = fgets(STDIN);
                if($linha !== false)
                {
                    socket_write($socket, trim($linha) . "\n");
                }
            }

            usleep(10000);
        }
    }
    

    /**
     * Summary of lerTecla
     * Leitura de eventos do teclado
     * @return string
     */
    private function lerTecla(): string
    {
        $c1 = fgetc(STDIN);
        if($c1 === "\033") 
        {
            $c2 = fgetc(STDIN);
            if($c2 === "[") 
            {
                $c3 = fgetc(STDIN);
                if($c3 === "A") return 'SETA_CIMA';
                if($c3 === "B") return 'SETA_BAIXO';
            }
            return 'ESC';
        }
        elseif($c1 === "\n") 
        {
            return 'ENTER';
        }
        return '';
    }


    /**
     * Summary of desenhaInterfaceFormulario
     * Desenha o formulário para o usuário preencher suas informações e recolher
     * @return string[]
     */
    public function desenhaInterfaceFormulario()
    {
        shell_exec('stty icanon echo');
        echo "\033[?25h";
        echo "\033[2J\033[H";

        echo "┌──────────────────────────────────────────────────────┐\n";
        echo "│                 Preencha as informações              │\n";
        echo "├──────────────────────────────────────────────────────┤\n";
        echo "|Digite seu nome: ";
        $nome = trim(fgets(STDIN));
        echo "|──────────────────────────────────────────────────────|\n";
        echo "|Digite a porta para a conexão: ";
        $porta = trim(fgets(STDIN));
        echo "└──────────────────────────────────────────────────────┘\n";
        
        sleep(ESPERA);

        return [$nome, $porta];
    }
}
