# RVScope

Aplicação de relatórios baseada em CodeIgniter 4 para importação e análise de CSVs do RVTools.

O sistema mantém snapshots históricos do inventário, permite complementar os
dados de cada host e oferece relatórios, exportações CSV e gráficos. O catálogo
atual de recursos e regras de negócio está em
[`docs/funcionalidades.md`](docs/funcionalidades.md).

Na versão **1.4.0**, o menu **Controle de Erratas** oferece o histórico diário
do Satellite por tipo, gráfico e acordeão por data, além da consulta por host
com busca parcial por nome, IP ou hostname. Administradores importam o TXT atual
em **Usuários e configurações → Dados de erratas**. O cron pode enviar novas
coletas por POST autenticado, com um token exclusivo no ambiente. Consulte o
[guia de coleta e relatórios de erratas](docs/controle-de-erratas.md).

## Requisitos
- Docker Engine + Docker Compose
- Porta 8443 liberada (HTTPS)
- Porta 8080 opcional (HTTP)

## Estrutura
- `docker-compose.yaml` — homologação com imagem autocontida do Harbor
- `docker-compose.dev.yaml` — arquivo local ignorado pelo Git, usado no Mac para desenvolvimento
- `docker-compose.production-local.yaml` — complemento para construir a imagem no servidor de produção sem Harbor
- `docker/php/` — Dockerfile e configs do Apache (HTTP/HTTPS)
- `app/` — código da aplicação
- `imports/` — diretório de CSVs a serem importados
- `certs/` — certificados SSL (produção/dev)

## Configuração
Copie `.env.example` para `.env` e substitua todos os valores marcados. Não há
credenciais administrativas padrão ou de fallback.

```ini
CI_ENVIRONMENT=production
APP_STAGE=homologation
app.baseURL="https://rvscope.local:8443/"

database.default.hostname=192.168.0.51
database.default.database=rvscope
database.default.username=rvscope
database.default.password=SUA_SENHA
database.default.DBDriver=Postgre
database.default.port=5432

POSTGRES_DB=rvscope
POSTGRES_USER=rvscope
POSTGRES_PASSWORD=SUA_SENHA
POSTGRES_HOST=192.168.0.51
POSTGRES_PORT=5432

# Protecao do acesso administrativo inicial (sem valores padrao)
security.adminUser=admin
security.adminPassword=SUA_SENHA_EXCLUSIVA_DO_GATE

# Admin inicial do espaco administrativo (se omitido, reaproveita as credenciais acima)
security.bootstrapAdminUser=admin
security.bootstrapAdminPassword=SUA_SENHA_EXCLUSIVA_DO_ADMIN
security.bootstrapAdminName=Administrador inicial

# Chave usada para criptografar credenciais administrativas armazenadas no banco
security.settingsEncryptionKey="SUBSTITUA_POR_UMA_CHAVE_ALEATORIA_COM_PELO_MENOS_32_CARACTERES"

# Dominio permitido para as contas de origem dos testes de e-mail (sem @)
emailTest.domain=mail.example.org
```

Em homologação, use `CI_ENVIRONMENT=production` e `APP_STAGE=homologation`.
O CI4 mantém integralmente o comportamento padrão e seguro de produção,
enquanto o RVScope apresenta uma identificação visual discreta. O Compose
também expõe `RVSCOPE_IMAGE_TAG` como `APP_IMAGE_TAG` para mostrar no cabeçalho
a versão exata da imagem em execução.

Em desenvolvimento, use `CI_ENVIRONMENT=development`. Nesse modo o CodeIgniter
exibe a Debug Toolbar e o RVScope apresenta a identificação correspondente.
Nunca habilite `development` em homologação ou produção, pois detalhes internos
podem ser exibidos no navegador.

O atalho de engrenagem na página inicial usa essas mesmas credenciais para liberar o acesso à tela administrativa de login. A aplicação não possui credenciais de fallback: se as variáveis forem omitidas, o acesso administrativo permanece bloqueado.

No primeiro acesso ao login administrativo, se ainda não houver usuários na tabela, a aplicação cria automaticamente o admin inicial com essas credenciais.

Na tela **Administração > Usuários**, a opção **Acesso autenticado aos
relatórios** permite exigir uma sessão para acessar a página inicial e todas as
rotas `/reports`. Em produção, a opção começa habilitada quando ainda não há
configuração persistida; o acesso público precisa ser escolhido explicitamente
por um administrador. Quando habilitada, visitantes são encaminhados ao login
e retornam ao relatório solicitado depois da autenticação.

Na mesma tela, a integração com o **Active Directory via LDAPS** pode ser
habilitada com o host do controlador, porta (normalmente `636`) e domínio UPN.
O bind usa a própria senha do usuário; nenhuma senha de serviço é armazenada.
Usuários do AD recebem acesso somente aos relatórios, nunca à administração.
A validação do certificado TLS é obrigatória. Se o domínio usar uma CA interna,
salve sua cadeia pública em `certs/ad-ca.crt`; o arquivo é montado na imagem
como `/etc/ssl/certs/rvscope-ad-ca.crt`, legível pelo processo da aplicação.

A seção **Conta remetente SMTP** permite configurar o servidor, segurança,
usuário, senha e identidade do remetente das notificações. A senha é armazenada
com criptografia autenticada AES-256-GCM. Antes de configurá-la, gere uma chave
exclusiva para cada ambiente e grave-a no `.env`:

```bash
openssl rand -base64 48
```

Use o resultado em `security.settingsEncryptionKey`. Não altere essa chave
depois de salvar a senha SMTP; se isso acontecer, informe e salve a senha
novamente. A própria tela administrativa permite enviar um e-mail de teste.

## Subir em desenvolvimento
```bash
docker compose -f docker-compose.dev.yaml up -d --build
```

## Subir em homologação
```bash
docker compose pull app
docker compose up -d --no-build
```

## Banco de homologação independente

O PostgreSQL possui ciclo de vida separado da aplicação, no diretório irmão
`/home/claudio/Docker/database`. Antes do primeiro uso, crie o `.env` próprio
da stack e confirme o nome do volume existente:

```bash
cd /home/claudio/Docker/database
cp .env.example .env
chmod 600 .env
docker volume ls | grep rvscope
docker compose up -d
```

Para copiar com segurança o banco PostgreSQL atual para uma instância vazia de
homologação, sem armazenar a senha no repositório:

```bash
./scripts/migrate_postgres_database.sh

./scripts/migrate_postgres_database.sh \
  --execute \
  --confirm RVScopeHom
```

O primeiro comando apenas valida origem, conexão e se o destino está vazio. O
segundo gera um dump customizado, valida seu catálogo, restaura em uma única
transação e compara as contagens das tabelas principais. A senha do destino é
solicitada sem eco.

## Migrations
```bash
docker compose exec -T app php spark migrate --all
docker compose exec -T app php spark migrate:status
```

O `entrypoint` também executa automaticamente as migrations pendentes antes de
iniciar o Apache. Todas as alterações de esquema devem ser feitas por migration;
não edite tabelas manualmente como parte de um deploy normal.

## Atualização em homologação (Gitea → Harbor)

Diretório de homologação: `/dados/sistemas/rvscope-hom`.

### 1. Acessar o servidor e entrar na pasta da aplicação
```bash
cd /dados/sistemas/rvscope-hom
```

### 2. Gerar backup do banco de dados
```bash
mkdir -p backups
set -o pipefail
BACKUP="backups/rvscope_$(date +%F_%H%M%S).sql.gz"
docker exec rvscope_db pg_dump -U rvscope rvscope | gzip > "$BACKUP"
```

Validar o conteúdo:
```bash
gzip -dc "$BACKUP" | sed -n '1,15p'
```

### 3. Baixar a configuração do Gitea
```bash
git pull --ff-only gitea main
```

### 4. Baixar e aplicar a imagem do Harbor
```bash
docker compose pull app
docker compose up -d --no-build
```

### 5. Validar o deploy
```bash
docker compose ps
docker compose logs -f --tail=100 app
```

### 6. Validar migrations (se necessário)
O `entrypoint` do container `app` já executa migrations na inicialização.

Para conferir status manualmente:
```bash
docker compose exec -T app php spark migrate:status
```

Para forçar execução:
```bash
docker compose exec -T app php spark migrate --all
```

### Atualização automatizada do container

Depois que o pipeline publicar a imagem no Harbor, execute no servidor a partir
do diretório do projeto, informando a tag imutável de 12 caracteres:

```bash
./scripts/deploy-homolog.sh 8723e04fe759
```

O script atualiza `RVSCOPE_IMAGE_TAG` no `.env`, baixa a imagem, recria somente
o serviço `app`, valida a resposta HTTPS e exibe o estado das migrations. Em
caso de falha, ele restaura a tag anterior e tenta recriar a aplicação.

## Atualização em produção (GitHub → build local)

O servidor de produção usa o checkout em `/dados/sistemas/rvscope`, baixa o
código do GitHub pelo remoto `origin` e não depende do Harbor. Depois de gerar e
validar o backup do PostgreSQL, execute:

```bash
cd /dados/sistemas/rvscope
./scripts/update-production-from-github.sh
```

O script exige a árvore Git limpa, executa `git pull --ff-only origin main`,
valida o Compose, constrói a imagem local autocontida, recria somente `app` e
confere o estado do container e das migrations. O complemento
`docker-compose.production-local.yaml` substitui a imagem do Harbor por
`rvscope-app:production` apenas nesse fluxo.

Para conferir manualmente o Compose efetivo:

```bash
docker compose \
  -f docker-compose.yaml \
  -f docker-compose.production-local.yaml \
  config
```

O procedimento detalhado, incluindo backup, validação e retorno, está em
[`docs/runbook-producao.md`](docs/runbook-producao.md).

## Importação de CSVs
Coloque os arquivos em `imports/` com o padrão:
```
RVTools_ExportvInfo2csv_YYYY-MM-DD_HH.MM.SS.csv
```

Dispare a importação automatizada com o token exclusivo configurado em
`security.importToken`:
```bash
curl -k -X POST \
  -H "Authorization: Bearer SEU_TOKEN_DE_IMPORTACAO" \
  https://localhost:8443/api/import
```

Na interface, usuários autenticados como `Editor` ou `Administrador` podem
usar a tela `/import`. Alterações nas telas de detalhe usam a mesma sessão e o
mesmo controle de papéis.

### Inventário persistido e backfill histórico

O procedimento completo e validado para promover a aplicação e migrar o
histórico em produção está em
[`docs/runbook-producao.md`](docs/runbook-producao.md).

Após a migration `ExpandRvtoolsInventorySnapshots`, a importação diária
persiste no PostgreSQL os campos usados pelos relatórios e a linha completa do
CSV em `raw_data` (`JSONB`). A página principal continua consultando somente
os resumos; listagens, detalhes e exportações carregam o inventário quando suas
rotas são acessadas.

Quando uma VM está `poweredOn`, mas o RVTools não informa temporariamente o
campo **OS according to the VMware Tools**, a importação usa o último SO real
conhecido dessa mesma VM em uma data anterior. O campo bruto permanece vazio
no snapshot para auditoria. Snapshots antigos com esse falso negativo são
detectados como incompletos e reprocessados quando a importação é executada
novamente.

Um administrador também pode fixar um sistema operacional nos detalhes do
host. Esse valor passa a ter prioridade sobre a detecção diária do VMware Tools
nos resumos, relatórios e gráficos, sem apagar o valor bruto importado. A tela
**Administração > Sistemas operacionais** permite escolher quais valores
detectados serão ignorados; qualquer mudança recalcula os snapshots históricos.

Os arquivos históricos permanecem fora do Git em `arquivos_csv/`. O Compose
monta esse diretório em modo somente leitura em `/app/arquivos_csv`.

Analise o backfill sem modificar dados:

```bash
docker compose exec app php spark rvscope:backfill-csv \
  --path /app/arquivos_csv
```

Para executar:

```bash
docker compose exec app php spark rvscope:backfill-csv \
  --path /app/arquivos_csv \
  --execute \
  --confirm BACKFILL
```

O comando escolhe o arquivo de nome mais recente de cada data e substitui cada
data em uma transação independente. Falhas preservam os dados anteriores da
data afetada. Execuções repetidas ignoram snapshots já preenchidos pelo mesmo
arquivo, permitindo retomada segura.

### Importação automatizada sem sessão de usuário

A tela `/import` continua restrita a Editor e Administrador. Para uma rotina
externa sem sessão de usuário, configure no `.env` um token exclusivo com pelo
menos 32 caracteres:

```dotenv
security.importToken="TOKEN_ALEATORIO_EXCLUSIVO"
```

Gere o valor fora do Git, por exemplo com `openssl rand -hex 32`, e não reutilize
senhas de usuários, banco, AD ou SMTP. A rotina pode então executar:

```bash
curl --fail --silent --show-error \
  --request POST \
  --header "Authorization: Bearer ${RVSCOPE_IMPORT_TOKEN}" \
  https://rvscope.exemplo/index.php/api/import
```

O endpoint usa a mesma importação completa e transacional da interface, lendo
`/app/imports`. Arquivos já importados com snapshot completo são ignorados. O
token deve ficar em arquivo protegido ou cofre de segredos da automação, nunca
diretamente no crontab ou no repositório.

## SSL (HTTPS 8443)
Gere certificado local (dev):

```bash
mkdir -p certs
openssl req -x509 -newkey rsa:4096 -sha256 -days 3650 -nodes \
  -keyout certs/server.key \
  -out certs/server.crt \
  -subj "/CN=localhost" \
  -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" \
  -addext "basicConstraints=CA:FALSE"
```

Depois:
```bash
docker compose up -d
```

## Remover containers
```bash
docker compose down
```

## Notas
- `imports/` está fora do `app/` por convenção de dados.
- `.env`, `certs/` e `*.db` não são versionados (ver `.gitignore`).
- `docker compose down` na raiz afeta somente a aplicação e não para o PostgreSQL.
- O volume do banco é administrado exclusivamente pela stack irmã em
  `/home/claudio/Docker/database` no ambiente de homologação atual.

### Teste de e-mail (v1.2.0)

Usuários autenticados acessam **Teste de e-mail** em dois modos: **Teste Rápido**,
selecionado por padrão, usa a conta exclusiva de testes e os destinatários
cadastrados; **Teste Personalizado** oferece checkboxes independentes para
credenciais e destinatários (v1.5.5). É possível personalizar somente usuário e
senha, somente destinatários ou ambos; opções desmarcadas mantêm os padrões.
A conta alternativa é restrita ao domínio definido em `emailTest.domain` no `.env`.
Destinatários personalizados substituem os padrão.
Administradores cadastram a conta exclusiva, senha criptografada, destinatários,
assunto e texto em **Usuários e configurações → Configurar teste de e-mail**.
A conta de notificações permanece independente. O servidor é compartilhado;
a porta e a segurança dos testes podem ser configuradas separadamente.
O teste registra somente usuário e horário. O administrador configura o intervalo
entre tentativas por usuário (60 segundos por padrão; 0 permite testes sem espera).
Consulte [a documentação funcional](docs/funcionalidades.md#teste-de-e-mail--versão-120).

### Busca de VMs (v1.3.0)

O menu **Buscar VM** procura parte do nome da VM, hostname/DNS ou IP primário,
sem diferenciar maiúsculas/minúsculas. Por exemplo, `dsa` retorna tanto
`dsa-vra-0001` quanto `vra-DSA-0002` e `dsateste-0001`. Permite selecionar a data
do inventário (a mais recente por padrão), com resultados paginados de 50 VMs.

Na versão **1.3.1**, os resultados da busca também oferecem **Detalhes / Editar**,
conforme o papel do usuário, preservando os filtros ao salvar. Na janela comum
às listagens, os campos do CSV ficam desabilitados; os dados complementares
continuam editáveis apenas por Editor/Administrador.

Na versão **1.3.2**, a busca respeita os critérios da página principal: somente
VMs ligadas e incluídas nos relatórios conforme as configurações de sistemas
operacionais. O total e a paginação consideram apenas essas VMs.

Na versão **1.3.3**, **Configurar teste de e-mail** permite definir a porta e a
segurança SMTP dos testes. O botão **Usar 587 com STARTTLS** preenche o envio
criptografado; clique em **Salvar configuração** para aplicar. As opções SSL/TLS
e sem criptografia continuam disponíveis. Até salvar esses parâmetros pela
primeira vez, os testes usam a porta e a segurança do SMTP geral. A mesma
configuração é aplicada ao teste rápido e ao personalizado, com validação normal
do certificado TLS, sem fallback para envio sem criptografia.

Na versão **1.3.4**, o domínio das contas de teste é configurável por ambiente:
por exemplo, `emailTest.domain=mail.exemplo.org`. Informe somente o domínio,
sem protocolo ou porta; o `@` é exibido automaticamente nos formulários.
Desde a versão 1.6.1, o parâmetro é obrigatório, sem domínio fixo de fallback.
A configuração vale para o cadastro da
conta exclusiva e para contas alternativas; destinatários podem usar outros
domínios. Ao trocar o domínio, atualize a conta exclusiva na administração e
informe sua senha. Credenciais antigas não são alteradas automaticamente, e o
teste rápido fica bloqueado enquanto a conta cadastrada usar outro domínio.
O `.env` local permanece ignorado pelo Git; a chave também está em `.env.example`.

Na versão **1.3.5**, configure **Intervalo entre testes (segundos)** em
**Usuários e configurações → Configurar teste de e-mail**. Aceita valores inteiros
de 0 a 3600, com padrão de 60. O limite vale por usuário, entre sessões, para
os testes rápido e personalizado, inclusive tentativas que falham no SMTP.
Use 0 e salve para enviar novos testes sem espera; o registro de uso é preservado.
Consulte também o [diagnóstico STARTTLS no Carbonio](docs/smtp-carbonio-starttls.md).

Na versão **1.3.6**, falhas de envio apresentam etapa, host, porta, segurança e
códigos SMTP disponíveis. O diagnóstico distingue conexão/DNS/timeout,
recusa de STARTTLS, negociação/certificado TLS, autenticação, remetente,
destinatário e confirmação da mensagem. Mensagens brutas, credenciais e
conteúdo do e-mail não são exibidos nem adicionados ao log de uso.

Na versão **1.3.7**, uma CA SMTP interna pode ser configurada no `.env` com
`smtp.caFile=/etc/ssl/private/smtp-ca.crt`. Salve a cadeia pública PEM confiável
em `certs/smtp-ca.crt`, legível pela aplicação. A opção vale para testes e
notificações, com STARTTLS ou TLS implícito. Vazio usa as CAs padrão; certificado,
validade e hostname continuam sendo verificados. Consulte o
[passo a passo para CA interna](docs/smtp-carbonio-starttls.md#configurar-uma-ca-interna-no-rvscope-137).
Se o diretório `/etc/ssl/private` bloquear o acesso do PHP, consulte a
[montagem separada da CA pública](docs/smtp-carbonio-starttls.md#erro-permission-denied-ao-acessar-a-ca)
em `/etc/ssl/certs/rvscope-smtp-ca.crt` e ajuste `smtp.caFile` para esse caminho.

## Segurança dos Hosts (v1.5.4)

Coleta autenticada de SELinux e firewalld pelo Satellite, com histórico diário,
busca, accordion por data e detalhes da própria coleta. Por padrão, exibe todos os hosts
recebidos, independentemente do RVTools, Hammer e dos filtros dos demais relatórios.
Inclui totais, percentuais e gráficos de barras por status de SELinux e firewalld,
considerando todos os hosts da data e busca selecionadas, antes da paginação.
Duplicidades por hostname ou IP usam somente o registro mais recente de cada dia.
Administradores podem ativar o vínculo com o inventário RVTools da mesma data;
o modo independente continua sendo o padrão.
Configuração e job template: [guia de coleta de segurança](docs/coleta-seguranca-hosts.md).

### Carregamento inicial — versão 1.5.8

O inventário inicial calcula somente a data mais recente. As demais datas
carregam os detalhes ao expandir a respectiva aba. Os alertas de VMs novas
e removidas aparecem já na abertura em todas as datas, consultando um resumo
persistido e atualizado nas importações e mudanças de critérios de SO.
A migration desta versão preenche o índice para o histórico existente. Consulte [a documentação funcional](docs/funcionalidades.md#carregamento-do-inventário-inicial--versão-158).

### Alerta diário de cadastro incompleto — versão 1.6.0

A administração permite configurar o e-mail do administrador e um horário para
receber diariamente as VMs sem gerência ou responsável técnico, usando o SMTP
do sistema. Considera a coleta mais recente, somente VMs ligadas e SOs incluídos
nos relatórios. Desabilitado por padrão. A imagem inclui o worker de agendamento;
a atualização requer rebuild, recriação do container e aplicação das migrations.
Consulte [configuração, operação e controle de envio](docs/funcionalidades.md#alerta-diário-de-cadastro-incompleto--versão-160).

### Relatório de teste e destinatário — versão 1.6.2

Em **Administração → Controle de usuários → Alerta diário de cadastro incompleto**,
salve o e-mail do administrador e use **Enviar relatório de teste**. O teste usa
o destinatário salvo e o SMTP do sistema, mesmo com o alerta diário desabilitado,
e não altera o envio agendado. Aceita qualquer endereço de destinatário válido;
`emailTest.domain` restringe somente as contas de envio da ferramenta de teste.
O domínio da organização continua exclusivamente no ambiente da instância;
o `.env.example` deixa o parâmetro vazio e os exemplos usam domínios fictícios.

Na versão **1.6.3**, falhas no relatório de teste identificam a etapa (consulta,
montagem ou SMTP). O erro SMTP apresenta o diagnóstico seguro disponível,
sem expor credenciais. Consulte a documentação funcional para a operação.

### Migração unificada de hosts — versão 1.8.0

Em **Administração → Migrar hosts**, altere gerência, responsável técnico ou
ambos no mesmo lote. A tela inclui filtros por responsável atual e hosts sem
gerência, preservação de responsáveis compatíveis, atribuição a um responsável
ativo de destino e remoção explícita do vínculo técnico. Respeita os filtros
dos relatórios e permanece exclusiva de Administradores.
Consulte [o fluxo e as validações](docs/funcionalidades.md#migração-unificada-de-hosts--versão-180).
