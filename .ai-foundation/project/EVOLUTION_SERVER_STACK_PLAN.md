# EVOLUTION_SERVER_STACK_PLAN

Status: apoio operacional
Atualizado em: 2026-03-22
Autor: codex

## 1) Objetivo

Definir plano operacional para subir a stack da Evolution API em servidor AWS Ubuntu, sem Docker, com dominio HTTPS e integracao segura com a aplicacao Laravel.

## 2) Arquitetura alvo

1. EC2 Ubuntu 22.04/24.04.
2. Evolution API executando localmente como servico `systemd`.
3. Nginx como reverse proxy HTTPS para Evolution.
4. Laravel consumindo Evolution por dominio publico TLS.
5. WhatsApp grupo fixo definido por `WHATSAPP_GROUP_ID`.

## 3) Provisionamento AWS

1. Criar EC2 Ubuntu com IP publico.
2. Configurar DNS A para o dominio da Evolution.
3. Security Group permitindo apenas `22`, `80`, `443`.
4. Bloquear exposicao externa de porta interna da Evolution.
5. Aplicar atualizacoes de seguranca do sistema.

## 4) Instalacao sem Docker (Ubuntu)

1. Instalar runtime e dependencias exigidas pela versao da Evolution adotada.
2. Criar usuario de servico dedicado (ex.: `evolution`).
3. Configurar diretorios de execucao, dados e logs.
4. Publicar Evolution em `127.0.0.1:<porta_interna>`.
5. Criar `evolution-api.service` no `systemd` com restart automatico e boot habilitado.
6. Validar com `systemctl status evolution-api` e `journalctl -u evolution-api`.

## 5) Nginx + TLS (Let's Encrypt)

1. Configurar virtual host para dominio da Evolution.
2. Proxy pass para `127.0.0.1:<porta_interna>`.
3. Emitir certificado TLS com Certbot.
4. Habilitar renovacao automatica do certificado.
5. Validar cadeia TLS e redirecionamento HTTP -> HTTPS.

## 6) Conexao da instancia WhatsApp

1. Criar/abrir instancia na Evolution.
2. Conectar sessao (QR code) ate estado conectado.
3. Executar listagem de grupos e identificar `group_id` do grupo alvo.
4. Registrar `group_id` operacional para uso no app.

## 7) Integracao com Laravel

1. Definir no `.env`:
- `WHATSAPP_EVOLUTION_BASE_URL=https://<dominio-evolution>`
- `WHATSAPP_EVOLUTION_INSTANCE=<instancia>`
- `WHATSAPP_EVOLUTION_TOKEN=<token>`
- `WHATSAPP_GROUP_ID=<group-id>`
2. Manter endpoints compatveis com a versao da Evolution:
- `WHATSAPP_EVOLUTION_ENDPOINT_SEND_TEXT`
- `WHATSAPP_EVOLUTION_ENDPOINT_CONNECTION_STATE`
- `WHATSAPP_EVOLUTION_ENDPOINT_LIST_GROUPS`
3. Executar:
- `php artisan config:clear`
- `php artisan whatsapp:list-groups`
- `php artisan whatsapp:diagnose --send-test`

## 8) Checklist de validacao

1. `https://<dominio-evolution>` responde com certificado valido.
2. `whatsapp:list-groups` retorna lista com IDs.
3. `whatsapp:diagnose` retorna checklist com conectividade e auth aprovados.
4. `whatsapp:diagnose --send-test` entrega mensagem no grupo configurado.
5. Fluxo completo do projeto envia link e marca `sent_to_whatsapp=1`.

## 9) Rollback minimo

1. Reverter configuracao do Nginx para ultima versao valida.
2. Restaurar versao anterior da Evolution.
3. Reiniciar `evolution-api.service` e Nginx.
4. Revalidar diagnostico (`whatsapp:diagnose`) antes de liberar envio automatico.

## 10) Operacao continua (backup, update, monitoramento)

1. Backup periodico de configuracao/estado da Evolution.
2. Rotacao segura de token de acesso.
3. Janela de atualizacao com teste de smoke pos-update.
4. Monitoramento basico:
- disponibilidade HTTPS
- estado do servico `systemd`
- logs da Evolution e logs estruturados do Laravel
5. Procedimento de incidentes:
- detectar falha
- pausar envio automatico se necessario
- corrigir conectividade/auth
- executar `whatsapp:diagnose --send-test` para liberar retorno.

## 11) Compatibilidade de endpoint (instancia atual)

1. Header de autenticacao adotado: `apikey`.
2. Endpoint de listagem de grupos requer query `getParticipants=false`.
3. Endpoints homologados:
- `WHATSAPP_EVOLUTION_ENDPOINT_SEND_TEXT=/message/sendText/{instance}`
- `WHATSAPP_EVOLUTION_ENDPOINT_CONNECTION_STATE=/instance/connectionState/{instance}`
- `WHATSAPP_EVOLUTION_ENDPOINT_LIST_GROUPS=/group/fetchAllGroups/{instance}?getParticipants=false`
4. Timeout recomendado para diagnostico em homologacao: `WHATSAPP_UPSTREAM_TIMEOUT_MS=5000`.
