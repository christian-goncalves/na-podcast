## Architecture Notes

Data: 2026-03-21
Escopo oficial de referência: `.ai-foundation/project/PROJECT_SCOPE.md`

## 1) Leitura do escopo e alinhamento com foundation

O escopo define uma automação simples e assíncrona:

1. Scheduler consulta YouTube (API ou RSS)
2. Detecta vídeos novos
3. Persiste no banco
4. Dispara Job
5. Envia para grupo via Evolution API

Essa direção está aderente à foundation, com os seguintes reforços obrigatórios:

1. Service layer como centro da regra de negócio
2. Controller/Command finos, somente orquestração
3. Configuração por domínio em `config/*.php` (sem `env()` fora de config)
4. Observabilidade mínima em fluxos críticos (latência, sucesso, falha, fallback)

## 2) Arquitetura inicial proposta

### 2.1 Módulos de domínio

1. `YoutubeIngestion`: coleta e normalização de vídeos
2. `VideoCatalog`: persistência e idempotência (`youtube_id` único)
3. `WhatsappDelivery`: envio e rastreio de status de entrega
4. `AutomationOrchestrator`: agenda, decide o que enviar e dispara jobs

### 2.2 Camadas e responsabilidades

1. HTTP/Console
- `app/Console/Commands/Youtube/CheckYoutubeChannelCommand.php`
- Responsável por iniciar o caso de uso, sem regra pesada

2. Application (Service Layer)
- `app/Services/Youtube/FetchLatestVideosService.php`
- `app/Services/Videos/RegisterNewVideosService.php`
- `app/Services/Whatsapp/SendVideoMessageService.php`
- `app/Services/Automation/DispatchPendingVideosService.php`

3. Domain/Data
- `app/Models/Video.php`
- (Opcional quando crescer) `app/DTOs/Youtube/VideoPayload.php`

4. Infrastructure
- `app/Infrastructure/Youtube/YoutubeClient.php` (API/RSS)
- `app/Infrastructure/Whatsapp/EvolutionApiClient.php`
- `app/Jobs/Whatsapp/SendVideoToWhatsappJob.php`

## 3) Estrutura Laravel adequada (validação)

Estado atual: projeto base Laravel 13 com estrutura inicial correta para iniciar.

Decisões de adequação:

1. Scheduler no Laravel 13:
- O escopo menciona `app/Console/Kernel.php`, mas no Laravel 13 o caminho preferencial é:
- `bootstrap/app.php` com `->withSchedule(...)` e/ou agendamento em `routes/console.php`.

2. Queues:
- Estrutura já possui `jobs` migration padrão.
- Para produção, usar worker supervisionado (`queue:work`) + cron (`schedule:run`).

3. Organização por domínio:
- Criar pastas por domínio dentro de `Services`/`Infrastructure` para manter coesão.

4. Config por domínio:
- Criar arquivos dedicados:
  - `config/youtube.php`
  - `config/whatsapp.php`
  - `config/automation.php`

5. Testes:
- Criar testes de feature para command agendada e testes de serviço para regra de deduplicação/envio.

## 4) Modelo de dados inicial (ajuste recomendado)

Tabela `videos` (MVP robusto):

1. `id`
2. `youtube_id` (unique)
3. `title`
4. `url`
5. `thumbnail`
6. `published_at`
7. `sent_to_whatsapp` (bool, default false)
8. `sent_at` (nullable)
9. `send_attempts` (int, default 0)
10. `last_error` (nullable text)
11. `created_at`
12. `updated_at`

Racional:

1. Garante idempotência por `youtube_id`
2. Permite retry com rastreabilidade operacional
3. Mantém simplicidade sem introduzir complexidade prematura

## 5) Observabilidade mínima obrigatória

Métricas sugeridas (prefixo `automation_`):

1. `automation_youtube_check_count`
2. `automation_youtube_check_duration_ms`
3. `automation_new_videos_detected_count`
4. `automation_whatsapp_send_success_count`
5. `automation_whatsapp_send_error_count`
6. `automation_whatsapp_send_duration_ms`
7. `automation_whatsapp_fallback_count` (se fallback existir)

Logs estruturados mínimos:

1. `feature`: `youtube_whatsapp_automation`
2. `action`: `check_channel` / `send_video`
3. `youtube_id`
4. `result`: `success`/`error`

## 6) Plano de implementação por etapas

Fase 1 - Fundação técnica

1. Criar configs de domínio (`youtube`, `whatsapp`, `automation`)
2. Criar migration de `videos` com índice único
3. Criar model `Video` e casts básicos
4. Criar clients de infraestrutura (YouTube + Evolution API)

Critério de pronto:

1. Config centralizada sem `env()` fora de `config`
2. Migration executando localmente

Fase 2 - Ingestão e deduplicação

1. Implementar `FetchLatestVideosService`
2. Implementar `RegisterNewVideosService` (dedup por `youtube_id`)
3. Implementar command `CheckYoutubeChannelCommand`
4. Agendar execução a cada 5 min

Critério de pronto:

1. Rodada manual cria apenas vídeos novos
2. Reexecução não duplica registros

Fase 3 - Entrega WhatsApp assíncrona

1. Implementar `SendVideoToWhatsappJob`
2. Implementar `SendVideoMessageService`
3. Implementar `DispatchPendingVideosService`
4. Atualizar status (`sent_to_whatsapp`, `sent_at`, `send_attempts`, `last_error`)

Critério de pronto:

1. Vídeo pendente vira enviado em fluxo feliz
2. Falha incrementa tentativa e persiste erro

Fase 4 - Confiabilidade e operação

1. Adicionar métricas e logs nos fluxos críticos
2. Ajustar retries/backoff de job
3. Definir comandos operacionais e checklist de produção (cron + supervisor)

Critério de pronto:

1. Métricas e logs suficientes para diagnóstico
2. Processamento estável em execução contínua

Fase 5 - Testes e hardening

1. Testes de feature (command/scheduler)
2. Testes de serviço (deduplicação, envio, falhas)
3. Testes de integração com fakes/mocks dos clients

Critério de pronto:

1. Cobertura dos fluxos críticos e erros principais

## 7) Decisões técnicas registradas

1. Manter arquitetura orientada a services por domínio.
2. Separar integração externa em camada de infraestrutura.
3. Adotar idempotência por `youtube_id` único.
4. Usar queue para envio WhatsApp, evitando acoplamento no fluxo de ingestão.
5. Adotar scheduler compatível com Laravel 13 (`withSchedule`/`routes/console.php`), não depender de `Console/Kernel.php`.
6. Garantir observabilidade mínima desde o MVP.

## 8) Extensao arquitetural - Manual Web Trigger

Novo modulo funcional introduzido:

1. `ManualWebTrigger`: entrada manual por HTTP para envio de video YouTube ao fluxo existente.

### 8.1 Fluxo manual ponta a ponta

1. Usuario acessa tela local (`GET /manual/youtube`).
2. Usuario envia URL YouTube (`POST /manual/youtube`).
3. `ManualYoutubeSendRequest` valida formato da URL.
4. `ManualVideoSendService` extrai `youtube_id` e aplica deduplicacao.
5. Em item novo, persiste em `videos` e dispara `SendVideoToWhatsappJob`.
6. Job reutiliza `SendVideoMessageService` com grupo fixo em config.

### 8.2 Encaixe nas camadas

1. HTTP
- `app/Http/Controllers/Manual/ManualYoutubeSendController.php`
- `app/Http/Requests/Manual/ManualYoutubeSendRequest.php`
- `resources/views/manual/youtube-send.blade.php`

2. Application
- `app/Services/Videos/ManualVideoSendService.php`

3. Support
- `app/Support/YoutubeUrl.php` (extracao/normalizacao de `youtube_id`)

4. Infrastructure reutilizada
- `app/Jobs/Whatsapp/SendVideoToWhatsappJob.php`
- `app/Services/Whatsapp/SendVideoMessageService.php`
- `app/Infrastructure/Whatsapp/EvolutionApiClient.php`

### 8.3 Observabilidade manual

1. Logs estruturados:
- `manual_send_success`
- `manual_send_duplicate`
- `manual_send_invalid_url`
- `manual_send_failed`

2. Metricas:
- `automation_manual_send_success_count`
- `automation_manual_send_error_count`
- `automation_manual_send_duration_ms`

### 8.4 Decisoes de produto refletidas na arquitetura

1. Modo manual local sem autenticacao nesta primeira versao.
2. Grupo de destino fixo via configuracao.
3. Regra de nao duplicar/reenviar por `youtube_id`.
