<?php
namespace src\controllers;

use \core\Controller;
use \core\murano\DB;
use \src\handlers\UserHandler;

class DashboardController extends Controller {

    private $loggedUser;

    public function __construct() {
        $this->loggedUser = UserHandler::checkLogin();
        if($this->loggedUser === false) {
            $this->redirect('/login');
        }
    }


    public function teste() {
        
        $token = "8464944557:AAFjIBd17tJALSbpM_nL3IHyCMkP42Sk58M";
        $response = file_get_contents("https://api.telegram.org/bot$token/getUpdates");
        print_r($response);

    }

    public function index() {
        $threads = DB::table('threads')->select()
        ->where('usuario_id', $this->loggedUser->id)
        ->orderBy('data_criacao', 'desc')->get();
        $this->render('index', [
            'threads' => $threads
        ]);
    }

    public function EnviarNovaMensagem() {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $token = "8464944557:AAFjIBd17tJALSbpM_nL3IHyCMkP42Sk58M";
        $chat_id = "-1002944937741"; // ID do grupo-fórum
        $mensagem = $_POST['mensagem'] ?? null;

        $usuario_id = $this->loggedUser->id;
        $nome_usuario = $this->loggedUser->nome;

        if (!$mensagem) {
            echo json_encode(['sucesso' => false]);
            return;
        }

        // 1. Buscar thread do usuário que esteja ABERTA
        $thread = DB::table('threads')
            ->select()
            ->where('usuario_id', $usuario_id)
            ->where('status', 'aberto')
            ->one();

        if ($thread) {
            // Já existe um tópico aberto
            $thread_id = $thread['thread_id'];
        } else {
            // Criar novo tópico no Telegram
            $threadQuantidade = DB::table('threads')
            ->select()
            ->where('usuario_id', $usuario_id)
            ->count();
            $numero = $threadQuantidade + 1;
            $data = [
                "chat_id" => $chat_id,
                "name" => "Dúvida #$numero - $nome_usuario"
            ];

            $ch = curl_init("https://api.telegram.org/bot$token/createForumTopic");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);

            // Ignorar verificação SSL
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

            $result = curl_exec($ch);
            curl_close($ch);

            $resposta = json_decode($result, true);
            $thread_id = $resposta["result"]["message_thread_id"] ?? null;

            if ($thread_id) {
                // Salvar nova thread no banco
                DB::table('threads')->insert([
                    'usuario_id' => $usuario_id,
                    'thread_id' => $thread_id,
                    'titulo' => "Dúvida #$numero - $nome_usuario",
                    'status' => 'aberto'
                ])->execute();
            }
        }

        // 2. Enviar mensagem para o thread correto
        if ($thread_id) {
            $msg = [
                "chat_id" => $chat_id,
                "message_thread_id" => $thread_id,
                "text" => "📩 *$nome_usuario*:\n\n$mensagem",
                "parse_mode" => "Markdown"
            ];

            DB::table('mensagens')->insert([
                'thread_id' => $thread_id,
                'tipo' => 'usuario',
                'texto' => $mensagem
            ])->execute();

            $ch = curl_init("https://api.telegram.org/bot$token/sendMessage");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($msg));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);

            // Ignorar verificação SSL
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

            curl_exec($ch);
            curl_close($ch);
        }

        // Retorna sucesso + thread_id para o JS
        echo json_encode(['sucesso' => true, 'thread_id' => $thread_id]);
    }


    public function BuscarMensagens(){
        header('Content-Type: application/json');

        // Recebe thread_id
        $thread_id = $_GET['thread'] ?? null;

        if (!$thread_id) {
            echo json_encode([]);
            exit;
        }

        // Busca thread
        $thread = DB::table('threads')
            ->select()
            ->where('thread_id', $thread_id)
            ->one();

        if (!$thread) {
            echo json_encode([]);
            exit;
        }

        // Busca mensagens
        $mensagens = DB::table('mensagens')
            ->select()
            ->where('thread_id', $thread_id)
            ->where('texto', '!=', '')
            ->get();

        // Monta resposta
        $resposta = [
            "status" => $thread['status'],
            "mensagens" => $mensagens
        ];

        // Retorna JSON
        echo json_encode($resposta);
    }


    public function VerificaThreadAberta(){
        $aberto = DB::table('threads')->select()->where('usuario_id', $this->loggedUser->id)->where('status', 'aberto')->exists();
        echo json_encode(['aberto' => $aberto]);
    }

    public function EncerrarThread(){
        $thread_id = $_POST['thread'] ?? null;

        if(!$thread_id){
            echo json_encode(['sucesso' => false, 'erro' => 'Thread inválida']);
            exit;
        }

        try {
            // Exemplo: só marcar como encerrada
            DB::table('threads')->update(['status'=>'encerrado'])->where('thread_id', $thread_id)->execute();

            echo json_encode(['sucesso' => true]);
        } catch (Exception $e) {
            echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
        }
    }

    public function ListarThreads() {
        header('Content-Type: application/json');
        $threads = DB::table('threads')->select()->where('usuario_id', $this->loggedUser->id)->orderBy('thread_id', 'desc')->get();
        echo json_encode($threads);
    }


}