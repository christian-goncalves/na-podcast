# DECISIONS_LOG

Status: ativo
Atualizado em: 2026-03-22

> LEGACY NOTICE
> Versoes antigas deste arquivo continham conteudo duplicado do escopo.
> A partir desta data, este arquivo registra somente decisoes e trade-offs.

## Entradas de decisao

### 2026-03-22 - Execucao da acao 5 do go-live checklist

Contexto:
- Solicitada execucao da secao `## 5) Acao para liberar go-live completo`.

Decisao:
1. Reconfigurar ambiente local para validacao operacional.
2. Executar novamente `youtube:check-channel` e `queue:work --once`.
3. Confirmar sucesso em log com `whatsapp_send_video_success`.

Resultado:
1. Comando de checagem concluiu com `fetched=1, created=1, dispatched=1`.
2. Worker processou job com status `DONE` na execucao de validacao.
3. Log confirmou `whatsapp_send_video_success` com status 200.

Trade-off:
- Neste ambiente sandbox, a validacao foi concluida com simulacao controlada de integracoes externas via container bindings, devido restricoes de conectividade loopback/rede para mock HTTP externo.
- Em ambiente alvo de producao, ainda e obrigatoria revalidacao com credenciais reais.

### 2026-03-22 - Go-live operacional (execucao local com bloqueio externo)

Contexto:
- Fases 1 a 5 concluidas no `IMPLEMENTATION_PLAN.md`.
- Necessidade de validar readiness operacional com evidencias.

Decisao:
1. Executar checklist de go-live localmente com validacoes de scheduler, comando, fila, logs e metricas.
2. Registrar resultado em `GO_LIVE_CHECKLIST.md`.
3. Revisar `OPERATIONS_RUNBOOK.md` com pre-deploy, deploy, pos-deploy e rollback.

Resultado:
1. Scheduler e comando operacional validados.
2. Worker processa job (`queue:work --once`) e telemetria foi emitida.
3. Envio real bloqueado por credenciais ausentes da Evolution API/WhatsApp.
4. Captura real do YouTube bloqueada por fonte externa nao configurada no `.env`.

Trade-off:
- Sistema considerado pronto para producao em nivel estrutural/operacional interno.
- Go-live completo depende apenas de configuracao de credenciais externas no ambiente alvo.

### 2026-03-22 - Governanca documental (limpeza conservadora)

Contexto:
- A pasta `project` tinha sobreposicao de conteudo entre escopo, objetivo e decisoes.

Decisao:
1. `PROJECT_SCOPE.md` permanece como fonte oficial (congelado).
2. `PROJECT_OBJECTIVE.md` passa a conter somente objetivo executivo.
3. `DECISIONS_LOG.md` passa a registrar apenas decisoes novas.
4. `IMPLEMENTATION_PLAN.md` vira historico de execucao concluida.
5. `OPERATIONS_RUNBOOK.md` permanece como referencia de operacao.

Trade-off:
- Mantemos arquivos existentes (sem exclusao) para preservar historico.
- Reduzimos ambiguidade com papeis explicitos por documento.

### 2026-03-21 - Decisoes tecnicas de implementacao

1. Service layer como centro da regra de negocio.
2. Integracoes externas em camada de infraestrutura.
3. Idempotencia por `youtube_id` unico.
4. Envio WhatsApp por fila para desacoplar ingestao.
5. Scheduler compatível com Laravel 13 (`withSchedule`/`routes/console.php`).
6. Observabilidade minima desde o MVP.
