## 🧠 Chat Terminal com PHP

Sistema de chat simples em terminal, utilizando **sockets em PHP**. Você pode **criar um servidor** ou **entrar como cliente**, e conversar em tempo real com múltiplas pessoas.

## Demo 🕹️
![Demonstração do chat](/video/demo.gif)



## Estrutura do projeto
```
cmd-communication/
├── app/
│   └── ConstructApp.php    
├── .gitignore             
├── app.php 
└── README.md  
```


## 📦 Requisitos
- PHP 8.0+
- Terminal com suporte a `stty`(Linux, WSL, MacOS)



## 🚀 Como usar
### 1. Verificar e instalar PHP

No terminal veja se possue o php instalado com o seguinte comando:
```bash
php -v
```


Caso não o tenha instalado, instale com o seguinte comando:
```bash
sudo apt update
sudo apt install php php-cli php-sockets -y
```

### 2. Clonar e executar
Clone e entre na pasta:
```bash
git clone https://github.com/MusgoNato/Cmd-Communication.git
cd cmd-communication
```
Execute o script:
```bash
php app.php
```

## 💻 Funcionamento
Ao rodar `php app.php`. Você verá um menu:
- Entrar - conecta a um servidor já existente
- Criar conexão - cria e roda um servidor
- Sair - fecha o programa

