# ⚙️ Configuração de Filas no Laravel (Redis + Supervisor)

Este guia explica como configurar o Laravel para processar filas com **Redis** (via Docker) e **Supervisor**, mantendo compatibilidade com o driver `database` caso o Redis não esteja disponível.

---

## 📁 Estrutura do Projeto

```
/www/wwwroot/cobraplus.com.br/cobraplus
│
├── .env
├── docker-compose.redis.yml
├── supervisor/
│   ├── redis.conf
│   └── database.conf
└── storage/logs/
```

---

## 🚀 1. Configuração do Redis via Docker

Crie o arquivo `docker-compose.redis.yml` com o seguinte conteúdo:

```yaml
version: '3.8'

services:
  redis-cobraplus:
    image: redis:7-alpine
    ports:
      - "6380:6379"
    volumes:
      - redis-cobraplus-data:/data
    command: redis-server --maxmemory 512mb --maxmemory-policy allkeys-lru --appendonly yes
    deploy:
      restart_policy:
        condition: on-failure
        delay: 5s
        max_attempts: 3
      replicas: 1

volumes:
  redis-cobraplus-data:
```

### ▶️ Iniciar o container

```bash
sudo docker compose -f docker-compose.redis.yml up -d
```

---

## 🌐 2. Conexão entre Laravel e Redis

O Laravel **não está dentro do Docker**, então é necessário configurar o **host e porta corretos**.

O Docker cria uma interface bridge local (geralmente `172.17.0.1`) que permite acesso ao Redis no host.  
Assim, configure seu `.env` assim:

```env
REDIS_CLIENT=predis
REDIS_HOST=172.17.0.1
REDIS_PORT=6380
REDIS_PASSWORD=null
QUEUE_CONNECTION=redis
CACHE_STORE=redis
```

> ✅ **Importante:**  
> O `172.17.0.1` é o gateway da bridge Docker — ele funciona sempre que o Redis está rodando via container, e o Laravel está fora dele.

---

## 📦 3. Instalar o Predis no Laravel

O Predis é o cliente PHP para comunicação com Redis:

```bash
composer require predis/predis
```

Isso garante que o Redis funcione sem a extensão `phpredis`.

---

## 🧹 4. Limpar Caches Após Mudanças

Sempre que o `.env` for alterado, execute:

```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
sudo supervisorctl restart all
```

---

## 🧠 5. Testar Conexão com Redis

Abra o Tinker:

```bash
php artisan tinker
```

E execute:

```php
use Illuminate\Support\Facades\Redis;
Redis::connection()->ping();
```

Se tudo estiver certo, o retorno será:

```
=> Predis\Response\Status {#1234}
```

---

## 🧰 6. Configuração do Supervisor (Redis)

Crie o arquivo `/etc/supervisor/conf.d/laravel-redis.conf` com o seguinte conteúdo:

```ini
# === ALTA PRIORIDADE - Notificações e Webhooks ===
[program:laravel-high-priority]
process_name=%(program_name)s_%(process_num)02d
command=php /www/wwwroot/cobraplus.com.br/cobraplus/artisan queue:work redis --queue=notifications,webhooks --tries=3 --timeout=90 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/www/wwwroot/cobraplus.com.br/cobraplus/storage/logs/worker-priority.log
stopwaitsecs=3600

# === MÉDIA PRIORIDADE - Pagamentos ===
[program:laravel-payments]
process_name=%(program_name)s_%(process_num)02d
command=php /www/wwwroot/cobraplus.com.br/cobraplus/artisan queue:work redis --queue=payments --tries=3 --timeout=90 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/www/wwwroot/cobraplus.com.br/cobraplus/storage/logs/worker-payments.log
stopwaitsecs=3600

# === BAIXA PRIORIDADE - Campanhas ===
[program:laravel-campaigns]
process_name=%(program_name)s_%(process_num)02d
command=php /www/wwwroot/cobraplus.com.br/cobraplus/artisan queue:work redis --queue=campaigns --tries=3 --timeout=120 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/www/wwwroot/cobraplus.com.br/cobraplus/storage/logs/worker-campaigns.log
stopwaitsecs=3600

# === PADRÃO - Jobs gerais ===
[program:laravel-default]
process_name=%(program_name)s
command=php /www/wwwroot/cobraplus.com.br/cobraplus/artisan queue:work redis --queue=default --tries=3 --timeout=90 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/www/wwwroot/cobraplus.com.br/cobraplus/storage/logs/worker-default.log
stopwaitsecs=3600

# === SCHEDULER ===
[program:laravel-scheduler]
process_name=%(program_name)s
directory=/www/wwwroot/cobraplus.com.br/cobraplus
command=php artisan schedule:work
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
redirect_stderr=true
stdout_logfile=/www/wwwroot/cobraplus.com.br/cobraplus/storage/logs/scheduler.log
stopwaitsecs=3600
```

### ▶️ Atualizar o Supervisor

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart all
```

### 🧾 Ver status

```bash
sudo supervisorctl status
```

---

## 💾 7. Configuração Alternativa (Driver Database)

Se o Redis não estiver disponível, altere no `.env`:

```env
QUEUE_CONNECTION=database
```

E use o arquivo de Supervisor correspondente (`laravel-database.conf`):

```bash
command=php artisan queue:work database ...
```

> 💡 Útil quando a hospedagem não permite Docker.

---

## 🧩 8. Diagnóstico

### Listar filas no Redis:

```bash
sudo docker exec -it redis-cobraplus_redis-cobraplus.1.xxxxxx redis-cli llen queues:campaigns
```

### Ver jobs com falha:

```bash
php artisan queue:failed
```

---

## 🧾 9. Recomendações Finais

- Sempre usar `predis/predis` no `composer.json` para compatibilidade universal.  
- Manter logs ativos em `/storage/logs/`.  
- Monitorar filas com `php artisan queue:listen` em modo debug, se necessário.  
- Após migrações de servidor, ajustar apenas:
  - `.env` → `REDIS_HOST` e `REDIS_PORT`
  - `docker-compose.redis.yml` → se a porta for alterada

---

✅ **Com isso, o sistema estará 100% pronto para processar filas Redis, alternar para Database quando necessário e manter estabilidade entre migrações de VPS.**
