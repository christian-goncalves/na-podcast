# PROJECT_SCOPE (FONTE OFICIAL - CONGELADO)

Status: ativo
Data de congelamento: 2026-03-22

Este documento define o escopo oficial do projeto. Para arquitetura e implementacao, use em conjunto:
- `ARCHITECTURE_NOTES.md`
- `IMPLEMENTATION_PLAN.md`
- `OPERATIONS_RUNBOOK.md`

---

## 1. Stack necessária para a automação

**Infraestrutura base**

* Laravel — orquestração da automação
* PHP 8.4
* Nginx
* MariaDB ou SQLite (para persistência simples)

**Integrações**

* YouTube Data API ou RSS do canal
* Evolution API — gateway de envio para WhatsApp
* WhatsApp — destino (grupo)

**Processamento assíncrono**

* Laravel Scheduler
* Laravel Queue
* Redis (opcional, recomendado)

**Operação**

* Cron
* Supervisor (para workers)

---

# 2. Fluxo lógico da automação

```
Scheduler (cron)
      ↓
Consultar canal YouTube
      ↓
Identificar vídeo novo
      ↓
Salvar link no banco
      ↓
Job de envio
      ↓
Evolution API
      ↓
Grupo WhatsApp
```

---

# 3. Estrutura sugerida do projeto

### Diretório raiz

```
/var/www/yt-whatsapp-bot
```

---

### Estrutura simplificada

```
yt-whatsapp-bot
│
├── app
│   ├── Console
│   │   └── Commands
│   │        CheckYoutubeChannel.php
│   │
│   ├── Jobs
│   │     SendVideoToWhatsapp.php
│   │
│   ├── Services
│   │     YoutubeService.php
│   │     WhatsappService.php
│   │
│   └── Models
│         Video.php
│
├── database
│   └── migrations
│        create_videos_table.php
│
├── routes
│   └── console.php
│
├── config
│   └── services.php
│
├── storage
│
├── .env
└── artisan
```

---

# 4. Responsabilidade dos componentes

**YoutubeService**

* consulta API/RSS
* identifica vídeo novo

**Model Video**

* armazena:

  * título
  * link
  * thumbnail
  * data publicação
  * status enviado

**Command**

```
CheckYoutubeChannel
```

* executado pelo scheduler
* verifica novos vídeos

**Job**

```
SendVideoToWhatsapp
```

* envia mensagem via Evolution API

**WhatsappService**

* encapsula chamada HTTP para Evolution API

---

# 5. Estrutura de dados mínima

Tabela:

```
videos
```

Campos:

```
id
youtube_id
title
url
thumbnail
published_at
sent_to_whatsapp
created_at
```

---

# 6. Scheduler

No Laravel:

```
app/Console/Kernel.php
```

Executar a cada 5 minutos.

---

# 7. Resultado final da automação

Mensagem enviada ao grupo:

```
🎬 Novo vídeo publicado

Título do vídeo

https://youtube.com/xxxxx
```

ou

**thumbnail + legenda**

---

✅ **Resumo executivo**

Stack mínima:

* Laravel
* YouTube API / RSS
* Banco simples
* Evolution API
* Scheduler + Queue

Isso roda **tranquilamente na sua instância AWS Lightsail de 2 GB** junto com seu app atual.
